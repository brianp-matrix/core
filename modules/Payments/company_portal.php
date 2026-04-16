<?php
/*
Payments module — company_portal.php
Token-based company portal. No Gibbon login required.
URL: company_portal.php?accessID=xxx&token=yyy
*/

use Gibbon\Services\Format;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\Payments\Domain\PaymentGateway;

require_once '../../gibbon.php';

$accessID    = $_GET['accessID'] ?? ($_SESSION['companyAccessID'] ?? '');
$accessToken = $_GET['token']    ?? ($_SESSION['companyAccessToken'] ?? '');

$gateway        = $container->get(PaymentGateway::class);
$settingGateway = $container->get(SettingGateway::class);

$company = $gateway->getCompanyByAccessToken($accessID, $accessToken);

if (empty($company)) {
    echo '<!DOCTYPE html><html><head><title>Access Denied</title></head><body>';
    echo '<div style="max-width:500px;margin:80px auto;text-align:center;font-family:sans-serif">';
    echo '<h2>Access Denied</h2><p>This link is invalid or has expired. Please contact the finance office.</p>';
    echo '</div></body></html>';
    exit;
}

// Store in session for subsequent requests
$_SESSION['companyAccessID']    = $accessID;
$_SESSION['companyAccessToken'] = $accessToken;
$_SESSION['paymentCompanyID']   = $company['paymentCompanyID'];

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$stripePublishable  = $settingGateway->getSettingByScope('Payments', 'stripePublishableKey');
$currency           = strtoupper($settingGateway->getSettingByScope('Payments', 'currency') ?: 'EUR');
$absoluteURL        = $session->get('absoluteURL');

$students = $gateway->getCompanyStudents($company['paymentCompanyID'], $gibbonSchoolYearID);
$summary  = $gateway->getCompanyPaymentSummary($company['paymentCompanyID'], $gibbonSchoolYearID);

$totalFees   = (float) ($summary['totalFees'] ?? 0);
$totalPaid   = (float) ($summary['totalPaid'] ?? 0);
$outstanding = $totalFees - $totalPaid;

