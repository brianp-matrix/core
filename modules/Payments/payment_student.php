<?php
use Gibbon\Forms\Form;
use Gibbon\Services\Format;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\Payments\Domain\PaymentGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Payments/payments_manage.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$gibbonPersonID = $_GET['gibbonPersonID'] ?? '';
if (empty($gibbonPersonID)) { $page->addError(__('No student specified.')); return; }

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$gateway = $container->get(PaymentGateway::class);

$schedule = $gateway->getStudentPaymentSchedule($gibbonPersonID, $gibbonSchoolYearID);

$student = $pdo->selectOne("SELECT preferredName, surname, studentID, email FROM gibbonPerson WHERE gibbonPersonID = :id", ['id' => $gibbonPersonID]);
if (empty($student)) { $page->addError(__('Student not found.')); return; }

$page->breadcrumbs->add(__('Manage Payments'), 'payments_manage.php')
    ->add(Format::name('', $student['preferredName'], $student['surname'], 'Student'));

$page->return->addReturns(['success0' => __('Payment recorded successfully.')]);

echo '<div class="mb-4 p-3 bg-blue-50 border border-blue-200 rounded text-sm">';
echo '<strong>' . Format::name('', $student['preferredName'], $student['surname'], 'Student') . '</strong>';
if (!empty($schedule['programme'])) echo ' &bull; ' . htmlspecialchars($schedule['programme']);
if (!empty($student['email'])) echo ' &bull; ' . htmlspecialchars($student['email']);
echo '</div>';

// Show company link if student is linked to a company
$companyLink = $pdo->selectOne(
    "SELECT cs.paymentCompanyID, c.name FROM paymentCompanyStudent cs
     JOIN paymentCompany c ON c.paymentCompanyID = cs.paymentCompanyID
     WHERE cs.gibbonPersonID = :personID AND cs.gibbonSchoolYearID = :yearID",
    ['personID' => $gibbonPersonID, 'yearID' => $gibbonSchoolYearID]
);
if (!empty($companyLink)) {
    echo '<div class="mb-4 p-3 bg-purple-50 border border-purple-200 rounded text-sm">';
    echo __('This student is linked to company: ') . '<a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Payments/company_view.php&paymentCompanyID=' . $companyLink['paymentCompanyID'] . '" class="text-purple-700 font-semibold">' . htmlspecialchars($companyLink['name']) . '</a>';
    echo '</div>';
}

if (empty($schedule['fee'])) {
    echo '<p class="text-gray-500 mb-4">' . __('No fee schedule found for this student\'s programme. You can manually assign one below.') . '</p>';
}

// ---- Assign Fee Form (always show for admin) ----

$allFees = $pdo->select(
    "SELECT paymentProgrammeFeeID AS value, CONCAT(programme, IF(name != '', CONCAT(' — ', name), ''), ' (', currency, ' ', FORMAT(feeAmount, 2), ')') AS name
     FROM paymentProgrammeFee WHERE gibbonSchoolYearID = :yearID AND active = 'Y' ORDER BY programme, name",
    ['yearID' => $gibbonSchoolYearID]
)->fetchAll(\PDO::FETCH_KEY_PAIR);

$currentAssignment = $gateway->getStudentFeeAssignment($gibbonPersonID, $gibbonSchoolYearID);

$assignForm = Form::create('assignFee', $session->get('absoluteURL') . '/modules/Payments/payment_assignProcess.php');
$assignForm->setTitle(__('Assign Fee Plan'));
$assignForm->addHiddenValue('address', $session->get('address'));
$assignForm->addHiddenValue('gibbonPersonID', $gibbonPersonID);

$row = $assignForm->addRow();
    $row->addLabel('paymentProgrammeFeeID', __('Fee Plan'));
    $row->addSelect('paymentProgrammeFeeID')->fromArray($allFees)->required()->placeholder()
        ->selected(!empty($currentAssignment) && is_array($currentAssignment) ? $currentAssignment['paymentProgrammeFeeID'] : '');

$row = $assignForm->addRow();
    $row->addLabel('notes', __('Notes'));
    $row->addTextField('notes')->maxLength(255)->setValue(!empty($currentAssignment) && is_array($currentAssignment) ? ($currentAssignment['notes'] ?? '') : '');

