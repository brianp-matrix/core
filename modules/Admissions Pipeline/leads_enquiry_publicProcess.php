<?php
/*
Admissions Pipeline — leads_enquiry_publicProcess.php
Processes public web enquiry form submission.
Creates a web enquiry record, auto-creates a lead, and links them.
*/

use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\WebEnquiryGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ActivityGateway;

// Basic honeypot / rate limiting guard
if (!empty($_POST['website'])) { // Hidden honeypot field
    http_response_code(200);
    exit;
}

$surname       = trim(strip_tags($_POST['surname']      ?? ''));
$preferredName = trim(strip_tags($_POST['preferredName'] ?? ''));
$email         = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$phone         = trim(strip_tags($_POST['phone']        ?? ''));
$programme     = trim(strip_tags($_POST['programme']    ?? ''));
$message       = trim(strip_tags($_POST['message']      ?? ''));
$ipAddress     = $_SERVER['REMOTE_ADDR'] ?? '';

if (empty($surname) || empty($preferredName) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo '<p style="color:red;font-family:sans-serif">Please fill in all required fields and provide a valid email address. <a href="javascript:history.back()">Go back</a></p>';
    exit;
}

$enquiryGateway = $container->get(WebEnquiryGateway::class);
$leadGateway    = $container->get(LeadGateway::class);
$settingGateway = $container->get(SettingGateway::class);

// 1. Create the web enquiry record (stores the token for tracking)
$result = $enquiryGateway->createEnquiry([
    'surname'       => $surname,
    'preferredName' => $preferredName,
    'email'         => $email,
    'phone'         => $phone,
    'programme'     => $programme,
    'message'       => $message,
    'ipAddress'     => $ipAddress,
]);

$enquiryID = $result['id'] ?? null;
$token     = $result['token'] ?? '';

// 2. Auto-create a lead from this enquiry so the tracking link works immediately
$gibbonSchoolYearID = $pdo->selectOne(
    "SELECT gibbonSchoolYearID FROM gibbonSchoolYear WHERE status = 'Current'"
) ?: '';

$leadID = $leadGateway->insert([
    'gibbonSchoolYearID'    => $gibbonSchoolYearID,
    'gibbonPersonIDOwner'   => null,
    'gibbonPersonIDCreated' => null,
    'status'                => 'New',
    'source'                => 'Web Enquiry',
    'surname'               => $surname,
    'firstName'             => $preferredName,
    'preferredName'         => $preferredName,
    'email'                 => $email,
    'phone'                 => $phone,
    'programmeInterest'     => $programme,
    'notes'                 => $message,
    'timestampCreated'      => date('Y-m-d H:i:s'),
]);

// 3. Link the enquiry to the lead
if ($leadID && $enquiryID) {
    $enquiryGateway->linkToLead($enquiryID, $leadID);

    $container->get(ActivityGateway::class)->logActivity(
        $leadID,
        null,
        'Note',
        'Lead auto-created from public web enquiry.'
    );
}

// 4. Build tracking URL
$tokenAccess = $settingGateway->getSettingByScope('Admissions Pipeline', 'applicantTokenAccess') === 'Y';
$absoluteURL = $session->get('absoluteURL') ?: '';
$trackingURL = ($tokenAccess && $token && $absoluteURL)
    ? $absoluteURL . '/modules/' . rawurlencode('Admissions Pipeline') . '/leads_applicant_view.php?token=' . urlencode($token)
    : null;

// 5. Send confirmation email to prospect
$subject = 'We have received your enquiry';
$body    = "Dear {$preferredName},\n\nThank you for your enquiry. A member of our admissions team will be in touch shortly.\n\n";
if ($trackingURL) {
    $body .= "You can check the status of your enquiry at any time using this link:\n{$trackingURL}\n\n";
}
$body .= "Kind regards,\nAdmissions Team";

$orgEmail = $session->get('organisationEmail') ?: 'admissions@school.edu';
@mail($email, $subject, $body, "From: {$orgEmail}");

// 6. Notify admissions staff if setting enabled
$notifyOwner = $settingGateway->getSettingByScope('Admissions Pipeline', 'notifyOwnerOnEnquiry') === 'Y';
if ($notifyOwner) {
    $staffEmail = $session->get('organisationAdmissionsEmail') ?: $session->get('organisationEmail');
    if ($staffEmail) {
        $staffSubject = 'New admissions enquiry from ' . $preferredName . ' ' . $surname;
        $staffBody    = "A new web enquiry has been submitted and a lead has been auto-created.\n\n"
            . "Name: {$preferredName} {$surname}\nEmail: {$email}\nPhone: {$phone}\nProgramme: {$programme}\n\nMessage:\n{$message}\n\n"
            . "View this lead in the pipeline:\n" . $absoluteURL . '/index.php?q=' . urlencode('/modules/Admissions Pipeline/leads_manage.php');
        @mail($staffEmail, $staffSubject, $staffBody, "From: {$orgEmail}");
    }
}

// 7. Show thank you page
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Enquiry received</title>
<style>body{font-family:system-ui,sans-serif;max-width:480px;margin:80px auto;padding:0 20px;text-align:center;color:#1f2937} a{color:#2563EB}</style>
</head>
<body>
<h2>Thank you, <?= htmlspecialchars($preferredName) ?>!</h2>
<p>Your enquiry has been received. A member of our admissions team will be in touch shortly.</p>
<?php if ($trackingURL): ?>
<p>You can <a href="<?= htmlspecialchars($trackingURL) ?>">track the status of your enquiry</a> at any time.</p>
<?php endif; ?>
</body>
</html>
<?php
exit;
