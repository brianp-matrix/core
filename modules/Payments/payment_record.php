<?php
use Gibbon\Forms\Form;
use Gibbon\Services\Format;
use Gibbon\Module\Payments\Domain\PaymentGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Payments/payments_manage.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$gibbonPersonID = $_GET['gibbonPersonID'] ?? '';
$stageID = $_GET['paymentPlanStageID'] ?? '';
$feeID   = $_GET['paymentProgrammeFeeID'] ?? '';

$gateway = $container->get(PaymentGateway::class);
$stage = $gateway->getStageByID($stageID);
$fee   = $gateway->getFeeByID($feeID);

if (empty($stage) || empty($fee)) { $page->addError(__('Record not found.')); return; }

$stageAmount = $stage['fixedAmount'] ? (float) $stage['fixedAmount'] : (float) $fee['feeAmount'] * $stage['percentAmount'] / 100;

$page->breadcrumbs->add(__('Manage Payments'), 'payments_manage.php')->add(__('Record Payment'));

$form = Form::create('recordPayment', $session->get('absoluteURL') . '/modules/Payments/payment_recordProcess.php');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('gibbonPersonID', $gibbonPersonID);
$form->addHiddenValue('paymentPlanStageID', $stageID);
$form->addHiddenValue('paymentProgrammeFeeID', $feeID);

$form->addRow()->addContent('<p class="text-sm mb-2">' . __('Recording payment for:') . ' <strong>' . htmlspecialchars($stage['name']) . ' — ' . $fee['currency'] . ' ' . number_format($stageAmount, 2) . '</strong></p>');

$row = $form->addRow();
    $row->addLabel('amount', __('Amount') . ' (' . $fee['currency'] . ')');
    $row->addNumber('amount')->required()->minimum(0)->decimalPlaces(2)->setValue($stageAmount);

$row = $form->addRow();
    $row->addLabel('method', __('Payment Method'));
    $row->addSelect('method')->fromArray([
        'Stripe'        => 'Stripe',
        'Bank Transfer' => 'Bank Transfer',
        'Cash'          => 'Cash',
        'Cheque'        => 'Cheque',
        'Waiver'        => 'Waiver',
        'Other'         => 'Other',
    ])->required()->selected('Bank Transfer');

$row = $form->addRow();
    $row->addLabel('status', __('Status'));
    $row->addSelect('status')->fromArray([
        'Paid'    => 'Paid',
        'Pending' => 'Pending',
        'Failed'  => 'Failed',
    ])->required()->selected('Paid');

$row = $form->addRow();
    $row->addLabel('receiptNumber', __('Receipt/Reference Number'));
    $row->addTextField('receiptNumber')->maxLength(60);

$row = $form->addRow();
    $row->addLabel('notes', __('Notes'));
    $row->addTextArea('notes')->setRows(3);

$row = $form->addRow();
    $row->addSubmit(__('Record Payment'));

echo $form->getOutput();
