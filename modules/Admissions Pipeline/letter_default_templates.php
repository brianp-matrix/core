<?php
/*
Admissions Pipeline — letter_default_templates.php
Returns an array of default letter/transcript templates to seed on first use.
Usage: $templates = require __DIR__ . '/letter_default_templates.php';
*/

return [

    // -------------------------------------------------------------------------
    // 1. Unconditional Offer Letter
    // -------------------------------------------------------------------------
    [
        'name' => 'Unconditional Offer Letter',
        'type' => 'Offer',
        'active' => 'Y',
        'headerHtml' => <<<HTML
<div style="text-align:center; border-bottom:2px solid #1e3a5f; padding-bottom:10px; margin-bottom:16px;">
    <h1 style="margin:0; color:#1e3a5f; font-size:20px;">{{organisationName}}</h1>
    <p style="margin:4px 0 0; font-size:12px; color:#4b5563;">{{organisationAddress}} &bull; {{organisationEmail}}</p>
</div>
HTML,
        'footerHtml' => <<<HTML
<div style="text-align:center; font-size:10px; color:#9ca3af; border-top:1px solid #e5e7eb; padding-top:6px;">
    {{organisationName}} &bull; {{organisationEmail}} &bull; Page {PAGENO} of {nbpg}
</div>
HTML,
        'bodyHtml' => <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; font-size: 13px; line-height: 1.6; color: #111;">

<p style="text-align:right;">{{date}}</p>

<p>Dear {{studentName}},</p>

<h2 style="color:#1e3a5f; font-size:16px;">Unconditional Offer of Admission</h2>

<p>
    On behalf of <strong>{{organisationName}}</strong>, it is my great pleasure to offer you an
    <strong>unconditional place</strong> on the <strong>{{programme}}</strong> programme for the
    <strong>{{intakeYear}}</strong> intake.
</p>

<p>
    This offer has been made following a thorough review of your application by our admissions board.
    You have met all of our entry requirements and we are delighted to welcome you.
</p>

<h3 style="color:#1e3a5f; font-size:14px;">Next Steps</h3>

<ol style="padding-left:20px;">
    <li>Please confirm your acceptance of this offer by replying to this letter within <strong>14 days</strong>.</li>
    <li>Complete any outstanding enrolment paperwork sent separately.</li>
    <li>Attend the new-student orientation session — details will follow by email.</li>
</ol>

<p>
    If you have any questions, please do not hesitate to contact us at
    <a href="mailto:{{organisationEmail}}">{{organisationEmail}}</a>.
</p>

<p style="margin-top:32px;">Yours sincerely,</p>

<p>
    <strong>{{organisationName}}</strong><br>
    Admissions Office<br>
    {{organisationEmail}}
</p>

</body>
</html>
HTML,
    ],

    // -------------------------------------------------------------------------
    // 2. Conditional Offer Letter
    // -------------------------------------------------------------------------
    [
        'name' => 'Conditional Offer Letter',
        'type' => 'Conditional Offer',
        'active' => 'Y',
        'headerHtml' => <<<HTML
<div style="text-align:center; border-bottom:2px solid #1e3a5f; padding-bottom:10px; margin-bottom:16px;">
    <h1 style="margin:0; color:#1e3a5f; font-size:20px;">{{organisationName}}</h1>
    <p style="margin:4px 0 0; font-size:12px; color:#4b5563;">{{organisationAddress}} &bull; {{organisationEmail}}</p>
</div>
HTML,
        'footerHtml' => <<<HTML
<div style="text-align:center; font-size:10px; color:#9ca3af; border-top:1px solid #e5e7eb; padding-top:6px;">
    {{organisationName}} &bull; {{organisationEmail}} &bull; Page {PAGENO} of {nbpg}
</div>
HTML,
        'bodyHtml' => <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; font-size: 13px; line-height: 1.6; color: #111;">

<p style="text-align:right;">{{date}}</p>

<p>Dear {{studentName}},</p>

<h2 style="color:#1e3a5f; font-size:16px;">Conditional Offer of Admission</h2>

<p>
    On behalf of <strong>{{organisationName}}</strong>, I am pleased to offer you a
    <strong>conditional place</strong> on the <strong>{{programme}}</strong> programme for the
    <strong>{{intakeYear}}</strong> intake.
</p>

<p>
    This offer is conditional upon the fulfilment of the following requirements:
</p>

<div style="background:#fffbeb; border-left:4px solid #d97706; padding:12px 16px; margin:16px 0; border-radius:4px;">
    <strong>Conditions:</strong><br>
    {{conditions}}
</div>

<p>
    Once these conditions have been met and verified, your offer will be converted to an unconditional offer
    and your enrolment will be confirmed.
</p>

<h3 style="color:#1e3a5f; font-size:14px;">Next Steps</h3>

<ol style="padding-left:20px;">
    <li>Acknowledge receipt of this offer by replying within <strong>14 days</strong>.</li>
    <li>Provide evidence satisfying the conditions listed above as soon as possible.</li>
    <li>Contact us if you need guidance on how to submit your evidence.</li>
</ol>

<p>
    For any queries, please contact us at
    <a href="mailto:{{organisationEmail}}">{{organisationEmail}}</a>.
</p>

<p style="margin-top:32px;">Yours sincerely,</p>

<p>
    <strong>{{organisationName}}</strong><br>
    Admissions Office<br>
    {{organisationEmail}}
</p>

</body>
</html>
HTML,
    ],

    // -------------------------------------------------------------------------
    // 3. Enrolment Confirmation
    // -------------------------------------------------------------------------
    [
        'name' => 'Enrolment Confirmation',
        'type' => 'Enrolment',
        'active' => 'Y',
        'headerHtml' => <<<HTML
<div style="text-align:center; border-bottom:2px solid #1e3a5f; padding-bottom:10px; margin-bottom:16px;">
    <h1 style="margin:0; color:#1e3a5f; font-size:20px;">{{organisationName}}</h1>
    <p style="margin:4px 0 0; font-size:12px; color:#4b5563;">{{organisationAddress}} &bull; {{organisationEmail}}</p>
</div>
HTML,
        'footerHtml' => <<<HTML
<div style="text-align:center; font-size:10px; color:#9ca3af; border-top:1px solid #e5e7eb; padding-top:6px;">
    {{organisationName}} &bull; {{organisationEmail}} &bull; Page {PAGENO} of {nbpg}
</div>
HTML,
        'bodyHtml' => <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; font-size: 13px; line-height: 1.6; color: #111;">

<p style="text-align:right;">{{date}}</p>

<p>Dear {{studentName}},</p>

<h2 style="color:#1e3a5f; font-size:16px;">Enrolment Confirmation</h2>

<p>
    We are delighted to confirm that your enrolment at <strong>{{organisationName}}</strong>
    is now <strong>complete</strong>.
</p>

<table style="width:100%; border-collapse:collapse; margin:16px 0; font-size:13px;">
    <tr style="background:#f3f4f6;">
        <td style="border:1px solid #d1d5db; padding:8px 12px; font-weight:600; width:40%;">Programme</td>
        <td style="border:1px solid #d1d5db; padding:8px 12px;">{{programme}}</td>
    </tr>
    <tr>
        <td style="border:1px solid #d1d5db; padding:8px 12px; font-weight:600;">Intake Year</td>
        <td style="border:1px solid #d1d5db; padding:8px 12px;">{{intakeYear}}</td>
    </tr>
    <tr style="background:#f3f4f6;">
        <td style="border:1px solid #d1d5db; padding:8px 12px; font-weight:600;">Confirmation Date</td>
        <td style="border:1px solid #d1d5db; padding:8px 12px;">{{date}}</td>
    </tr>
</table>

<p>
    Please retain this letter as your official confirmation of enrolment.
    You will receive further communications regarding your timetable, materials, and orientation shortly.
</p>

<p>
    Should you have any questions, please do not hesitate to contact our admissions team at
    <a href="mailto:{{organisationEmail}}">{{organisationEmail}}</a>.
</p>

<p>We look forward to welcoming you and wish you every success in your studies.</p>

<p style="margin-top:32px;">Yours sincerely,</p>

<p>
    <strong>{{organisationName}}</strong><br>
    Admissions Office<br>
    {{organisationEmail}}
</p>

</body>
</html>
HTML,
    ],

    // -------------------------------------------------------------------------
    // 4. Academic Transcript
    // -------------------------------------------------------------------------
    [
        'name' => 'Academic Transcript',
        'type' => 'Transcript',
        'active' => 'Y',
        'headerHtml' => <<<HTML
<div style="text-align:center; border-bottom:2px solid #1e3a5f; padding-bottom:10px; margin-bottom:16px;">
    <h1 style="margin:0; color:#1e3a5f; font-size:20px;">{{organisationName}}</h1>
    <p style="margin:4px 0 0; font-size:12px; color:#4b5563;">{{organisationAddress}} &bull; {{organisationEmail}}</p>
</div>
HTML,
        'footerHtml' => <<<HTML
<div style="text-align:center; font-size:10px; color:#9ca3af; border-top:1px solid #e5e7eb; padding-top:6px;">
    Official Academic Transcript &bull; {{organisationName}} &bull; Page {PAGENO} of {nbpg}
</div>
HTML,
        'bodyHtml' => <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; font-size: 13px; line-height: 1.6; color: #111;">

<h2 style="text-align:center; color:#1e3a5f; font-size:16px; margin-top:0;">Official Academic Transcript</h2>

<table style="width:100%; margin-bottom:16px; font-size:13px; border-collapse:collapse;">
    <tr>
        <td style="width:50%; padding:4px 0;"><strong>Student:</strong> {{studentName}}</td>
        <td style="width:50%; text-align:right; padding:4px 0;"><strong>Date Issued:</strong> {{date}}</td>
    </tr>
    <tr>
        <td style="padding:4px 0;"><strong>Programme:</strong> {{programme}}</td>
        <td style="text-align:right; padding:4px 0;"><strong>Intake Year:</strong> {{intakeYear}}</td>
    </tr>
    <tr>
        <td style="padding:4px 0;"><strong>Email:</strong> {{studentEmail}}</td>
        <td style="text-align:right; padding:4px 0;"><strong>Date of Birth:</strong> {{studentDOB}}</td>
    </tr>
</table>

<h3 style="color:#1e3a5f; font-size:14px; border-bottom:1px solid #d1d5db; padding-bottom:4px; margin-top:20px;">Academic Results</h3>

{{gradesTable}}

<h3 style="color:#1e3a5f; font-size:14px; border-bottom:1px solid #d1d5db; padding-bottom:4px; margin-top:20px;">Admissions Assessment</h3>

<table style="width:100%; border-collapse:collapse; font-size:13px;">
    <tr>
        <td style="border:1px solid #d1d5db; padding:6px 10px; font-weight:600; width:50%;">Board Decision</td>
        <td style="border:1px solid #d1d5db; padding:6px 10px;">{{decision}}</td>
    </tr>
    <tr style="background:#f3f4f6;">
        <td style="border:1px solid #d1d5db; padding:6px 10px; font-weight:600;">Weighted Assessment Score</td>
        <td style="border:1px solid #d1d5db; padding:6px 10px;">{{score}}</td>
    </tr>
</table>

<p style="margin-top:40px; font-size:11px; color:#6b7280; border-top:1px solid #e5e7eb; padding-top:8px;">
    This is an official transcript issued by {{organisationName}} on {{date}}.
    For verification enquiries, contact <a href="mailto:{{organisationEmail}}">{{organisationEmail}}</a>.
</p>

</body>
</html>
HTML,
    ],

];
