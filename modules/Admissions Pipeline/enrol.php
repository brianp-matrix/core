<?php
/*
Admissions Pipeline — enrol.php
Stage 6: List of leads ready for enrolment (board decision = Unconditional Offer / Conditional Offer / Enrolled).
*/

use Gibbon\Forms\Form;
use Gibbon\Services\Format;
use Gibbon\Tables\DataTable;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\EnrolmentGateway;
use Gibbon\Module\AdmissionsPipeline\ProgrammeHelper;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/enrol.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs->add(__('Student Enrolment'));

$page->return->addReturns([
    'success0' => __('Student enrolled successfully in Gibbon.'),
    'error2'   => __('Enrolment failed — please try again.'),
    'error3'   => __('Lead not found.'),
    'error4'   => __('This student has already been enrolled.'),
]);

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$enrolmentGateway   = $container->get(EnrolmentGateway::class);
$settingGateway     = $container->get(SettingGateway::class);

// --- Filter form ---
$filterProgramme = $_GET['programme'] ?? '';
$filterEnrolled  = $_GET['enrolled']  ?? '';

$filterForm = Form::create('filterEnrol', $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/enrol.php');
$filterForm->setClass('noIntBorder fullWidth');
$filterForm->addHiddenValue('address', $session->get('address'));

$programmeOptions = ['' => __('All Programmes')] + ProgrammeHelper::getOptions(
    $pdo,
    $settingGateway->getSettingByScope('Admissions Pipeline', 'pipelineProgrammes') ?: '',
    $gibbonSchoolYearID
);

$row = $filterForm->addRow();
    $row->addLabel('programme', __('Programme'));
    $row->addSelect('programme')->fromArray($programmeOptions)->selected($filterProgramme);

$row = $filterForm->addRow();
    $row->addLabel('enrolled', __('Enrolment Status'));
    $row->addSelect('enrolled')->fromArray([
        ''  => __('All'),
        'N' => __('Not Yet Enrolled'),
        'Y' => __('Enrolled'),
    ])->selected($filterEnrolled);

$row = $filterForm->addRow();
    $row->addSearchSubmit($session, __('Clear Filters'), ['programme', 'enrolled']);

echo $filterForm->getOutput();

// --- Data table ---
$criteria = $enrolmentGateway->newQueryCriteria(true)
    ->filterBy('programme', $filterProgramme)
    ->filterBy('enrolled',  $filterEnrolled)
    ->sortBy('l.surname', 'ASC')
    ->fromPOST();

$records = $enrolmentGateway->queryEnrolmentCandidates($criteria, $gibbonSchoolYearID);

$table = DataTable::createPaginated('enrolList', $criteria);
$table->setTitle(__('Enrolment Candidates'));
$table->addMetaData('blankSlate', __('No leads with an offer decision found for this school year.'));

// Header action: manage programme→course mappings
if (isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/enrol_courses.php')) {
    $table->addHeaderAction('courses', __('Course Mappings'))
        ->setURL('/modules/Admissions Pipeline/enrol_courses.php')
        ->setIcon('config')
        ->displayLabel();
}

$decisionColours = [
    'Conditional Offer'   => '#D97706',
    'Unconditional Offer' => '#059669',
    'Enrolled'            => '#065F46',
];

$table->addColumn('name', __('Name'))
    ->sortable(['l.surname', 'l.preferredName'])
    ->format(function ($row) use ($session) {
        $url = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/leads_manage_view.php&admissionsPipelineLeadID=' . $row['admissionsPipelineLeadID'];
        return '<a href="' . $url . '" class="underline">'
             . Format::name('', $row['preferredName'], $row['surname'], 'Student')
             . '</a>';
    });

$table->addColumn('programmeInterest', __('Programme'))
    ->sortable(['l.programmeInterest']);

$table->addColumn('weightedScore', __('Board Score'))
    ->format(function ($row) {
        if ($row['weightedScore'] === null) return '<span class="text-gray-400">—</span>';
        $score  = (float) $row['weightedScore'];
        $colour = $score >= 70 ? '#059669' : ($score >= 40 ? '#D97706' : '#DC2626');
        return '<span style="font-weight:600;color:' . $colour . '">' . number_format($score, 1) . '%</span>';
    });

$table->addColumn('decision', __('Decision'))
    ->sortable(['bd.decision'])
    ->format(function ($row) use ($decisionColours) {
        $dec = $row['decision'] ?? '';
        $c   = $decisionColours[$dec] ?? '#6B7280';
        return '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:12px;font-weight:500;background:' . $c . '20;color:' . $c . ';border:1px solid ' . $c . '40">'
             . htmlspecialchars($dec) . '</span>';
    });

$table->addColumn('enrolled', __('Enrolled'))
    ->format(function ($row) {
        $isEnrolled = ($row['decision'] === 'Enrolled') || !empty($row['gibbonPersonIDStudent']);
        if ($isEnrolled) {
            return '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:12px;font-weight:500;background:#06564620;color:#065F46;border:1px solid #06564640">'
                 . __('Enrolled') . '</span>';
        }
        return '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:12px;font-weight:500;background:#6B728020;color:#6B7280;border:1px solid #6B728040">'
             . __('Pending') . '</span>';
    });

$table->addActionColumn()
    ->addParam('admissionsPipelineLeadID')
    ->format(function ($row, $actions) {
        $isEnrolled = ($row['decision'] === 'Enrolled') || !empty($row['gibbonPersonIDStudent']);

        if (!$isEnrolled) {
            $actions->addAction('enrol', __('Enrol Student'))
                ->setURL('/modules/Admissions Pipeline/enrol_confirm.php')
                ->setIcon('attendance')
                ->addParam('admissionsPipelineLeadID', $row['admissionsPipelineLeadID']);
        }
    });

echo $table->render($records);
