<?php
/*
Admissions Pipeline — board_decide.php
Form to record or change the board decision for a lead.
Shows scores summary, decision dropdown, conditions (for conditional offers), notes.
*/

use Gibbon\Forms\Form;
use Gibbon\Services\Format;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ScoringGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\BoardDecisionGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/board_review.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$leadID          = $_GET['admissionsPipelineLeadID'] ?? '';
$leadGateway     = $container->get(LeadGateway::class);
$lead            = $leadGateway->getLeadByID($leadID);

if (empty($lead)) {
    $page->addError(__('Lead not found.'));
    return;
}

$studentName     = Format::name('', $lead['preferredName'], $lead['surname'], 'Student');
$scoringGateway  = $container->get(ScoringGateway::class);
$decisionGateway = $container->get(BoardDecisionGateway::class);

$agg      = $scoringGateway->getAggregateScores($leadID);
$decision = $decisionGateway->getDecisionByLeadID($leadID);

$page->breadcrumbs
    ->add(__('Board Review'), 'board_review.php')
    ->add($studentName, 'board_review_view.php?admissionsPipelineLeadID=' . $leadID)
    ->add(__('Record Decision'));

$page->return->addReturns([
    'success0' => __('Decision saved successfully.'),
    'error2'   => __('Failed to save decision — please try again.'),
]);

// ---- Scores summary card ----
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
echo '</div>';
echo '</div>';

if ($agg['overallWeightedScore'] !== null) {
    $score  = $agg['overallWeightedScore'];
    $colour = $score >= 70 ? '#059669' : ($score >= 40 ? '#D97706' : '#DC2626');
    echo '<div class="text-right">';
    echo '<div class="text-xs text-gray-500">' . __('Weighted Score') . '</div>';
    echo '<div class="text-2xl font-bold mt-1" style="color:' . $colour . '">' . number_format($score, 1) . '%</div>';
    echo '<div class="text-xs text-gray-400">' . sprintf(__('%d reviewer(s)'), $agg['totalReviewers']) . '</div>';
    echo '</div>';
}
echo '</div>';

// Per-criteria mini summary
if (!empty($agg['criteria'])) {
    $scored = array_filter($agg['criteria'], fn($r) => $r['reviewerCount'] > 0);
    if (!empty($scored)) {
        echo '<div class="mt-3 pt-3 border-t">';
        echo '<div class="grid grid-cols-2 gap-2">';
        foreach ($scored as $row) {
            $pct    = round($row['avgPct'], 1);
            $colour = $pct >= 70 ? '#059669' : ($pct >= 40 ? '#D97706' : '#DC2626');
            echo '<div class="text-sm flex items-center justify-between">';
            echo '<span class="text-gray-600">' . htmlspecialchars($row['criteriaName']) . '</span>';
            echo '<span style="font-weight:600;color:' . $colour . '">' . number_format($row['avgScore'], 1) . '/' . $row['maxScore'] . ' (' . $pct . '%)</span>';
            echo '</div>';
        }
        echo '</div></div>';
    }
}
echo '</div>';

// ---- Decision form ----
$form = Form::create('boardDecide', $session->get('absoluteURL') . '/modules/Admissions Pipeline/board_decideProcess.php');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('admissionsPipelineLeadID', $leadID);

$form->addRow()->addHeading(__('Board Decision'));

$decisionOptions = [
    'Pending Review'      => __('Pending Review'),
    'Shortlisted'         => __('Shortlisted'),
    'Interview'           => __('Interview'),
    'Conditional Offer'   => __('Conditional Offer'),
    'Unconditional Offer' => __('Unconditional Offer'),
    'Waitlisted'          => __('Waitlisted'),
    'Rejected'            => __('Rejected'),
    'Enrolled'            => __('Enrolled'),
];

$row = $form->addRow();
    $row->addLabel('decision', __('Decision'));
    $row->addSelect('decision')
        ->fromArray($decisionOptions)
        ->required()
        ->selected($decision['decision'] ?? 'Pending Review');

// Conditions textarea — shown/hidden by JS based on decision value
$row = $form->addRow()->addClass('conditionsRow');
    $row->addLabel('conditions', __('Conditions'))
        ->description(__('Required conditions for this offer. Shown on the applicant portal.'));
    $row->addTextArea('conditions')->setRows(3)->setValue($decision['conditions'] ?? '');

$row = $form->addRow();
    $row->addLabel('notes', __('Board Notes'))
        ->description(__('Internal notes about this decision — not visible to the applicant.'));
    $row->addTextArea('notes')->setRows(4)->setValue($decision['notes'] ?? '');

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit(__('Save Decision'));

echo $form->getOutput();

// JS: show/hide conditions row based on decision
echo <<<'JS'
<script>
(function () {
    function toggleConditions() {
        var val = document.querySelector('[name="decision"]').value;
        var row = document.querySelector('.conditionsRow');
        if (row) {
            row.style.display = val === 'Conditional Offer' ? '' : 'none';
        }
    }
    var sel = document.querySelector('[name="decision"]');
    if (sel) {
        sel.addEventListener('change', toggleConditions);
        toggleConditions();
    }
})();
</script>
JS;
