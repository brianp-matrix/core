<?php
/*
Admissions Pipeline — board_scoreProcess.php
Saves or updates all reviewer scores for a single lead.
Updates the aggregate weighted score on the board decision record.
*/

use Gibbon\Module\AdmissionsPipeline\Domain\ScoringGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\BoardDecisionGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ActivityGateway;

require __DIR__ . '/../../gibbon.php';

$leadID = intval($_POST['admissionsPipelineLeadID'] ?? 0);
$URL    = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/board_score.php&admissionsPipelineLeadID=' . $leadID;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/board_score.php')) {
    header("Location: {$URL}&return=error0");
    exit;
}

if ($leadID < 1) {
    header("Location: {$URL}&return=error1");
    exit;
}

$gibbonPersonID = $session->get('gibbonPersonID');
$scoringGateway = $container->get(ScoringGateway::class);
$leadGateway    = $container->get(LeadGateway::class);
$lead           = $leadGateway->getLeadByID($leadID);

if (empty($lead)) {
    header("Location: {$URL}&return=error1");
    exit;
}

// Get active criteria to iterate over
$activeCriteria = $scoringGateway->getActiveCriteria($lead['programmeInterest']);

$success = true;
foreach ($activeCriteria as $c) {
    $cID     = $c['admissionsPipelineScoringCriteriaID'];
    $scoreKey   = 'score_' . $cID;
    $commentKey = 'comment_' . $cID;

    if (!isset($_POST[$scoreKey])) {
        continue;
    }

    $scoreValue = $_POST[$scoreKey] !== '' ? intval($_POST[$scoreKey]) : null;
    $comment    = trim($_POST[$commentKey] ?? '');

    // Clamp to valid range
    if ($scoreValue !== null) {
        $scoreValue = max(0, min($c['maxScore'], $scoreValue));
    }

    $result = $scoringGateway->upsertScore([
        'admissionsPipelineLeadID'            => $leadID,
        'admissionsPipelineScoringCriteriaID' => $cID,
        'gibbonPersonID'                      => $gibbonPersonID,
        'score'                               => $scoreValue,
        'comment'                             => $comment ?: null,
    ]);

    if ($result === false) {
        $success = false;
    }
}

if (!$success) {
    header("Location: {$URL}&return=error2");
    exit;
}

// Recalculate and store the aggregate weighted score on the board decision
$agg = $scoringGateway->getAggregateScores($leadID);

// Count distinct reviewers who have submitted at least one score
$reviewerCountRow = $pdo->selectOne(
    "SELECT COUNT(DISTINCT gibbonPersonID) AS cnt
     FROM admissionsPipelineReviewScore
     WHERE admissionsPipelineLeadID = :leadID AND score IS NOT NULL",
    ['leadID' => $leadID]
);
$reviewerCount = $reviewerCountRow['cnt'] ?? 0;

$decisionGateway = $container->get(BoardDecisionGateway::class);
$decisionGateway->insertOrUpdateDecision($leadID, [
    'weightedScore' => $agg['overallWeightedScore'],
    'reviewerCount' => $reviewerCount,
]);

// Log activity
$activityGateway = $container->get(ActivityGateway::class);
$activityGateway->logActivity(
    $leadID,
    $gibbonPersonID,
    'Note',
    __('Board review score submitted/updated.')
);

header("Location: {$URL}&return=success0");
exit;
