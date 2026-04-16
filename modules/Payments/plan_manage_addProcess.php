<?php
use Gibbon\Module\Payments\Domain\PaymentGateway;
require_once '../../gibbon.php';

$feeID = $_POST['paymentProgrammeFeeID'] ?? '';
$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Payments/fee_manage_edit.php&paymentProgrammeFeeID=' . $feeID;
if (!isActionAccessible($guid, $connection2, '/modules/Payments/plan_manage.php')) {
    header("Location: {$URL}&return=error0"); exit;
}

$gateway = $container->get(PaymentGateway::class);
$dueDate = !empty($_POST['dueDate']) ? date('Y-m-d', strtotime($_POST['dueDate'])) : null;

$id = $gateway->insertStage([
    'paymentProgrammeFeeID' => $feeID,
    'name'                  => trim($_POST['name'] ?? ''),
    'percentAmount'         => (float) ($_POST['percentAmount'] ?? 0),
    'fixedAmount'           => !empty($_POST['fixedAmount']) ? (float) $_POST['fixedAmount'] : null,
    'dueDate'               => $dueDate,
    'dueTrigger'            => $_POST['dueTrigger'] ?? 'Fixed Date',
    'sortOrder'             => (int) ($_POST['sortOrder'] ?? 0),
]);

header("Location: {$URL}&return=" . ($id ? 'success0' : 'error2'));
exit;
