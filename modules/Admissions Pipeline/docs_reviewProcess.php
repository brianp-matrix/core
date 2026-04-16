<?php
/*
Admissions Pipeline — docs_reviewProcess.php
*/
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ActivityGateway;
require __DIR__ . '/../../gibbon.php';

$docID  = intval($_POST['admissionsPipelineDocumentID'] ?? 0);
$leadID = intval($_POST['admissionsPipelineLeadID']     ?? 0);
$URL    = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/docs_manage.php&admissionsPipelineLeadID=' . $leadID;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_manage.php')) {
    header("Location: $URL&return=error0"); exit;
}

$status          = $_POST['status']          ?? '';
$rejectionReason = trim($_POST['rejectionReason'] ?? '');
$staffNotes      = trim($_POST['staffNotes']      ?? '');
$validStatuses   = ['Received', 'Verified', 'Rejected'];

if (!in_array($status, $validStatuses)) {
    header("Location: $URL&return=error1"); exit;
}

if ($status === 'Rejected' && empty($rejectionReason)) {
    header("Location: $URL&return=error1"); exit;
}

$documentGateway = $container->get(DocumentGateway::class);
$activityGateway = $container->get(ActivityGateway::class);
$doc             = $documentGateway->getDocumentByID($docID);

if (empty($doc)) { header("Location: $URL&return=error1"); exit; }

$documentGateway->updateDocumentStatus(
    $docID, $status,
    $session->get('gibbonPersonID'),
    $staffNotes ?: null,
    $status === 'Rejected' ? $rejectionReason : null
);

$activityGateway->logActivity(
    $leadID,
    $session->get('gibbonPersonID'),
    'Note',
    'Document "' . $doc['typeName'] . '" marked as ' . $status
    . ($status === 'Rejected' ? ': ' . $rejectionReason : '') . '.'
);

header("Location: $URL&return=success0");
exit;
