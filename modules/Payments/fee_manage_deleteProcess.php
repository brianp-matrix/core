<?php
use Gibbon\Module\Payments\Domain\PaymentGateway;
require_once '../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Payments/fee_manage.php';
if (!isActionAccessible($guid, $connection2, '/modules/Payments/fee_manage.php')) {
    header("Location: {$URL}&return=error0"); exit;
}

$feeID = $_POST['paymentProgrammeFeeID'] ?? '';
$container->get(PaymentGateway::class)->deleteFee($feeID);

header("Location: {$URL}&return=success0");
exit;
