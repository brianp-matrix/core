<?php
/*
Admissions Pipeline — leads_statusProcess.php
Handles quick status change from the lead view page.
*/

use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ActivityGateway;

require __DIR__ . '/../../gibbon.php';

$leadID = intval($_POST['admissionsPipelineLeadID'] ?? 0);
$URL    = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/leads_manage_view.php&admissionsPipelineLeadID=' . $leadID;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/leads_manage.php') || !$leadID) {
    header("Location: $URL&return=error0"); exit;
}

$leadGateway     = $container->get(LeadGateway::class);
$activityGateway = $container->get(ActivityGateway::class);

$lead      = $leadGateway->getLeadByID($leadID);
$newStatus = $_POST['status']     ?? '';
$note      = trim($_POST['statusNote'] ?? '');

$validStatuses = ['New','Contacted','Interested','Visit/Interview','Applied','Withdrawn'];
if (empty($lead) || !in_array($newStatus, $validStatuses)) {
    header("Location: $URL&return=error5"); exit;
}

$oldStatus = $lead['status'];
$updated   = $leadGateway->update($leadID, [
    'status'            => $newStatus,
    'timestampModified' => date('Y-m-d H:i:s'),
]);

if (!$updated) {
    header("Location: $URL&return=error5"); exit;
}

$detail = 'Status changed from ' . $oldStatus . ' to ' . $newStatus . '.';
if ($note) {
    $detail .= ' ' . $note;
}

$activityGateway->logActivity($leadID, $session->get('gibbonPersonID'), 'Status Change', $detail, $oldStatus, $newStatus);

header("Location: $URL&return=success1");
exit;
