<?php
/*
Admissions Pipeline — board_review_view.php
Detailed board view: all reviewer scores in a matrix, aggregate, current decision, activity log.
*/

use Gibbon\Services\Format;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ScoringGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\BoardDecisionGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ActivityGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/board_review.php')) {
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

$studentName     = Format::name('', $lead['preferredName'], $lead['surname'], 'Student');
$scoringGateway  = $container->get(ScoringGateway::class);
$decisionGateway = $container->get(BoardDecisionGateway::class);
$activityGateway = $container->get(ActivityGateway::class);

$allScores  = $scoringGateway->getScoresForLead($leadID);
$agg        = $scoringGateway->getAggregateScores($leadID);
$decision   = $decisionGateway->getDecisionByLeadID($leadID);
$activities = $activityGateway->getActivitiesForLead($leadID);

$page->breadcrumbs
    ->add(__('Board Review'), 'board_review.php')
    ->add($studentName);

$decisionColours = [
    'Pending Review'      => '#6B7280',
    'Shortlisted'         => '#2563EB',
    'Interview'           => '#7C3AED',
    'Conditional Offer'   => '#D97706',
    'Unconditional Offer' => '#059669',
    'Waitlisted'          => '#9CA3AF',
    'Rejected'            => '#DC2626',
    'Enrolled'            => '#065F46',
];

// ---- Lead summary card ----
echo '<div class="p-4 bg-white rounded-lg border mb-4">';
echo '<div class="flex items-start justify-between">';
echo '<div>';
echo '<h3 class="text-lg font-semibold">' . htmlspecialchars($studentName) . '</h3>';
echo '<div class="text-sm text-gray-500 mt-1">';
if (!empty($lead['email'])) {
    echo '<span class="mr-4">' . htmlspecialchars($lead['email']) . '</span>';
}
if (!empty($lead['programmeInterest'])) {
    echo '<span class="mr-4">' . __('Programme:') . ' <strong>' . htmlspecialchars($lead['programmeInterest']) . '</strong></span>';
}
if (!empty($lead['intakeYear'])) {
    echo '<span class="mr-4">' . __('Intake:') . ' <strong>' . htmlspecialchars($lead['intakeYear']) . '</strong></span>';
}
echo '</div>';
echo '</div>';
// Current decision badge
$currentDecision = $decision['decision'] ?? 'Pending Review';
$c = $decisionColours[$currentDecision] ?? '#6B7280';
echo '<div class="text-right">';
echo '<div class="text-xs text-gray-500 mb-1">' . __('Board Decision') . '</div>';
echo '<span style="display:inline-block;padding:4px 12px;border-radius:4px;font-size:13px;font-weight:600;background:' . $c . '20;color:' . $c . ';border:1px solid ' . $c . '40">' . htmlspecialchars($currentDecision) . '</span>';
if (!empty($decision['weightedScore'])) {
    echo '<div class="text-xs text-gray-500 mt-1">' . __('Score:') . ' <strong>' . number_format($decision['weightedScore'], 1) . '%</strong></div>';
}
echo '</div>';
echo '</div>';

// Action buttons
echo '<div class="mt-3 pt-3 border-t flex gap-2 flex-wrap">';
echo '<a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/board_score.php&admissionsPipelineLeadID=' . $leadID . '" class="button">' . __('Add / Update My Score') . '</a>';
echo '<a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/board_decide.php&admissionsPipelineLeadID=' . $leadID . '" class="button">' . __('Record Decision') . '</a>';
echo '<a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/leads_manage_view.php&admissionsPipelineLeadID=' . $leadID . '" class="button">' . __('View Lead Profile') . '</a>';
echo '</div>';
echo '</div>';

// ---- Score matrix ----
// Build pivot: criteria (rows) × reviewers (columns)
$criteriaIndex  = []; // criteriaID => ['name', 'maxScore', 'weight', 'sortOrder']
$reviewerIndex  = []; // personID => reviewerName
$scoreMatrix    = []; // [criteriaID][personID] => ['score', 'comment']

