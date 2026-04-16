<?php
/*
Student Dashboard module — timeline_ajax.php
AJAX endpoint returning paginated unified timeline as JSON.
*/

use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\StudentDashboard\Domain\TimelineAggregator;

require_once '../../gibbon.php';

header('Content-Type: application/json');

if (!isActionAccessible($guid, $connection2, '/modules/Student Dashboard/dashboard_view.php')) {
    echo json_encode(['error' => 'Access denied']);
    exit;
}

$gibbonPersonID     = $_GET['gibbonPersonID'] ?? '';
$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$page               = max(1, (int) ($_GET['page'] ?? 1));

if (empty($gibbonPersonID)) {
    echo json_encode(['error' => 'No student specified']);
    exit;
}

$settingGateway = $container->get(SettingGateway::class);
$pageSize       = (int) ($settingGateway->getSettingByScope('Student Dashboard', 'timelinePageSize') ?: 20);
$sourcesStr     = $settingGateway->getSettingByScope('Student Dashboard', 'timelineSources') ?: 'Notes,Behaviour,Attendance,Grades,Pipeline,Communications';
$enabledSources = array_map('trim', explode(',', $sourcesStr));
$enabledSources[] = 'Activities'; // Always include custom activities

$aggregator = new TimelineAggregator($pdo);
$result     = $aggregator->getTimeline($gibbonPersonID, $gibbonSchoolYearID, $enabledSources, $page, $pageSize);

echo json_encode($result);
exit;
