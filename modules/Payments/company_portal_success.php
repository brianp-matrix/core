<?php
/*
Payments module — company_portal_success.php
Stripe redirects here after successful company payment.
*/

use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\Payments\Domain\PaymentGateway;

require_once '../../gibbon.php';

$sessionID   = $_GET['session_id'] ?? '';
$accessID    = $_GET['accessID'] ?? '';
$accessToken = $_GET['token'] ?? '';

$portalURL = $session->get('absoluteURL') . '/modules/Payments/company_portal.php?accessID=' . urlencode($accessID) . '&token=' . urlencode($accessToken);

if (empty($sessionID)) {
    header("Location: {$portalURL}&return=error5"); exit;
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
    // Update all transactions linked to this Stripe session
    $gateway->updateTransactionByStripeSession($sessionID, [
        'status'                => 'Paid',
        'stripePaymentIntentID' => $result['payment_intent'] ?? null,
        'timestampPayment'      => date('Y-m-d H:i:s'),
    ]);

    // Update company checkout record
    $gateway->updateCompanyCheckoutByStripeSession($sessionID, [
        'status'                => 'Paid',
        'stripePaymentIntentID' => $result['payment_intent'] ?? null,
    ]);

    header("Location: {$portalURL}&return=success0");
} else {
    header("Location: {$portalURL}&return=error5");
}
exit;
