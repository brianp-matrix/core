<?php
/*
Payments module — payment_webhook.php
Stripe webhook endpoint. Handles checkout.session.completed events.
Must be accessible without Gibbon login (public endpoint).
URL: https://your-site.com/modules/Payments/payment_webhook.php
*/

require_once '../../gibbon.php';

// Read raw body
$payload = file_get_contents('php://input');
$sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

$settingGateway = $container->get(\Gibbon\Domain\System\SettingGateway::class);
$webhookSecret  = $settingGateway->getSettingByScope('Payments', 'stripeWebhookSecret');

// Verify signature if webhook secret is configured
if (!empty($webhookSecret) && !empty($sigHeader)) {
    $elements = [];
    foreach (explode(',', $sigHeader) as $part) {
        [$key, $value] = explode('=', $part, 2);
        $elements[$key] = $value;
    }

    $timestamp = $elements['t'] ?? '';
    $signature = $elements['v1'] ?? '';
    $signedPayload = $timestamp . '.' . $payload;
    $expected = hash_hmac('sha256', $signedPayload, $webhookSecret);

    if (!hash_equals($expected, $signature)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid signature']);
        exit;
    }

    // Check timestamp tolerance (5 minutes)
    if (abs(time() - (int) $timestamp) > 300) {
        http_response_code(400);
        echo json_encode(['error' => 'Timestamp too old']);
        exit;
    }
}

$event = json_decode($payload, true);

if (empty($event) || empty($event['type'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid payload']);
    exit;
}

$gateway = $container->get(\Gibbon\Module\Payments\Domain\PaymentGateway::class);

switch ($event['type']) {
    case 'checkout.session.completed':
        $stripeSession = $event['data']['object'];
        $sessionID     = $stripeSession['id'] ?? '';
        $paymentStatus = $stripeSession['payment_status'] ?? '';
        $paymentIntent = $stripeSession['payment_intent'] ?? '';
        $metadata      = $stripeSession['metadata'] ?? [];

        if ($paymentStatus === 'paid' && !empty($sessionID)) {
            // Update all transactions linked to this Stripe session (works for both individual and company)
            $gateway->updateTransactionByStripeSession($sessionID, [
                'status'                => 'Paid',
                'stripePaymentIntentID' => $paymentIntent,
                'timestampPayment'      => date('Y-m-d H:i:s'),
            ]);

            // If company payment, also update the company checkout record
            if (!empty($metadata['paymentCompanyID'])) {
                $gateway->updateCompanyCheckoutByStripeSession($sessionID, [
                    'status'                => 'Paid',
                    'stripePaymentIntentID' => $paymentIntent,
                ]);
            }
        }
        break;

    case 'checkout.session.expired':
        $sessionID = $event['data']['object']['id'] ?? '';
        $metadata  = $event['data']['object']['metadata'] ?? [];
        if (!empty($sessionID)) {
            $gateway->updateTransactionByStripeSession($sessionID, [
                'status' => 'Cancelled',
            ]);

            // If company payment, also cancel the company checkout record
            if (!empty($metadata['paymentCompanyID'])) {
                $gateway->updateCompanyCheckoutByStripeSession($sessionID, [
                    'status' => 'Cancelled',
                ]);
            }
        }
        break;

    case 'charge.refunded':
        $paymentIntent = $event['data']['object']['payment_intent'] ?? '';
        $refundID = $event['data']['object']['id'] ?? '';
        if (!empty($paymentIntent)) {
            $pdo->update(
                "UPDATE paymentTransaction SET status = 'Refunded', stripeRefundID = :refundID, timestampModified = NOW()
                 WHERE stripePaymentIntentID = :pi",
                ['refundID' => $refundID, 'pi' => $paymentIntent]
            );
        }
        break;
}

http_response_code(200);
echo json_encode(['received' => true]);
exit;
