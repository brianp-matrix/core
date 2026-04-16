<?php
use Gibbon\Forms\Form;
use Gibbon\Module\Payments\Domain\PaymentGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Payments/fee_manage.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$feeID = $_GET['paymentProgrammeFeeID'] ?? '';
$gateway = $container->get(PaymentGateway::class);
$fee = $gateway->getFeeByID($feeID);
if (empty($fee)) { $page->addError(__('Record not found.')); return; }

$page->breadcrumbs->add(__('Programme Fees'), 'fee_manage.php')->add(__('Delete Fee'));

$form = Form::create('deleteFee', $session->get('absoluteURL') . '/modules/Payments/fee_manage_deleteProcess.php');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('paymentProgrammeFeeID', $feeID);
$form->addRow()->addContent('<p>' . __('Are you sure you want to delete this fee and all its payment stages?') . '</p>');
$form->addRow()->addContent('<p><strong>' . htmlspecialchars($fee['programme']) . ' — ' . $fee['currency'] . ' ' . number_format($fee['feeAmount'], 2) . '</strong></p>');
$row = $form->addRow();
    $row->addSubmit(__('Delete'));

echo $form->getOutput();
