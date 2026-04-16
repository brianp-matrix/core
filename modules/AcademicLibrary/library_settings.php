<?php
use Gibbon\Forms\Form;
use Gibbon\Domain\System\SettingGateway;

if (!isActionAccessible($guid, $connection2, '/modules/AcademicLibrary/library_settings.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$page->breadcrumbs->add(__('Library Settings'));
$page->return->addReturns(['success0' => __('Settings saved.')]);

$settingGateway = $container->get(SettingGateway::class);

$form = Form::create('librarySettings', $session->get('absoluteURL') . '/modules/AcademicLibrary/library_settingsProcess.php');
$form->setTitle(__('Academic Library Settings'));
$form->addHiddenValue('address', $session->get('address'));

$row = $form->addRow();
    $row->addLabel('subjectAreas', __('Subject Areas'))->description(__('Comma-separated list.'));
    $row->addTextArea('subjectAreas')->setRows(2)->setValue($settingGateway->getSettingByScope('AcademicLibrary', 'subjectAreas'));

$row = $form->addRow();
    $row->addLabel('unpaywallEmail', __('Unpaywall Email'))->description(__('Required for OA PDF lookup. Register at unpaywall.org.'));
    $row->addEmail('unpaywallEmail')->setValue($settingGateway->getSettingByScope('AcademicLibrary', 'unpaywallEmail'));

$row = $form->addRow();
    $row->addLabel('maxUploadMB', __('Max Upload Size (MB)'));
    $row->addNumber('maxUploadMB')->minimum(1)->maximum(100)->setValue($settingGateway->getSettingByScope('AcademicLibrary', 'maxUploadMB') ?: 20);

$row = $form->addRow();
    $row->addSubmit();

echo $form->getOutput();
