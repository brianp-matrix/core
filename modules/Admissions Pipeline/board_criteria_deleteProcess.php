<?php
/*
Admissions Pipeline — board_criteria_deleteProcess.php
Deletes a scoring criteria record (and cascades to scores).
*/

use Gibbon\Module\AdmissionsPipeline\Domain\ScoringGateway;

require __DIR__ . '/../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/board_criteria.php';

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/board_criteria.php')) {
    header("Location: {$URL}&return=error0");
    exit;
}

$criteriaID = intval($_POST['admissionsPipelineScoringCriteriaID'] ?? 0);

if ($criteriaID < 1) {
    header("Location: {$URL}&return=error1");
    exit;
}

$gateway = $container->get(ScoringGateway::class);
$record  = $gateway->getByID($criteriaID);

if (empty($record)) {
    header("Location: {$URL}&return=error3");
    exit;
}

// Remove any existing scores for this criteria first
$pdo->delete(
    "DELETE FROM admissionsPipelineReviewScore WHERE admissionsPipelineScoringCriteriaID = :id",
    ['id' => $criteriaID]
);

$deleted = $gateway->delete($criteriaID);

header("Location: {$URL}&return=" . ($deleted ? 'success1' : 'error2'));
exit;
