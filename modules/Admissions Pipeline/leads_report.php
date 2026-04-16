<?php
/*
Admissions Pipeline — leads_report.php
Conversion funnel + source breakdown report for admissions and leadership.
*/

use Gibbon\Services\Format;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/leads_report.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs->add(__('Pipeline Report'));

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$leadGateway        = $container->get(LeadGateway::class);

$statusCounts = $leadGateway->getStatusCounts($gibbonSchoolYearID);
$sourceCounts = $leadGateway->getSourceCounts($gibbonSchoolYearID);

// Build lookup maps
$byStatus = [];
foreach ($statusCounts as $row) {
    $byStatus[$row['status']] = (int) $row['total'];
}
$bySource = [];
foreach ($sourceCounts as $row) {
    $bySource[$row['source']] = (int) $row['total'];
}

$totalLeads = array_sum($byStatus);

$stages = ['New', 'Contacted', 'Interested', 'Eligibility Pending', 'Eligible', 'Visit/Interview', 'Applied', 'Withdrawn'];
$stageColours = [
    'New'                 => '#6B7280',
    'Contacted'           => '#2563EB',
    'Interested'          => '#7C3AED',
    'Eligibility Pending' => '#F59E0B',
    'Eligible'            => '#10B981',
    'Visit/Interview'     => '#D97706',
    'Applied'             => '#059669',
    'Withdrawn'           => '#DC2626',
];

// ---- Summary cards ----
echo '<div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:24px">';
$summaryStats = [
    ['label' => 'Total leads',    'value' => $totalLeads],
    ['label' => 'Applications',   'value' => $byStatus['Applied']   ?? 0],
    ['label' => 'Active pipeline','value' => ($totalLeads - ($byStatus['Applied'] ?? 0) - ($byStatus['Withdrawn'] ?? 0))],
    ['label' => 'Withdrawn',      'value' => $byStatus['Withdrawn'] ?? 0],
];
foreach ($summaryStats as $stat) {
    echo '<div style="flex:1;min-width:120px;padding:14px 16px;background:var(--color-background-secondary,#f9fafb);border:1px solid #e5e7eb;border-radius:8px">';
    echo '<div style="font-size:24px;font-weight:600;color:var(--color-text-primary,#111)">' . $stat['value'] . '</div>';
    echo '<div style="font-size:12px;color:#6b7280;margin-top:2px">' . htmlspecialchars($stat['label']) . '</div>';
    echo '</div>';
}
echo '</div>';

// ---- Conversion funnel ----
echo '<h3 style="font-size:15px;font-weight:500;margin-bottom:12px">' . __('Conversion funnel') . '</h3>';
$funnelStages = ['New', 'Contacted', 'Interested', 'Visit/Interview', 'Applied'];
$maxCount = max(1, ...array_map(fn($s) => $byStatus[$s] ?? 0, $funnelStages));

echo '<div style="margin-bottom:28px">';
foreach ($funnelStages as $stage) {
    $count  = $byStatus[$stage] ?? 0;
    $pct    = $totalLeads > 0 ? round(($count / $totalLeads) * 100) : 0;
    $barPct = $maxCount > 0   ? round(($count / $maxCount) * 100)   : 0;
    $colour = $stageColours[$stage] ?? '#6B7280';

    echo '<div style="display:flex;align-items:center;gap:10px;margin-bottom:8px">';
    echo '<div style="width:120px;font-size:12px;text-align:right;color:#374151;flex-shrink:0">' . htmlspecialchars($stage) . '</div>';
    echo '<div style="flex:1;background:#f3f4f6;border-radius:4px;overflow:hidden;height:22px">';
    echo '<div style="width:' . $barPct . '%;background:' . $colour . ';height:100%;border-radius:4px;transition:width .3s"></div>';
    echo '</div>';
    echo '<div style="width:60px;font-size:12px;color:#374151;flex-shrink:0">' . $count . ' <span style="color:#9ca3af">(' . $pct . '%)</span></div>';
    echo '</div>';
}
echo '</div>';

// Conversion rate: New → Applied
$newCount     = $byStatus['New']     ?? 0;
$appliedCount = $byStatus['Applied'] ?? 0;
$convRate     = ($totalLeads - ($byStatus['Withdrawn'] ?? 0)) > 0
    ? round(($appliedCount / ($totalLeads - ($byStatus['Withdrawn'] ?? 0))) * 100, 1)
    : 0;

echo '<p style="font-size:13px;color:#374151;margin-bottom:24px">';
echo '<strong>' . __('Overall conversion rate') . ':</strong> ' . $convRate . '% '
   . __('of active leads have converted to formal applications.');
echo '</p>';

// ---- Source breakdown ----
echo '<h3 style="font-size:15px;font-weight:500;margin-bottom:12px">' . __('Lead sources') . '</h3>';
$sourceColours = [
    'Web Enquiry'  => '#2563EB',
    'Manual Entry' => '#7C3AED',
    'Email/Phone'  => '#D97706',
    'Other'        => '#6B7280',
];
$maxSource = max(1, ...array_values($bySource ?: [0]));

echo '<div style="margin-bottom:28px">';
foreach ($bySource as $source => $count) {
    $barPct = round(($count / $maxSource) * 100);
    $colour = $sourceColours[$source] ?? '#6B7280';
    echo '<div style="display:flex;align-items:center;gap:10px;margin-bottom:8px">';
    echo '<div style="width:120px;font-size:12px;text-align:right;color:#374151;flex-shrink:0">' . htmlspecialchars($source) . '</div>';
    echo '<div style="flex:1;background:#f3f4f6;border-radius:4px;overflow:hidden;height:22px">';
    echo '<div style="width:' . $barPct . '%;background:' . $colour . ';height:100%;border-radius:4px"></div>';
    echo '</div>';
    echo '<div style="width:40px;font-size:12px;color:#374151;flex-shrink:0">' . $count . '</div>';
    echo '</div>';
}
echo '</div>';

// ---- Export ----
echo '<p style="margin-top:16px">';
echo '<a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/leads_report_export.php" class="button">' . __('Export pipeline data to CSV') . '</a>';
echo '</p>';