foreach ($allScores as $s) {
    $cID    = $s['admissionsPipelineScoringCriteriaID'];
    $pID    = $s['gibbonPersonID'];
    if (!isset($criteriaIndex[$cID])) {
        $criteriaIndex[$cID] = [
            'name'      => $s['criteriaName'],
            'maxScore'  => $s['maxScore'],
            'weight'    => $s['weight'],
            'sortOrder' => $s['sortOrder'],
        ];
    }
    $reviewerIndex[$pID]         = $s['reviewerName'];
    $scoreMatrix[$cID][$pID]     = ['score' => $s['score'], 'comment' => $s['comment']];
}

if (!empty($criteriaIndex) && !empty($reviewerIndex)) {
    echo '<div class="mb-4">';
    echo '<h4 class="font-semibold mb-2">' . __('Reviewer Scores') . '</h4>';
    echo '<div class="overflow-x-auto">';
    echo '<table class="w-full text-sm border-collapse">';

    // Header row
    echo '<thead><tr class="bg-gray-50">';
    echo '<th class="text-left p-2 border font-medium">' . __('Criteria') . '</th>';
    echo '<th class="text-center p-2 border font-medium text-gray-500 text-xs">' . __('Max') . '</th>';
    echo '<th class="text-center p-2 border font-medium text-gray-500 text-xs">' . __('Weight') . '</th>';
    foreach ($reviewerIndex as $pID => $rName) {
        echo '<th class="text-center p-2 border font-medium">' . htmlspecialchars($rName) . '</th>';
    }
    echo '<th class="text-center p-2 border font-medium">' . __('Avg') . '</th>';
    echo '</tr></thead>';

    echo '<tbody>';
    // Sort criteria by sortOrder then name
    uasort($criteriaIndex, fn($a, $b) => $a['sortOrder'] <=> $b['sortOrder'] ?: strcmp($a['name'], $b['name']));

    foreach ($criteriaIndex as $cID => $cInfo) {
        echo '<tr class="hover:bg-gray-50">';
        echo '<td class="p-2 border font-medium">' . htmlspecialchars($cInfo['name']) . '</td>';
        echo '<td class="text-center p-2 border text-gray-500">' . $cInfo['maxScore'] . '</td>';
        echo '<td class="text-center p-2 border text-gray-500">' . number_format($cInfo['weight'], 2) . '</td>';

        $scoresForCriteria = [];
        foreach ($reviewerIndex as $pID => $rName) {
            $entry = $scoreMatrix[$cID][$pID] ?? null;
            if ($entry !== null && $entry['score'] !== null) {
                $pct    = $cInfo['maxScore'] > 0 ? round($entry['score'] / $cInfo['maxScore'] * 100) : 0;
                $colour = $pct >= 70 ? '#059669' : ($pct >= 40 ? '#D97706' : '#DC2626');
                $cell   = '<span style="font-weight:600;color:' . $colour . '">' . $entry['score'] . '</span>';
                if (!empty($entry['comment'])) {
                    $cell .= '<br><span class="text-gray-500 text-xs" title="' . htmlspecialchars($entry['comment']) . '">' . mb_substr(htmlspecialchars($entry['comment']), 0, 30) . (mb_strlen($entry['comment']) > 30 ? '…' : '') . '</span>';
                }
                $scoresForCriteria[] = $entry['score'];
            } else {
                $cell = '<span class="text-gray-300">—</span>';
            }
            echo '<td class="text-center p-2 border">' . $cell . '</td>';
        }

        // Average
        if (!empty($scoresForCriteria)) {
            $avg    = array_sum($scoresForCriteria) / count($scoresForCriteria);
            $pct    = $cInfo['maxScore'] > 0 ? round($avg / $cInfo['maxScore'] * 100) : 0;
            $colour = $pct >= 70 ? '#059669' : ($pct >= 40 ? '#D97706' : '#DC2626');
            echo '<td class="text-center p-2 border font-semibold" style="color:' . $colour . '">' . number_format($avg, 1) . '</td>';
        } else {
            echo '<td class="text-center p-2 border text-gray-300">—</td>';
        }
        echo '</tr>';
    }

    // Weighted score row
    echo '<tr class="bg-gray-50 font-semibold">';
    echo '<td class="p-2 border" colspan="3">' . __('Overall Weighted Score') . '</td>';
    $reviewerWeightedScores = [];
    foreach ($reviewerIndex as $pID => $rName) {
        // Calculate per-reviewer weighted score
        $weightedSum  = 0;
        $totalWeight  = 0;
        foreach ($criteriaIndex as $cID2 => $cInfo2) {
            $entry = $scoreMatrix[$cID2][$pID] ?? null;
            if ($entry !== null && $entry['score'] !== null && $cInfo2['maxScore'] > 0) {
                $weightedSum  += ($entry['score'] / $cInfo2['maxScore'] * 100) * $cInfo2['weight'];
                $totalWeight  += $cInfo2['weight'];
            }
        }
        if ($totalWeight > 0) {
            $ws = round($weightedSum / $totalWeight, 1);
            $colour = $ws >= 70 ? '#059669' : ($ws >= 40 ? '#D97706' : '#DC2626');
            echo '<td class="text-center p-2 border" style="color:' . $colour . '">' . $ws . '%</td>';
            $reviewerWeightedScores[] = $ws;
        } else {
            echo '<td class="text-center p-2 border text-gray-300">—</td>';
        }
    }
    // Overall avg weighted
    if (!empty($reviewerWeightedScores)) {
        $overall = array_sum($reviewerWeightedScores) / count($reviewerWeightedScores);
        $colour  = $overall >= 70 ? '#059669' : ($overall >= 40 ? '#D97706' : '#DC2626');
        echo '<td class="text-center p-2 border" style="color:' . $colour . '">' . number_format($overall, 1) . '%</td>';
    } else {
        echo '<td class="text-center p-2 border text-gray-300">—</td>';
    }
    echo '</tr>';
    echo '</tbody></table></div></div>';
} else {
    echo '<div class="p-4 bg-gray-50 border rounded-lg mb-4 text-sm text-gray-500">' . __('No scores have been submitted for this lead yet.') . '</div>';
}

