<?php
/*
Payments module — payment_refundProcess.php
Admin initiates a Stripe refund for a paid transaction.
*/

use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\Payments\Domain\PaymentGateway;

require_once '../../gibbon.php';

$txnID = $_GET['paymentTransactionID'] ?? '';
$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Payments/payments_manage.php';

if (!isActionAccessible($guid, $connection2, '/modules/Payments/payments_manage.php') || empty($txnID)) {
    header("Location: {$URL}&return=error0"); exit;
}

$gateway = $container->get(PaymentGateway::class);
$txn     = $gateway->getTransactionByID($txnID);

if (empty($txn) || $txn['status'] !== 'Paid' || empty($txn['stripePaymentIntentID'])) {
    header("Location: {$URL}&return=error1"); exit;
}

$stripeSecret = $container->get(SettingGateway::class)->getSettingByScope('Payments', 'stripeSecretKey');

// Issue refund via Stripe API
$ch = curl_init('https://api.stripe.com/v1/refunds');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['payment_intent' => $txn['stripePaymentIntentID']]));
curl_setopt($ch, CURLOPT_USERPWD, $stripeSecret . ':');
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$result = json_decode($response, true);

if ($httpCode === 200 && !empty($result['id'])) {
    $pdo->update(
        "UPDATE paymentTransaction SET status = 'Refunded', stripeRefundID = :refundID, timestampModified = NOW() WHERE paymentTransactionID = :txnID",
        ['refundID' => $result['id'], 'txnID' => $txnID]
    );
    header("Location: {$URL}&return=success0");
} else {
    error_log('Stripe refund error: ' . $response);
    header("Location: {$URL}&return=error5");
}
exit;
