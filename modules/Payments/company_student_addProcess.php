<?php
use Gibbon\Module\Payments\Domain\PaymentGateway;
require_once '../../gibbon.php';

$companyID = $_POST['paymentCompanyID'] ?? '';
$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Payments/company_view.php&paymentCompanyID=' . $companyID;

if (!isActionAccessible($guid, $connection2, '/modules/Payments/company_manage.php')) {
    header("Location: {$URL}&return=error0"); exit;
}

$gibbonPersonID = $_POST['gibbonPersonID'] ?? '';
$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$notes = trim($_POST['notes'] ?? '');

$gateway = $container->get(PaymentGateway::class);
$gateway->addStudentToCompany($companyID, $gibbonPersonID, $gibbonSchoolYearID, $notes);

header("Location: {$URL}&return=success0");
exit;
