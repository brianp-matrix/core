<?php
/*
Admissions Pipeline — letter_bulk_download.php
Generates a combined PDF for multiple leads and streams it as a download.
Direct-access file — includes gibbon.php for session/DB. Checks session auth.
Accepts GET params: admissionsPipelineLetterTemplateID, leadIDs[] (array)
*/

require __DIR__ . '/../../gibbon.php';

// Auth check
if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/letter_generate.php')) {
    http_response_code(403);
    echo 'Access denied.';
    exit;
}

use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\BoardDecisionGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\LetterTemplateGateway;
use Gibbon\Module\AdmissionsPipeline\LetterGenerator;

$templateID = intval($_GET['admissionsPipelineLetterTemplateID'] ?? 0);
$rawIDs     = $_GET['leadIDs'] ?? [];

if (!is_array($rawIDs)) {
    $rawIDs = array_filter(array_map('trim', explode(',', (string)$rawIDs)));
}

$leadIDs = array_map('intval', array_filter($rawIDs));

if (!$templateID || empty($leadIDs)) {
    http_response_code(400);
    echo 'Missing template or lead selection.';
    exit;
}

$tpl = $container->get(LetterTemplateGateway::class)->getByID($templateID);
if (empty($tpl)) {
    http_response_code(404);
    echo 'Template not found.';
    exit;
}

$leadGateway     = $container->get(LeadGateway::class);
$decisionGateway = $container->get(BoardDecisionGateway::class);

// Fetch all requested leads and their decisions
$leads     = [];
$decisions = [];
foreach ($leadIDs as $lid) {
    $lead = $leadGateway->getLeadByID($lid);
    if (!empty($lead)) {
        $leads[]         = $lead;
        $dec             = $decisionGateway->getDecisionByLeadID($lid) ?: [];
        $decisions[$lid] = $dec;
    }
}

if (empty($leads)) {
    http_response_code(404);
    echo 'No valid leads found.';
    exit;
}

$sessionData = [
    'organisationName'    => $session->get('organisationName'),
    'organisationEmail'   => $session->get('organisationEmail'),
    'organisationAddress' => $session->get('organisationAddress') ?? '',
];

$generator = new LetterGenerator();

try {
    $pdfContent = $generator->renderBulkToPdf($tpl, $leads, $decisions, $sessionData);
} catch (\Exception $e) {
    http_response_code(500);
    echo 'PDF generation failed: ' . htmlspecialchars($e->getMessage());
    exit;
}

$filename = 'bulk_letters_' . date('Ymd_His') . '.pdf';

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($pdfContent));
header('Cache-Control: private, no-cache');
header('X-Content-Type-Options: nosniff');

echo $pdfContent;
exit;
