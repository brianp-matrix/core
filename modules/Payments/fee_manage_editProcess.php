<?php
use Gibbon\Module\Payments\Domain\PaymentGateway;
require_once '../../gibbon.php';

$feeID = $_POST['paymentProgrammeFeeID'] ?? '';
$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Payments/fee_manage_edit.php&paymentProgrammeFeeID=' . $feeID;
if (!isActionAccessible($guid, $connection2, '/modules/Payments/fee_manage.php')) {
    header("Location: {$URL}&return=error0"); exit;
}

$gateway = $container->get(PaymentGateway::class);
$gateway->updateFee($feeID, [
    'programme'   => $_POST['programme'] ?? '',
    'name'        => trim($_POST['name'] ?? ''),
    'feeAmount'   => (float) ($_POST['feeAmount'] ?? 0),
    'description' => trim($_POST['description'] ?? ''),
    'active'      => $_POST['active'] ?? 'Y',
]);

header("Location: {$URL}&return=success0");
exit;
