<?php
/*
Admissions Pipeline — docs_applicant_upload.php
Handles document uploads from the public applicant tracking page.
This file intentionally does NOT end in Process.php to avoid Gibbon's
CSRF validation, since applicants have no Gibbon session.
Authentication is via the applicant's unique token instead.
*/

// Bootstrap Gibbon
require realpath(__DIR__ . '/../../') . '/gibbon.php';

use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentTemplateGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ActivityGateway;
use Gibbon\Module\AdmissionsPipeline\DocumentHelper;

$leadID     = intval($_POST['admissionsPipelineLeadID'] ?? 0);
$templateID = intval($_POST['admissionsPipelineDocumentTemplateID'] ?? 0);
$token      = $_POST['token'] ?? '';

// Build back URL
$baseURL = $session->get('absoluteURL') ?: '';
$backURL = $baseURL . '/modules/' . rawurlencode('Admissions Pipeline') . '/leads_applicant_view.php?token=' . urlencode($token);

// Authenticate via token
if (empty($token)) {
    header("Location: $backURL&return=error0");
    exit;
}

$lead = $container->get(LeadGateway::class)->getLeadByToken($token);
if (empty($lead) || $lead['admissionsPipelineLeadID'] != $leadID) {
    header("Location: $backURL&return=error0");
    exit;
}

if (!$leadID || !$templateID) {
    header("Location: $backURL&return=error1");
    exit;
}

$tpl = $container->get(DocumentTemplateGateway::class)->getByID($templateID);
if (empty($tpl)) {
    header("Location: $backURL&return=error1");
    exit;
}

// Validate upload
$file = $_FILES['docfile'] ?? null;
if (empty($file) || $file['error'] !== UPLOAD_ERR_OK) {
    header("Location: $backURL&return=error5");
    exit;
}

$validationError = DocumentHelper::validateUpload($file, $tpl);
if ($validationError) {
    $session->set('uploadError', $validationError);
    header("Location: $backURL&return=error5");
    exit;
}

// Resolve upload directory
$settingGateway = $container->get(SettingGateway::class);
$uploadPath = $settingGateway->getSettingByScope('Admissions Pipeline', 'documentUploadPath') ?: '/uploads/admissions-pipeline/';
$uploadDir  = DocumentHelper::resolveUploadDir($session->get('absolutePath'), $uploadPath);

// Generate filename and move file
$storedFilename  = DocumentHelper::generateFilename($leadID, $templateID, $file['name']);
$destinationPath = $uploadDir . $storedFilename;

if (!move_uploaded_file($file['tmp_name'], $destinationPath)) {
    error_log('Admissions Pipeline: failed to move uploaded file to ' . $destinationPath);
    header("Location: $backURL&return=error5");
    exit;
}

$docGateway = $container->get(DocumentGateway::class);
$existing   = $docGateway->getDocumentByLeadAndTemplate($leadID, $templateID);
$now        = date('Y-m-d H:i:s');

// Delete old file if replacing
if ($existing && !empty($existing['filename'])) {
    $oldPath = $uploadDir . $existing['filename'];
    if (file_exists($oldPath)) {
        @unlink($oldPath);
    }
}

$docData = [
    'admissionsPipelineLeadID'             => $leadID,
    'admissionsPipelineDocumentTemplateID' => $templateID,
    'status'               => 'Uploaded',
    'filename'             => $storedFilename,
    'originalFilename'     => $file['name'],
    'fileSizeKB'           => (int) ceil($file['size'] / 1024),
    'mimeType'             => $file['type'],
    'staffNotes'           => '',
    'rejectionReason'      => null,
    'gibbonPersonIDUploaded' => null,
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
    @unlink($destinationPath);
    header("Location: $backURL&return=error6");
    exit;
}

// Log activity
$container->get(ActivityGateway::class)->logActivity(
    $leadID,
    null,
    'Note',
    'Applicant uploaded document: ' . $tpl['name'] . ' (' . $file['name'] . ').'
);

header("Location: $backURL&return=success1");
exit;
