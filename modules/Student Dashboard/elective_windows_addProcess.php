<?php
use Gibbon\Module\StudentDashboard\Domain\CourseSelectionGateway;

require_once '../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Student Dashboard/elective_windows.php';

if (!isActionAccessible($guid, $connection2, '/modules/Student Dashboard/elective_windows.php')) {
    header("Location: {$URL}&return=error0"); exit;
}

$gateway = $container->get(CourseSelectionGateway::class);

$data = [
    'gibbonSchoolYearID'     => $_POST['gibbonSchoolYearID'] ?? '',
    'gibbonSchoolYearTermID' => $_POST['gibbonSchoolYearTermID'] ?? '',
    'programme'              => $_POST['programme'] ?? '',
    'maxElectives'           => (int) ($_POST['maxElectives'] ?? 1),
    'ectsTarget'             => isset($_POST['ectsTarget']) && $_POST['ectsTarget'] !== '' ? (float) $_POST['ectsTarget'] : null,
    'dateOpen'               => !empty($_POST['dateOpen']) ? date('Y-m-d', strtotime($_POST['dateOpen'])) : '',
    'dateClose'              => !empty($_POST['dateClose']) ? date('Y-m-d', strtotime($_POST['dateClose'])) : '',
    'requiresApproval'       => $_POST['requiresApproval'] ?? 'Y',
    'active'                 => $_POST['active'] ?? 'Y',
    'gibbonPersonIDCreated'  => $session->get('gibbonPersonID'),
];

if (empty($data['programme']) || empty($data['gibbonSchoolYearTermID'])) {
    header("Location: {$URL}&return=error1"); exit;
}

$id = $gateway->insertWindow($data);
header("Location: {$URL}&return=" . ($id ? 'success0' : 'error2'));
exit;
