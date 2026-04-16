<?php
/*
Admissions Pipeline — board_score.php
Scoring form for a reviewer to score a single lead against all active criteria.
*/

use Gibbon\Forms\Form;
use Gibbon\Services\Format;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ScoringGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\BoardDecisionGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/board_score.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$leadID         = $_GET['admissionsPipelineLeadID'] ?? '';
$leadGateway    = $container->get(LeadGateway::class);
$lead           = $leadGateway->getLeadByID($leadID);

if (empty($lead)) {
    $page->addError(__('Lead not found.'));
    return;
}

$gibbonPersonID = $session->get('gibbonPersonID');
$scoringGateway = $container->get(ScoringGateway::class);

// Get active criteria for this lead's programme
$criteria = $scoringGateway->getActiveCriteria($lead['programmeInterest']);

if (empty($criteria)) {
    $page->addWarning(__('No active scoring criteria found. Please ask an administrator to configure the scoring rubric.'));
}

// Get existing scores by this reviewer for pre-population
$existingScores = $scoringGateway->getScoresByReviewer($leadID, $gibbonPersonID);
$scoreMap = [];
foreach ($existingScores as $s) {
    $scoreMap[$s['admissionsPipelineScoringCriteriaID']] = $s;
}

// Get current board decision for context
$decisionGateway = $container->get(BoardDecisionGateway::class);
$decision        = $decisionGateway->getDecisionByLeadID($leadID);

$studentName = Format::name('', $lead['preferredName'], $lead['surname'], 'Student');

$page->breadcrumbs
    ->add(__('Board Review'), 'board_review.php')
    ->add($studentName, 'board_review_view.php?admissionsPipelineLeadID=' . $leadID)
    ->add(__('Score'));

$page->return->addReturns([
    'success0' => __('Scores saved successfully.'),
    'error2'   => __('Failed to save scores — please try again.'),
]);

// --- Lead summary card ---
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
echo '<span>' . __('Status:') . ' <strong>' . htmlspecialchars($lead['status']) . '</strong></span>';
echo '</div>';
echo '</div>';

if (!empty($decision)) {
    $colours = [
        'Pending Review'     => '#6B7280',
        'Shortlisted'        => '#2563EB',
        'Interview'          => '#7C3AED',
        'Conditional Offer'  => '#D97706',
        'Unconditional Offer'=> '#059669',
        'Waitlisted'         => '#9CA3AF',
        'Rejected'           => '#DC2626',
        'Enrolled'           => '#065F46',
    ];
    $dec = $decision['decision'];
    $c   = $colours[$dec] ?? '#6B7280';
    echo '<div>';
    echo '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:12px;font-weight:500;background:' . $c . '20;color:' . $c . ';border:1px solid ' . $c . '40">' . htmlspecialchars($dec) . '</span>';
    echo '</div>';
}
echo '</div>';

// Show aggregate score if others have scored
$agg = $scoringGateway->getAggregateScores($leadID);
if ($agg['totalReviewers'] > 0) {
    echo '<div class="mt-3 pt-3 border-t text-sm text-gray-600">';
    echo sprintf(
        __('%d reviewer(s) have scored this lead. Current weighted average: <strong>%s%%</strong>'),
        $agg['totalReviewers'],
        $agg['overallWeightedScore'] !== null ? number_format($agg['overallWeightedScore'], 1) : '—'
    );
    echo '</div>';
}
echo '</div>';

if (empty($criteria)) {
    return;
}

// --- Scoring form ---
$form = Form::create('boardScore', $session->get('absoluteURL') . '/modules/Admissions Pipeline/board_scoreProcess.php');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('admissionsPipelineLeadID', $leadID);

$form->addRow()->addHeading(__('Score This Applicant'));

foreach ($criteria as $c) {
    $cID      = $c['admissionsPipelineScoringCriteriaID'];
    $existing = $scoreMap[$cID] ?? null;

    $form->addRow()->addHeading($c['name'])->append(
        '<span class="text-sm font-normal text-gray-500 ml-2">(' . __('Max') . ': ' . $c['maxScore'] . ' | ' . __('Weight') . ': ' . number_format($c['weight'], 2) . ')</span>'
    );

    if (!empty($c['description'])) {
        $row = $form->addRow();
            $row->addContent('<p class="text-sm text-gray-600 col-span-2">' . nl2br(htmlspecialchars($c['description'])) . '</p>');
    }

    $row = $form->addRow();
        $row->addLabel('score_' . $cID, __('Score'))
            ->description(__('Enter a value from 0 to') . ' ' . $c['maxScore']);
        $row->addNumber('score_' . $cID)
            ->minimum(0)
            ->maximum($c['maxScore'])
            ->onlyInteger(true)
            ->setValue($existing['score'] ?? '');

    $row = $form->addRow();
        $row->addLabel('comment_' . $cID, __('Comment'))
            ->description(__('Optional notes for this criteria.'));
        $row->addTextArea('comment_' . $cID)->setRows(2)->setValue($existing['comment'] ?? '');
}

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit(__('Save Scores'));

echo $form->getOutput();

// Link back to full view
echo '<p class="mt-4"><a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/board_review_view.php&admissionsPipelineLeadID=' . $leadID . '" class="button">' . __('View All Scores') . '</a></p>';
