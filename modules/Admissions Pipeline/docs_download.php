<?php
/*
Admissions Pipeline — docs_download.php
Secure file download — verifies permission before serving.
Staff: requires Manage Documents action.
Applicant: requires their lead to match via token or email.
*/

use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentGateway;

$docID = intval($_GET['admissionsPipelineDocumentID'] ?? 0);
$token = $_GET['token'] ?? '';

$documentGateway = $container->get(DocumentGateway::class);
$doc             = $documentGateway->getDocumentByID($docID);

if (empty($doc) || empty($doc['filename'])) {
    http_response_code(404);
    echo 'File not found.';
    exit;
}

// Permission check
$isStaff = isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_manage.php');

$isApplicant = false;
if (!$isStaff && !empty($token)) {
    // Token-based applicant access
    $linkedLead = $pdo->selectOne(
        "SELECT enq.admissionsPipelineLeadID FROM admissionsPipelineWebEnquiry AS enq
         WHERE enq.token = :token AND enq.status = 'Linked'",
        ['token' => $token]
    );
    if (!empty($linkedLead) && $linkedLead['admissionsPipelineLeadID'] == $doc['admissionsPipelineLeadID']) {
        $isApplicant = true;
    }
} elseif (!$isStaff) {
    // Logged-in applicant: match by email
    $personEmail = $session->get('email');
    if (!empty($personEmail)) {
        $linkedLead = $pdo->selectOne(
            "SELECT admissionsPipelineLeadID FROM admissionsPipelineLead
             WHERE email = :email AND admissionsPipelineLeadID = :lid",
            ['email' => $personEmail, 'lid' => $doc['admissionsPipelineLeadID']]
        );
        if (!empty($linkedLead)) $isApplicant = true;
    }
}

if (!$isStaff && !$isApplicant) {
    http_response_code(403);
    echo 'Access denied.';
    exit;
}

// Serve the file
$settingGateway = $container->get(SettingGateway::class);
$uploadPath = $settingGateway->getSettingByScope('Admissions Pipeline', 'documentUploadPath')
    ?: 'uploads/admissions-docs';
$gibbonRoot = $session->get('absolutePath');
$filePath   = rtrim($gibbonRoot, '/') . '/' . ltrim($uploadPath, '/') . '/' . $doc['filename'];

if (!is_file($filePath)) {
    http_response_code(404);
    echo 'File not found on server.';
    exit;
}

$mime         = $doc['mimeType'] ?: mime_content_type($filePath) ?: 'application/octet-stream';
$downloadName = $doc['originalFilename'] ?: basename($filePath);

header('Content-Type: '        . $mime);
header('Content-Disposition: attachment; filename="' . addslashes($downloadName) . '"');
header('Content-Length: '      . filesize($filePath));
header('Cache-Control: private, no-cache');
header('X-Content-Type-Options: nosniff');

readfile($filePath);
exit;
