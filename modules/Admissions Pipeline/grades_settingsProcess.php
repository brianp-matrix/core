<?php
/*
Admissions Pipeline — grades_settingsProcess.php
Saves Moodle grade sync settings.
*/

use Gibbon\Domain\System\SettingGateway;

require __DIR__ . '/../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/grades_settings.php';

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/grades_settings.php')) {
    header("Location: $URL&return=error0");
    exit;
}

$settingGateway = $container->get(SettingGateway::class);

$settings = [
    'moodleBaseURL'   => trim($_POST['moodleBaseURL'] ?? ''),
    'moodleAPIToken'  => trim($_POST['moodleAPIToken'] ?? ''),
    'gradeSyncEnabled' => $_POST['gradeSyncEnabled'] ?? 'N',
];

$allSaved = true;
foreach ($settings as $name => $value) {
    $saved = $settingGateway->updateSettingByScope('Admissions Pipeline', $name, $value);
    if (!$saved) {
        $allSaved = false;
    }
}

header("Location: $URL&return=" . ($allSaved ? 'success0' : 'error2'));
exit;
