<?php
/*
Student Dashboard module — timeline_addProcess.php
Handles adding a new activity/note to the student dashboard timeline.
*/

use Gibbon\Module\StudentDashboard\Domain\DashboardActivityGateway;

require_once '../../gibbon.php';

$gibbonPersonID = $_POST['gibbonPersonID'] ?? '';
$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Student Dashboard/dashboard_view.php&gibbonPersonID=' . $gibbonPersonID;

if (!isActionAccessible($guid, $connection2, '/modules/Student Dashboard/dashboard_view.php')) {
    header("Location: {$URL}&return=error0");
    exit;
}

if (empty($gibbonPersonID)) {
    header("Location: {$URL}&return=error1");
    exit;
}

$type      = $_POST['type'] ?? 'Note';
$title     = trim($_POST['title'] ?? '');
$detail    = trim($_POST['detail'] ?? '');
$isPrivate = ($_POST['isPrivate'] ?? 'N') === 'Y' ? 'Y' : 'N';

if (empty($title)) {
    header("Location: {$URL}&return=error1");
    exit;
}

$activityGateway = $container->get(DashboardActivityGateway::class);

$inserted = $activityGateway->insert([
    'gibbonPersonID'        => $gibbonPersonID,
    'gibbonPersonIDCreator' => $session->get('gibbonPersonID'),
    'type'                  => $type,
    'title'                 => $title,
    'detail'                => $detail,
    'isPrivate'             => $isPrivate,
]);

if ($inserted) {
    header("Location: {$URL}&return=success0");
} else {
    header("Location: {$URL}&return=error5");
}
exit;