// ---- Aggregate per-criteria summary ----
if (!empty($agg['criteria'])) {
    echo '<div class="mb-4">';
    echo '<h4 class="font-semibold mb-2">' . __('Aggregate Score Summary') . '</h4>';
    echo '<table class="w-full text-sm border-collapse">';
    echo '<thead><tr class="bg-gray-50">';
    echo '<th class="text-left p-2 border font-medium">' . __('Criteria') . '</th>';
    echo '<th class="text-center p-2 border font-medium">' . __('Reviewers') . '</th>';
    echo '<th class="text-center p-2 border font-medium">' . __('Avg Score') . '</th>';
    echo '<th class="text-center p-2 border font-medium">' . __('Avg %') . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($agg['criteria'] as $row) {
        $pct    = $row['reviewerCount'] > 0 ? round($row['avgPct'], 1) : null;
        $colour = $pct !== null ? ($pct >= 70 ? '#059669' : ($pct >= 40 ? '#D97706' : '#DC2626')) : '#9CA3AF';
        echo '<tr>';
        echo '<td class="p-2 border">' . htmlspecialchars($row['criteriaName']) . '</td>';
        echo '<td class="text-center p-2 border">' . ($row['reviewerCount'] ?: '<span class="text-gray-300">0</span>') . '</td>';
        echo '<td class="text-center p-2 border">';
        echo $row['reviewerCount'] > 0 ? '<span style="color:' . $colour . ';font-weight:600">' . number_format($row['avgScore'], 1) . ' / ' . $row['maxScore'] . '</span>' : '<span class="text-gray-300">—</span>';
        echo '</td>';
        echo '<td class="text-center p-2 border">';
        echo $pct !== null ? '<span style="color:' . $colour . ';font-weight:600">' . $pct . '%</span>' : '<span class="text-gray-300">—</span>';
        echo '</td>';
        echo '</tr>';
    }
    // Overall row
    $overallScore  = $agg['overallWeightedScore'];
    $overallColour = $overallScore !== null ? ($overallScore >= 70 ? '#059669' : ($overallScore >= 40 ? '#D97706' : '#DC2626')) : '#9CA3AF';
    echo '<tr class="bg-gray-50 font-semibold">';
    echo '<td class="p-2 border">' . __('Overall Weighted Score') . '</td>';
    echo '<td class="text-center p-2 border">' . $agg['totalReviewers'] . '</td>';
    echo '<td class="text-center p-2 border" colspan="1">—</td>';
    echo '<td class="text-center p-2 border" style="color:' . $overallColour . '">';
    echo $overallScore !== null ? number_format($overallScore, 1) . '%' : '—';
    echo '</td>';
    echo '</tr>';
    echo '</tbody></table></div>';
}

