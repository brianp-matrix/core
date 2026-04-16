<?php
/*
Admissions Pipeline — leads_settingsProcess.php
*/

use Gibbon\Domain\System\SettingGateway;

require __DIR__ . '/../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/leads_settings.php';

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/leads_settings.php')) {
    header("Location: $URL&return=error0"); exit;
}

$settings = [
    'pipelineProgrammes'        => trim($_POST['pipelineProgrammes'] ?? ''),
    'notifyOwnerOnEnquiry'      => $_POST['notifyOwnerOnEnquiry'] ?? 'Y',
    'applicantTokenAccess'      => $_POST['applicantTokenAccess'] ?? 'Y',
    'enquiryFormIntro'          => trim($_POST['enquiryFormIntro'] ?? ''),
    'eligibilityReviewMode'     => $_POST['eligibilityReviewMode'] ?? 'self',
    'eligibilitySpotCheckRate'  => max(0, min(100, intval($_POST['eligibilitySpotCheckRate'] ?? 10))),
    'eligibilityAutoConvert'    => $_POST['eligibilityAutoConvert'] ?? 'N',
];

$settingGateway = $container->get(SettingGateway::class);
$allSaved = true;
foreach ($settings as $name => $value) {
    $saved = $settingGateway->updateSettingByScope('Admissions Pipeline', $name, $value);
    if (!$saved) {
        $allSaved = false;
    }
}

header("Location: $URL&return=" . ($allSaved ? 'success0' : 'error2'));
exit;
