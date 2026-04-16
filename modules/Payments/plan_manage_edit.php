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

$page->breadcrumbs->add(__('Payment Plans'), 'plan_manage.php')->add(__('Edit Stage'));

$form = Form::create('editStage', $session->get('absoluteURL') . '/modules/Payments/plan_manage_editProcess.php');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('paymentPlanStageID', $stageID);
$form->addHiddenValue('paymentProgrammeFeeID', $feeID);

$row = $form->addRow();
    $row->addLabel('name', __('Stage Name'));
    $row->addTextField('name')->required()->maxLength(120)->setValue($stage['name']);

$row = $form->addRow();
    $row->addLabel('percentAmount', __('Percentage'));
    $row->addNumber('percentAmount')->required()->minimum(0)->maximum(100)->decimalPlaces(2)->setValue($stage['percentAmount']);

$row = $form->addRow();
    $row->addLabel('fixedAmount', __('Fixed Amount Override'));
    $row->addNumber('fixedAmount')->minimum(0)->decimalPlaces(2)->setValue($stage['fixedAmount']);

$row = $form->addRow();
    $row->addLabel('dueTrigger', __('Due Trigger'));
    $row->addSelect('dueTrigger')->fromArray([
        'On Acceptance' => __('On Acceptance'),
        'On Enrolment'  => __('On Enrolment'),
        'Fixed Date'    => __('Fixed Date'),
        'Term Start'    => __('Term Start'),
    ])->required()->selected($stage['dueTrigger']);

$row = $form->addRow();
    $row->addLabel('dueDate', __('Due Date'));
    $row->addDate('dueDate')->setValue($stage['dueDate'] ? date('d/m/Y', strtotime($stage['dueDate'])) : '');

$row = $form->addRow();
    $row->addLabel('sortOrder', __('Sort Order'));
    $row->addNumber('sortOrder')->minimum(0)->setValue($stage['sortOrder']);

$row = $form->addRow();
    $row->addSubmit();

echo $form->getOutput();
