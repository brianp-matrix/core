<?php
/*
Admissions Pipeline — board_decideProcess.php
Saves the board decision for a lead and logs the activity.
*/

use Gibbon\Module\AdmissionsPipeline\Domain\BoardDecisionGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ScoringGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ActivityGateway;

require __DIR__ . '/../../gibbon.php';

$leadID = intval($_POST['admissionsPipelineLeadID'] ?? 0);
$URL    = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/board_decide.php&admissionsPipelineLeadID=' . $leadID;
$backURL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/board_review_view.php&admissionsPipelineLeadID=' . $leadID;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/board_review.php')) {
    header("Location: {$URL}&return=error0");
    exit;
}

if ($leadID < 1) {
    header("Location: {$URL}&return=error1");
    exit;
}

$validDecisions = ['Pending Review', 'Shortlisted', 'Interview', 'Conditional Offer', 'Unconditional Offer', 'Waitlisted', 'Rejected', 'Enrolled'];
$newDecision    = $_POST['decision'] ?? '';
$conditions     = trim($_POST['conditions'] ?? '');
$notes          = trim($_POST['notes'] ?? '');

if (!in_array($newDecision, $validDecisions)) {
    header("Location: {$URL}&return=error1");
    exit;
}

$leadGateway     = $container->get(LeadGateway::class);
$lead            = $leadGateway->getLeadByID($leadID);

if (empty($lead)) {
    header("Location: {$URL}&return=error1");
    exit;
}

$decisionGateway = $container->get(BoardDecisionGateway::class);
$scoringGateway  = $container->get(ScoringGateway::class);
$activityGateway = $container->get(ActivityGateway::class);
$gibbonPersonID  = $session->get('gibbonPersonID');

// Fetch existing decision to capture previous value
$existing         = $decisionGateway->getDecisionByLeadID($leadID);
$previousDecision = !empty($existing) ? $existing['decision'] : null;

// Recalculate current aggregate score
$agg = $scoringGateway->getAggregateScores($leadID);

// Count distinct reviewers
$reviewerCountRow = $pdo->selectOne(
    "SELECT COUNT(DISTINCT gibbonPersonID) AS cnt
     FROM admissionsPipelineReviewScore
     WHERE admissionsPipelineLeadID = :leadID AND score IS NOT NULL",
    ['leadID' => $leadID]
);
$reviewerCount = $reviewerCountRow['cnt'] ?? 0;

$decisionData = [
    'decision'               => $newDecision,
    'previousDecision'       => $previousDecision,
    'weightedScore'          => $agg['overallWeightedScore'],
    'reviewerCount'          => $reviewerCount,
    'notes'                  => $notes ?: null,
    'conditions'             => ($newDecision === 'Conditional Offer' && !empty($conditions)) ? $conditions : null,
    'gibbonPersonIDDecision' => $gibbonPersonID,
    'timestampDecision'      => date('Y-m-d H:i:s'),
];

$result = $decisionGateway->insertOrUpdateDecision($leadID, $decisionData);

if ($result === false) {
    header("Location: {$URL}&return=error2");
    exit;
}

// Log the decision in the activity log
$detail = sprintf(
    __('Board decision recorded: %s'),
    $newDecision
);
if ($previousDecision && $previousDecision !== $newDecision) {
    $detail = sprintf(
        __('Board decision changed from "%s" to "%s"'),
        $previousDecision,
        $newDecision
    );
}
if (!empty($notes)) {
    $detail .= ' — ' . mb_substr($notes, 0, 100) . (mb_strlen($notes) > 100 ? '…' : '');
}

$activityGateway->logActivity(
    $leadID,
    $gibbonPersonID,
    'Status Change',
    $detail,
    $previousDecision,
    $newDecision
);

header("Location: {$backURL}&return=success0");
exit;