$row = $assignForm->addRow();
    $row->addSubmit(__('Assign Fee Plan'));

echo $assignForm->getOutput();

if (empty($schedule['fee'])) {
    return;
}

$fee = $schedule['fee'];
$totalFee = (float) $fee['feeAmount'];
$paidTotal = 0;

// Payment schedule table
echo '<h3>' . __('Payment Schedule') . ' — ' . $fee['currency'] . ' ' . number_format($totalFee, 2) . '</h3>';

$txnByStage = [];
foreach ($schedule['transactions'] as $txn) {
    $txnByStage[$txn['paymentPlanStageID']][] = $txn;
    if ($txn['status'] === 'Paid') $paidTotal += (float) $txn['amount'];
}

$outstanding = $totalFee - $paidTotal;
$statusColors = ['Pending' => '#D97706', 'Processing' => '#2563EB', 'Paid' => '#059669', 'Failed' => '#DC2626', 'Refunded' => '#6B7280'];

echo '<table class="w-full text-sm mb-4">';
echo '<thead><tr class="border-b bg-gray-50"><th class="p-2 text-left">' . __('Stage') . '</th><th class="p-2 text-right">' . __('Amount') . '</th><th class="p-2 text-left">' . __('Due') . '</th><th class="p-2 text-left">' . __('Status') . '</th><th class="p-2"></th></tr></thead>';
echo '<tbody>';

foreach ($schedule['stages'] as $stage) {
    $stageAmount = $stage['fixedAmount'] ? (float) $stage['fixedAmount'] : $totalFee * $stage['percentAmount'] / 100;
    $stageTxns = $txnByStage[$stage['paymentPlanStageID']] ?? [];
    $stagePaid = array_sum(array_map(fn($t) => $t['status'] === 'Paid' ? (float) $t['amount'] : 0, $stageTxns));
    $stageStatus = ($stagePaid >= $stageAmount) ? 'Paid' : (empty($stageTxns) ? 'Pending' : $stageTxns[0]['status']);
    $c = $statusColors[$stageStatus] ?? '#6B7280';

    echo '<tr class="border-b">';
    echo '<td class="p-2 font-semibold">' . htmlspecialchars($stage['name']) . '</td>';
    echo '<td class="p-2 text-right">' . $fee['currency'] . ' ' . number_format($stageAmount, 2) . '</td>';
    echo '<td class="p-2">' . ($stage['dueDate'] ? Format::date($stage['dueDate']) : htmlspecialchars($stage['dueTrigger'])) . '</td>';
    echo '<td class="p-2"><span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:500;background:' . $c . '20;color:' . $c . ';border:1px solid ' . $c . '40">' . __($stageStatus) . '</span></td>';

    if ($stageStatus !== 'Paid') {
        echo '<td class="p-2"><a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Payments/payment_record.php&gibbonPersonID=' . $gibbonPersonID . '&paymentPlanStageID=' . $stage['paymentPlanStageID'] . '&paymentProgrammeFeeID=' . $fee['paymentProgrammeFeeID'] . '" class="text-blue-600 text-xs">' . __('Record Payment') . '</a></td>';
    } else {
        echo '<td class="p-2"></td>';
    }
    echo '</tr>';
}

echo '</tbody></table>';

// Summary
$outColor = $outstanding > 0 ? '#DC2626' : '#059669';
echo '<div class="flex gap-4 mb-4">';
echo '<div class="p-3 bg-white rounded border text-center flex-1"><p class="text-xs text-gray-500 uppercase">' . __('Total Fee') . '</p><p class="text-lg font-bold">' . $fee['currency'] . ' ' . number_format($totalFee, 2) . '</p></div>';
echo '<div class="p-3 bg-white rounded border text-center flex-1"><p class="text-xs text-gray-500 uppercase">' . __('Paid') . '</p><p class="text-lg font-bold text-green-600">' . $fee['currency'] . ' ' . number_format($paidTotal, 2) . '</p></div>';
echo '<div class="p-3 bg-white rounded border text-center flex-1"><p class="text-xs text-gray-500 uppercase">' . __('Outstanding') . '</p><p class="text-lg font-bold" style="color:' . $outColor . '">' . $fee['currency'] . ' ' . number_format($outstanding, 2) . '</p></div>';
echo '</div>';
