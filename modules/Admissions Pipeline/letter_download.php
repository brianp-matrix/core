<?php
/*
Admissions Pipeline — letter_download.php
Generates a single-letter PDF and streams it as a download.
Direct-access file — includes gibbon.php for session/DB. Checks session auth.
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

$leadID     = intval($_GET['admissionsPipelineLeadID'] ?? 0);
$templateID = intval($_GET['admissionsPipelineLetterTemplateID'] ?? 0);

$lead = $container->get(LeadGateway::class)->getLeadByID($leadID);
$tpl  = $container->get(LetterTemplateGateway::class)->getByID($templateID);

if (empty($lead) || empty($tpl)) {
    http_response_code(404);
    echo 'Lead or template not found.';
    exit;
}

$decision = $container->get(BoardDecisionGateway::class)->getDecisionByLeadID($leadID) ?: [];

$sessionData = [
    'organisationName'    => $session->get('organisationName'),
    'organisationEmail'   => $session->get('organisationEmail'),
    'organisationAddress' => $session->get('organisationAddress') ?? '',
];

$generator = new LetterGenerator();

try {
    $pdfContent = $generator->renderToPdf($tpl, $lead, $decision, $sessionData);
} catch (\Exception $e) {
    http_response_code(500);
    echo 'PDF generation failed: ' . htmlspecialchars($e->getMessage());
    exit;
}

$safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $lead['surname'] . '_' . $lead['preferredName']);
$filename = 'letter_' . $safeName . '_' . date('Ymd') . '.pdf';

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($pdfContent));
header('Cache-Control: private, no-cache');
header('X-Content-Type-Options: nosniff');

echo $pdfContent;
exit;