$returnMsg = $_GET['return'] ?? '';
$returnMessages = [
    'success0' => '<div class="p-3 mb-4 bg-green-50 border border-green-300 text-green-700 rounded text-sm">Payment completed successfully. Thank you!</div>',
    'error5'   => '<div class="p-3 mb-4 bg-red-50 border border-red-300 text-red-700 rounded text-sm">Payment was cancelled or could not be processed.</div>',
    'success1' => '<div class="p-3 mb-4 bg-green-50 border border-green-300 text-green-700 rounded text-sm">Bank transfer logged. The finance team has been notified.</div>',
];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['name']) ?> — Payment Portal</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f3f4f6; color: #1f2937; line-height: 1.5; }
        .container { max-width: 900px; margin: 0 auto; padding: 24px 16px; }
        h1 { font-size: 1.5rem; margin-bottom: 4px; }
        h2 { font-size: 1.1rem; margin: 24px 0 12px; }
        .subtitle { color: #6b7280; font-size: 0.875rem; margin-bottom: 20px; }
        .tiles { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 24px; }
        .tile { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; text-align: center; }
        .tile-label { font-size: 0.65rem; text-transform: uppercase; color: #9ca3af; letter-spacing: 0.5px; }
        .tile-value { font-size: 1.25rem; font-weight: 700; margin-top: 4px; }
        .green { color: #059669; } .red { color: #dc2626; }
        table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 8px; overflow: hidden; border: 1px solid #e5e7eb; margin-bottom: 16px; }
        th { background: #f9fafb; text-align: left; padding: 8px 12px; font-size: 0.75rem; text-transform: uppercase; color: #6b7280; border-bottom: 1px solid #e5e7eb; }
        td { padding: 8px 12px; border-bottom: 1px solid #f3f4f6; font-size: 0.875rem; }
        .text-right { text-align: right; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 0.65rem; font-weight: 500; }
        .badge-paid { background: #05966920; color: #059669; border: 1px solid #05966940; }
        .badge-pending { background: #D9770620; color: #D97706; border: 1px solid #D9770640; }
        .badge-processing { background: #2563EB20; color: #2563EB; border: 1px solid #2563EB40; }
        .student-header { background: #eff6ff; padding: 10px 12px; font-weight: 600; font-size: 0.875rem; border-bottom: 1px solid #bfdbfe; }
        .btn { display: inline-block; padding: 6px 16px; border-radius: 6px; font-size: 0.8rem; font-weight: 500; text-decoration: none; cursor: pointer; border: none; }
        .btn-primary { background: #2563eb; color: #fff; }
        .btn-primary:hover { background: #1d4ed8; }
        .btn-green { background: #059669; color: #fff; }
        .btn-green:hover { background: #047857; }
        .btn-gray { background: #e5e7eb; color: #4b5563; }
        .btn-gray:hover { background: #d1d5db; }
        .actions { display: flex; gap: 8px; justify-content: flex-end; margin: 20px 0; }
        input[type="checkbox"] { width: 16px; height: 16px; cursor: pointer; }
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.5); z-index: 50; align-items: center; justify-content: center; }
        .modal { background: #fff; border-radius: 12px; padding: 24px; width: 100%; max-width: 440px; margin: 16px; }
        .form-group { margin-bottom: 12px; }
        .form-group label { display: block; font-size: 0.8rem; font-weight: 500; margin-bottom: 4px; }
        .form-group input, .form-group textarea { width: 100%; padding: 8px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 0.875rem; }
        @media (max-width: 640px) { .tiles { grid-template-columns: repeat(2, 1fr); } }
    </style>
</head>
<body>

<div class="container">
    <h1><?= htmlspecialchars($company['name']) ?></h1>
    <p class="subtitle">Payment Portal<?php if (!empty($company['contactName'])) echo ' &mdash; ' . htmlspecialchars($company['contactName']); ?></p>

    <?= $returnMessages[$returnMsg] ?? '' ?>

    <!-- Summary Tiles -->
    <div class="tiles">
        <div class="tile"><div class="tile-label">Students</div><div class="tile-value"><?= count($students) ?></div></div>
        <div class="tile"><div class="tile-label">Total Fees</div><div class="tile-value"><?= $currency ?> <?= number_format($totalFees, 2) ?></div></div>
        <div class="tile"><div class="tile-label">Paid</div><div class="tile-value green"><?= $currency ?> <?= number_format($totalPaid, 2) ?></div></div>
        <div class="tile"><div class="tile-label">Outstanding</div><div class="tile-value <?= $outstanding > 0 ? 'red' : 'green' ?>"><?= $currency ?> <?= number_format($outstanding, 2) ?></div></div>
    </div>

    <?php if (empty($students)): ?>
        <p style="color:#6b7280">No students have been assigned to this company yet.</p>
    <?php else: ?>

    <form id="paymentForm" method="post" action="<?= $absoluteURL ?>/modules/Payments/company_portal_checkout.php">
        <input type="hidden" name="accessID" value="<?= htmlspecialchars($accessID) ?>">
        <input type="hidden" name="token" value="<?= htmlspecialchars($accessToken) ?>">

        <h2>Student Payment Schedules</h2>

        <?php
        $selectableStages = [];
        foreach ($students as $s):
            $schedule = $gateway->getStudentPaymentSchedule($s['gibbonPersonID'], $gibbonSchoolYearID);
            if (empty($schedule['fee'])) continue;

            $fee = $schedule['fee'];
            $studentFee = (float) $fee['feeAmount'];
            $txnByStage = [];
            foreach ($schedule['transactions'] as $txn) {
                $txnByStage[$txn['paymentPlanStageID']][] = $txn;
            }
        ?>
        <table>
            <thead>
                <tr>
                    <td colspan="5" class="student-header">
                        <?= Format::name('', $s['preferredName'], $s['surname'], 'Student') ?>
                        &mdash; <?= htmlspecialchars($schedule['programme']) ?>
                        &mdash; <?= $fee['currency'] ?> <?= number_format($studentFee, 2) ?>
                    </td>
                </tr>
                <tr>
                    <th style="width:30px"></th>
                    <th>Stage</th>
                    <th class="text-right">Amount</th>
                    <th>Due</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($schedule['stages'] as $stage):
                $stageAmount = $stage['fixedAmount'] ? (float) $stage['fixedAmount'] : $studentFee * $stage['percentAmount'] / 100;
                $stageTxns = $txnByStage[$stage['paymentPlanStageID']] ?? [];
                $stagePaid = array_sum(array_map(fn($t) => $t['status'] === 'Paid' ? (float) $t['amount'] : 0, $stageTxns));
                $hasProcessing = !empty(array_filter($stageTxns, fn($t) => in_array($t['status'], ['Processing', 'Pending'])));
                $isPaid = $stagePaid >= $stageAmount;
                $stageStatus = $isPaid ? 'Paid' : ($hasProcessing ? 'Processing' : 'Pending');
                $badgeClass = $isPaid ? 'badge-paid' : ($hasProcessing ? 'badge-processing' : 'badge-pending');
                $canPay = !$isPaid && !$hasProcessing;

                if ($canPay) {
                    $selectableStages[] = [
                        'gibbonPersonID' => $s['gibbonPersonID'],
                        'stageID' => $stage['paymentPlanStageID'],
                        'feeID' => $fee['paymentProgrammeFeeID'],
                        'amount' => $stageAmount,
                    ];
                }
            ?>
                <tr>
                    <td>
                        <?php if ($canPay): ?>
                            <input type="checkbox" name="stages[]"
                                value="<?= $s['gibbonPersonID'] ?>|<?= $stage['paymentPlanStageID'] ?>|<?= $fee['paymentProgrammeFeeID'] ?>"
                                data-amount="<?= $stageAmount ?>"
                                onchange="updateTotal()">
                        <?php endif; ?>
                    </td>
                    <td style="font-weight:500"><?= htmlspecialchars($stage['name']) ?></td>
                    <td class="text-right"><?= $fee['currency'] ?> <?= number_format($stageAmount, 2) ?></td>
                    <td><?= $stage['dueDate'] ? date('d M Y', strtotime($stage['dueDate'])) : htmlspecialchars($stage['dueTrigger']) ?></td>
                    <td><span class="badge <?= $badgeClass ?>"><?= $stageStatus ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endforeach; ?>

        <?php if (!empty($selectableStages)): ?>
        <div class="actions">
            <span id="selectedTotal" style="font-size:0.9rem;font-weight:600;line-height:36px;margin-right:12px"></span>
            <?php if (!empty($stripePublishable)): ?>
                <button type="submit" class="btn btn-primary" id="payBtn" disabled>Pay Selected by Card</button>
            <?php endif; ?>
            <button type="button" class="btn btn-green" id="bankBtn" disabled onclick="openBankTransferModal()">Log Bank Transfer</button>
        </div>
        <?php endif; ?>
    </form>

    <?php endif; ?>
</div>

<!-- Bank Transfer Modal -->
<div class="modal-overlay" id="bankModal">
    <div class="modal">
        <h2 style="margin-top:0">Log Bank Transfer</h2>
        <p id="btSummary" style="font-size:0.85rem;color:#6b7280;margin-bottom:16px"></p>
        <form method="post" action="<?= $absoluteURL ?>/modules/Payments/company_portal_bankTransferProcess.php">
            <input type="hidden" name="accessID" value="<?= htmlspecialchars($accessID) ?>">
            <input type="hidden" name="token" value="<?= htmlspecialchars($accessToken) ?>">
            <input type="hidden" name="stages" id="btStagesInput">

            <div class="form-group">
                <label>Total Amount (<?= $currency ?>)</label>
                <input type="number" name="amount" id="btAmount" step="0.01" min="0" required readonly>
            </div>
            <div class="form-group">
                <label>Transfer Reference / IBAN Ref</label>
                <input type="text" name="receiptNumber" maxlength="60" required placeholder="e.g. BT-20260401-COMPANY">
            </div>
            <div class="form-group">
                <label>Date of Transfer</label>
                <input type="date" name="transferDate" required>
            </div>
            <div class="form-group">
                <label>Notes (optional)</label>
                <textarea name="notes" rows="2" placeholder="Any additional details"></textarea>
            </div>
            <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:16px">
                <button type="button" class="btn btn-gray" onclick="closeBankTransferModal()">Cancel</button>
                <button type="submit" class="btn btn-green">Submit &amp; Notify Admin</button>
            </div>
        </form>
    </div>
</div>

<script>
function getChecked() {
    return [...document.querySelectorAll('input[name="stages[]"]:checked')];
}
function updateTotal() {
    const checked = getChecked();
    const total = checked.reduce((sum, cb) => sum + parseFloat(cb.dataset.amount), 0);
    const el = document.getElementById('selectedTotal');
    const payBtn = document.getElementById('payBtn');
    const bankBtn = document.getElementById('bankBtn');
    if (checked.length > 0) {
        el.textContent = 'Selected: <?= $currency ?> ' + total.toFixed(2) + ' (' + checked.length + ' item' + (checked.length > 1 ? 's' : '') + ')';
        if (payBtn) payBtn.disabled = false;
        if (bankBtn) bankBtn.disabled = false;
    } else {
        el.textContent = '';
        if (payBtn) payBtn.disabled = true;
        if (bankBtn) bankBtn.disabled = true;
    }
}
function openBankTransferModal() {
    const checked = getChecked();
    const total = checked.reduce((sum, cb) => sum + parseFloat(cb.dataset.amount), 0);
    const values = checked.map(cb => cb.value);
    document.getElementById('btStagesInput').value = JSON.stringify(values);
    document.getElementById('btAmount').value = total.toFixed(2);
    document.getElementById('btSummary').textContent = 'Recording bank transfer for ' + checked.length + ' instalment(s) totalling <?= $currency ?> ' + total.toFixed(2);
    document.getElementById('bankModal').style.display = 'flex';
}
function closeBankTransferModal() {
    document.getElementById('bankModal').style.display = 'none';
}
document.addEventListener('keydown', function(e) { if (e.key === 'Escape') closeBankTransferModal(); });
</script>

</body>
</html>
