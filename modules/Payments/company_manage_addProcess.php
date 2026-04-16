<?php
use Gibbon\Module\Payments\Domain\PaymentGateway;
require_once '../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Payments/company_manage.php';
if (!isActionAccessible($guid, $connection2, '/modules/Payments/company_manage.php')) {
    header("Location: {$URL}&return=error0"); exit;
}

$gateway = $container->get(PaymentGateway::class);

$id = $gateway->insertCompany([
    'name'        => trim($_POST['name'] ?? ''),
    'contactName' => trim($_POST['contactName'] ?? ''),
    'email'       => trim($_POST['email'] ?? ''),
    'phone'       => trim($_POST['phone'] ?? ''),
    'address'     => trim($_POST['address'] ?? ''),
    'notes'       => trim($_POST['notes'] ?? ''),
    'active'      => $_POST['active'] ?? 'Y',
    'accessID'    => $gateway->generateAccessID(),
    'accessToken' => $gateway->generateAccessToken(),
]);

header("Location: {$URL}&return=" . ($id ? 'success0' : 'error2'));
exit;
