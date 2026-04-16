<?php
/*
Admissions Pipeline — leads_noteProcess.php
*/

use Gibbon\Module\AdmissionsPipeline\Domain\ActivityGateway;

require __DIR__ . '/../../gibbon.php';

$leadID = intval($_POST['admissionsPipelineLeadID'] ?? 0);
$URL    = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/leads_manage_view.php&admissionsPipelineLeadID=' . $leadID;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/leads_manage.php') || !$leadID) {
    header("Location: $URL&return=error0"); exit;
}

$type   = $_POST['activityType'] ?? 'Note';
$detail = trim($_POST['detail']   ?? '');

$validTypes = ['Note','Email','Phone','Visit'];
if (empty($detail) || !in_array($type, $validTypes)) {
    header("Location: $URL&return=error1"); exit;
}

$activityGateway = $container->get(ActivityGateway::class);
$activityGateway->logActivity($leadID, $session->get('gibbonPersonID'), $type, $detail);

header("Location: $URL&return=success2");
exit;
