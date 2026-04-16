<?php
/*
Admissions Pipeline — docs_lead_reviewProcess.php
*/

use Gibbon\Module\AdmissionsPipeline\Domain\DocumentGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ActivityGateway;

require __DIR__ . '/../../gibbon.php';

$docID  = intval($_POST['admissionsPipelineDocumentID'] ?? 0);
$leadID = intval($_POST['admissionsPipelineLeadID']     ?? 0);
$URL    = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/docs_lead.php&admissionsPipelineLeadID=' . $leadID;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_lead.php') || !$docID || !$leadID) {
    header("Location: $URL&return=error0"); exit;
}

$newStatus       = $_POST['status']          ?? '';
$rejectionReason = trim($_POST['rejectionReason'] ?? '');
$staffNotes      = trim($_POST['staffNotes']      ?? '');

$validStatuses = ['Received', 'Verified', 'Rejected'];
if (!in_array($newStatus, $validStatuses)) {
    header("Location: $URL&return=error1"); exit;
}

if ($newStatus === 'Rejected' && empty($rejectionReason)) {
    header("Location: $URL&return=error1"); exit;
}

$docGateway = $container->get(DocumentGateway::class);
$doc        = $docGateway->getByID($docID);

if (empty($doc)) {
    header("Location: $URL&return=error1"); exit;
}

$docGateway->update($docID, [
    'status'                 => $newStatus,
    'rejectionReason'        => $newStatus === 'Rejected' ? $rejectionReason : null,
    'staffNotes'             => $staffNotes,
    'gibbonPersonIDReviewed' => $session->get('gibbonPersonID'),
    'timestampReviewed'      => date('Y-m-d H:i:s'),
]);

// Fetch template name for activity log
$tplName = $pdo->selectOne(
    "SELECT name FROM admissionsPipelineDocumentTemplate WHERE admissionsPipelineDocumentTemplateID = :id",
    ['id' => $doc['admissionsPipelineDocumentTemplateID']]
)['name'] ?? 'document';

$detail = 'Document "' . $tplName . '" marked as ' . $newStatus . '.';
if ($newStatus === 'Rejected' && $rejectionReason) {
    $detail .= ' Reason: ' . $rejectionReason;
}

$container->get(ActivityGateway::class)->logActivity(
    $leadID,
    $session->get('gibbonPersonID'),
    'Note',
    $detail
);

header("Location: $URL&return=success0");
exit;
