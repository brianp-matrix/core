<?php
use Gibbon\Module\Payments\Domain\PaymentGateway;
require_once '../../gibbon.php';

$stageID = $_POST['paymentPlanStageID'] ?? '';
$feeID   = $_POST['paymentProgrammeFeeID'] ?? '';
$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Payments/fee_manage_edit.php&paymentProgrammeFeeID=' . $feeID;
if (!isActionAccessible($guid, $connection2, '/modules/Payments/plan_manage.php')) {
    header("Location: {$URL}&return=error0"); exit;
}

$container->get(PaymentGateway::class)->deleteStage($stageID);
header("Location: {$URL}&return=success0");
exit;
