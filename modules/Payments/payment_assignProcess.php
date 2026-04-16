<?php
use Gibbon\Module\Payments\Domain\PaymentGateway;
require_once '../../gibbon.php';

$gibbonPersonID = $_POST['gibbonPersonID'] ?? '';
$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Payments/payment_student.php&gibbonPersonID=' . $gibbonPersonID;

if (!isActionAccessible($guid, $connection2, '/modules/Payments/payments_manage.php')) {
    header("Location: {$URL}&return=error0"); exit;
}

$feeID = $_POST['paymentProgrammeFeeID'] ?? '';
$notes = trim($_POST['notes'] ?? '');

if (empty($gibbonPersonID) || empty($feeID)) {
    header("Location: {$URL}&return=error1"); exit;
}

$gateway = $container->get(PaymentGateway::class);
$gateway->assignFeeToStudent($gibbonPersonID, $feeID, $session->get('gibbonPersonID'), $notes ?: null);

header("Location: {$URL}&return=success0");
exit;
