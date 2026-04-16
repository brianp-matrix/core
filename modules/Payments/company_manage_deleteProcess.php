<?php
use Gibbon\Module\Payments\Domain\PaymentGateway;
require_once '../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Payments/company_manage.php';
if (!isActionAccessible($guid, $connection2, '/modules/Payments/company_manage.php')) {
    header("Location: {$URL}&return=error0"); exit;
}

$companyID = $_POST['paymentCompanyID'] ?? '';
$container->get(PaymentGateway::class)->deleteCompany($companyID);

header("Location: {$URL}&return=success0");
exit;
