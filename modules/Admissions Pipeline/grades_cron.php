<?php
/*
Admissions Pipeline — grades_cron.php
CLI-invokable cron script for automatic Moodle grade sync.
Intended to be called by the system scheduler or Gibbon CLI hooks.

Usage: php grades_cron.php
*/

// Bootstrap Gibbon if running from CLI
if (php_sapi_name() === 'cli') {
    $gibbonRoot = realpath(__DIR__ . '/../../');
    require $gibbonRoot . '/gibbon.php';
}

use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\GradeImportGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\MoodleGradeSync;

$settingGateway = $container->get(SettingGateway::class);
$enabled = $settingGateway->getSettingByScope('Admissions Pipeline', 'gradeSyncEnabled');

if ($enabled !== 'Y') {
    if (php_sapi_name() === 'cli') echo "Grade sync is disabled.\n";
    return;
}

$moodleURL   = $settingGateway->getSettingByScope('Admissions Pipeline', 'moodleBaseURL') ?: '';
$moodleToken = $settingGateway->getSettingByScope('Admissions Pipeline', 'moodleAPIToken') ?: '';

if (empty($moodleURL) || empty($moodleToken)) {
    if (php_sapi_name() === 'cli') echo "Moodle API settings not configured.\n";
    return;
}

$gradeSync = new MoodleGradeSync($moodleURL, $moodleToken);
$gradeGateway = $container->get(GradeImportGateway::class);

try {
    $grades = $gradeSync->fetchGrades();

    $imported = 0;
    foreach ($grades as $gradeData) {
        $existing = $gradeGateway->getByMoodleID($gradeData['moodleGradeID'] ?? '');
        if (empty($existing)) {
            $gradeGateway->insert([
                'moodleGradeID'   => $gradeData['moodleGradeID'] ?? null,
                'moodleUserID'    => $gradeData['moodleUserID'] ?? null,
                'subject'         => $gradeData['subject'] ?? '',
                'grade'           => $gradeData['grade'] ?? '',
                'gradeMax'        => $gradeData['gradeMax'] ?? null,
                'source'          => 'Moodle',
                'status'          => 'Pending',
                'rawData'         => json_encode($gradeData),
                'timestampCreated' => date('Y-m-d H:i:s'),
            ]);
            $imported++;
        }
    }

    if (php_sapi_name() === 'cli') echo "Sync complete: $imported new grade(s) imported.\n";

} catch (\Exception $e) {
    error_log('Admissions Pipeline grade sync error: ' . $e->getMessage());
    if (php_sapi_name() === 'cli') echo "Error: " . $e->getMessage() . "\n";
}
