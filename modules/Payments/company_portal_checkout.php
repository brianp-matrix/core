<?php
/*
Payments module — company_portal_checkout.php
Creates a multi-line-item Stripe Checkout Session for company payments.
*/

use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\Payments\Domain\PaymentGateway;

require_once '../../gibbon.php';

$accessID    = $_POST['accessID'] ?? '';
$accessToken = $_POST['token'] ?? '';

$gateway        = $container->get(PaymentGateway::class);
$settingGateway = $container->get(SettingGateway::class);

$company = $gateway->getCompanyByAccessToken($accessID, $accessToken);
$portalURL = $session->get('absoluteURL') . '/modules/Payments/company_portal.php?accessID=' . urlencode($accessID) . '&token=' . urlencode($accessToken);

if (empty($company)) {
    header("Location: {$portalURL}&return=error5"); exit;
}

$stripeSecret = $settingGateway->getSettingByScope('Payments', 'stripeSecretKey');
$currency     = strtolower($settingGateway->getSettingByScope('Payments', 'currency') ?: 'eur');

if (empty($stripeSecret)) {
    header("Location: {$portalURL}&return=error5"); exit;
}

$stages = $_POST['stages'] ?? [];
if (empty($stages) || !is_array($stages)) {
    header("Location: {$portalURL}&return=error5"); exit;
}

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$companyID = $company['paymentCompanyID'];

// Build line items and calculate total
$lineItems = [];
$transactionData = [];
$totalAmount = 0;
$index = 0;

foreach ($stages as $stageStr) {
    $parts = explode('|', $stageStr);
    if (count($parts) !== 3) continue;

    [$personID, $stageID, $feeID] = $parts;

    $stage = $gateway->getStageByID($stageID);
    $fee   = $gateway->getFeeByID($feeID);
    if (empty($stage) || empty($fee)) continue;

    $student = $pdo->selectOne(
        "SELECT preferredName, surname FROM gibbonPerson WHERE gibbonPersonID = :id",
        ['id' => $personID]
    );
    if (empty($student)) continue;

    $stageAmount = $stage['fixedAmount'] ? (float) $stage['fixedAmount'] : (float) $fee['feeAmount'] * $stage['percentAmount'] / 100;
    $amountCents = (int) round($stageAmount * 100);
    $totalAmount += $stageAmount;

    $studentName = $student['preferredName'] . ' ' . $student['surname'];
    $itemName = $studentName . ' — ' . $fee['programme'] . ' — ' . $stage['name'];

    $lineItems["line_items[{$index}][price_data][currency]"] = $currency;
    $lineItems["line_items[{$index}][price_data][unit_amount]"] = $amountCents;
    $lineItems["line_items[{$index}][price_data][product_data][name]"] = $itemName;
    $lineItems["line_items[{$index}][quantity]"] = 1;

    $transactionData[] = [
        'gibbonPersonID'        => $personID,
        'paymentPlanStageID'    => $stageID,
        'paymentProgrammeFeeID' => $feeID,
        'amount'                => $stageAmount,
    ];

    $index++;
}

if (empty($transactionData)) {
    header("Location: {$portalURL}&return=error5"); exit;
}

// Create Stripe Checkout Session
$successURL = $session->get('absoluteURL') . '/modules/Payments/company_portal_success.php?session_id={CHECKOUT_SESSION_ID}&accessID=' . urlencode($accessID) . '&token=' . urlencode($accessToken);
$cancelURL  = $portalURL . '&return=error5';

$postData = array_merge([
    'payment_method_types[]' => 'card',
    'mode'                   => 'payment',
    'success_url'            => $successURL,
    'cancel_url'             => $cancelURL,
    'customer_email'         => $company['email'],
    'metadata[paymentCompanyID]' => $companyID,
    'metadata[type]'             => 'company',
], $lineItems);

$ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
curl_setopt($ch, CURLOPT_USERPWD, $stripeSecret . ':');
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$result = json_decode($response, true);

if ($httpCode !== 200 || empty($result['id'])) {
    error_log('Stripe company checkout error: ' . $response);
    header("Location: {$portalURL}&return=error5"); exit;
}

$stripeSessionID = $result['id'];

// Create company checkout record
$checkoutID = $gateway->insertCompanyCheckout([
    'paymentCompanyID'        => $companyID,
    'stripeCheckoutSessionID' => $stripeSessionID,
    'totalAmount'             => $totalAmount,
    'currency'                => strtoupper($currency),
    'status'                  => 'Processing',
]);

// Create individual transaction records
foreach ($transactionData as $txn) {
    $gateway->insertTransaction([
        'gibbonPersonID'            => $txn['gibbonPersonID'],
        'paymentPlanStageID'        => $txn['paymentPlanStageID'],
        'paymentProgrammeFeeID'     => $txn['paymentProgrammeFeeID'],
        'paymentCompanyID'          => $companyID,
        'paymentCompanyCheckoutID'  => $checkoutID,
        'amount'                    => $txn['amount'],
        'currency'                  => strtoupper($currency),
        'status'                    => 'Processing',
        'method'                    => 'Stripe',
        'stripeCheckoutSessionID'   => $stripeSessionID,
    ]);
}

// Redirect to Stripe
header("Location: " . $result['url']);
exit;
