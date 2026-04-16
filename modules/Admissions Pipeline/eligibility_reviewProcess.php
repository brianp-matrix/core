<?php
/*
Admissions Pipeline — eligibility_reviewProcess.php
Staff approves or rejects an eligibility submission.
*/

use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ActivityGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\EligibilitySubmissionGateway;

require __DIR__ . '/../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/eligibility_review.php';

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/eligibility_review.php')) {
    header("Location: $URL&return=error0"); exit;
}

$submissionID = intval($_GET['admissionsPipelineEligibilitySubmissionID'] ?? $_POST['admissionsPipelineEligibilitySubmissionID'] ?? 0);
$leadID       = intval($_GET['admissionsPipelineLeadID'] ?? $_POST['admissionsPipelineLeadID'] ?? 0);
$decision     = $_GET['decision'] ?? $_POST['decision'] ?? '';

if (!$submissionID || !$leadID || !in_array($decision, ['Eligible', 'Ineligible'])) {
    header("Location: $URL&return=error1"); exit;
}

$submissionGateway = $container->get(EligibilitySubmissionGateway::class);
$leadGateway       = $container->get(LeadGateway::class);
$activityGateway   = $container->get(ActivityGateway::class);

$submission = $submissionGateway->getByID($submissionID);
if (empty($submission)) {
    header("Location: $URL&return=error1"); exit;
}

// Update submission
$submissionGateway->update($submissionID, [
    'result'               => $decision,
    'flaggedForReview'     => 'N',
    'gibbonPersonIDReviewer' => $session->get('gibbonPersonID'),
    'timestampReviewed'    => date('Y-m-d H:i:s'),
]);

// Update lead status
$lead = $leadGateway->getByID($leadID);
$previousStatus = $lead['status'] ?? 'Eligibility Pending';
$newStatus = ($decision === 'Eligible') ? 'Eligible' : 'Withdrawn';

$leadGateway->update($leadID, [
    'status'            => $newStatus,
    'timestampModified' => date('Y-m-d H:i:s'),
]);

// Log activity
$reviewerName = $session->get('preferredName') . ' ' . $session->get('surname');
$detail = "Eligibility reviewed by {$reviewerName}. Decision: {$decision}.";
$activityGateway->logActivity($leadID, $session->get('gibbonPersonID'), 'Eligibility', $detail, $previousStatus, $newStatus);

header("Location: $URL&return=success0");
exit;
