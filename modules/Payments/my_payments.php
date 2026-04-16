<?php
use Gibbon\Services\Format;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\Payments\Domain\PaymentGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Payments/my_payments.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$page->breadcrumbs->add(__('My Payments'));

$page->return->addReturns([
    'success0' => __('Payment completed successfully. Thank you!'),
    'error5'   => __('Payment was cancelled or could not be processed.'),
    'error6'   => __('A payment has already been submitted for this instalment and is awaiting verification. Please contact the finance office if you need to make changes.'),
]);

$gibbonPersonID     = $session->get('gibbonPersonID');
$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$gateway            = $container->get(PaymentGateway::class);
$settingGateway     = $container->get(SettingGateway::class);
$stripePublishable  = $settingGateway->getSettingByScope('Payments', 'stripePublishableKey');

$schedule = $gateway->getStudentPaymentSchedule($gibbonPersonID, $gibbonSchoolYearID);

if (empty($schedule['fee'])) {
    echo '<div class="p-4 bg-white rounded-lg border">';
    echo '<p class="text-gray-500">' . __('No payment schedule found for your programme. Please contact the finance office.') . '</p>';
    echo '</div>';
    return;
}

$fee = $schedule['fee'];
$totalFee = (float) $fee['feeAmount'];
$paidTotal = 0;

$txnByStage = [];
foreach ($schedule['transactions'] as $txn) {
    $txnByStage[$txn['paymentPlanStageID']][] = $txn;
    if ($txn['status'] === 'Paid') $paidTotal += (float) $txn['amount'];
}

$outstanding = $totalFee - $paidTotal;

// Summary tiles
echo '<div class="grid grid-cols-3 gap-4 mb-6">';
echo '<div class="p-3 bg-white rounded border text-center"><p class="text-xs text-gray-500 uppercase">' . __('Total Fee') . '</p><p class="text-xl font-bold">' . $fee['currency'] . ' ' . number_format($totalFee, 2) . '</p></div>';
echo '<div class="p-3 bg-white rounded border text-center"><p class="text-xs text-gray-500 uppercase">' . __('Paid') . '</p><p class="text-xl font-bold text-green-600">' . $fee['currency'] . ' ' . number_format($paidTotal, 2) . '</p></div>';
$outColor = $outstanding > 0 ? 'text-red-600' : 'text-green-600';
echo '<div class="p-3 bg-white rounded border text-center"><p class="text-xs text-gray-500 uppercase">' . __('Outstanding') . '</p><p class="text-xl font-bold ' . $outColor . '">' . $fee['currency'] . ' ' . number_format($outstanding, 2) . '</p></div>';
echo '</div>';

echo '<div class="mb-2 text-sm text-gray-500">' . __('Programme:') . ' <strong>' . htmlspecialchars($schedule['programme']) . '</strong></div>';

// Payment schedule
$statusColors = ['Pending' => '#D97706', 'Processing' => '#2563EB', 'Awaiting Verification' => '#7C3AED', 'Paid' => '#059669', 'Failed' => '#DC2626', 'Refunded' => '#6B7280'];

echo '<table class="w-full text-sm mb-6">';
echo '<thead><tr class="border-b bg-gray-50"><th class="p-2 text-left">' . __('Stage') . '</th><th class="p-2 text-right">' . __('Amount') . '</th><th class="p-2 text-left">' . __('Due') . '</th><th class="p-2 text-left">' . __('Status') . '</th><th class="p-2"></th></tr></thead>';
echo '<tbody>';

foreach ($schedule['stages'] as $stage) {
    $stageAmount = $stage['fixedAmount'] ? (float) $stage['fixedAmount'] : $totalFee * $stage['percentAmount'] / 100;
    $stageTxns = $txnByStage[$stage['paymentPlanStageID']] ?? [];
    $stagePaid = array_sum(array_map(fn($t) => $t['status'] === 'Paid' ? (float) $t['amount'] : 0, $stageTxns));
    $hasProcessing = !empty(array_filter($stageTxns, fn($t) => $t['status'] === 'Processing'));
    $hasPendingBankTransfer = !empty(array_filter($stageTxns, fn($t) => $t['status'] === 'Pending'));
    $stageStatus = ($stagePaid >= $stageAmount) ? 'Paid' : ($hasProcessing ? 'Processing' : ($hasPendingBankTransfer ? 'Awaiting Verification' : 'Pending'));
    $c = $statusColors[$stageStatus] ?? '#6B7280';

    // Check if due
    $isOverdue = ($stageStatus !== 'Paid' && !empty($stage['dueDate']) && $stage['dueDate'] < date('Y-m-d'));
    $dueClass = $isOverdue ? 'text-red-600 font-semibold' : '';

    echo '<tr class="border-b">';
    echo '<td class="p-2 font-semibold">' . htmlspecialchars($stage['name']) . '</td>';
    echo '<td class="p-2 text-right">' . $fee['currency'] . ' ' . number_format($stageAmount, 2) . '</td>';
    echo '<td class="p-2 ' . $dueClass . '">' . ($stage['dueDate'] ? Format::date($stage['dueDate']) : htmlspecialchars($stage['dueTrigger']));
    if ($isOverdue) echo ' <span class="text-xs">(' . __('Overdue') . ')</span>';
    echo '</td>';
    echo '<td class="p-2"><span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:500;background:' . $c . '20;color:' . $c . ';border:1px solid ' . $c . '40">' . __($stageStatus) . '</span></td>';

    // Pay buttons — hide if already paid, processing, or awaiting bank transfer verification
    if ($stageStatus !== 'Paid' && $stageStatus !== 'Processing' && $stageStatus !== 'Awaiting Verification') {
        echo '<td class="p-2 flex gap-1">';
        if (!empty($stripePublishable)) {
            $checkoutURL = $session->get('absoluteURL') . '/modules/Payments/payment_checkout.php?paymentPlanStageID=' . $stage['paymentPlanStageID'] . '&paymentProgrammeFeeID=' . $fee['paymentProgrammeFeeID'];
            echo '<a href="' . $checkoutURL . '" class="inline-block px-3 py-1 bg-blue-600 text-white text-xs rounded hover:bg-blue-700 no-underline">' . __('Pay by Card') . '</a> ';
        }
        echo '<button type="button" onclick="openBankTransferForm(\'' . $stage['paymentPlanStageID'] . '\', \'' . $fee['paymentProgrammeFeeID'] . '\', \'' . number_format($stageAmount, 2, '.', '') . '\', \'' . htmlspecialchars($stage['name']) . '\')" class="inline-block px-3 py-1 bg-green-600 text-white text-xs rounded hover:bg-green-700 cursor-pointer">' . __('Log Bank Transfer') . '</button>';
        echo '</td>';
    } else {
        echo '<td class="p-2"></td>';
    }

    echo '</tr>';
}

