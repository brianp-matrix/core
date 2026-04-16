<?php
/*
Payments module — payment_success.php
Stripe redirects here after successful payment. Verify and mark as paid.
*/

use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\Payments\Domain\PaymentGateway;

require_once '../../gibbon.php';

$sessionID = $_GET['session_id'] ?? '';
$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Payments/my_payments.php';

if (empty($sessionID)) {
    header("Location: {$URL}&return=error5"); exit;
}

$settingGateway = $container->get(SettingGateway::class);
$gateway        = $container->get(PaymentGateway::class);
$stripeSecret   = $settingGateway->getSettingByScope('Payments', 'stripeSecretKey');

// Verify the session with Stripe
$ch = curl_init('https://api.stripe.com/v1/checkout/sessions/' . urlencode($sessionID));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_USERPWD, $stripeSecret . ':');
$response = curl_exec($ch);
curl_close($ch);

$result = json_decode($response, true);

if (!empty($result['payment_status']) && $result['payment_status'] === 'paid') {
    $gateway->updateTransactionByStripeSession($sessionID, [
        'status'               => 'Paid',
        'stripePaymentIntentID' => $result['payment_intent'] ?? null,
        'timestampPayment'     => date('Y-m-d H:i:s'),
    ]);
    header("Location: {$URL}&return=success0");
} else {
    header("Location: {$URL}&return=error5");
}
exit;
