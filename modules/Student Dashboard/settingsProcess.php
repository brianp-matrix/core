<?php
/*
Student Dashboard module — settingsProcess.php
Saves dashboard settings.
*/

require_once '../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Student Dashboard/settings.php';

if (!isActionAccessible($guid, $connection2, '/modules/Student Dashboard/settings.php')) {
    header("Location: {$URL}&return=error0");
    exit;
}

$settings = [
    'timelineSources'          => trim($_POST['timelineSources'] ?? ''),
    'timelinePageSize'         => (int) ($_POST['timelinePageSize'] ?? 20),
    'kpiCacheTTL'              => (int) ($_POST['kpiCacheTTL'] ?? 3600),
    'attendanceAlertThreshold' => (int) ($_POST['attendanceAlertThreshold'] ?? 80),
    'gradeAlertThreshold'      => (int) ($_POST['gradeAlertThreshold'] ?? 50),
    'behaviourAlertThreshold'  => (int) ($_POST['behaviourAlertThreshold'] ?? 3),
];

$partialFail = false;

foreach ($settings as $name => $value) {
    $result = $pdo->update(
        "UPDATE gibbonSetting SET value = :value WHERE scope = 'Student Dashboard' AND name = :name",
        ['value' => $value, 'name' => $name]
    );
    if (!$pdo->getQuerySuccess()) {
        $partialFail = true;
    }
}

header("Location: {$URL}&return=" . ($partialFail ? 'warning1' : 'success0'));
exit;
