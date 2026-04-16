<?php
use Gibbon\Module\StudentDashboard\Domain\CourseSelectionGateway;

require_once '../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Student Dashboard/elective_approve.php';

if (!isActionAccessible($guid, $connection2, '/modules/Student Dashboard/elective_approve.php')) {
    header("Location: {$URL}&return=error0"); exit;
}

$selectionID = $_GET['studentDashboardCourseSelectionID'] ?? '';
$action      = $_GET['action'] ?? '';

if (empty($selectionID) || !in_array($action, ['approve', 'reject'])) {
    header("Location: {$URL}&return=error1"); exit;
}

$gateway = $container->get(CourseSelectionGateway::class);

// Get the selection record
$selection = $pdo->selectOne(
    "SELECT * FROM studentDashboardCourseSelection WHERE studentDashboardCourseSelectionID = :id",
    ['id' => $selectionID]
);

if (empty($selection) || $selection['status'] !== 'Pending') {
    header("Location: {$URL}&return=error1"); exit;
}

if ($action === 'approve') {
    // Update status
    $pdo->update(
        "UPDATE studentDashboardCourseSelection
         SET status = 'Approved', gibbonPersonIDApproved = :approver, timestampDecision = NOW()
         WHERE studentDashboardCourseSelectionID = :id",
        ['approver' => $session->get('gibbonPersonID'), 'id' => $selectionID]
    );

    // Enrol student in the course class
    $gateway->enrolStudentInClass($selection['gibbonPersonID'], $selection['gibbonCourseClassID']);

    header("Location: {$URL}&return=success1");
} else {
    // Reject
    $pdo->update(
        "UPDATE studentDashboardCourseSelection
         SET status = 'Rejected', gibbonPersonIDApproved = :approver, timestampDecision = NOW()
         WHERE studentDashboardCourseSelectionID = :id",
        ['approver' => $session->get('gibbonPersonID'), 'id' => $selectionID]
    );

    header("Location: {$URL}&return=success0");
}
exit;
