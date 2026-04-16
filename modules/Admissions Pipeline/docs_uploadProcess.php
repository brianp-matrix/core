<?php
/*
Admissions Pipeline — docs_uploadProcess.php
Handles file upload for both staff (docs_upload.php) and applicant (leads_applicant_view.php).
$_POST['uploaderRole'] = 'staff' | 'applicant'
*/

use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ActivityGateway;

require __DIR__ . '/../../gibbon.php';

$docID  = intval($_POST['admissionsPipelineDocumentID'] ?? 0);
$leadID = intval($_POST['admissionsPipelineLeadID']     ?? 0);
$role   = $_POST['uploaderRole'] ?? 'staff';

$backURL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/'
         . ($role === 'applicant' ? 'leads_applicant_view.php' : 'docs_manage.php')
         . '&admissionsPipelineLeadID=' . $leadID;

// Permission check
$isStaff     = isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_manage.php');
$isApplicant = isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/leads_applicant_view.php');

if (!$isStaff && !$isApplicant) {
    header("Location: $backURL&return=error0"); exit;
}

$documentGateway = $container->get(DocumentGateway::class);
$doc             = $documentGateway->getDocumentByID($docID);

if (empty($doc) || $doc['admissionsPipelineLeadID'] != $leadID) {
    header("Location: $backURL&return=error1"); exit;
}

// Applicants can only upload if allowApplicantUpload = Y
if ($role === 'applicant' && $doc['allowApplicantUpload'] !== 'Y') {
    header("Location: $backURL&return=error4"); exit;
}

if (empty($_FILES['file']['tmp_name'])) {
    header("Location: $backURL&return=error1"); exit;
}

$file        = $_FILES['file'];
$maxBytes    = ($doc['maxFileSizeMB'] ?? 5) * 1024 * 1024;
$acceptedExt = array_map('trim', explode(',', strtolower($doc['acceptedFileTypes'] ?? 'pdf,jpg,png')));

// Validate size
if ($file['size'] > $maxBytes) {
    header("Location: $backURL&return=error3"); exit;
}

// Validate extension
$origName = basename($file['name']);
$ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
if (!in_array($ext, $acceptedExt)) {
    header("Location: $backURL&return=error3"); exit;
}

// Determine upload path
$uploadPath = $container->get(SettingGateway::class)->getSettingByScope('Admissions Pipeline', 'documentUploadPath')
    ?: 'uploads/admissions-docs';

// Make path absolute relative to Gibbon root
$gibbonRoot  = $session->get('absolutePath');
$storagePath = rtrim($gibbonRoot, '/') . '/' . ltrim($uploadPath, '/');

if (!is_dir($storagePath)) {
    mkdir($storagePath, 0750, true);
}

// Generate unique filename: leadID_docTypeID_timestamp.ext
$storedFilename = $leadID . '_' . $doc['admissionsPipelineDocumentTypeID'] . '_' . time() . '.' . $ext;
$destination    = $storagePath . '/' . $storedFilename;

if (!move_uploaded_file($file['tmp_name'], $destination)) {
    header("Location: $backURL&return=error2"); exit;
}

// Delete old file if replacing
if (!empty($doc['filename'])) {
    $oldFile = $storagePath . '/' . $doc['filename'];
    if (is_file($oldFile)) {
        @unlink($oldFile);
    }
}

$fileSizeKB = (int) ceil($file['size'] / 1024);
$mimeType   = mime_content_type($destination) ?: $file['type'];

$documentGateway->attachFile(
    $docID,
    $storedFilename,
    $origName,
    $fileSizeKB,
    $mimeType,
    $session->get('gibbonPersonID')
);

// Update staffNotes if provided (staff only)
if ($isStaff && !empty($_POST['staffNotes'])) {
    $documentGateway->update($docID, ['staffNotes' => trim($_POST['staffNotes'])]);
}

// Log activity
$activityGateway = $container->get(ActivityGateway::class);
$who = ($role === 'applicant') ? 'Applicant' : 'Staff';
$activityGateway->logActivity(
    $leadID,
    $session->get('gibbonPersonID'),
    'Note',
    $who . ' uploaded document: ' . $doc['typeName'] . ' (' . $origName . ')'
);

header("Location: $backURL&return=success0");
exit;
