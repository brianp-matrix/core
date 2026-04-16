<?php
/*
Admissions Pipeline — eligibility_check_publicProcess.php
Evaluates eligibility responses, applies review mode logic, updates lead status.
*/

use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ActivityGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\EligibilityCriteriaGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\EligibilitySubmissionGateway;
use Gibbon\Module\AdmissionsPipeline\EligibilityEvaluator;

$token  = trim($_POST['token'] ?? '');
$leadID = intval($_POST['admissionsPipelineLeadID'] ?? 0);
$responses = $_POST['criteria'] ?? [];

if (empty($token) || !$leadID || empty($responses)) {
    echo '<p style="color:red;font-family:sans-serif">Invalid submission. <a href="javascript:history.back()">Go back</a></p>';
    exit;
}

$settingGateway    = $container->get(SettingGateway::class);
$leadGateway       = $container->get(LeadGateway::class);
$activityGateway   = $container->get(ActivityGateway::class);
$criteriaGateway   = $container->get(EligibilityCriteriaGateway::class);
$submissionGateway = $container->get(EligibilitySubmissionGateway::class);

// Verify lead exists and matches token
$lead = $leadGateway->getLeadByToken($token);
if (empty($lead) || (int) $lead['admissionsPipelineLeadID'] !== $leadID) {
    echo '<p style="color:red;font-family:sans-serif">Invalid link. Please use the link from your confirmation email.</p>';
    exit;
}

$programme = $lead['programmeInterest'] ?? '';

// Load criteria
$criteria = $criteriaGateway->getActiveCriteriaForProgramme($programme);
if (empty($criteria)) {
    echo '<p style="font-family:sans-serif">No eligibility criteria are configured. You may proceed to the application.</p>';
    exit;
}

// Determine review mode: per-form override > global setting
$reviewMode = 'self';
if (!empty($lead['gibbonFormID'])) {
    $formRow = $pdo->selectOne("SELECT config FROM gibbonForm WHERE gibbonFormID = :id", ['id' => $lead['gibbonFormID']]);
    $formConfig = json_decode($formRow['config'] ?? '{}', true) ?: [];
    if (!empty($formConfig['eligibilityReviewMode'])) {
        $reviewMode = $formConfig['eligibilityReviewMode'];
    }
}
if ($reviewMode === 'self') {
    $reviewMode = $settingGateway->getSettingByScope('Admissions Pipeline', 'eligibilityReviewMode') ?: 'self';
}

// Evaluate
$evaluator = new EligibilityEvaluator();
$evaluation = $evaluator->evaluate($criteria, $responses);

// Determine final result based on review mode
$result          = $evaluation['overall']; // 'Eligible' or 'Ineligible'
$flaggedForReview = 'N';
$leadStatus      = 'Eligible';

switch ($reviewMode) {
    case 'admin':
        // All submissions go to review regardless of auto-evaluation
        $result     = 'Review Required';
        $leadStatus = 'Eligibility Pending';
        break;

    case 'spot-check':
        if ($result === 'Eligible') {
            $spotCheckRate = (int) ($settingGateway->getSettingByScope('Admissions Pipeline', 'eligibilitySpotCheckRate') ?: 10);
            if (random_int(0, 100) < $spotCheckRate) {
                $result          = 'Review Required';
                $flaggedForReview = 'Y';
                $leadStatus      = 'Eligibility Pending';
            }
        } else {
            // Ineligible always goes to review in spot-check mode
            $result     = 'Review Required';
            $leadStatus = 'Eligibility Pending';
        }
        break;

    case 'self':
    default:
        if ($result === 'Ineligible') {
            $leadStatus = 'Interested'; // Stay at Interested if they fail
        }
        break;
}

// Save submission
$submissionID = $submissionGateway->insert([
    'admissionsPipelineLeadID' => $leadID,
    'gibbonFormID'             => $lead['gibbonFormID'] ?? null,
    'responses'                => json_encode($responses),
    'result'                   => $result,
    'reviewMode'               => $reviewMode,
    'flaggedForReview'         => $flaggedForReview,
    'timestampCreated'         => date('Y-m-d H:i:s'),
]);

// Update lead status
$previousStatus = $lead['status'];
$leadGateway->update($leadID, [
    'status'            => $leadStatus,
    'timestampModified' => date('Y-m-d H:i:s'),
]);

// Log activity
$detail = "Eligibility self-assessment submitted. Result: {$result} (mode: {$reviewMode}).";
$activityGateway->logActivity($leadID, null, 'Eligibility', $detail, $previousStatus, $leadStatus);

// Auto-convert if eligible and setting enabled
if ($result === 'Eligible') {
    $autoConvert = $settingGateway->getSettingByScope('Admissions Pipeline', 'eligibilityAutoConvert') === 'Y';
    if ($autoConvert) {
        // Trigger conversion — reuse the conversion logic
        $_POST['admissionsPipelineLeadID'] = $leadID;
        $_POST['conversionNote'] = 'Auto-converted after passing eligibility check.';
        // We don't include/require the process file directly here to avoid auth checks.
        // Instead, we mark the lead and the admin can complete conversion, or
        // implement inline conversion:
        $activityGateway->logActivity($leadID, null, 'Note', 'Lead marked for auto-conversion after eligibility pass.');
    }
}

// Show result page
$orgName = $session->get('organisationName') ?: '';
$isEligible   = ($result === 'Eligible');
$isUnderReview = ($result === 'Review Required' || $result === 'Pending');

?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Eligibility Result — <?= htmlspecialchars($orgName) ?></title>
<style>
  body{font-family:system-ui,sans-serif;max-width:480px;margin:80px auto;padding:0 20px;text-align:center;color:#1f2937}
  a{color:#2563EB}
  .badge{display:inline-block;padding:4px 12px;border-radius:6px;font-weight:500;font-size:14px;}
  .pass{background:#d1fae5;color:#065f46;}
  .fail{background:#fee2e2;color:#991b1b;}
  .review{background:#fef3c7;color:#92400e;}
</style>
</head>
<body>
<h2>Eligibility Check Complete</h2>

<?php if ($isEligible): ?>
<p>Your eligibility result: <span class="badge pass">Eligible</span></p>
<p>Congratulations! You meet the eligibility criteria. You will receive further instructions by email to proceed with your formal application.</p>

<?php elseif ($isUnderReview): ?>
<p>Your eligibility result: <span class="badge review">Under Review</span></p>
<p>Your responses have been submitted for review by our admissions team. We will contact you with the outcome.</p>

<?php else: ?>
<p>Your eligibility result: <span class="badge fail">Not Eligible</span></p>
<p>Unfortunately, based on your responses you do not currently meet the eligibility criteria for this programme. Please contact our admissions team if you have questions.</p>
<?php endif; ?>

</body>
</html>
<?php
exit;
