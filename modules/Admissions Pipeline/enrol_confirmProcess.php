<?php
/*
Admissions Pipeline — enrol_confirmProcess.php
Stage 6: Processes student enrolment.
Creates gibbonPerson, gibbonStudentEnrolment, optionally gibbonCourseClassPerson records.
Updates the board decision to 'Enrolled' and logs the activity.
*/

use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\BoardDecisionGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\EnrolmentGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ActivityGateway;

require __DIR__ . '/../../gibbon.php';

$leadID = intval($_POST['admissionsPipelineLeadID'] ?? 0);
$URL    = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/enrol.php';
$backURL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/enrol_confirm.php&admissionsPipelineLeadID=' . $leadID;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/enrol.php')) {
    header("Location: {$URL}&return=error0");
    exit;
}

if ($leadID < 1) {
    header("Location: {$URL}&return=error1");
    exit;
}

$leadGateway     = $container->get(LeadGateway::class);
$lead            = $leadGateway->getLeadByID($leadID);

if (empty($lead)) {
    header("Location: {$URL}&return=error3");
    exit;
}

// Guard: already enrolled?
if (!empty($lead['gibbonPersonIDStudent'])) {
    header("Location: {$backURL}&return=error4");
    exit;
}

$decisionGateway = $container->get(BoardDecisionGateway::class);
$decision        = $decisionGateway->getDecisionByLeadID($leadID);
if (!empty($decision) && $decision['decision'] === 'Enrolled') {
    header("Location: {$backURL}&return=error4");
    exit;
}

$gibbonSchoolYearID = trim($_POST['gibbonSchoolYearID'] ?? '');
$gibbonYearGroupID  = trim($_POST['gibbonYearGroupID']  ?? '');
$gibbonFormGroupID  = trim($_POST['gibbonFormGroupID']  ?? '');
$autoEnrol          = ($_POST['autoEnrol'] ?? '') === 'Y';

if (empty($gibbonSchoolYearID) || empty($gibbonYearGroupID)) {
    header("Location: {$backURL}&return=error1");
    exit;
}

$enrolmentGateway = $container->get(EnrolmentGateway::class);
$activityGateway  = $container->get(ActivityGateway::class);
$gibbonPersonIDStaff = $session->get('gibbonPersonID');

// 1. Create the gibbonPerson record
$gibbonPersonID = $enrolmentGateway->createStudentPerson([
    'surname'       => $lead['surname'],
    'firstName'     => $lead['firstName'],
    'preferredName' => $lead['preferredName'],
    'email'         => $lead['email'],
    'dateOfBirth'   => $lead['dateOfBirth'],
]);

if (empty($gibbonPersonID)) {
    header("Location: {$backURL}&return=error2");
    exit;
}

// 2. Create the student enrolment record
$enrolResult = $enrolmentGateway->createStudentEnrolment(
    $gibbonPersonID,
    $gibbonSchoolYearID,
    $gibbonYearGroupID,
    !empty($gibbonFormGroupID) ? $gibbonFormGroupID : null
);

if ($enrolResult === false) {
    // Roll back the person creation to avoid orphaned records
    $pdo->delete("DELETE FROM gibbonPerson WHERE gibbonPersonID = :id", ['id' => $gibbonPersonID]);
    header("Location: {$backURL}&return=error2");
    exit;
}

// 3. Auto-enrol in mapped courses (if requested and mappings exist)
$courseClassesEnrolled = 0;
if ($autoEnrol && !empty($lead['programmeInterest'])) {
    $mappings = $enrolmentGateway->getProgrammeCourseMappings($lead['programmeInterest']);
    $autoClassIDs = array_column(
        array_filter($mappings, fn($m) => $m['autoEnrol'] === 'Y'),
        'gibbonCourseClassID'
    );

    if (!empty($autoClassIDs)) {
        $courseClassesEnrolled = $enrolmentGateway->enrolInCourseClasses($gibbonPersonID, $autoClassIDs);
    }
}

// 4. Update board decision to 'Enrolled'
$prevDecision = $decision['decision'] ?? null;
$decisionGateway->insertOrUpdateDecision($leadID, [
    'decision'               => 'Enrolled',
    'previousDecision'       => $prevDecision,
    'gibbonPersonIDDecision' => $gibbonPersonIDStaff,
    'timestampDecision'      => date('Y-m-d H:i:s'),
]);

// 5. Store the new gibbonPersonID on the lead record
$pdo->update(
    "UPDATE admissionsPipelineLead SET gibbonPersonIDStudent = :personID WHERE admissionsPipelineLeadID = :leadID",
    ['personID' => $gibbonPersonID, 'leadID' => $leadID]
);

// 6. Log the activity
$detail = sprintf(
    __('Student enrolled in Gibbon (Person ID: %s). Year Group ID: %s. Enrolment year: %s.'),
    ltrim($gibbonPersonID, '0'),
    ltrim($gibbonYearGroupID, '0'),
    ltrim($gibbonSchoolYearID, '0')
);
if ($courseClassesEnrolled > 0) {
    $detail .= ' ' . sprintf(__('Auto-enrolled in %d course class(es).'), $courseClassesEnrolled);
}

$activityGateway->logActivity(
    $leadID,
    $gibbonPersonIDStaff,
    'Status Change',
    $detail,
    $prevDecision,
    'Enrolled'
);

header("Location: {$URL}&return=success0");
exit;
