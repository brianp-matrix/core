<?php
/*
Payments — my_payments_bankTransferProcess.php
Student submits a bank transfer record. Creates a Pending transaction and notifies admin.
*/

use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\Payments\Domain\PaymentGateway;

require_once '../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Payments/my_payments.php';

if (!isActionAccessible($guid, $connection2, '/modules/Payments/my_payments.php')) {
    header("Location: {$URL}&return=error0"); exit;
}

$gibbonPersonID = $session->get('gibbonPersonID');
$stageID = $_POST['paymentPlanStageID'] ?? '';
$feeID   = $_POST['paymentProgrammeFeeID'] ?? '';
$amount  = (float) ($_POST['amount'] ?? 0);
$receipt = trim($_POST['receiptNumber'] ?? '');
$notes   = trim($_POST['notes'] ?? '');
$transferDate = $_POST['transferDate'] ?? '';

if (empty($stageID) || empty($feeID) || $amount <= 0 || empty($receipt)) {
    header("Location: {$URL}&return=error1"); exit;
}

$gateway = $container->get(PaymentGateway::class);
$settingGateway = $container->get(SettingGateway::class);
$currency = $settingGateway->getSettingByScope('Payments', 'currency') ?: 'EUR';

// Check for existing pending/paid transaction for this stage — prevent duplicates
$existingTxn = $pdo->selectOne(
    "SELECT paymentTransactionID FROM paymentTransaction
     WHERE gibbonPersonID = :gibbonPersonID AND paymentPlanStageID = :stageID
       AND status IN ('Pending', 'Processing', 'Paid')
     LIMIT 1",
    ['gibbonPersonID' => $gibbonPersonID, 'stageID' => $stageID]
);
if (!empty($existingTxn)) {
    header("Location: {$URL}&return=error6"); exit;
}

// Get student and stage info for the notification
$student = $pdo->selectOne("SELECT preferredName, surname, email FROM gibbonPerson WHERE gibbonPersonID = :id", ['id' => $gibbonPersonID]);
$stage = $gateway->getStageByID($stageID);

$noteText = 'Bank transfer recorded by student.';
if ($transferDate) $noteText .= ' Transfer date: ' . $transferDate . '.';
if ($receipt) $noteText .= ' Reference: ' . $receipt . '.';
if ($notes) $noteText .= ' Student notes: ' . $notes;

// Insert transaction as Pending (admin needs to verify)
$txnID = $gateway->insertTransaction([
    'gibbonPersonID'        => $gibbonPersonID,
    'paymentPlanStageID'    => $stageID,
    'paymentProgrammeFeeID' => $feeID,
    'amount'                => $amount,
    'currency'              => $currency,
    'status'                => 'Pending',
    'method'                => 'Bank Transfer',
    'receiptNumber'         => $receipt,
    'notes'                 => $noteText,
    'gibbonPersonIDRecorded' => $gibbonPersonID,
    'timestampPayment'      => $transferDate ? $transferDate . ' 00:00:00' : null,
]);

if (empty($txnID)) {
    header("Location: {$URL}&return=error2"); exit;
}

// ---- Notify admin via Gibbon notification ----
$studentName = ($student['preferredName'] ?? '') . ' ' . ($student['surname'] ?? '');
$stageName = is_array($stage) ? ($stage['name'] ?? 'Payment') : 'Payment';

$notificationText = sprintf(
    'Bank transfer submitted by %s for %s — %s %s. Reference: %s. Awaiting verification.',
    $studentName,
    $stageName,
    $currency,
    number_format($amount, 2),
    $receipt
);

// Get the Payments module ID
$paymentsModule = $pdo->selectOne("SELECT gibbonModuleID FROM gibbonModule WHERE name = 'Payments'");
$moduleID = is_array($paymentsModule) ? $paymentsModule['gibbonModuleID'] : $paymentsModule;

$actionLink = '/index.php?q=/modules/Payments/payment_student.php&gibbonPersonID=' . $gibbonPersonID;

// Get the admissions administrator or fall back to person ID 1
$adminPersonID = $settingGateway->getSettingByScope('System', 'organisationAdmissions') ?: '0000000001';

// Insert Gibbon notification for admin
$pdo->insert(
    "INSERT INTO gibbonNotification (gibbonPersonID, status, gibbonModuleID, text, actionLink, timestamp)
     VALUES (:gibbonPersonID, 'New', :moduleID, :text, :actionLink, NOW())",
    [
        'gibbonPersonID' => $adminPersonID,
        'moduleID'       => $moduleID,
        'text'           => $notificationText,
        'actionLink'     => $actionLink,
    ]
);

// Also notify any staff with Manage Payments permission
$staffToNotify = $pdo->select(
    "SELECT DISTINCT p.gibbonPersonID
     FROM gibbonPerson p
     JOIN gibbonRole r ON FIND_IN_SET(r.gibbonRoleID, p.gibbonRoleIDAll)
     JOIN gibbonPermission perm ON perm.gibbonRoleID = r.gibbonRoleID
     JOIN gibbonAction a ON a.gibbonActionID = perm.gibbonActionID
     JOIN gibbonModule m ON m.gibbonModuleID = a.gibbonModuleID
     WHERE m.name = 'Payments' AND a.name = 'Manage Payments'
       AND p.status = 'Full' AND p.gibbonPersonID != :adminID
     LIMIT 10",
    ['adminID' => $adminPersonID]
)->fetchAll();

foreach ($staffToNotify as $staff) {
    $pdo->insert(
        "INSERT INTO gibbonNotification (gibbonPersonID, status, gibbonModuleID, text, actionLink, timestamp)
         VALUES (:gibbonPersonID, 'New', :moduleID, :text, :actionLink, NOW())",
        [
            'gibbonPersonID' => $staff['gibbonPersonID'],
            'moduleID'       => $moduleID,
            'text'           => $notificationText,
            'actionLink'     => $actionLink,
        ]
    );
}

header("Location: {$URL}&return=success0");
exit;
