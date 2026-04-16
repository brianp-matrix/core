<?php
/*
Admissions Pipeline — letter_bulk.php
Bulk letter generation: choose a template and a set of leads, download combined PDF.
*/

use Gibbon\Forms\Form;
use Gibbon\Services\Format;
use Gibbon\Tables\DataTable;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\BoardDecisionGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\LetterTemplateGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/letter_generate.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs->add(__('Bulk Letter Generation'));

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');

$templateGateway = $container->get(LetterTemplateGateway::class);
$leadGateway     = $container->get(LeadGateway::class);
$decisionGateway = $container->get(BoardDecisionGateway::class);

// Active template options
$allTemplates    = $templateGateway->getActiveTemplates();
$templateOptions = ['' => __('-- Select a template --')];
foreach ($allTemplates as $t) {
    $templateOptions[$t['admissionsPipelineLetterTemplateID']] = htmlspecialchars($t['name'] . ' (' . $t['type'] . ')');
}

// Filters
$decisionFilter = $_REQUEST['decision'] ?? '';
$selectedTemplID = intval($_REQUEST['admissionsPipelineLetterTemplateID'] ?? 0);

// ---- Filter form ----
$filterForm = Form::create('bulkFilter', $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/letter_bulk.php');
$filterForm->setClass('noIntBorder fullWidth');
$filterForm->addHiddenValue('address', $session->get('address'));

$filterForm->addRow()->addHeading(__('Filter Leads'));

$row = $filterForm->addRow();
    $row->addLabel('admissionsPipelineLetterTemplateID', __('Template'));
    $row->addSelect('admissionsPipelineLetterTemplateID')
        ->fromArray($templateOptions)
        ->selected((string)$selectedTemplID)
        ->required();

$row = $filterForm->addRow();
    $row->addLabel('decision', __('Filter by Decision'));
    $row->addSelect('decision')
        ->fromArray([
            ''                    => __('All decisions'),
            'Unconditional Offer' => __('Unconditional Offer'),
            'Conditional Offer'   => __('Conditional Offer'),
            'Shortlisted'         => __('Shortlisted'),
            'Interview'           => __('Interview'),
            'Waitlisted'          => __('Waitlisted'),
            'Enrolled'            => __('Enrolled'),
            'Rejected'            => __('Rejected'),
        ])
        ->selected($decisionFilter);

$row = $filterForm->addRow();
    $row->addSearchSubmit($session, __('Reset'), ['admissionsPipelineLetterTemplateID', 'decision']);

echo $filterForm->getOutput();

// ---- Leads list with checkboxes ----
$criteria = $leadGateway->newQueryCriteria(true)
    ->sortBy(['l.surname', 'l.preferredName'])
    ->fromPOST();

$allLeads = $leadGateway->queryLeads($criteria, $gibbonSchoolYearID);

// Fetch decisions for all leads in this result set
$decisionMap = [];
foreach ($allLeads as $row) {
    $dec = $decisionGateway->getDecisionByLeadID($row['admissionsPipelineLeadID']);
    $decisionMap[$row['admissionsPipelineLeadID']] = $dec ?: [];
}

// Apply decision filter client-side (filter results array)
$filteredLeads = [];
foreach ($allLeads as $row) {
    $dec = $decisionMap[$row['admissionsPipelineLeadID']]['decision'] ?? '';
    if ($decisionFilter !== '' && $dec !== $decisionFilter) continue;
    $filteredLeads[] = $row;
}

if (empty($filteredLeads)) {
    $page->addMessage(__('No leads match the selected filter.'));
} else {
    $absURL      = $session->get('absoluteURL');
    $downloadURL = $absURL . '/modules/Admissions Pipeline/letter_bulk_download.php';

    echo '<form method="GET" action="' . htmlspecialchars($downloadURL) . '" target="_blank" id="bulkDownloadForm">';
    echo '<input type="hidden" name="admissionsPipelineLetterTemplateID" value="' . $selectedTemplID . '">';

    echo '<div class="mt-4 mb-3 flex items-center justify-between">';
    echo '<div>';
    echo '<label style="font-size:13px;">';
    echo '<input type="checkbox" id="selectAllLeads" style="margin-right:6px;">';
    echo __('Select all visible leads');
    echo '</label>';
    echo '</div>';
    echo '<button type="submit" id="bulkDownloadBtn" '
       . 'style="padding:8px 18px;background:#2563EB;color:#fff;border:none;border-radius:4px;cursor:pointer;font-size:13px;" '
       . 'onclick="return validateBulkForm()">'
       . __('Generate & Download PDF') . '</button>';
    echo '</div>';

    echo '<table style="width:100%;border-collapse:collapse;font-size:13px;" class="smallIntBorder">';
    echo '<thead><tr style="background:#f3f4f6;">';
    echo '<th style="border:1px solid #d1d5db;padding:6px 10px;width:36px;"></th>';
    echo '<th style="border:1px solid #d1d5db;padding:6px 10px;">' . __('Student') . '</th>';
    echo '<th style="border:1px solid #d1d5db;padding:6px 10px;">' . __('Programme') . '</th>';
    echo '<th style="border:1px solid #d1d5db;padding:6px 10px;">' . __('Intake') . '</th>';
    echo '<th style="border:1px solid #d1d5db;padding:6px 10px;">' . __('Decision') . '</th>';
    echo '</tr></thead><tbody>';

    foreach ($filteredLeads as $row) {
        $lid     = $row['admissionsPipelineLeadID'];
        $name    = htmlspecialchars(Format::name('', $row['preferredName'], $row['surname'], 'Student'));
        $prog    = htmlspecialchars($row['programmeInterest'] ?? '—');
        $intake  = htmlspecialchars($row['intakeYear'] ?? '—');
        $dec     = $decisionMap[$lid]['decision'] ?? '';

        $decColours = [
            'Unconditional Offer' => '#059669',
            'Conditional Offer'   => '#D97706',
            'Enrolled'            => '#2563EB',
            'Rejected'            => '#DC2626',
        ];
        $c = $decColours[$dec] ?? '#6B7280';
        $decBadge = !empty($dec)
            ? '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:500;background:' . $c . '20;color:' . $c . ';border:1px solid ' . $c . '40">' . htmlspecialchars($dec) . '</span>'
            : '<span style="color:#9ca3af">' . __('None') . '</span>';

        echo '<tr>';
        echo '<td style="border:1px solid #d1d5db;padding:6px 10px;text-align:center;">';
        echo '<input type="checkbox" class="bulkLeadCheck" name="leadIDs[]" value="' . $lid . '">';
        echo '</td>';
        echo '<td style="border:1px solid #d1d5db;padding:6px 10px;">' . $name . '</td>';
        echo '<td style="border:1px solid #d1d5db;padding:6px 10px;">' . $prog . '</td>';
        echo '<td style="border:1px solid #d1d5db;padding:6px 10px;">' . $intake . '</td>';
        echo '<td style="border:1px solid #d1d5db;padding:6px 10px;">' . $decBadge . '</td>';
        echo '</tr>';
    }

    echo '</tbody></table>';
    echo '</form>';

    echo <<<'JS'
<script>
document.getElementById('selectAllLeads').addEventListener('change', function() {
    document.querySelectorAll('.bulkLeadCheck').forEach(function(cb) {
        cb.checked = this.checked;
    }, this);
});

function validateBulkForm() {
    var checked = document.querySelectorAll('.bulkLeadCheck:checked');
    if (checked.length === 0) {
        alert('Please select at least one lead.');
        return false;
    }
    var templateID = document.querySelector('[name="admissionsPipelineLetterTemplateID"]').value;
    if (!templateID) {
        alert('Please select a template first.');
        return false;
    }
    return true;
}
</script>
JS;
}
