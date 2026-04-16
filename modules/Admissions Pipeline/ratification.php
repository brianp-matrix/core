<?php
/*
Admissions Pipeline — ratification.php
Staff view: paginated list of academic record ratification records.
*/

use Gibbon\Forms\Form;
use Gibbon\Services\Format;
use Gibbon\Tables\DataTable;
use Gibbon\Module\AdmissionsPipeline\Domain\RatificationGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/ratification.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs->add(__('Academic Record Ratification'));

$page->return->addReturns([
    'success0' => __('Ratification record updated successfully.'),
]);

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$ratGateway = $container->get(RatificationGateway::class);

$statusFilter = $_GET['status'] ?? '';

// Filter form
$filterForm = Form::create('filterRat', $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/ratification.php');
$filterForm->setClass('noIntBorder fullWidth');
$filterForm->addHiddenValue('address', $session->get('address'));

$row = $filterForm->addRow();
    $row->addLabel('status', __('Status'));
    $row->addSelect('status')->fromArray([
        ''          => __('All'),
        'Pending'   => __('Pending'),
        'Ratified'  => __('Ratified'),
        'Rejected'  => __('Rejected'),
        'Deferred'  => __('Deferred'),
    ])->selected($statusFilter);

$row = $filterForm->addRow();
    $row->addSearchSubmit($session, __('Clear Filters'), ['status']);

echo $filterForm->getOutput();

// Data table
$criteria = $ratGateway->newQueryCriteria(true)
    ->filterBy('status', $statusFilter)
    ->sortBy('r.timestampCreated', 'DESC')
    ->fromPOST();

$records = $ratGateway->queryRatifications($criteria, $gibbonSchoolYearID);

$table = DataTable::createPaginated('ratificationList', $criteria);
$table->setTitle(__('Ratification Records'));
$table->addMetaData('blankSlate', __('No ratification records found. Records are created when leads progress through the admissions pipeline.'));

$table->addColumn('studentName', __('Student'))
    ->sortable(['l.surname', 'l.preferredName'])
    ->format(function ($row) use ($session) {
        if (empty($row['studentName'])) return '—';
        $url = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/ratification_record.php&admissionsPipelineLeadID=' . $row['admissionsPipelineLeadID'];
        return '<a href="' . $url . '" class="underline">' . htmlspecialchars($row['studentName']) . '</a>';
    });

$table->addColumn('programme', __('Programme'));

$table->addColumn('status', __('Status'))
    ->format(function ($row) {
        $colours = ['Pending' => '#D97706', 'Ratified' => '#059669', 'Rejected' => '#DC2626', 'Deferred' => '#7C3AED'];
        $c = $colours[$row['status']] ?? '#6B7280';
        return '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:12px;font-weight:500;background:' . $c . '20;color:' . $c . ';border:1px solid ' . $c . '40">'
             . htmlspecialchars($row['status']) . '</span>';
    });

$table->addColumn('decisionByName', __('Decided by'));

$table->addColumn('timestampCreated', __('Created'))
    ->format(fn($row) => Format::dateReadable($row['timestampCreated']));

$table->addActionColumn()
    ->addParam('admissionsPipelineRatificationID')
    ->format(function ($row, $actions) {
        $actions->addAction('view', __('View'))
            ->setURL('/modules/Admissions Pipeline/ratification_view.php');
    });

echo $table->render($records);
