<?php
use Gibbon\Forms\Form;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\Payments\Domain\PaymentGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Payments/fee_manage.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$feeID = $_GET['paymentProgrammeFeeID'] ?? '';
$gateway = $container->get(PaymentGateway::class);
$fee = $gateway->getFeeByID($feeID);

if (empty($fee)) { $page->addError(__('Record not found.')); return; }

$page->breadcrumbs->add(__('Programme Fees'), 'fee_manage.php')->add(__('Edit Fee'));

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$settingGateway = $container->get(SettingGateway::class);
$programmes = array_filter(array_map('trim', explode(',', $settingGateway->getSettingByScope('Admissions Pipeline', 'pipelineProgrammes') ?: '')));
$programmeOptions = array_combine($programmes, $programmes);
$currency = $settingGateway->getSettingByScope('Payments', 'currency') ?: 'EUR';

$form = Form::create('editFee', $session->get('absoluteURL') . '/modules/Payments/fee_manage_editProcess.php');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('paymentProgrammeFeeID', $feeID);

$row = $form->addRow();
    $row->addLabel('programme', __('Programme'));
    $row->addSelect('programme')->fromArray($programmeOptions)->required()->selected($fee['programme']);

$row = $form->addRow();
    $row->addLabel('name', __('Plan Name'))->description(__('e.g. Standard, Scholarship, EU Rate'));
    $row->addTextField('name')->required()->maxLength(120)->setValue($fee['name'] ?? '');

$row = $form->addRow();
    $row->addLabel('feeAmount', __('Fee Amount') . ' (' . $currency . ')');
    $row->addNumber('feeAmount')->required()->minimum(0)->decimalPlaces(2)->setValue($fee['feeAmount']);

$row = $form->addRow();
    $row->addLabel('description', __('Description'));
    $row->addTextArea('description')->setRows(3)->setValue($fee['description']);

$row = $form->addRow();
    $row->addLabel('active', __('Active'));
    $row->addYesNo('active')->required()->selected($fee['active']);

$row = $form->addRow();
    $row->addSubmit();

echo $form->getOutput();

// ---- Payment Plan Stages ----

$stages = $gateway->getStagesForFee($feeID);

echo '<h3 class="mt-6">' . __('Payment Plan Stages') . '</h3>';
echo '<p class="text-sm text-gray-500 mb-4">' . __('Define the instalment schedule for this programme. Percentages should total 100%.') . '</p>';

echo '<a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Payments/plan_manage_add.php&paymentProgrammeFeeID=' . $feeID . '" class="button mb-4">' . __('Add Stage') . '</a>';

if (!empty($stages)) {
    $totalPercent = 0;
    echo '<table class="w-full text-sm">';
    echo '<thead><tr class="border-b bg-gray-50"><th class="p-2 text-left">' . __('Stage') . '</th><th class="p-2 text-left">' . __('Percent') . '</th><th class="p-2 text-left">' . __('Fixed Amount') . '</th><th class="p-2 text-left">' . __('Due') . '</th><th class="p-2 text-left">' . __('Trigger') . '</th><th class="p-2"></th></tr></thead>';
    echo '<tbody>';
    foreach ($stages as $s) {
        $totalPercent += (float) $s['percentAmount'];
        $stageAmount = $s['fixedAmount'] ? $currency . ' ' . number_format($s['fixedAmount'], 2) : $currency . ' ' . number_format($fee['feeAmount'] * $s['percentAmount'] / 100, 2);
        echo '<tr class="border-b">';
        echo '<td class="p-2">' . htmlspecialchars($s['name']) . '</td>';
        echo '<td class="p-2">' . $s['percentAmount'] . '%</td>';
        echo '<td class="p-2">' . $stageAmount . '</td>';
        echo '<td class="p-2">' . ($s['dueDate'] ? \Gibbon\Services\Format::date($s['dueDate']) : '—') . '</td>';
        echo '<td class="p-2">' . htmlspecialchars($s['dueTrigger']) . '</td>';
        echo '<td class="p-2"><a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Payments/plan_manage_edit.php&paymentPlanStageID=' . $s['paymentPlanStageID'] . '&paymentProgrammeFeeID=' . $feeID . '" class="text-blue-600 text-xs">' . __('Edit') . '</a> <a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Payments/plan_manage_delete.php&paymentPlanStageID=' . $s['paymentPlanStageID'] . '&paymentProgrammeFeeID=' . $feeID . '" class="text-red-600 text-xs ml-2">' . __('Delete') . '</a></td>';
        echo '</tr>';
    }
    echo '</tbody></table>';

    $color = (abs($totalPercent - 100) < 0.01) ? 'text-green-600' : 'text-red-600';
    echo '<p class="text-sm mt-2 ' . $color . '">' . __('Total:') . ' ' . $totalPercent . '%</p>';
}
