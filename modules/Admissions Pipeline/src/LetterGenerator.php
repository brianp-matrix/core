<?php
/*
Gibbon: the flexible, open school platform
Admissions Pipeline module — LetterGenerator
Renders a letter/transcript template to PDF using mPDF.
*/

namespace Gibbon\Module\AdmissionsPipeline;

class LetterGenerator
{
    /**
     * Replace all supported merge tags in a block of HTML.
     *
     * @param  string $html        Template HTML containing {{tags}}
     * @param  array  $lead        Lead record from admissionsPipelineLead
     * @param  array  $decision    Board decision record (may be empty)
     * @param  array  $session     Key-value pairs from Gibbon session
     * @return string              HTML with tags replaced
     */
    public function mergeTags(string $html, array $lead, array $decision = [], array $session = []): string
    {
        $preferredName = $lead['preferredName'] ?? '';
        $firstName     = !empty($lead['firstName']) ? $lead['firstName'] : $preferredName;
        $surname       = $lead['surname'] ?? '';

        // Format date of birth
        $dob = '';
        if (!empty($lead['dateOfBirth'])) {
            $ts  = strtotime($lead['dateOfBirth']);
            $dob = $ts ? date('j F Y', $ts) : $lead['dateOfBirth'];
        }

        // Format weighted score
        $score = '';
        if (isset($decision['weightedScore']) && $decision['weightedScore'] !== null) {
            $score = number_format((float)$decision['weightedScore'], 1) . '%';
        }

        $replacements = [
            '{{studentName}}'       => htmlspecialchars(trim($preferredName . ' ' . $surname)),
            '{{studentFirstName}}'  => htmlspecialchars($firstName),
            '{{studentSurname}}'    => htmlspecialchars($surname),
            '{{studentEmail}}'      => htmlspecialchars($lead['email'] ?? ''),
            '{{studentDOB}}'        => htmlspecialchars($dob),
            '{{programme}}'         => htmlspecialchars($lead['programmeInterest'] ?? ''),
            '{{intakeYear}}'        => htmlspecialchars($lead['intakeYear'] ?? ''),
            '{{decision}}'          => htmlspecialchars($decision['decision'] ?? ''),
            '{{conditions}}'        => nl2br(htmlspecialchars($decision['conditions'] ?? '')),
            '{{score}}'             => htmlspecialchars($score),
            '{{date}}'              => date('j F Y'),
            '{{organisationName}}'  => htmlspecialchars($session['organisationName'] ?? ''),
            '{{organisationEmail}}' => htmlspecialchars($session['organisationEmail'] ?? ''),
            '{{organisationAddress}}' => htmlspecialchars($session['organisationAddress'] ?? ''),
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $html);
    }

    /**
     * Render a single letter template to a PDF string.
     *
     * @param  array  $template  Full template row (bodyHtml, headerHtml, footerHtml)
     * @param  array  $lead      Lead record
     * @param  array  $decision  Board decision record (may be empty)
     * @param  array  $session   Session key-value pairs
     * @return string            Raw PDF binary string
     */
    public function renderToPdf(array $template, array $lead, array $decision = [], array $session = []): string
    {
        $bodyHtml   = $this->mergeTags($template['bodyHtml']   ?? '', $lead, $decision, $session);
        $headerHtml = $this->mergeTags($template['headerHtml'] ?? '', $lead, $decision, $session);
        $footerHtml = $this->mergeTags($template['footerHtml'] ?? '', $lead, $decision, $session);

        $mpdf = new \Mpdf\Mpdf([
            'mode'          => 'utf-8',
            'format'        => 'A4',
            'margin_top'    => 20,
            'margin_bottom' => 20,
            'margin_left'   => 15,
            'margin_right'  => 15,
            'tempDir'       => sys_get_temp_dir() . '/mpdf',
        ]);

        if (!empty($headerHtml)) {
            $mpdf->SetHTMLHeader($headerHtml);
        }
        if (!empty($footerHtml)) {
            $mpdf->SetHTMLFooter($footerHtml);
        }

        $mpdf->WriteHTML($bodyHtml);

        return $mpdf->Output('', 'S');
    }

