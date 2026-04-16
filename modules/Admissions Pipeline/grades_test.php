<?php
/*
Admissions Pipeline — grades_test.php
Tests the Moodle API connection using saved settings.
*/

use Gibbon\Domain\System\SettingGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/grades_settings.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs
    ->add(__('Grade Sync Settings'), 'grades_settings.php')
    ->add(__('Test Connection'));

$settingGateway = $container->get(SettingGateway::class);
$moodleURL  = $settingGateway->getSettingByScope('Admissions Pipeline', 'moodleBaseURL') ?: '';
$moodleToken = $settingGateway->getSettingByScope('Admissions Pipeline', 'moodleAPIToken') ?: '';

if (empty($moodleURL) || empty($moodleToken)) {
    $page->addError(__('Moodle API settings are not configured. Please set the Base URL and API Token in Grade Sync Settings before testing.'));
    echo '<p><a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/grades_settings.php" class="button">' . __('Back to Settings') . '</a></p>';
    return;
}

// Attempt Moodle API call
$testURL = rtrim($moodleURL, '/') . '/webservice/rest/server.php?'
    . http_build_query([
        'wstoken'            => $moodleToken,
        'wsfunction'         => 'core_webservice_get_site_info',
        'moodlewsrestformat' => 'json',
    ]);

$page->addMessage(__('Testing connection to: ') . htmlspecialchars(rtrim($moodleURL, '/')));

$ch = curl_init($testURL);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 15,
    CURLOPT_SSL_VERIFYPEER => false,
]);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error    = curl_error($ch);
curl_close($ch);

if ($error) {
    $page->addError(__('Connection failed: ') . htmlspecialchars($error));
} elseif ($httpCode !== 200) {
    $page->addError(__('Moodle returned HTTP ') . $httpCode);
} else {
    $data = json_decode($response, true);
    if (isset($data['exception'])) {
        $page->addError(__('Moodle error: ') . htmlspecialchars($data['message'] ?? $data['exception']));
    } elseif (isset($data['sitename'])) {
        echo '<div class="success p-4 rounded border mb-4">';
        echo '<strong>' . __('Connection successful!') . '</strong><br>';
        echo __('Site: ') . htmlspecialchars($data['sitename']) . '<br>';
        echo __('Moodle version: ') . htmlspecialchars($data['release'] ?? '—') . '<br>';
        echo __('User: ') . htmlspecialchars($data['fullname'] ?? '—');
        echo '</div>';
    } else {
        $page->addWarning(__('Received a response but could not parse site info. The token may have limited permissions.'));
    }
}

echo '<p><a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/grades_settings.php" class="button">' . __('Back to Settings') . '</a></p>';
