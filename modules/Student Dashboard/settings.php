<?php
/*
Student Dashboard module — settings.php
Configure dashboard display options, timeline sources, and KPI thresholds.
*/

use Gibbon\Forms\Form;
use Gibbon\Domain\System\SettingGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Student Dashboard/settings.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs->add(__('Dashboard Settings'));

$page->return->addReturns(['success0' => __('Settings saved successfully.')]);

$settingGateway = $container->get(SettingGateway::class);

$form = Form::create('dashboardSettings', $session->get('absoluteURL') . '/modules/Student Dashboard/settingsProcess.php');
$form->setTitle(__('Student Dashboard Settings'));
$form->addHiddenValue('address', $session->get('address'));

$row = $form->addRow();
    $row->addLabel('timelineSources', __('Timeline Sources'))->description(__('Comma-separated list of enabled sources.'));
    $row->addTextField('timelineSources')->setValue($settingGateway->getSettingByScope('Student Dashboard', 'timelineSources') ?: '')->maxLength(255);

$row = $form->addRow();
    $row->addLabel('timelinePageSize', __('Timeline Page Size'));
    $row->addNumber('timelinePageSize')->setValue($settingGateway->getSettingByScope('Student Dashboard', 'timelinePageSize') ?: '20')->minimum(5)->maximum(100);

$row = $form->addRow();
    $row->addLabel('kpiCacheTTL', __('KPI Cache TTL'))->description(__('Seconds before KPI values are recomputed.'));
    $row->addNumber('kpiCacheTTL')->setValue($settingGateway->getSettingByScope('Student Dashboard', 'kpiCacheTTL') ?: '3600')->minimum(0)->maximum(86400);

$row = $form->addRow();
    $row->addLabel('attendanceAlertThreshold', __('Attendance Alert Threshold'))->description(__('Percentage below which an alert is shown.'));
    $row->addNumber('attendanceAlertThreshold')->setValue($settingGateway->getSettingByScope('Student Dashboard', 'attendanceAlertThreshold') ?: '80')->minimum(0)->maximum(100);

$row = $form->addRow();
    $row->addLabel('gradeAlertThreshold', __('Grade Alert Threshold'))->description(__('Average below which an alert is shown.'));
    $row->addNumber('gradeAlertThreshold')->setValue($settingGateway->getSettingByScope('Student Dashboard', 'gradeAlertThreshold') ?: '50')->minimum(0)->maximum(100);

$row = $form->addRow();
    $row->addLabel('behaviourAlertThreshold', __('Behaviour Alert Threshold'))->description(__('Negative incidents above which an alert is shown.'));
    $row->addNumber('behaviourAlertThreshold')->setValue($settingGateway->getSettingByScope('Student Dashboard', 'behaviourAlertThreshold') ?: '3')->minimum(0)->maximum(100);

$row = $form->addRow();
    $row->addSubmit();

echo $form->getOutput();
