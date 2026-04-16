<?php
// Stripe redirects here on cancel — just redirect back to my_payments
require_once '../../gibbon.php';
header("Location: " . $session->get('absoluteURL') . '/index.php?q=/modules/Payments/my_payments.php&return=error5');
exit;
