<?php
/*
Payments module — payment_checkout.php
Creates a Stripe Checkout Session and redirects the student to Stripe.
*/

use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\Payments\Domain\PaymentGateway;

require_once '../../gibbon.php';

$gibbonPersonID = $session->get('gibbonPersonID');
$stageID = $_GET['paymentPlanStageID'] ?? '';
$feeID   = $_GET['paymentProgrammeFeeID'] ?? '';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Payments/my_payments.php';

if (!isActionAccessible($guid, $connection2, '/modules/Payments/my_payments.php') || empty($stageID)) {
    header("Location: {$URL}&return=error0"); exit;
}

$settingGateway = $container->get(SettingGateway::class);
$gateway        = $container->get(PaymentGateway::class);

$stripeSecret = $settingGateway->getSettingByScope('Payments', 'stripeSecretKey');
$currency     = strtolower($settingGateway->getSettingByScope('Payments', 'currency') ?: 'eur');

if (empty($stripeSecret)) {
    header("Location: {$URL}&return=error5"); exit;
}

$stage = $gateway->getStageByID($stageID);
$fee   = $gateway->getFeeByID($feeID);

if (empty($stage) || empty($fee)) {
    header("Location: {$URL}&return=error1"); exit;
}

$stageAmount = $stage['fixedAmount'] ? (float) $stage['fixedAmount'] : (float) $fee['feeAmount'] * $stage['percentAmount'] / 100;
$amountCents = (int) round($stageAmount * 100);

$student = $pdo->selectOne("SELECT preferredName, surname, email FROM gibbonPerson WHERE gibbonPersonID = :id", ['id' => $gibbonPersonID]);

// Create Stripe Checkout Session via API
$successURL = $session->get('absoluteURL') . '/modules/Payments/payment_success.php?session_id={CHECKOUT_SESSION_ID}';
$cancelURL  = $session->get('absoluteURL') . '/index.php?q=/modules/Payments/my_payments.php&return=error5';

$postData = http_build_query([
    'payment_method_types[]' => 'card',
    'mode'                   => 'payment',
    'success_url'            => $successURL,
    'cancel_url'             => $cancelURL,
    'customer_email'         => $student['email'] ?? '',
    'line_items[0][price_data][currency]'     => $currency,
    'line_items[0][price_data][unit_amount]'  => $amountCents,
    'line_items[0][price_data][product_data][name]' => $fee['programme'] . ' — ' . $stage['name'],
    'line_items[0][price_data][product_data][description]' => 'Payment for ' . $fee['programme'] . ' programme',
    'line_items[0][quantity]' => 1,
    'metadata[gibbonPersonID]'      => $gibbonPersonID,
    'metadata[paymentPlanStageID]'  => $stageID,
    'metadata[paymentProgrammeFeeID]' => $feeID,
]);

$ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
curl_setopt($ch, CURLOPT_USERPWD, $stripeSecret . ':');
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$result = json_decode($response, true);

if ($httpCode !== 200 || empty($result['id'])) {
    error_log('Stripe checkout error: ' . $response);
    header("Location: {$URL}&return=error5"); exit;
}

// Create a pending transaction record
$gateway->insertTransaction([
    'gibbonPersonID'          => $gibbonPersonID,
    'paymentPlanStageID'      => $stageID,
    'paymentProgrammeFeeID'   => $feeID,
    'amount'                  => $stageAmount,
    'currency'                => strtoupper($currency),
    'status'                  => 'Processing',
    'method'                  => 'Stripe',
    'stripeCheckoutSessionID' => $result['id'],
]);

// Redirect to Stripe
header("Location: " . $result['url']);
exit;
