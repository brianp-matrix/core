<?php
/*
Admissions Pipeline — transcript_generate.php
Generate an academic transcript for an enrolled student.
Shows grades, board decision, template selector, preview and download buttons.
*/

use Gibbon\Forms\Form;
use Gibbon\Services\Format;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\BoardDecisionGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\GradeImportGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\LetterTemplateGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/letter_generate.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$leadID          = intval($_REQUEST['admissionsPipelineLeadID'] ?? 0);
$selectedTemplID = intval($_REQUEST['admissionsPipelineLetterTemplateID'] ?? 0);

$leadGateway = $container->get(LeadGateway::class);
$lead        = $leadGateway->getLeadByID($leadID);

if (empty($lead)) {
    $page->addError(__('Lead not found.'));
    return;
}

$studentName     = Format::name('', $lead['preferredName'], $lead['surname'], 'Student');
$decisionGateway = $container->get(BoardDecisionGateway::class);
$decision        = $decisionGateway->getDecisionByLeadID($leadID) ?: [];

$gradeGateway = $container->get(GradeImportGateway::class);
$allGrades    = $gradeGateway->getGradesForLead($leadID);
$approvedGrades = array_values(array_filter($allGrades, fn($g) => $g['status'] === 'Approved'));

$templateGateway  = $container->get(LetterTemplateGateway::class);
$transcriptTpls   = $templateGateway->getActiveTemplatesByType('Transcript');
$templateOptions  = ['' => __('-- Default built-in layout --')];
foreach ($transcriptTpls as $t) {
    $templateOptions[$t['admissionsPipelineLetterTemplateID']] = htmlspecialchars($t['name']);
}

$page->breadcrumbs
    ->add(__('Leads'), 'leads_manage.php')
    ->add($studentName, 'leads_manage_view.php?admissionsPipelineLeadID=' . $leadID)
    ->add(__('Generate Transcript'));

// ---- Student summary card ----
echo '<div class="p-4 bg-white rounded-lg border mb-6">';
echo '<h3 class="text-lg font-semibold mb-1">' . htmlspecialchars($studentName) . '</h3>';
echo '<div class="text-sm text-gray-500 grid grid-cols-2 gap-x-6 gap-y-1 mt-2">';

$fields = [
    __('Programme')   => $lead['programmeInterest'] ?? '',
    __('Intake Year') => $lead['intakeYear'] ?? '',
    __('Email')       => $lead['email'] ?? '',
    __('Date of Birth') => !empty($lead['dateOfBirth']) ? Format::date($lead['dateOfBirth']) : '',
    __('Nationality') => $lead['nationality'] ?? '',
];
foreach ($fields as $label => $value) {
    if (!empty($value)) {
        echo '<div><span class="text-gray-400">' . $label . ':</span> <strong>' . htmlspecialchars($value) . '</strong></div>';
    }
}
echo '</div>';
echo '</div>';

// ---- Approved grades table ----
echo '<h3 style="font-size:15px;font-weight:600;color:#1e3a5f;margin:20px 0 8px;">' . __('Approved Academic Grades') . '</h3>';

if (empty($approvedGrades)) {
    $page->addMessage(__('No approved grades found for this student. Grades must be marked as Approved in the Grade Approval module before they appear in the transcript.'));
} else {
    echo '<table style="width:100%;border-collapse:collapse;font-size:13px;margin-bottom:20px;">';
    echo '<thead><tr style="background:#f3f4f6;">';
    echo '<th style="border:1px solid #d1d5db;padding:6px 10px;text-align:left;">' . __('Subject') . '</th>';
    echo '<th style="border:1px solid #d1d5db;padding:6px 10px;text-align:center;">' . __('Grade') . '</th>';
    echo '<th style="border:1px solid #d1d5db;padding:6px 10px;text-align:center;">' . __('Max') . '</th>';
    echo '<th style="border:1px solid #d1d5db;padding:6px 10px;text-align:left;">' . __('Source') . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($approvedGrades as $g) {
        echo '<tr>';
        echo '<td style="border:1px solid #d1d5db;padding:6px 10px;">' . htmlspecialchars($g['subject']) . '</td>';
        echo '<td style="border:1px solid #d1d5db;padding:6px 10px;text-align:center;">' . htmlspecialchars($g['grade']) . '</td>';
        echo '<td style="border:1px solid #d1d5db;padding:6px 10px;text-align:center;">' . htmlspecialchars($g['gradeMax'] ?? '—') . '</td>';
        echo '<td style="border:1px solid #d1d5db;padding:6px 10px;">' . htmlspecialchars($g['source']) . '</td>';
        echo '</tr>';
    }
    echo '</tbody></table>';
}

// ---- Board decision summary ----
if (!empty($decision)) {
    echo '<h3 style="font-size:15px;font-weight:600;color:#1e3a5f;margin:20px 0 8px;">' . __('Board Assessment') . '</h3>';
    echo '<table style="width:100%;border-collapse:collapse;font-size:13px;margin-bottom:20px;">';
    $decFields = [
        __('Decision')       => $decision['decision'] ?? '',
        __('Weighted Score') => isset($decision['weightedScore']) ? number_format((float)$decision['weightedScore'], 1) . '%' : '',
        __('Reviewers')      => $decision['reviewerCount'] ?? '',
    ];
    foreach ($decFields as $label => $val) {
        if ($val !== '' && $val !== null) {
            echo '<tr><td style="border:1px solid #d1d5db;padding:6px 10px;font-weight:600;width:40%;background:#f3f4f6;">' . $label . '</td>';
            echo '<td style="border:1px solid #d1d5db;padding:6px 10px;">' . htmlspecialchars($val) . '</td></tr>';
        }
    }
    echo '</table>';
}

// ---- Template selector ----
$form = Form::create('transcriptSelect', $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/transcript_generate.php');
$form->setClass('noIntBorder fullWidth');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('admissionsPipelineLeadID', $leadID);

$form->addRow()->addHeading(__('Select Transcript Template'));

$row = $form->addRow();
    $row->addLabel('admissionsPipelineLetterTemplateID', __('Template'))
        ->description(__('Leave blank to use the built-in default transcript layout.'));
    $row->addSelect('admissionsPipelineLetterTemplateID')
        ->fromArray($templateOptions)
        ->selected((string)$selectedTemplID);

$row = $form->addRow();
    $row->addSearchSubmit($session, __('Reset'), ['admissionsPipelineLeadID', 'admissionsPipelineLetterTemplateID']);

echo $form->getOutput();

// ---- Preview & download buttons ----
$absURL      = $session->get('absoluteURL');
$previewURL  = $absURL . '/modules/Admissions Pipeline/transcript_download.php'
             . '?admissionsPipelineLeadID=' . $leadID
             . '&admissionsPipelineLetterTemplateID=' . $selectedTemplID
             . '&preview=1';
$downloadURL = $absURL . '/modules/Admissions Pipeline/transcript_download.php'
             . '?admissionsPipelineLeadID=' . $leadID
             . '&admissionsPipelineLetterTemplateID=' . $selectedTemplID;

echo '<div class="mt-4 flex gap-3">';
echo '<a href="' . htmlspecialchars($downloadURL) . '" target="_blank" '
   . 'style="display:inline-block;padding:8px 18px;background:#7C3AED;color:#fff;border-radius:4px;text-decoration:none;font-size:13px;">'
   . __('Download Transcript PDF') . '</a>';
echo '</div>';
