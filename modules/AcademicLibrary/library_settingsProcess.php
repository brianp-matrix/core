<?php
require_once '../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/AcademicLibrary/library_settings.php';
if (!isActionAccessible($guid, $connection2, '/modules/AcademicLibrary/library_settings.php')) {
    header("Location: {$URL}&return=error0"); exit;
}

$settings = [
    'subjectAreas'   => trim($_POST['subjectAreas'] ?? ''),
    'unpaywallEmail' => trim($_POST['unpaywallEmail'] ?? ''),
    'maxUploadMB'    => (int) ($_POST['maxUploadMB'] ?? 20),
];

foreach ($settings as $name => $value) {
    $pdo->update("UPDATE gibbonSetting SET value = :value WHERE scope = 'AcademicLibrary' AND name = :name", ['value' => $value, 'name' => $name]);
}

header("Location: {$URL}&return=success0");
exit;
