<?php
/*
Admissions Pipeline — docs_lead_download.php
Serves uploaded document files securely.
Staff: any doc via admissionsPipelineDocumentID.
Applicants: own docs only via token.
*/

use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\DocumentHelper;

$docID = intval($_GET['admissionsPipelineDocumentID'] ?? 0);
$token = $_GET['token'] ?? '';

if (!$docID) {
    http_response_code(400); echo 'Missing document ID.'; exit;
}

$docGateway = $container->get(DocumentGateway::class);
$doc        = $docGateway->getByID($docID);

if (empty($doc) || empty($doc['filename'])) {
    http_response_code(404); echo 'Document not found.'; exit;
}

// Access control
$authorised = false;

if (!empty($token)) {
    // Applicant token access
    $tokenAccess = $container->get(SettingGateway::class)->getSettingByScope('Admissions Pipeline', 'applicantTokenAccess') === 'Y';
    if ($tokenAccess) {
        $lead = $container->get(LeadGateway::class)->getLeadByToken($token);
        if ($lead && $lead['admissionsPipelineLeadID'] == $doc['admissionsPipelineLeadID']) {
            $authorised = true;
        }
    }
} else {
    // Staff access
    if (isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_lead.php')) {
        $authorised = true;
    }
}

if (!$authorised) {
    http_response_code(403); echo 'Access denied.'; exit;
}

// Resolve path
$uploadPath = $container->get(SettingGateway::class)->getSettingByScope('Admissions Pipeline', 'documentUploadPath') ?: '/uploads/admissions-pipeline/';
$uploadDir  = DocumentHelper::resolveUploadDir($session->get('absolutePath'), $uploadPath);
$filePath   = $uploadDir . $doc['filename'];

if (!file_exists($filePath) || !is_file($filePath)) {
    http_response_code(404); echo 'File not found on server.'; exit;
}

// Sanitise filename for Content-Disposition
$originalName = $doc['originalFilename'] ?? $doc['filename'];
$safeName     = preg_replace('/[^A-Za-z0-9._\- ]/', '_', $originalName);

// Determine MIME type
$mimeType = $doc['mimeType'] ?? mime_content_type($filePath) ?? 'application/octet-stream';

// Force download for non-viewable types; inline for PDF/images
$viewable = in_array(strtolower(pathinfo($doc['filename'], PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'gif']);
$disposition = $viewable ? 'inline' : 'attachment';

header('Content-Type: ' . $mimeType);
header('Content-Disposition: ' . $disposition . '; filename="' . $safeName . '"');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: private, no-cache');
header('X-Content-Type-Options: nosniff');

readfile($filePath);
exit;
