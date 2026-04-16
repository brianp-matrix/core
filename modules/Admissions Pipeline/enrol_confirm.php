<?php
/*
Admissions Pipeline — enrol_confirm.php
Stage 6: Enrolment confirmation form for a single lead.
Shows lead summary and lets the user choose year group, form group, school year, and auto-enrol option.
*/

use Gibbon\Forms\Form;
use Gibbon\Services\Format;
use Gibbon\Forms\DatabaseFormFactory;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\BoardDecisionGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\EnrolmentGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/enrol.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$leadID          = $_GET['admissionsPipelineLeadID'] ?? '';
$leadGateway     = $container->get(LeadGateway::class);
$lead            = $leadGateway->getLeadByID($leadID);

if (empty($lead)) {
    $page->addError(__('Lead not found.'));
    return;
}

$decisionGateway = $container->get(BoardDecisionGateway::class);
$decision        = $decisionGateway->getDecisionByLeadID($leadID);

$studentName = Format::name('', $lead['preferredName'], $lead['surname'], 'Student');

$page->breadcrumbs
    ->add(__('Student Enrolment'), 'enrol.php')
    ->add($studentName);

$page->return->addReturns([
    'success0' => __('Student enrolled successfully in Gibbon.'),
    'error2'   => __('Enrolment failed — please try again.'),
    'error4'   => __('This student has already been enrolled.'),
]);

// Check if already enrolled
$enrolmentGateway = $container->get(EnrolmentGateway::class);
if (!empty($lead['gibbonPersonIDStudent']) || ($decision['decision'] ?? '') === 'Enrolled') {
    $page->addWarning(__('This student has already been enrolled in Gibbon.'));
}

// ---- Lead summary card ----
$decisionColours = [
    'Conditional Offer'   => '#D97706',
    'Unconditional Offer' => '#059669',
    'Enrolled'            => '#065F46',
];
$dec    = $decision['decision'] ?? 'Unknown';
$colour = $decisionColours[$dec] ?? '#6B7280';

echo '<div class="p-4 bg-white rounded-lg border mb-6">';
echo '<div class="flex items-start justify-between">';
echo '<div>';
echo '<h3 class="text-lg font-semibold">' . htmlspecialchars($studentName) . '</h3>';
echo '<div class="text-sm text-gray-500 mt-1">';
if (!empty($lead['email'])) {
    echo '<span class="mr-4">' . htmlspecialchars($lead['email']) . '</span>';
}
if (!empty($lead['programmeInterest'])) {
    echo '<span class="mr-4">' . __('Programme:') . ' <strong>' . htmlspecialchars($lead['programmeInterest']) . '</strong></span>';
}
if (!empty($lead['dateOfBirth'])) {
    echo '<span>' . __('DOB:') . ' <strong>' . Format::date($lead['dateOfBirth']) . '</strong></span>';
}
echo '</div>';
echo '</div>';
echo '<div>';
echo '<span style="display:inline-block;padding:6px 14px;border-radius:6px;font-size:13px;font-weight:600;background:' . $colour . '20;color:' . $colour . ';border:1px solid ' . $colour . '40">'
   . htmlspecialchars($dec) . '</span>';
echo '</div>';
echo '</div>';
echo '</div>';

// ---- Enrolment form ----
$form = Form::create('enrolConfirm', $session->get('absoluteURL') . '/modules/Admissions Pipeline/enrol_confirmProcess.php');
$form->setFactory(DatabaseFormFactory::create($pdo));
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('admissionsPipelineLeadID', $leadID);

$form->addRow()->addHeading(__('Enrolment Details'));

// School year dropdown — current + upcoming
$schoolYears = $pdo->select(
    "SELECT gibbonSchoolYearID, name FROM gibbonSchoolYear
     WHERE status IN ('Current','Upcoming')
     ORDER BY sequenceNumber ASC"
)->fetchAll(\PDO::FETCH_KEY_PAIR);

$row = $form->addRow();
    $row->addLabel('gibbonSchoolYearID', __('School Year'))
        ->description(__('The school year this student will be enrolled in.'));
    $row->addSelect('gibbonSchoolYearID')
        ->fromArray($schoolYears)
        ->required()
        ->selected($session->get('gibbonSchoolYearID'));

// Year group dropdown
$yearGroups = $pdo->select(
    "SELECT gibbonYearGroupID, name FROM gibbonYearGroup ORDER BY sequenceNumber ASC"
)->fetchAll(\PDO::FETCH_KEY_PAIR);

$row = $form->addRow();
    $row->addLabel('gibbonYearGroupID', __('Year Group'));
    $row->addSelect('gibbonYearGroupID')
        ->fromArray($yearGroups)
        ->required()
        ->placeholder(__('-- Select Year Group --'));

// Form group dropdown — for the current school year (may be empty, that's OK)
$formGroups = $pdo->select(
    "SELECT gibbonFormGroupID, name FROM gibbonFormGroup
     WHERE gibbonSchoolYearID = :yearID ORDER BY name ASC",
    ['yearID' => $session->get('gibbonSchoolYearID')]
)->fetchAll(\PDO::FETCH_KEY_PAIR);

$row = $form->addRow();
    $row->addLabel('gibbonFormGroupID', __('Form Group'))
        ->description(__('Optional. Leave blank if no form groups have been created yet.'));
    $row->addSelect('gibbonFormGroupID')
        ->fromArray(['' => __('-- None --')] + $formGroups);

// Auto-enrol checkbox
$row = $form->addRow();
    $row->addLabel('autoEnrol', __('Auto-enrol in Mapped Courses'))
        ->description(__('Automatically enrol this student in all course classes mapped to their programme.'));
    $row->addCheckbox('autoEnrol')->setValue('Y')->checked(true);

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit(__('Enrol Student'));

echo $form->getOutput();
