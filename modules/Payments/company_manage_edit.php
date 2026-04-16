<?php
use Gibbon\Forms\Form;
use Gibbon\Module\Payments\Domain\PaymentGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Payments/company_manage.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$companyID = $_GET['paymentCompanyID'] ?? '';
$gateway = $container->get(PaymentGateway::class);
$company = $gateway->getCompanyByID($companyID);
if (empty($company)) { $page->addError(__('Record not found.')); return; }

$page->breadcrumbs->add(__('Manage Companies'), 'company_manage.php')->add(__('Edit Company'));

$form = Form::create('editCompany', $session->get('absoluteURL') . '/modules/Payments/company_manage_editProcess.php');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('paymentCompanyID', $companyID);

$row = $form->addRow();
    $row->addLabel('name', __('Company Name'));
    $row->addTextField('name')->required()->maxLength(200)->setValue($company['name']);

$row = $form->addRow();
    $row->addLabel('contactName', __('Contact Name'));
    $row->addTextField('contactName')->maxLength(120)->setValue($company['contactName']);

$row = $form->addRow();
    $row->addLabel('email', __('Email'));
    $row->addEmail('email')->required()->setValue($company['email']);

$row = $form->addRow();
    $row->addLabel('phone', __('Phone'));
    $row->addTextField('phone')->maxLength(30)->setValue($company['phone']);

$row = $form->addRow();
    $row->addLabel('address', __('Address'));
    $row->addTextArea('address')->setRows(3)->setValue($company['address']);

$row = $form->addRow();
    $row->addLabel('notes', __('Notes'));
    $row->addTextArea('notes')->setRows(3)->setValue($company['notes']);

$row = $form->addRow();
    $row->addLabel('active', __('Active'));
    $row->addYesNo('active')->required()->selected($company['active']);

$row = $form->addRow();
    $row->addSubmit();

echo $form->getOutput();
