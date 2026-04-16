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

$page->breadcrumbs->add(__('Manage Companies'), 'company_manage.php')->add(__('Delete Company'));

$form = Form::create('deleteCompany', $session->get('absoluteURL') . '/modules/Payments/company_manage_deleteProcess.php');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('paymentCompanyID', $companyID);
$form->addRow()->addContent('<p>' . __('Are you sure you want to delete this company and remove all student assignments?') . '</p>');
$form->addRow()->addContent('<p><strong>' . htmlspecialchars($company['name']) . '</strong></p>');
$row = $form->addRow();
    $row->addSubmit(__('Delete'));

echo $form->getOutput();
