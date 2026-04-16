<?php
use Gibbon\Module\Payments\Domain\PaymentGateway;
require_once '../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Payments/fee_manage.php';
if (!isActionAccessible($guid, $connection2, '/modules/Payments/fee_manage.php')) {
    header("Location: {$URL}&return=error0"); exit;
}

$gateway = $container->get(PaymentGateway::class);
$currency = $container->get(\Gibbon\Domain\System\SettingGateway::class)->getSettingByScope('Payments', 'currency') ?: 'EUR';

$id = $gateway->insertFee([
    'gibbonSchoolYearID' => $_POST['gibbonSchoolYearID'] ?? '',
    'programme'          => $_POST['programme'] ?? '',
    'name'               => trim($_POST['name'] ?? ''),
    'feeAmount'          => (float) ($_POST['feeAmount'] ?? 0),
    'currency'           => $currency,
    'description'        => trim($_POST['description'] ?? ''),
    'active'             => $_POST['active'] ?? 'Y',
]);

header("Location: {$URL}&return=" . ($id ? 'success0' : 'error2'));
exit;
