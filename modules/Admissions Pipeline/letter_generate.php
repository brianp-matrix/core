<?php
/*
Admissions Pipeline — letter_generate.php
Generate a letter for a single lead: choose template, preview, download.
*/

use Gibbon\Forms\Form;
use Gibbon\Services\Format;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\BoardDecisionGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\LetterTemplateGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/letter_generate.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$leadID          = intval($_REQUEST['admissionsPipelineLeadID'] ?? 0);
$selectedTemplID = intval($_REQUEST['admissionsPipelineLetterTemplateID'] ?? 0);

$leadGateway     = $container->get(LeadGateway::class);
$lead            = $leadGateway->getLeadByID($leadID);

if (empty($lead)) {
    $page->addError(__('Lead not found.'));
    return;
}

$studentName     = Format::name('', $lead['preferredName'], $lead['surname'], 'Student');
$decisionGateway = $container->get(BoardDecisionGateway::class);
$decision        = $decisionGateway->getDecisionByLeadID($leadID) ?: [];

$page->breadcrumbs
    ->add(__('Leads'), 'leads_manage.php')
    ->add($studentName, 'leads_manage_view.php?admissionsPipelineLeadID=' . $leadID)
    ->add(__('Generate Letter'));

// Determine which template types to suggest based on the board decision
$templateGateway = $container->get(LetterTemplateGateway::class);
$allTemplates    = $templateGateway->getActiveTemplates();

// Build options array with type hints
$templateOptions = ['' => __('-- Select a template --')];
foreach ($allTemplates as $t) {
    $templateOptions[$t['admissionsPipelineLetterTemplateID']] = htmlspecialchars($t['name'] . ' (' . $t['type'] . ')');
}

// ---- Lead summary card ----
echo '<div class="p-4 bg-white rounded-lg border mb-6">';
echo '<div class="flex items-start justify-between">';
echo '<div>';
echo '<h3 class="text-lg font-semibold">' . htmlspecialchars($studentName) . '</h3>';
echo '<div class="text-sm text-gray-500 mt-1">';
if (!empty($lead['programmeInterest'])) {
    echo '<span class="mr-4">' . __('Programme:') . ' <strong>' . htmlspecialchars($lead['programmeInterest']) . '</strong></span>';
}
if (!empty($lead['intakeYear'])) {
    echo '<span class="mr-4">' . __('Intake:') . ' <strong>' . htmlspecialchars($lead['intakeYear']) . '</strong></span>';
}
if (!empty($lead['email'])) {
    echo '<span class="mr-4">' . __('Email:') . ' <strong>' . htmlspecialchars($lead['email']) . '</strong></span>';
}
echo '</div>';
echo '</div>';

if (!empty($decision['decision'])) {
    $decColours = [
        'Unconditional Offer' => '#059669',
        'Conditional Offer'   => '#D97706',
        'Enrolled'            => '#2563EB',
        'Rejected'            => '#DC2626',
    ];
    $c = $decColours[$decision['decision']] ?? '#6B7280';
    echo '<div class="text-right">';
    echo '<div class="text-xs text-gray-500">' . __('Decision') . '</div>';
    echo '<div class="mt-1" style="display:inline-block;padding:3px 10px;border-radius:4px;font-size:13px;font-weight:600;background:' . $c . '20;color:' . $c . ';border:1px solid ' . $c . '40">'
       . htmlspecialchars($decision['decision']) . '</div>';
    echo '</div>';
}

echo '</div></div>';

// ---- Template selector form ----
$form = Form::create('letterGenerate', $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/letter_generate.php');
$form->setClass('noIntBorder fullWidth');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('admissionsPipelineLeadID', $leadID);

$form->addRow()->addHeading(__('Select Template'));

$row = $form->addRow();
    $row->addLabel('admissionsPipelineLetterTemplateID', __('Template'))
        ->description(__('Choose the letter template to use for this lead.'));
    $row->addSelect('admissionsPipelineLetterTemplateID')
        ->fromArray($templateOptions)
        ->selected((string)$selectedTemplID);

$row = $form->addRow();
    $row->addSearchSubmit($session, __('Reset'), ['admissionsPipelineLeadID', 'admissionsPipelineLetterTemplateID']);

echo $form->getOutput();

// ---- Preview & download buttons (only shown when a template is selected) ----
if ($selectedTemplID > 0) {
    $tpl = $templateGateway->getByID($selectedTemplID);
    if (!empty($tpl)) {
        $absURL    = $session->get('absoluteURL');
        $previewURL = $absURL . '/modules/Admissions Pipeline/letter_preview.php'
                    . '?admissionsPipelineLeadID=' . $leadID
                    . '&admissionsPipelineLetterTemplateID=' . $selectedTemplID;
        $downloadURL = $absURL . '/modules/Admissions Pipeline/letter_download.php'
                    . '?admissionsPipelineLeadID=' . $leadID
                    . '&admissionsPipelineLetterTemplateID=' . $selectedTemplID;

        echo '<div class="mt-4 flex gap-3">';
        echo '<button type="button" onclick="showPreview()" '
           . 'class="button" style="background:#2563EB;color:#fff;border:none;padding:8px 18px;border-radius:4px;cursor:pointer;">'
           . __('Preview Letter') . '</button>';
        echo '<a href="' . htmlspecialchars($downloadURL) . '" target="_blank" '
           . 'style="display:inline-block;padding:8px 18px;background:#059669;color:#fff;border-radius:4px;text-decoration:none;font-size:13px;">'
           . __('Download PDF') . '</a>';
        echo '</div>';

        echo '<div id="letterPreviewContainer" style="display:none;margin-top:24px;border:1px solid #d1d5db;border-radius:6px;overflow:hidden;">';
        echo '<div style="background:#f9fafb;padding:8px 14px;border-bottom:1px solid #d1d5db;font-size:12px;color:#6b7280;">'
           . __('Letter Preview') . '</div>';
        echo '<iframe id="letterPreviewFrame" src="" style="width:100%;min-height:700px;border:none;" sandbox="allow-same-origin"></iframe>';
        echo '</div>';

        echo <<<JS
<script>
function showPreview() {
    var container = document.getElementById('letterPreviewContainer');
    var frame     = document.getElementById('letterPreviewFrame');
    container.style.display = 'block';
    frame.src = '{$previewURL}';
    container.scrollIntoView({behavior:'smooth', block:'start'});
}
</script>
JS;
    }
}
