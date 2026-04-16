<?php
/*
Admissions Pipeline — ratification_process.php
Processes a ratification decision (Ratified / Rejected / Deferred).
*/

use Gibbon\Module\AdmissionsPipeline\Domain\RatificationGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ActivityGateway;

require_once '../../functions.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/ratification.php';

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/ratification.php')) {
    header("Location: $URL&return=error0");
    exit;
}

$ratificationID = intval($_POST['admissionsPipelineRatificationID'] ?? 0);
$decision       = $_POST['decision'] ?? '';
$notes          = trim($_POST['notes'] ?? '');

$validDecisions = ['Ratified', 'Rejected', 'Deferred'];
if (!$ratificationID || !in_array($decision, $validDecisions)) {
    header("Location: $URL&return=error1");
    exit;
}

$ratGateway = $container->get(RatificationGateway::class);
$record = $ratGateway->getByID($ratificationID);

if (empty($record)) {
    header("Location: $URL&return=error1");
    exit;
}

$ratGateway->update($ratificationID, [
    'decision'               => $decision,
    'status'                 => $decision,
    'notes'                  => $notes,
    'gibbonPersonIDDecision' => $session->get('gibbonPersonID'),
    'timestampDecision'      => date('Y-m-d H:i:s'),
]);

if (!empty($record['admissionsPipelineLeadID'])) {
    $container->get(ActivityGateway::class)->logActivity(
        $record['admissionsPipelineLeadID'],
        $session->get('gibbonPersonID'),
        'Note',
        'Academic record ratification: ' . $decision . ($notes ? ' — ' . $notes : '') . '.'
    );
}

header("Location: $URL&return=success0");
exit;
