<?php
use Gibbon\Forms\Form;
use Gibbon\Domain\System\SettingGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Payments/fee_manage.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$page->breadcrumbs->add(__('Programme Fees'), 'fee_manage.php')->add(__('Add Fee'));

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$settingGateway = $container->get(SettingGateway::class);
$programmes = array_filter(array_map('trim', explode(',', $settingGateway->getSettingByScope('Admissions Pipeline', 'pipelineProgrammes') ?: '')));
$programmeOptions = array_combine($programmes, $programmes);
$currency = $settingGateway->getSettingByScope('Payments', 'currency') ?: 'EUR';

$form = Form::create('addFee', $session->get('absoluteURL') . '/modules/Payments/fee_manage_addProcess.php');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('gibbonSchoolYearID', $gibbonSchoolYearID);

$row = $form->addRow();
    $row->addLabel('programme', __('Programme'));
    $row->addSelect('programme')->fromArray($programmeOptions)->required()->placeholder();

$row = $form->addRow();
    $row->addLabel('name', __('Plan Name'))->description(__('e.g. Standard, Scholarship, EU Rate'));
    $row->addTextField('name')->required()->maxLength(120);

$row = $form->addRow();
    $row->addLabel('feeAmount', __('Fee Amount') . ' (' . $currency . ')');
    $row->addNumber('feeAmount')->required()->minimum(0)->decimalPlaces(2);

$row = $form->addRow();
    $row->addLabel('description', __('Description'));
    $row->addTextArea('description')->setRows(3);

$row = $form->addRow();
    $row->addLabel('active', __('Active'));
    $row->addYesNo('active')->required()->selected('Y');

$row = $form->addRow();
    $row->addSubmit();

echo $form->getOutput();
