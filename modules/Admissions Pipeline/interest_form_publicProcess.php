<?php
/*
Admissions Pipeline — interest_form_publicProcess.php
Processes public interest form submission.
Creates a lead with source='Interest Form' and links to the gibbonFormID.
*/

use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ActivityGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\WebEnquiryGateway;

// Honeypot check
if (!empty($_POST['website'])) {
    http_response_code(200);
    exit;
}

$surname       = trim(strip_tags($_POST['surname']       ?? ''));
$preferredName = trim(strip_tags($_POST['preferredName']  ?? ''));
$email         = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$phone         = trim(strip_tags($_POST['phone']          ?? ''));
$programme     = trim(strip_tags($_POST['programme']      ?? ''));
$message       = trim(strip_tags($_POST['message']        ?? ''));
$dateOfBirth   = trim(strip_tags($_POST['dateOfBirth']    ?? ''));
$nationality   = trim(strip_tags($_POST['nationality']    ?? ''));
$gibbonFormID  = intval($_POST['gibbonFormID'] ?? 0);

if (empty($surname) || empty($preferredName) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo '<p style="color:red;font-family:sans-serif">Please fill in all required fields and provide a valid email address. <a href="javascript:history.back()">Go back</a></p>';
    exit;
}

$settingGateway  = $container->get(SettingGateway::class);
$leadGateway     = $container->get(LeadGateway::class);
$activityGateway = $container->get(ActivityGateway::class);

// Load form config for source label
$formConfig = [];
if ($gibbonFormID) {
    $formRow = $pdo->selectOne("SELECT config FROM gibbonForm WHERE gibbonFormID = :id", ['id' => $gibbonFormID]);
    $formConfig = json_decode($formRow['config'] ?? '{}', true) ?: [];
}

$sourceLabel = $formConfig['sourceLabel'] ?? '';

// Use the form's fixed programme if set
if (empty($programme) && !empty($formConfig['programme'])) {
    $programme = $formConfig['programme'];
}

// 1. Create a web enquiry record (for token-based tracking)
$enquiryGateway = $container->get(WebEnquiryGateway::class);
$result = $enquiryGateway->createEnquiry([
    'surname'       => $surname,
    'preferredName' => $preferredName,
    'email'         => $email,
    'phone'         => $phone,
    'programme'     => $programme,
    'message'       => $message,
    'ipAddress'     => $_SERVER['REMOTE_ADDR'] ?? '',
]);

$enquiryID = $result['id'] ?? null;
$token     = $result['token'] ?? '';

// 2. Create lead
$gibbonSchoolYearID = $pdo->selectOne(
    "SELECT gibbonSchoolYearID FROM gibbonSchoolYear WHERE status = 'Current'"
) ?: '';

$leadID = $leadGateway->insert([
    'gibbonSchoolYearID'    => $gibbonSchoolYearID,
    'gibbonPersonIDOwner'   => null,
    'gibbonPersonIDCreated' => null,
    'status'                => 'New',
    'source'                => 'Interest Form',
    'gibbonFormID'          => $gibbonFormID ?: null,
    'surname'               => $surname,
    'firstName'             => $preferredName,
    'preferredName'         => $preferredName,
    'email'                 => $email,
    'phone'                 => $phone,
    'dateOfBirth'           => $dateOfBirth ?: null,
    'nationality'           => $nationality,
    'programmeInterest'     => $programme,
    'notes'                 => $message,
    'timestampCreated'      => date('Y-m-d H:i:s'),
]);

// 3. Link enquiry to lead
if ($leadID && $enquiryID) {
    $enquiryGateway->linkToLead($enquiryID, $leadID);

    $detail = 'Lead auto-created from interest form'
        . ($sourceLabel ? " ({$sourceLabel})" : '')
        . '.';
    $activityGateway->logActivity($leadID, null, 'Note', $detail);
}

// 4. Build tracking URL
$tokenAccess = $settingGateway->getSettingByScope('Admissions Pipeline', 'applicantTokenAccess') === 'Y';
$absoluteURL = $session->get('absoluteURL') ?: '';
$trackingURL = ($tokenAccess && $token && $absoluteURL)
    ? $absoluteURL . '/modules/' . rawurlencode('Admissions Pipeline') . '/leads_applicant_view.php?token=' . urlencode($token)
    : null;

// 5. Send confirmation email
$orgEmail = $session->get('organisationEmail') ?: 'admissions@school.edu';
$subject  = 'We have received your interest registration';
$body     = "Dear {$preferredName},\n\nThank you for registering your interest. A member of our admissions team will be in touch shortly.\n\n";
if ($trackingURL) {
    $body .= "You can check the status of your enquiry at any time using this link:\n{$trackingURL}\n\n";
}
$body .= "Kind regards,\nAdmissions Team";
@mail($email, $subject, $body, "From: {$orgEmail}");

// 6. Notify staff
$notifyOwner = $settingGateway->getSettingByScope('Admissions Pipeline', 'notifyOwnerOnEnquiry') === 'Y';
if ($notifyOwner) {
    $staffEmail = $session->get('organisationAdmissionsEmail') ?: $session->get('organisationEmail');
    if ($staffEmail) {
        $formName = $pdo->selectOne("SELECT name FROM gibbonForm WHERE gibbonFormID = :id", ['id' => $gibbonFormID])['name'] ?? 'Interest Form';
        $staffSubject = 'New interest registration from ' . $preferredName . ' ' . $surname;
        $staffBody    = "A new interest registration has been submitted via \"{$formName}\".\n\n"
            . "Name: {$preferredName} {$surname}\nEmail: {$email}\nPhone: {$phone}\nProgramme: {$programme}\n"
            . ($message ? "\nMessage:\n{$message}\n" : '')
            . "\nView this lead in the pipeline:\n" . $absoluteURL . '/index.php?q=' . urlencode('/modules/Admissions Pipeline/leads_manage.php');
        @mail($staffEmail, $staffSubject, $staffBody, "From: {$orgEmail}");
    }
}

// 7. Thank you page
$orgName = $session->get('organisationName') ?: '';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Interest registered — <?= htmlspecialchars($orgName) ?></title>
<style>body{font-family:system-ui,sans-serif;max-width:480px;margin:80px auto;padding:0 20px;text-align:center;color:#1f2937} a{color:#2563EB}</style>
</head>
<body>
<h2>Thank you, <?= htmlspecialchars($preferredName) ?>!</h2>
<p>Your interest has been registered. A member of our admissions team will be in touch shortly.</p>
<?php if ($trackingURL): ?>
<p>You can <a href="<?= htmlspecialchars($trackingURL) ?>">track the status of your application</a> at any time.</p>
<?php endif; ?>
</body>
</html>
<?php
exit;
