<?php
use Gibbon\Forms\Form;

if (!isActionAccessible($guid, $connection2, '/modules/Payments/company_manage.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$page->breadcrumbs->add(__('Manage Companies'), 'company_manage.php')->add(__('Add Company'));

$form = Form::create('addCompany', $session->get('absoluteURL') . '/modules/Payments/company_manage_addProcess.php');
$form->addHiddenValue('address', $session->get('address'));

$row = $form->addRow();
    $row->addLabel('name', __('Company Name'));
    $row->addTextField('name')->required()->maxLength(200);

$row = $form->addRow();
    $row->addLabel('contactName', __('Contact Name'));
    $row->addTextField('contactName')->maxLength(120);

$row = $form->addRow();
    $row->addLabel('email', __('Email'));
    $row->addEmail('email')->required();

$row = $form->addRow();
    $row->addLabel('phone', __('Phone'));
    $row->addTextField('phone')->maxLength(30);

$row = $form->addRow();
    $row->addLabel('address', __('Address'));
    $row->addTextArea('address')->setRows(3);

$row = $form->addRow();
    $row->addLabel('notes', __('Notes'));
    $row->addTextArea('notes')->setRows(3);

$row = $form->addRow();
    $row->addLabel('active', __('Active'));
    $row->addYesNo('active')->required()->selected('Y');

$row = $form->addRow();
    $row->addSubmit();

echo $form->getOutput();
