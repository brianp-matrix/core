<?php
/*
Admissions Pipeline — transcript_download.php
Generates a transcript PDF (or HTML preview if ?preview=1) and streams it as a download.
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
use Gibbon\Module\AdmissionsPipeline\Domain\GradeImportGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\LetterTemplateGateway;
use Gibbon\Module\AdmissionsPipeline\LetterGenerator;

$leadID     = intval($_GET['admissionsPipelineLeadID'] ?? 0);
$templateID = intval($_GET['admissionsPipelineLetterTemplateID'] ?? 0);
$preview    = !empty($_GET['preview']);

$lead = $container->get(LeadGateway::class)->getLeadByID($leadID);
if (empty($lead)) {
    http_response_code(404);
    echo 'Lead not found.';
    exit;
}

$decision = $container->get(BoardDecisionGateway::class)->getDecisionByLeadID($leadID) ?: [];

// Fetch approved grades only
$gradeGateway   = $container->get(GradeImportGateway::class);
$allGrades      = $gradeGateway->getGradesForLead($leadID);
$approvedGrades = array_values(array_filter($allGrades, fn($g) => $g['status'] === 'Approved'));

// Template (may be empty — LetterGenerator falls back to built-in default)
$tpl = [];
if ($templateID > 0) {
    $tpl = $container->get(LetterTemplateGateway::class)->getByID($templateID) ?: [];
}

$sessionData = [
    'organisationName'    => $session->get('organisationName'),
    'organisationEmail'   => $session->get('organisationEmail'),
    'organisationAddress' => $session->get('organisationAddress') ?? '',
];

$generator = new LetterGenerator();

if ($preview) {
    // HTML preview mode — output merged body HTML directly
    if (empty($tpl)) {
        // Use the built-in default HTML (reuse the private method via a transcript render trick)
        // We call renderTranscriptToPdf but capture — not practical for preview without PDF.
        // Instead: replicate the default HTML inline for the preview.
        $html = $generator->mergeForPreview(
            ['bodyHtml' => '<!-- default -->'],
            $lead, $decision, $sessionData
        );
        // Fall through to full render for preview as well
    }

    // For non-default templates, merge body + grades table
    if (!empty($tpl)) {
        $gradeRows = $approvedGrades;
        // Build grades table HTML inline
        $gradesHtml = '';
        if (empty($gradeRows)) {
            $gradesHtml = '<p><em>No approved grades on record.</em></p>';
        } else {
            $gradesHtml  = '<table style="width:100%;border-collapse:collapse;font-size:13px;">';
            $gradesHtml .= '<thead><tr style="background:#f3f4f6;">';
            $gradesHtml .= '<th style="border:1px solid #d1d5db;padding:6px 10px;text-align:left;">Subject</th>';
            $gradesHtml .= '<th style="border:1px solid #d1d5db;padding:6px 10px;text-align:center;">Grade</th>';
            $gradesHtml .= '<th style="border:1px solid #d1d5db;padding:6px 10px;text-align:center;">Max</th>';
            $gradesHtml .= '<th style="border:1px solid #d1d5db;padding:6px 10px;text-align:left;">Source</th>';
            $gradesHtml .= '</tr></thead><tbody>';
            foreach ($gradeRows as $g) {
                $gradesHtml .= '<tr>';
                $gradesHtml .= '<td style="border:1px solid #d1d5db;padding:6px 10px;">' . htmlspecialchars($g['subject']) . '</td>';
                $gradesHtml .= '<td style="border:1px solid #d1d5db;padding:6px 10px;text-align:center;">' . htmlspecialchars($g['grade']) . '</td>';
                $gradesHtml .= '<td style="border:1px solid #d1d5db;padding:6px 10px;text-align:center;">' . htmlspecialchars($g['gradeMax'] ?? '—') . '</td>';
                $gradesHtml .= '<td style="border:1px solid #d1d5db;padding:6px 10px;">' . htmlspecialchars($g['source']) . '</td>';
                $gradesHtml .= '</tr>';
            }
            $gradesHtml .= '</tbody></table>';
        }

        $mergedTpl             = $tpl;
        $mergedTpl['bodyHtml'] = str_replace('{{gradesTable}}', $gradesHtml, $tpl['bodyHtml']);
        $html                  = $generator->mergeForPreview($mergedTpl, $lead, $decision, $sessionData);

        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html><head><meta charset="utf-8">';
        echo '<style>body{margin:24px;max-width:800px;margin-left:auto;margin-right:auto;'
           . 'font-family:Arial,sans-serif;font-size:13px;color:#111;line-height:1.6;}</style>';
        echo '</head><body>';
        echo $html;
        echo '</body></html>';
        exit;
    }
    // Fall through to PDF for default layout (no separate HTML path)
}

// PDF generation
try {
    $pdfContent = $generator->renderTranscriptToPdf($tpl, $lead, $decision, $approvedGrades, $sessionData);
} catch (\Exception $e) {
    http_response_code(500);
    echo 'PDF generation failed: ' . htmlspecialchars($e->getMessage());
    exit;
}

$safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $lead['surname'] . '_' . $lead['preferredName']);
$filename = 'transcript_' . $safeName . '_' . date('Ymd') . '.pdf';

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($pdfContent));
header('Cache-Control: private, no-cache');
header('X-Content-Type-Options: nosniff');

echo $pdfContent;
exit;
