<?php
use Gibbon\Module\Payments\Domain\PaymentGateway;
require_once '../../gibbon.php';

$gibbonPersonID = $_POST['gibbonPersonID'] ?? '';
$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Payments/payment_student.php&gibbonPersonID=' . $gibbonPersonID;
if (!isActionAccessible($guid, $connection2, '/modules/Payments/payments_manage.php')) {
    header("Location: {$URL}&return=error0"); exit;
}

$gateway = $container->get(PaymentGateway::class);
$status = $_POST['status'] ?? 'Paid';

$id = $gateway->insertTransaction([
    'gibbonPersonID'        => $gibbonPersonID,
    'paymentPlanStageID'    => $_POST['paymentPlanStageID'] ?? null,
    'paymentProgrammeFeeID' => $_POST['paymentProgrammeFeeID'] ?? null,
    'amount'                => (float) ($_POST['amount'] ?? 0),
    'currency'              => $container->get(\Gibbon\Domain\System\SettingGateway::class)->getSettingByScope('Payments', 'currency') ?: 'EUR',
    'status'                => $status,
    'method'                => $_POST['method'] ?? 'Other',
    'receiptNumber'         => trim($_POST['receiptNumber'] ?? '') ?: null,
    'notes'                 => trim($_POST['notes'] ?? '') ?: null,
    'gibbonPersonIDRecorded' => $session->get('gibbonPersonID'),
    'timestampPayment'      => ($status === 'Paid') ? date('Y-m-d H:i:s') : null,
]);

header("Location: {$URL}&return=" . ($id ? 'success0' : 'error2'));
exit;
