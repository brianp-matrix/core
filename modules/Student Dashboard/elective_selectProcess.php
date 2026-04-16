<?php
use Gibbon\Module\StudentDashboard\Domain\CourseSelectionGateway;

require_once '../../gibbon.php';

$windowID = $_POST['studentDashboardCourseSelectionWindowID'] ?? '';
$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Student Dashboard/elective_select.php';

if (!isActionAccessible($guid, $connection2, '/modules/Student Dashboard/elective_select.php')) {
    header("Location: {$URL}&return=error0"); exit;
}

if (empty($windowID)) {
    header("Location: {$URL}&return=error1"); exit;
}

$gibbonPersonID = $session->get('gibbonPersonID');
$gateway        = $container->get(CourseSelectionGateway::class);

// Verify window is open
$window = $gateway->getWindowByID($windowID);
if (empty($window) || $window['active'] !== 'Y') {
    header("Location: {$URL}&return=error4"); exit;
}

$today = date('Y-m-d');
if ($today < $window['dateOpen'] || $today > $window['dateClose']) {
    header("Location: {$URL}&return=error4"); exit;
}

// Check selections
$electives    = $_POST['electives'] ?? [];
$currentCount = $gateway->countStudentSelections($windowID, $gibbonPersonID);
$maxElectives = (int) $window['maxElectives'];

if (($currentCount + count($electives)) > $maxElectives) {
    header("Location: {$URL}&return=error3"); exit;
}

// ECTS validation — if ectsTarget is set, check the new total won't exceed it
$ectsTarget = !empty($window['ectsTarget']) ? (float) $window['ectsTarget'] : null;

// Verify each selected course is a valid elective and not full
$programme = $gateway->getStudentProgramme($gibbonPersonID);
$programmeStr = is_array($programme) ? ($programme['programmeInterest'] ?? '') : (string) $programme;
$availableElectives = $gateway->getElectiveCourses($programmeStr, $window['gibbonSchoolYearTermID']);
$availableIDs = array_column($availableElectives, 'gibbonCourseClassID');

$newECTS = 0;
foreach ($electives as $classID) {
    if (!in_array($classID, $availableIDs)) {
        header("Location: {$URL}&return=error1"); exit;
    }
    // Sum ECTS for new selections
    foreach ($availableElectives as $ae) {
        if ($ae['gibbonCourseClassID'] == $classID && $ae['ects'] !== null) {
            $newECTS += (float) $ae['ects'];
        }
    }
}

// Validate ECTS total if target is set
if ($ectsTarget !== null) {
    $currentECTS = $gateway->sumStudentECTS($windowID, $gibbonPersonID);
    if (($currentECTS + $newECTS) > $ectsTarget) {
        header("Location: {$URL}&return=error6"); exit;
    }
}

// Insert selections
$autoApprove = ($window['requiresApproval'] === 'N');

foreach ($electives as $classID) {
    $newStatus = $autoApprove ? 'Approved' : 'Pending';

    // Check for an existing rejected/withdrawn record (unique key: window+person+class)
    $existing = $pdo->selectOne(
        "SELECT studentDashboardCourseSelectionID, status
         FROM studentDashboardCourseSelection
         WHERE studentDashboardCourseSelectionWindowID = :windowID
           AND gibbonPersonID = :personID
           AND gibbonCourseClassID = :classID",
        ['windowID' => $windowID, 'personID' => $gibbonPersonID, 'classID' => $classID]
    );

    if (!empty($existing) && in_array($existing['status'], ['Rejected', 'Withdrawn'])) {
        // Re-activate the existing record
        $pdo->update(
            "UPDATE studentDashboardCourseSelection
             SET status = :status, rejectionReason = NULL, gibbonPersonIDApproved = NULL,
                 timestampSelected = NOW(), timestampDecision = :decision
             WHERE studentDashboardCourseSelectionID = :id",
            [
                'status'   => $newStatus,
                'decision' => $autoApprove ? date('Y-m-d H:i:s') : null,
                'id'       => $existing['studentDashboardCourseSelectionID'],
            ]
        );
        $selectionID = $existing['studentDashboardCourseSelectionID'];
    } else {
        $selectionID = $gateway->insert([
            'studentDashboardCourseSelectionWindowID' => $windowID,
            'gibbonPersonID'      => $gibbonPersonID,
            'gibbonCourseClassID' => $classID,
            'status'              => $newStatus,
            'timestampDecision'   => $autoApprove ? date('Y-m-d H:i:s') : null,
        ]);
    }

    // If auto-approved, enrol immediately
    if ($autoApprove && $selectionID) {
        $gateway->enrolStudentInClass($gibbonPersonID, $classID);
    }
}

header("Location: {$URL}&return=success0");
exit;