    /**
     * Render a transcript template to a PDF string.
     * Includes grade table in the body.
     *
     * @param  array  $template   Template row (may be empty — uses built-in default)
     * @param  array  $lead       Lead record
     * @param  array  $decision   Board decision record
     * @param  array  $grades     Array of approved grade rows
     * @param  array  $session    Session key-value pairs
     * @return string             Raw PDF binary string
     */
    public function renderTranscriptToPdf(array $template, array $lead, array $decision, array $grades, array $session = []): string
    {
        if (empty($template)) {
            $bodyHtml   = $this->buildDefaultTranscriptHtml($lead, $decision, $grades, $session);
            $headerHtml = '';
            $footerHtml = '';
        } else {
            $gradesTable = $this->buildGradesTableHtml($grades);
            $mergedTemplate = $template;
            $mergedTemplate['bodyHtml'] = str_replace('{{gradesTable}}', $gradesTable, $template['bodyHtml'] ?? '');
            $bodyHtml   = $this->mergeTags($mergedTemplate['bodyHtml'],   $lead, $decision, $session);
            $headerHtml = $this->mergeTags($template['headerHtml'] ?? '', $lead, $decision, $session);
            $footerHtml = $this->mergeTags($template['footerHtml'] ?? '', $lead, $decision, $session);
        }

        $mpdf = new \Mpdf\Mpdf([
            'mode'          => 'utf-8',
            'format'        => 'A4',
            'margin_top'    => 20,
            'margin_bottom' => 20,
            'margin_left'   => 15,
            'margin_right'  => 15,
            'tempDir'       => sys_get_temp_dir() . '/mpdf',
        ]);

        if (!empty($headerHtml)) {
            $mpdf->SetHTMLHeader($headerHtml);
        }
        if (!empty($footerHtml)) {
            $mpdf->SetHTMLFooter($footerHtml);
        }

        $mpdf->WriteHTML($bodyHtml);

        return $mpdf->Output('', 'S');
    }

    /**
     * Render multiple letters as a single combined PDF with page breaks.
     *
     * @param  array  $template   Template row
     * @param  array  $leads      Array of lead rows
     * @param  array  $decisions  Map of leadID => decision row
     * @param  array  $session    Session key-value pairs
     * @return string             Raw PDF binary string
     */
    public function renderBulkToPdf(array $template, array $leads, array $decisions, array $session = []): string
    {
        $mpdf = new \Mpdf\Mpdf([
            'mode'          => 'utf-8',
            'format'        => 'A4',
            'margin_top'    => 20,
            'margin_bottom' => 20,
            'margin_left'   => 15,
            'margin_right'  => 15,
            'tempDir'       => sys_get_temp_dir() . '/mpdf',
        ]);

        $headerHtml = $template['headerHtml'] ?? '';
        $footerHtml = $template['footerHtml'] ?? '';

        foreach ($leads as $i => $lead) {
            $decision = $decisions[$lead['admissionsPipelineLeadID']] ?? [];
            $body     = $this->mergeTags($template['bodyHtml'] ?? '', $lead, $decision, $session);
            $header   = $this->mergeTags($headerHtml, $lead, $decision, $session);
            $footer   = $this->mergeTags($footerHtml, $lead, $decision, $session);

            if (!empty($header)) $mpdf->SetHTMLHeader($header);
            if (!empty($footer)) $mpdf->SetHTMLFooter($footer);

            $mpdf->WriteHTML($body);

            // Add page break between letters (but not after the last one)
            if ($i < count($leads) - 1) {
                $mpdf->AddPage();
            }
        }

        return $mpdf->Output('', 'S');
    }

