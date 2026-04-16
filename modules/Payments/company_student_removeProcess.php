<?php
use Gibbon\Module\Payments\Domain\PaymentGateway;
require_once '../../gibbon.php';

$companyID = $_GET['paymentCompanyID'] ?? '';
$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Payments/company_view.php&paymentCompanyID=' . $companyID;

if (!isActionAccessible($guid, $connection2, '/modules/Payments/company_manage.php')) {
    header("Location: {$URL}&return=error0"); exit;
}

$paymentCompanyStudentID = $_GET['paymentCompanyStudentID'] ?? '';
$container->get(PaymentGateway::class)->removeStudentFromCompany($paymentCompanyStudentID);

header("Location: {$URL}&return=success0");
exit;
