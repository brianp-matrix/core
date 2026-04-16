<?php
/*
Gibbon: the flexible, open school platform
Admissions Pipeline — leads_manage.php
Staff view: paginated, filterable lead list.
*/

use Gibbon\Forms\Form;
use Gibbon\Services\Format;
use Gibbon\Tables\DataTable;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\ProgrammeHelper;

// Auto-install: ensure tables, actions, and permissions exist on first load
$module = $container->get('module');
if (!empty($module) && !empty($module->gibbonModuleID)) {
    \Gibbon\Module\AdmissionsPipeline\ModuleInstaller::ensureInstalled($pdo, $module->gibbonModuleID);
}

// Module + permission check
if (!isModuleAccessible($guid, $connection2)) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$gibbonSchoolYearID = $_REQUEST['gibbonSchoolYearID'] ?? $session->get('gibbonSchoolYearID');
$gibbonPersonID     = $session->get('gibbonPersonID');

$page->breadcrumbs->add(__('Manage Leads'));
$page->navigator->addSchoolYearNavigation($gibbonSchoolYearID);

// Admin/support can see all leads; others see only their own
$canViewAll   = isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/leads_manage.php', 'Manage Leads_allOwners');
$ownerFilter  = $canViewAll ? null : $gibbonPersonID;

$leadGateway  = $container->get(LeadGateway::class);

// --- Filter form ---
$filters = [
    'status'    => $_GET['status']    ?? '',
    'source'    => $_GET['source']    ?? '',
    'programme' => $_GET['programme'] ?? '',
    'intake'    => $_GET['intake']    ?? '',
    'search'    => $_GET['search']    ?? '',
];

$filterForm = Form::create('filterLeads', $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/leads_manage.php&gibbonSchoolYearID=' . $gibbonSchoolYearID);
$filterForm->setClass('noIntBorder fullWidth');
$filterForm->addHiddenValue('address', $session->get('address'));

$row = $filterForm->addRow();
    $row->addLabel('search', __('Search'));
    $row->addTextField('search')->setValue($filters['search'])->maxLength(30);

$statusOptions = ['' => __('All Statuses')] + array_combine(
    ['New','Contacted','Interested','Eligibility Pending','Eligible','Visit/Interview','Applied','Withdrawn'],
    ['New','Contacted','Interested','Eligibility Pending','Eligible','Visit/Interview','Applied','Withdrawn']
);
$row = $filterForm->addRow();
    $row->addLabel('status', __('Status'));
    $row->addSelect('status')->fromArray($statusOptions)->selected($filters['status']);

$sourceOptions = ['' => __('All Sources'), 'Web Enquiry' => __('Web Enquiry'), 'Interest Form' => __('Interest Form'), 'Manual Entry' => __('Manual Entry'), 'Email/Phone' => __('Email/Phone'), 'Other' => __('Other')];
$row = $filterForm->addRow();
    $row->addLabel('source', __('Source'));
    $row->addSelect('source')->fromArray($sourceOptions)->selected($filters['source']);

$settingGateway = $container->get(SettingGateway::class);
$programmeOptions = ['' => __('All Programmes')] + ProgrammeHelper::getOptions($pdo, $settingGateway->getSettingByScope('Admissions Pipeline', 'pipelineProgrammes') ?: '', $gibbonSchoolYearID);
$row = $filterForm->addRow();
    $row->addLabel('programme', __('Programme'));
    $row->addSelect('programme')->fromArray($programmeOptions)->selected($filters['programme']);

$row = $filterForm->addRow();
    $row->addSearchSubmit($session, __('Clear Filters'), ['status','source','programme','intake','search']);

echo $filterForm->getOutput();

// --- Data table ---
$criteria = $leadGateway->newQueryCriteria(true)
    ->searchBy($leadGateway->getSearchableColumns(), $filters['search'])
    ->filterBy('status',    $filters['status'])
    ->filterBy('source',    $filters['source'])
    ->filterBy('programme', $filters['programme'])
    ->filterBy('intake',    $filters['intake'])
    ->sortBy('timestampCreated', 'DESC')
    ->fromPOST();

$leads = $leadGateway->queryLeads($criteria, $gibbonSchoolYearID, $ownerFilter);

$table = DataTable::createPaginated('leadsList', $criteria);
$table->setTitle(__('Leads'));

// Add lead button
if (isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/leads_manage_add.php')) {
    $table->addHeaderAction('add', __('Add Lead'))
        ->setURL('/modules/Admissions Pipeline/leads_manage_add.php')
        ->addParam('gibbonSchoolYearID', $gibbonSchoolYearID)
        ->displayLabel();
}

// Pending enquiries button (admin only)
if ($canViewAll) {
    $table->addHeaderAction('enquiries', __('Triage Enquiries'))
        ->setURL('/modules/Admissions Pipeline/leads_enquiries.php')
        ->setIcon('attendance')
        ->displayLabel();
}

$statusColours = [
    'New'                 => '#6B7280',
    'Contacted'           => '#2563EB',
    'Interested'          => '#7C3AED',
    'Eligibility Pending' => '#F59E0B',
    'Eligible'            => '#10B981',
    'Visit/Interview'     => '#D97706',
    'Applied'             => '#059669',
    'Withdrawn'           => '#DC2626',
];

$table->addColumn('name', __('Name'))
    ->sortable(['l.surname','l.preferredName'])
    ->format(function ($row) use ($session) {
        $url  = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/leads_manage_view.php&admissionsPipelineLeadID=' . $row['admissionsPipelineLeadID'];
        return '<a href="' . $url . '" class="underline">' . Format::name('', $row['preferredName'], $row['surname'], 'Student') . '</a>'
             . '<div class="text-xs text-gray-500">' . $row['email'] . '</div>';
    });

$table->addColumn('status', __('Status'))
    ->sortable(['l.status'])
    ->format(function ($row) use ($statusColours) {
        $colour = $statusColours[$row['status']] ?? '#6B7280';
        return '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:12px;font-weight:500;background:' . $colour . '20;color:' . $colour . ';border:1px solid ' . $colour . '40">'
             . htmlspecialchars($row['status']) . '</span>';
    });

$table->addColumn('source', __('Source'))->sortable(['l.source']);

$table->addColumn('programmeInterest', __('Programme'))->sortable(['l.programmeInterest']);

$table->addColumn('intakeYear', __('Intake'))->sortable(['l.intakeYear']);

if ($canViewAll) {
    $table->addColumn('ownerName', __('Owner'));
}

$table->addColumn('timestampCreated', __('Enquiry date'))
    ->format(function ($row) {
        return Format::dateReadable($row['timestampCreated']);
    });

$table->addActionColumn()
    ->addParam('admissionsPipelineLeadID')
    ->format(function ($row, $actions) {
        $actions->addAction('view', __('View'))
            ->setURL('/modules/Admissions Pipeline/leads_manage_view.php');
        $actions->addAction('edit', __('Edit'))
            ->setURL('/modules/Admissions Pipeline/leads_manage_edit.php');
        if (empty($row['gibbonAdmissionsApplicationID'])) {
            $actions->addAction('convert', __('Convert to Application'))
                ->setURL('/modules/Admissions Pipeline/leads_convert.php')
                ->setIcon('run');
        }
        $actions->addAction('delete', __('Delete'))
            ->setURL('/modules/Admissions Pipeline/leads_manage_delete.php');
    });

echo $table->render($leads);
