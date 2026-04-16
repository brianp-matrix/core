<?php
use Gibbon\Forms\Form;
use Gibbon\Module\Payments\Domain\PaymentGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Payments/plan_manage.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$stageID = $_GET['paymentPlanStageID'] ?? '';
$feeID   = $_GET['paymentProgrammeFeeID'] ?? '';
$gateway = $container->get(PaymentGateway::class);
$stage = $gateway->getStageByID($stageID);
if (empty($stage)) { $page->addError(__('Record not found.')); return; }

$page->breadcrumbs->add(__('Payment Plans'), 'plan_manage.php')->add(__('Delete Stage'));

$form = Form::create('deleteStage', $session->get('absoluteURL') . '/modules/Payments/plan_manage_deleteProcess.php');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('paymentPlanStageID', $stageID);
$form->addHiddenValue('paymentProgrammeFeeID', $feeID);
$form->addRow()->addContent('<p>' . __('Are you sure you want to delete this payment stage?') . '</p>');
$form->addRow()->addContent('<p><strong>' . htmlspecialchars($stage['name']) . ' — ' . $stage['percentAmount'] . '%</strong></p>');
$row = $form->addRow();
    $row->addSubmit(__('Delete'));

echo $form->getOutput();
