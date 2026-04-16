<?php
use Gibbon\Module\StudentDashboard\Domain\CourseSelectionGateway;

require_once '../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Student Dashboard/elective_windows.php';

if (!isActionAccessible($guid, $connection2, '/modules/Student Dashboard/elective_windows.php')) {
    header("Location: {$URL}&return=error0"); exit;
}

$windowID = $_POST['studentDashboardCourseSelectionWindowID'] ?? '';
if (empty($windowID)) { header("Location: {$URL}&return=error1"); exit; }

$gateway = $container->get(CourseSelectionGateway::class);
$gateway->deleteWindow($windowID);

header("Location: {$URL}&return=success0");
exit;
