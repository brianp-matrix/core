<?php
/*
Admissions Pipeline — letter_preview.php
Renders the merged HTML for a letter preview (NOT a PDF).
Accessed directly (not via index.php) by the iframe in letter_generate.php.
Requires session authentication.
*/

require __DIR__ . '/../../gibbon.php';

// Auth check
if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/letter_generate.php')) {
    http_response_code(403);
    echo '<p style="color:red;font-family:sans-serif;padding:20px;">Access denied.</p>';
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
    echo '<p style="color:red;font-family:sans-serif;padding:20px;">Lead or template not found.</p>';
    exit;
}

$decision = $container->get(BoardDecisionGateway::class)->getDecisionByLeadID($leadID) ?: [];

$sessionData = [
    'organisationName'    => $session->get('organisationName'),
    'organisationEmail'   => $session->get('organisationEmail'),
    'organisationAddress' => $session->get('organisationAddress') ?? '',
];

$generator = new LetterGenerator();
$html      = $generator->mergeForPreview($tpl, $lead, $decision, $sessionData);

// Wrap in a minimal shell with screen-friendly styling
header('Content-Type: text/html; charset=utf-8');
echo '<!DOCTYPE html><html><head><meta charset="utf-8">';
echo '<style>body{margin:24px;max-width:800px;margin-left:auto;margin-right:auto;'
   . 'font-family:Arial,sans-serif;font-size:13px;color:#111;line-height:1.6;}</style>';
echo '</head><body>';
echo $html;
echo '</body></html>';
exit;