// ---- Board decision details ----
if (!empty($decision)) {
    echo '<div class="p-4 bg-white rounded-lg border mb-4">';
    echo '<h4 class="font-semibold mb-2">' . __('Board Decision Details') . '</h4>';
    echo '<table class="text-sm w-full">';
    echo '<tr><td class="text-gray-500 pr-4 py-1 w-40">' . __('Decision') . '</td><td>';
    $c = $decisionColours[$decision['decision']] ?? '#6B7280';
    echo '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:12px;font-weight:500;background:' . $c . '20;color:' . $c . ';border:1px solid ' . $c . '40">' . htmlspecialchars($decision['decision']) . '</span>';
    echo '</td></tr>';
    if (!empty($decision['previousDecision'])) {
        echo '<tr><td class="text-gray-500 pr-4 py-1">' . __('Previous') . '</td><td>' . htmlspecialchars($decision['previousDecision']) . '</td></tr>';
    }
    if (!empty($decision['conditions'])) {
        echo '<tr><td class="text-gray-500 pr-4 py-1 align-top">' . __('Conditions') . '</td><td>' . nl2br(htmlspecialchars($decision['conditions'])) . '</td></tr>';
    }
    if (!empty($decision['notes'])) {
        echo '<tr><td class="text-gray-500 pr-4 py-1 align-top">' . __('Notes') . '</td><td>' . nl2br(htmlspecialchars($decision['notes'])) . '</td></tr>';
    }
    if (!empty($decision['decisionByName'])) {
        echo '<tr><td class="text-gray-500 pr-4 py-1">' . __('Decided by') . '</td><td>' . htmlspecialchars($decision['decisionByName']) . '</td></tr>';
    }
    if (!empty($decision['timestampDecision'])) {
        echo '<tr><td class="text-gray-500 pr-4 py-1">' . __('Decision date') . '</td><td>' . Format::dateReadable($decision['timestampDecision']) . '</td></tr>';
    }
    echo '</table>';
    echo '</div>';
}

// ---- Activity log ----
if (!empty($activities)) {
    echo '<div class="mb-4">';
    echo '<h4 class="font-semibold mb-2">' . __('Activity Log') . '</h4>';
    echo '<div class="space-y-2">';
    foreach ($activities as $act) {
        echo '<div class="p-2 border rounded-lg text-sm">';
        echo '<div class="flex items-center justify-between">';
        echo '<span class="font-medium">' . htmlspecialchars($act['type']) . '</span>';
        echo '<span class="text-gray-400 text-xs">' . Format::dateReadable($act['timestamp']) . '</span>';
        echo '</div>';
        echo '<div class="text-gray-700 mt-1">' . nl2br(htmlspecialchars($act['detail'])) . '</div>';
        if (!empty($act['staffName'])) {
            echo '<div class="text-gray-400 text-xs mt-1">' . __('By:') . ' ' . htmlspecialchars($act['staffName']) . '</div>';
        }
        echo '</div>';
    }
    echo '</div>';
    echo '</div>';
}

echo '<p><a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/board_review.php" class="button">' . __('Back to Board Review') . '</a></p>';
