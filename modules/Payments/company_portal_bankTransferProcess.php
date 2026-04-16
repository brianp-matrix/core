<?php
/*
Payments module — company_portal_bankTransferProcess.php
Logs a company bank transfer covering multiple students/stages.
*/

use Gibbon\Module\Payments\Domain\PaymentGateway;
use Gibbon\Comms\NotificationSender;

require_once '../../gibbon.php';

$accessID    = $_POST['accessID'] ?? '';
$accessToken = $_POST['token'] ?? '';

$gateway = $container->get(PaymentGateway::class);
$company = $gateway->getCompanyByAccessToken($accessID, $accessToken);

$portalURL = $session->get('absoluteURL') . '/modules/Payments/company_portal.php?accessID=' . urlencode($accessID) . '&token=' . urlencode($accessToken);

if (empty($company)) {
    header("Location: {$portalURL}&return=error5"); exit;
}

$stagesJSON    = $_POST['stages'] ?? '[]';
$stages        = json_decode($stagesJSON, true);
$receiptNumber = trim($_POST['receiptNumber'] ?? '');
$transferDate  = $_POST['transferDate'] ?? '';
$notes         = trim($_POST['notes'] ?? '');
$totalAmount   = (float) ($_POST['amount'] ?? 0);

if (empty($stages) || empty($receiptNumber)) {
    header("Location: {$portalURL}&return=error5"); exit;
}

$companyID   = $company['paymentCompanyID'];
$settingGateway = $container->get(\Gibbon\Domain\System\SettingGateway::class);
$currency    = strtoupper($settingGateway->getSettingByScope('Payments', 'currency') ?: 'EUR');
$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');

$noteText = "Bank transfer on {$transferDate}. Ref: {$receiptNumber}. Company: {$company['name']}.";
if (!empty($notes)) $noteText .= " Notes: {$notes}";

$studentNames = [];

foreach ($stages as $stageStr) {
    $parts = explode('|', $stageStr);
    if (count($parts) !== 3) continue;

    [$personID, $stageID, $feeID] = $parts;

    $stage = $gateway->getStageByID($stageID);
    $fee   = $gateway->getFeeByID($feeID);
    if (empty($stage) || empty($fee)) continue;

    $stageAmount = $stage['fixedAmount'] ? (float) $stage['fixedAmount'] : (float) $fee['feeAmount'] * $stage['percentAmount'] / 100;

    $student = $pdo->selectOne("SELECT preferredName, surname FROM gibbonPerson WHERE gibbonPersonID = :id", ['id' => $personID]);
    if (!empty($student)) {
        $studentNames[] = $student['preferredName'] . ' ' . $student['surname'];
    }

    $gateway->insertTransaction([
        'gibbonPersonID'        => $personID,
        'paymentPlanStageID'    => $stageID,
        'paymentProgrammeFeeID' => $feeID,
        'paymentCompanyID'      => $companyID,
        'amount'                => $stageAmount,
        'currency'              => $currency,
        'status'                => 'Pending',
        'method'                => 'Bank Transfer',
        'receiptNumber'         => $receiptNumber,
        'notes'                 => $noteText,
    ]);
}

// Notify admin
$notificationText = "Company bank transfer from <b>" . htmlspecialchars($company['name']) . "</b>: "
    . $currency . ' ' . number_format($totalAmount, 2)
    . " covering " . count($stages) . " instalment(s) for "
    . implode(', ', array_unique($studentNames))
    . ". Ref: " . htmlspecialchars($receiptNumber);

$actionLink = '/index.php?q=/modules/Payments/company_view.php&paymentCompanyID=' . $companyID;

// Notify the admissions admin
$organisationAdmissions = $settingGateway->getSettingByScope('System', 'organisationAdmissions');
if (!empty($organisationAdmissions)) {
    $notificationSender = $container->get(NotificationSender::class);
    $notificationSender->addNotification($organisationAdmissions, $notificationText, 'Payments', $actionLink);
    $notificationSender->sendNotifications();
}

// Notify staff with Manage Payments permission
$staffToNotify = $pdo->select(
    "SELECT DISTINCT gp.gibbonPersonID
     FROM gibbonPerson gp
     JOIN gibbonPermission perm ON FIND_IN_SET(perm.gibbonRoleID, gp.gibbonRoleIDAll)
     JOIN gibbonAction a ON a.gibbonActionID = perm.gibbonActionID
     JOIN gibbonModule m ON m.gibbonModuleID = a.gibbonModuleID
     WHERE m.name = 'Payments' AND a.name = 'Manage Payments'
       AND gp.status = 'Full'
     LIMIT 10"
)->fetchAll(\PDO::FETCH_COLUMN);

$notificationSender = $container->get(NotificationSender::class);
foreach ($staffToNotify as $staffID) {
    $notificationSender->addNotification($staffID, $notificationText, 'Payments', $actionLink);
}
$notificationSender->sendNotifications();

header("Location: {$portalURL}&return=success1");
exit;
