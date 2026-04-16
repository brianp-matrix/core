<?php
/*
Admissions Pipeline — docs_lead_uploadProcess.php
Handles both staff and applicant uploads. Caller is identified by session role.
*/

use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentTemplateGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ActivityGateway;
use Gibbon\Module\AdmissionsPipeline\DocumentHelper;

require __DIR__ . '/../../gibbon.php';

$leadID     = intval($_POST['admissionsPipelineLeadID']           ?? 0);
$templateID = intval($_POST['admissionsPipelineDocumentTemplateID'] ?? 0);
$isApplicant = !empty($_POST['applicantUpload']); // set by applicant form

$baseURL = $session->get('absoluteURL');
$backURL = $isApplicant
    ? $baseURL . '/modules/Admissions Pipeline/leads_applicant_view.php'
    : $baseURL . '/index.php?q=/modules/Admissions Pipeline/docs_lead.php&admissionsPipelineLeadID=' . $leadID;

// Auth check
if ($isApplicant) {
    // Applicant uploads: verify via token in session or POST
    $token = $_POST['token'] ?? '';
    if (empty($token)) {
        header("Location: $backURL&return=error0"); exit;
    }
    $lead = $container->get(LeadGateway::class)->getLeadByToken($token);
    if (empty($lead) || $lead['admissionsPipelineLeadID'] != $leadID) {
        header("Location: $backURL&token=$token&return=error0"); exit;
    }
    $backURL .= '?token=' . urlencode($token);
} else {
    if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_lead.php')) {
        header("Location: $backURL&return=error0"); exit;
    }
}

if (!$leadID || !$templateID) {
    header("Location: $backURL&return=error1"); exit;
}

$tpl = $container->get(DocumentTemplateGateway::class)->getByID($templateID);
if (empty($tpl)) {
    header("Location: $backURL&return=error1"); exit;
}

// Validate upload
$file = $_FILES['docfile'] ?? null;
if (empty($file)) {
    header("Location: $backURL&return=error5"); exit;
}

$validationError = DocumentHelper::validateUpload($file, $tpl);
if ($validationError) {
    // Store error in session for display
    $session->set('uploadError', $validationError);
    header("Location: $backURL&return=error5"); exit;
}

// Resolve upload directory
$uploadPath = $container->get(SettingGateway::class)->getSettingByScope('Admissions Pipeline', 'documentUploadPath') ?: '/uploads/admissions-pipeline/';
$uploadDir  = DocumentHelper::resolveUploadDir($session->get('absolutePath'), $uploadPath);

// Generate safe stored filename and move file
$storedFilename   = DocumentHelper::generateFilename($leadID, $templateID, $file['name']);
$destinationPath  = $uploadDir . $storedFilename;

if (!move_uploaded_file($file['tmp_name'], $destinationPath)) {
    error_log('Admissions Pipeline: failed to move uploaded file to ' . $destinationPath);
    header("Location: $backURL&return=error5"); exit;
}

$docGateway  = $container->get(DocumentGateway::class);
$existing    = $docGateway->getDocumentByLeadAndTemplate($leadID, $templateID);
$staffNotes  = trim($_POST['staffNotes'] ?? '');
$now         = date('Y-m-d H:i:s');

// Delete old file from disk if replacing
if ($existing && !empty($existing['filename'])) {
    $oldPath = $uploadDir . $existing['filename'];
    if (file_exists($oldPath)) {
        unlink($oldPath);
    }
}

$newStatus = $isApplicant ? 'Uploaded' : 'Received';
$personID  = $isApplicant ? null : $session->get('gibbonPersonID');

$docData = [
    'admissionsPipelineLeadID'             => $leadID,
    'admissionsPipelineDocumentTemplateID' => $templateID,
    'status'               => $newStatus,
    'filename'             => $storedFilename,
    'originalFilename'     => $file['name'],
    'fileSizeKB'           => (int) ceil($file['size'] / 1024),
    'mimeType'             => $file['type'],
    'staffNotes'           => $staffNotes,
    'rejectionReason'      => null, // clear any previous rejection
    'gibbonPersonIDUploaded' => $personID,
    'timestampUploaded'    => $now,
    'timestampReviewed'    => null,
    'gibbonPersonIDReviewed' => null,
];

if ($existing) {
    $saved = $docGateway->update($existing['admissionsPipelineDocumentID'], $docData);
} else {
    $docData['timestampCreated'] = $now;
    $saved = $docGateway->insert($docData);
}

if (!$saved) {
    // Orphaned file — clean up
    unlink($destinationPath);
    header("Location: $backURL&return=error6"); exit;
}

// Log activity
$uploaderLabel = $isApplicant ? 'Applicant' : ($session->get('preferredName') . ' ' . $session->get('surname'));
$container->get(ActivityGateway::class)->logActivity(
    $leadID,
    $isApplicant ? null : $session->get('gibbonPersonID'),
    'Note',
    $uploaderLabel . ' uploaded document: ' . $tpl['name'] . ' (' . $file['name'] . ').'
);

header("Location: $backURL&return=success1");
exit;
