<?php
/*
Admissions Pipeline — grades_settings.php
Configure Moodle API connection and grade sync preferences.
*/

use Gibbon\Forms\Form;
use Gibbon\Domain\System\SettingGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/grades_settings.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs->add(__('Grade Sync Settings'));

$settingGateway = $container->get(SettingGateway::class);

$form = Form::create('gradeSettings', $session->get('absoluteURL') . '/modules/Admissions Pipeline/grades_settingsProcess.php');
$form->addHiddenValue('address', $session->get('address'));

$form->addRow()->addHeading(__('Moodle Connection'));

$row = $form->addRow();
    $row->addLabel('moodleBaseURL', __('Moodle Base URL'))
        ->description(__('e.g. https://moodle.school.edu'));
    $row->addURL('moodleBaseURL')
        ->setValue($settingGateway->getSettingByScope('Admissions Pipeline', 'moodleBaseURL') ?: '')
        ->maxLength(255);

$row = $form->addRow();
    $row->addLabel('moodleAPIToken', __('Moodle API Token'))
        ->description(__('Webservice token with gradereport access.'));
    $row->addTextField('moodleAPIToken')
        ->setValue($settingGateway->getSettingByScope('Admissions Pipeline', 'moodleAPIToken') ?: '')
        ->maxLength(255);

$form->addRow()->addHeading(__('Sync Settings'));

$row = $form->addRow();
    $row->addLabel('gradeSyncEnabled', __('Enable automatic grade sync'))
        ->description(__('When enabled, grades will be pulled from Moodle on a scheduled basis.'));
    $row->addYesNo('gradeSyncEnabled')
        ->selected($settingGateway->getSettingByScope('Admissions Pipeline', 'gradeSyncEnabled') ?: 'N');

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit();

echo $form->getOutput();

// Test connection link
$moodleURL = $settingGateway->getSettingByScope('Admissions Pipeline', 'moodleBaseURL');
if (!empty($moodleURL)) {
    echo '<p class="mt-2"><a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/grades_test.php" class="button">'
       . __('Test Moodle Connection') . '</a></p>';
}
