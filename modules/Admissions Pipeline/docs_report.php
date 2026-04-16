<?php
/*
Admissions Pipeline — docs_report.php
Admissions staff report: all required documents that are Not Submitted or Rejected,
across the full pipeline for the current school year.
Filterable by programme, lead status, and required flag.
Exportable to CSV.
*/

use Gibbon\Forms\Form;
use Gibbon\Services\Format;
use Gibbon\Tables\DataTable;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentGateway;
use Gibbon\Module\AdmissionsPipeline\DocumentHelper;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_report.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$page->breadcrumbs->add(__('Document report'));

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$docGateway = $container->get(DocumentGateway::class);

$filters = [
    'programme' => $_GET['programme'] ?? '',
    'required'  => $_GET['required']  ?? '',
    'leadStatus'=> $_GET['leadStatus'] ?? '',
    'search'    => $_GET['search']    ?? '',
];

// --- Filter form ---
$filterForm = Form::create('docReport', $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/docs_report.php');
$filterForm->setClass('noIntBorder fullWidth');
$filterForm->addHiddenValue('address', $session->get('address'));

// Programme dropdown from actual leads
$programmes = $pdo->select(
    "SELECT DISTINCT programmeInterest FROM admissionsPipelineLead WHERE programmeInterest != '' AND gibbonSchoolYearID = :yr ORDER BY programmeInterest",
    ['yr' => $gibbonSchoolYearID]
)->fetchAll(\PDO::FETCH_COLUMN);
$programmeOptions = ['' => __('All programmes')] + array_combine($programmes, $programmes);

$row = $filterForm->addRow();
    $row->addLabel('programme', __('Programme'));
    $row->addSelect('programme')->fromArray($programmeOptions)->selected($filters['programme']);

$row = $filterForm->addRow();
    $row->addLabel('required', __('Required'));
    $row->addSelect('required')->fromArray(['' => __('All'), 'Y' => __('Required only'), 'N' => __('Optional only')])->selected($filters['required']);

$leadStatuses = ['New','Contacted','Interested','Visit/Interview','Applied'];
$statusOptions = ['' => __('All statuses')] + array_combine($leadStatuses, $leadStatuses);
$row = $filterForm->addRow();
    $row->addLabel('leadStatus', __('Lead status'));
    $row->addSelect('leadStatus')->fromArray($statusOptions)->selected($filters['leadStatus']);

$row = $filterForm->addRow();
    $row->addSearchSubmit($session, __('Clear filters'), ['programme','required','leadStatus','search']);

echo $filterForm->getOutput();

// --- Data table ---
$criteria = $docGateway->newQueryCriteria(true)
    ->filterBy('programme', $filters['programme'])
    ->filterBy('required',  $filters['required'])
    ->filterBy('leadStatus',$filters['leadStatus'])
    ->sortBy(['l.surname','l.preferredName','tpl.sortOrder','tpl.name'])
    ->fromPOST();

$missing = $docGateway->queryMissingDocuments($criteria, $gibbonSchoolYearID);

$table = DataTable::createPaginated('docsMissing', $criteria);
$table->setTitle(__('Missing / rejected documents'));
$table->addMetaData('blankSlate', __('No missing documents found — all required documents are submitted.'));

// CSV export button
$table->addHeaderAction('export', __('Export to CSV'))
    ->setURL('/modules/Admissions Pipeline/docs_report_export.php')
    ->addParam('programme', $filters['programme'])
    ->addParam('required',  $filters['required'])
    ->addParam('leadStatus',$filters['leadStatus'])
    ->setIcon('download')
    ->displayLabel();

$table->addColumn('name', __('Applicant'))
    ->sortable(['l.surname','l.preferredName'])
    ->format(function ($row) use ($session) {
        $url = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/docs_lead.php&admissionsPipelineLeadID=' . $row['admissionsPipelineLeadID'];
        return '<a href="' . $url . '" class="underline">'
             . Format::name('', $row['preferredName'], $row['surname'], 'Student') . '</a>'
             . '<div style="font-size:11px;color:#6B7280">' . htmlspecialchars($row['email']) . '</div>';
    });

$table->addColumn('programmeInterest', __('Programme'))->sortable();

$table->addColumn('leadStatus', __('Pipeline status'))
    ->format(function ($row) {
        $colours = [
            'New' => '#6B7280', 'Contacted' => '#2563EB', 'Interested' => '#7C3AED',
            'Visit/Interview' => '#D97706', 'Applied' => '#059669',
        ];
        $c = $colours[$row['leadStatus']] ?? '#6B7280';
        return '<span style="display:inline-block;padding:2px 7px;border-radius:4px;font-size:11px;font-weight:500;background:' . $c . '20;color:' . $c . ';border:1px solid ' . $c . '40">'
             . htmlspecialchars($row['leadStatus']) . '</span>';
    });

$table->addColumn('documentName', __('Document'))
    ->sortable(['tpl.name'])
    ->format(function ($row) {
        $req = $row['isRequired'] === 'Y'
            ? ' <span style="font-size:11px;color:#DC2626">Required</span>'
            : ' <span style="font-size:11px;color:#9CA3AF">Optional</span>';
        return htmlspecialchars($row['documentName']) . $req;
    });

$table->addColumn('docStatus', __('Document status'))
    ->format(fn($row) => DocumentHelper::statusBadge($row['docStatus']));

$table->addActionColumn()
    ->addParam('admissionsPipelineLeadID')
    ->format(function ($row, $actions) {
        $actions->addAction('view', __('View documents'))
            ->setURL('/modules/Admissions Pipeline/docs_lead.php')
            ->setIcon('attendance');
    });

echo $table->render($missing);
