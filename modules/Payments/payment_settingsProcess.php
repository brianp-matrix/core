<?php
require_once '../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Payments/payment_settings.php';
if (!isActionAccessible($guid, $connection2, '/modules/Payments/payment_settings.php')) {
    header("Location: {$URL}&return=error0"); exit;
}

$settings = [
    'stripePublishableKey' => trim($_POST['stripePublishableKey'] ?? ''),
    'stripeSecretKey'      => trim($_POST['stripeSecretKey'] ?? ''),
    'stripeWebhookSecret'  => trim($_POST['stripeWebhookSecret'] ?? ''),
    'currency'             => strtoupper(trim($_POST['currency'] ?? 'EUR')),
    'paymentEmailNotify'   => $_POST['paymentEmailNotify'] ?? 'Y',
];

foreach ($settings as $name => $value) {
    $pdo->update(
        "UPDATE gibbonSetting SET value = :value WHERE scope = 'Payments' AND name = :name",
        ['value' => $value, 'name' => $name]
    );
}

header("Location: {$URL}&return=success0");
exit;
