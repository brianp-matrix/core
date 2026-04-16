<?php
use Gibbon\Forms\Form;
use Gibbon\Module\Payments\Domain\PaymentGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Payments/plan_manage.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$feeID = $_GET['paymentProgrammeFeeID'] ?? '';
$gateway = $container->get(PaymentGateway::class);
$fee = $gateway->getFeeByID($feeID);
if (empty($fee)) { $page->addError(__('Fee not found.')); return; }

$page->breadcrumbs->add(__('Payment Plans'), 'plan_manage.php')->add(__('Add Stage'));

$form = Form::create('addStage', $session->get('absoluteURL') . '/modules/Payments/plan_manage_addProcess.php');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('paymentProgrammeFeeID', $feeID);

$form->addRow()->addContent('<p class="text-sm">' . __('Adding stage for:') . ' <strong>' . htmlspecialchars($fee['programme']) . ' — ' . $fee['currency'] . ' ' . number_format($fee['feeAmount'], 2) . '</strong></p>');

$row = $form->addRow();
    $row->addLabel('name', __('Stage Name'))->description(__('e.g. Deposit, Term 1, Term 2'));
    $row->addTextField('name')->required()->maxLength(120);

$row = $form->addRow();
    $row->addLabel('percentAmount', __('Percentage of Total Fee'));
    $row->addNumber('percentAmount')->required()->minimum(0)->maximum(100)->decimalPlaces(2);

$row = $form->addRow();
    $row->addLabel('fixedAmount', __('Fixed Amount Override'))->description(__('If set, overrides the percentage calculation.'));
    $row->addNumber('fixedAmount')->minimum(0)->decimalPlaces(2);

$row = $form->addRow();
    $row->addLabel('dueTrigger', __('Due Trigger'));
    $row->addSelect('dueTrigger')->fromArray([
        'On Acceptance' => __('On Acceptance'),
        'On Enrolment'  => __('On Enrolment'),
        'Fixed Date'    => __('Fixed Date'),
        'Term Start'    => __('Term Start'),
    ])->required()->selected('Fixed Date');

$row = $form->addRow();
    $row->addLabel('dueDate', __('Due Date'))->description(__('Required if trigger is Fixed Date.'));
    $row->addDate('dueDate');

$row = $form->addRow();
    $row->addLabel('sortOrder', __('Sort Order'));
    $row->addNumber('sortOrder')->minimum(0)->setValue(0);

$row = $form->addRow();
    $row->addSubmit();

echo $form->getOutput();