    /**
     * Merge-tag helper that returns plain merged HTML (no PDF) — used for preview.
     */
    public function mergeForPreview(array $template, array $lead, array $decision = [], array $session = []): string
    {
        return $this->mergeTags($template['bodyHtml'] ?? '', $lead, $decision, $session);
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    private function buildGradesTableHtml(array $grades): string
    {
        if (empty($grades)) {
            return '<p><em>No approved grades on record.</em></p>';
        }

        $html  = '<table style="width:100%;border-collapse:collapse;font-size:13px;">';
        $html .= '<thead><tr style="background:#f3f4f6;">';
        $html .= '<th style="border:1px solid #d1d5db;padding:6px 10px;text-align:left;">Subject</th>';
        $html .= '<th style="border:1px solid #d1d5db;padding:6px 10px;text-align:center;">Grade</th>';
        $html .= '<th style="border:1px solid #d1d5db;padding:6px 10px;text-align:center;">Max</th>';
        $html .= '<th style="border:1px solid #d1d5db;padding:6px 10px;text-align:left;">Source</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($grades as $g) {
            $html .= '<tr>';
            $html .= '<td style="border:1px solid #d1d5db;padding:6px 10px;">' . htmlspecialchars($g['subject']) . '</td>';
            $html .= '<td style="border:1px solid #d1d5db;padding:6px 10px;text-align:center;">' . htmlspecialchars($g['grade']) . '</td>';
            $html .= '<td style="border:1px solid #d1d5db;padding:6px 10px;text-align:center;">' . htmlspecialchars($g['gradeMax'] ?? '—') . '</td>';
            $html .= '<td style="border:1px solid #d1d5db;padding:6px 10px;">' . htmlspecialchars($g['source']) . '</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table>';
        return $html;
    }

    private function buildDefaultTranscriptHtml(array $lead, array $decision, array $grades, array $session): string
    {
        $orgName    = htmlspecialchars($session['organisationName'] ?? '');
        $orgEmail   = htmlspecialchars($session['organisationEmail'] ?? '');
        $orgAddress = htmlspecialchars($session['organisationAddress'] ?? '');

        $studentName = htmlspecialchars(trim(($lead['preferredName'] ?? '') . ' ' . ($lead['surname'] ?? '')));
        $programme   = htmlspecialchars($lead['programmeInterest'] ?? '—');
        $intakeYear  = htmlspecialchars($lead['intakeYear'] ?? '—');
        $date        = date('j F Y');

        $score = '';
        if (isset($decision['weightedScore']) && $decision['weightedScore'] !== null) {
            $score = number_format((float)$decision['weightedScore'], 1) . '%';
        }

        $gradesHtml = $this->buildGradesTableHtml($grades);

        return <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; font-size: 13px; color: #111;">

<div style="text-align:center; border-bottom: 2px solid #1e3a5f; padding-bottom: 12px; margin-bottom: 20px;">
    <h1 style="margin:0; color:#1e3a5f; font-size:20px;">{$orgName}</h1>
    {$orgAddress}
    {$orgEmail}
</div>

<h2 style="text-align:center; color:#1e3a5f; font-size:16px; margin-top:0;">Academic Transcript</h2>

<table style="width:100%; margin-bottom:16px; font-size:13px;">
    <tr>
        <td style="width:50%;"><strong>Student:</strong> {$studentName}</td>
        <td style="width:50%; text-align:right;"><strong>Date Issued:</strong> {$date}</td>
    </tr>
    <tr>
        <td><strong>Programme:</strong> {$programme}</td>
        <td style="text-align:right;"><strong>Intake Year:</strong> {$intakeYear}</td>
    </tr>
</table>

<h3 style="color:#1e3a5f; font-size:14px; border-bottom:1px solid #d1d5db; padding-bottom:4px;">Academic Results</h3>

{$gradesHtml}

HTML . (!empty($score) ? <<<HTML

<p style="margin-top:16px;"><strong>Weighted Assessment Score:</strong> {$score}</p>
HTML : '') . <<<HTML

<p style="margin-top:24px; font-size:11px; color:#6b7280; border-top:1px solid #e5e7eb; padding-top:8px;">
    This transcript was generated by {$orgName} on {$date}.
    For enquiries contact {$orgEmail}.
</p>

</body>
</html>
HTML;
    }
}