echo '</tbody></table>';

// Transaction history
if (!empty($schedule['transactions'])) {
    echo '<h3 class="text-base font-semibold mt-6 mb-3">' . __('Payment History') . '</h3>';
    echo '<div class="space-y-1">';
    foreach ($schedule['transactions'] as $txn) {
        $c = $statusColors[$txn['status']] ?? '#6B7280';
        echo '<div class="flex justify-between items-center p-2 bg-gray-50 rounded border text-sm">';
        echo '<span>' . htmlspecialchars($txn['stageName'] ?? __('Payment')) . ' — ' . $fee['currency'] . ' ' . number_format($txn['amount'], 2) . '</span>';
        echo '<span>';
        echo '<span style="display:inline-block;padding:2px 6px;border-radius:4px;font-size:10px;font-weight:500;background:' . $c . '20;color:' . $c . ';border:1px solid ' . $c . '40">' . __($txn['status']) . '</span>';
        echo ' <span class="text-xs text-gray-400 ml-1">' . Format::dateTimeReadable($txn['timestampCreated']) . '</span>';
        echo '</span>';
        echo '</div>';
    }
    echo '</div>';
}

// ---- Bank Transfer Modal ----
$bankTransferURL = $session->get('absoluteURL') . '/modules/Payments/my_payments_bankTransferProcess.php';
$csrfToken = $session->get('csrftoken') ?? '';
$nonce = $container->get(\Gibbon\Session\TokenHandler::class)->getNonce();

echo <<<HTML
<div id="bank-transfer-modal" style="display:none" class="fixed inset-0 z-50 bg-black bg-opacity-50 flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 w-full max-w-md mx-4">
        <h3 class="text-base font-semibold mb-4">Log Bank Transfer</h3>
        <form method="post" action="{$bankTransferURL}">
            <input type="hidden" name="csrftoken" value="{$csrfToken}">
            <input type="hidden" name="nonce" value="{$nonce}">
            <input type="hidden" name="address" value="{$session->get('address')}">
            <input type="hidden" name="gibbonPersonID" value="{$gibbonPersonID}">
            <input type="hidden" name="paymentPlanStageID" id="bt-stageID">
            <input type="hidden" name="paymentProgrammeFeeID" id="bt-feeID">

            <p id="bt-stage-label" class="text-sm text-gray-600 mb-3"></p>

            <div class="mb-3">
                <label class="block text-sm font-medium mb-1">Amount ({$fee['currency']})</label>
                <input type="number" name="amount" id="bt-amount" step="0.01" min="0" required class="w-full p-2 border rounded text-sm">
            </div>

            <div class="mb-3">
                <label class="block text-sm font-medium mb-1">Transfer Reference / IBAN Ref</label>
                <input type="text" name="receiptNumber" maxlength="60" required class="w-full p-2 border rounded text-sm" placeholder="e.g. BT-20260901-POWER">
            </div>

            <div class="mb-3">
                <label class="block text-sm font-medium mb-1">Date of Transfer</label>
                <input type="date" name="transferDate" required class="w-full p-2 border rounded text-sm" value="">
            </div>

            <div class="mb-3">
                <label class="block text-sm font-medium mb-1">Notes (optional)</label>
                <textarea name="notes" rows="2" class="w-full p-2 border rounded text-sm" placeholder="Any additional details"></textarea>
            </div>

            <div class="flex justify-end gap-2 mt-4">
                <button type="button" onclick="closeBankTransferForm()" class="px-4 py-2 text-sm text-gray-600 bg-gray-100 rounded hover:bg-gray-200">Cancel</button>
                <button type="submit" class="px-4 py-2 text-sm text-white bg-green-600 rounded hover:bg-green-700">Submit & Notify Admin</button>
            </div>
        </form>
    </div>
</div>

<script>
function openBankTransferForm(stageID, feeID, amount, stageName) {
    document.getElementById('bt-stageID').value = stageID;
    document.getElementById('bt-feeID').value = feeID;
    document.getElementById('bt-amount').value = amount;
    document.getElementById('bt-stage-label').textContent = 'Recording bank transfer for: ' + stageName + ' — {$fee['currency']} ' + amount;
    document.getElementById('bank-transfer-modal').style.display = 'flex';
}
function closeBankTransferForm() {
    document.getElementById('bank-transfer-modal').style.display = 'none';
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeBankTransferForm();
});
</script>
HTML;
