<?php
/*
Student Dashboard module — hook_studentProfile.php
Compact summary widget embedded as a tab in the core Student Profile view.
Shows KPI tiles, programme info, recent timeline entries, and a link to the full dashboard.
*/

use Gibbon\Services\Format;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\StudentDashboard\Domain\StudentSummaryGateway;
use Gibbon\Module\StudentDashboard\Domain\KPIGateway;
use Gibbon\Module\StudentDashboard\Domain\TimelineAggregator;

// $gibbonPersonID is available from the parent student_view_details.php scope

if (empty($gibbonPersonID)) {
    echo Format::alert(__('No student specified.'), 'error');
    return;
}

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$settingGateway     = $container->get(SettingGateway::class);
$summaryGateway     = $container->get(StudentSummaryGateway::class);
$kpiGateway         = $container->get(KPIGateway::class);

$student = $summaryGateway->getStudentSummary($gibbonPersonID, $gibbonSchoolYearID);

if (empty($student)) {
    echo Format::alert(__('Student not found.'), 'error');
    return;
}

// ---- Link to full dashboard ----

echo '<div class="mb-4">';
echo '<a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Student Dashboard/dashboard_view.php&gibbonPersonID=' . $gibbonPersonID . '" class="button">' . __('Open Full Dashboard') . '</a>';
if (!empty($student['admissionsPipelineLeadID'])) {
    echo ' <a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/leads_manage_view.php&admissionsPipelineLeadID=' . $student['admissionsPipelineLeadID'] . '" class="button">' . __('Pipeline History') . '</a>';
}
echo ' <a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Student Dashboard/comms_log.php&gibbonPersonID=' . $gibbonPersonID . '" class="button">' . __('Communication Log') . '</a>';
echo ' <a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Student Dashboard/docs_vault.php&gibbonPersonID=' . $gibbonPersonID . '" class="button">' . __('Document Vault') . '</a>';
echo '</div>';

// ---- Pipeline info (if linked) ----

if (!empty($student['admissionsPipelineLeadID'])) {
    $pipelineColour = [
        'New'             => '#6B7280',
        'Contacted'       => '#2563EB',
        'Interested'      => '#7C3AED',
        'Visit/Interview' => '#D97706',
        'Applied'         => '#059669',
        'Withdrawn'       => '#DC2626',
    ];
    $pc = $pipelineColour[$student['pipelineStatus']] ?? '#6B7280';

    echo '<div class="flex flex-wrap gap-4 mb-4 p-3 bg-gray-50 rounded-lg border">';
    echo '<div class="flex-1">';
    echo '<p class="text-sm"><strong>' . __('Programme:') . '</strong> ' . htmlspecialchars($student['programmeInterest'] ?? '—') . '</p>';
    echo '<p class="text-sm"><strong>' . __('Source:') . '</strong> ' . htmlspecialchars($student['pipelineSource'] ?? '—');
    if (!empty($student['pipelineDate'])) {
        echo ' &bull; <strong>' . __('Enquiry:') . '</strong> ' . Format::dateReadable($student['pipelineDate']);
    }
    echo '</p>';
    echo '</div>';
    echo '<div>';
    echo '<span style="display:inline-block;padding:4px 10px;border-radius:4px;font-size:11px;font-weight:600;background:' . $pc . '20;color:' . $pc . ';border:1px solid ' . $pc . '40">'
       . htmlspecialchars(__($student['pipelineStatus'] ?? '')) . '</span>';
    echo '</div>';
    echo '</div>';
}

// ---- KPI Tiles ----

$cacheTTL = (int) ($settingGateway->getSettingByScope('Student Dashboard', 'kpiCacheTTL') ?: 3600);
$kpis = $kpiGateway->getKPIs($gibbonPersonID, $gibbonSchoolYearID, $cacheTTL);

$attendanceThreshold = (int) ($settingGateway->getSettingByScope('Student Dashboard', 'attendanceAlertThreshold') ?: 80);
$gradeThreshold      = (int) ($settingGateway->getSettingByScope('Student Dashboard', 'gradeAlertThreshold') ?: 50);
$behaviourThreshold  = (int) ($settingGateway->getSettingByScope('Student Dashboard', 'behaviourAlertThreshold') ?: 3);

echo '<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">';

// Attendance
$attVal   = $kpis['attendancePercent'];
$attColor = ($attVal !== null && $attVal < $attendanceThreshold) ? '#DC2626' : '#059669';
echo '<div class="p-3 bg-white rounded border text-center">';
echo '<p class="text-xs text-gray-500 uppercase">' . __('Attendance') . '</p>';
echo '<p class="text-xl font-bold" style="color:' . $attColor . '">' . ($attVal !== null ? $attVal . '%' : '—') . '</p>';
echo '</div>';

// Grades
$gradeVal   = $kpis['gradeAverage'];
$gradeColor = ($gradeVal !== null && $gradeVal < $gradeThreshold) ? '#DC2626' : '#2563EB';
echo '<div class="p-3 bg-white rounded border text-center">';
echo '<p class="text-xs text-gray-500 uppercase">' . __('Grade Avg') . '</p>';
echo '<p class="text-xl font-bold" style="color:' . $gradeColor . '">' . ($gradeVal !== null ? $gradeVal : '—') . '</p>';
echo '</div>';

// Behaviour
$behNeg = (int) $kpis['behaviourNegative'];
$behPos = (int) $kpis['behaviourPositive'];
echo '<div class="p-3 bg-white rounded border text-center">';
echo '<p class="text-xs text-gray-500 uppercase">' . __('Behaviour') . '</p>';
echo '<p class="text-xl font-bold"><span style="color:#059669">+' . $behPos . '</span> <span style="color:#DC2626">-' . $behNeg . '</span></p>';
echo '</div>';

// Documents
$docsOut = (int) $kpis['outstandingDocuments'];
$docsColor = ($docsOut > 0) ? '#D97706' : '#059669';
echo '<div class="p-3 bg-white rounded border text-center">';
echo '<p class="text-xs text-gray-500 uppercase">' . __('Outstanding Docs') . '</p>';
echo '<p class="text-xl font-bold" style="color:' . $docsColor . '">' . $docsOut . '</p>';
echo '</div>';

echo '</div>';

// ---- Recent Timeline (last 10 entries) ----

$sourcesStr     = $settingGateway->getSettingByScope('Student Dashboard', 'timelineSources') ?: 'Notes,Behaviour,Attendance,Grades,Pipeline,Communications';
$enabledSources = array_map('trim', explode(',', $sourcesStr));
$enabledSources[] = 'Activities';

$aggregator = new TimelineAggregator($pdo);
$timeline   = $aggregator->getTimeline($gibbonPersonID, $gibbonSchoolYearID, $enabledSources, 1, 10);

echo '<h4 class="text-sm font-semibold mt-4 mb-2">' . __('Recent Activity') . '</h4>';

if (empty($timeline['entries'])) {
    echo '<p class="text-gray-500 text-sm">' . __('No recent activity.') . '</p>';
} else {
    echo '<div class="space-y-1">';
    foreach ($timeline['entries'] as $entry) {
        $sourceBadge = '<span class="inline-block text-xs px-1 py-0.5 rounded bg-gray-200 text-gray-500 ml-1">' . htmlspecialchars($entry['source']) . '</span>';

        echo '<div class="flex gap-2 p-2 rounded border border-gray-100 bg-gray-50 text-sm">';
        echo '<div class="leading-none mt-0.5">' . ($entry['icon'] ?? '&#8226;') . '</div>';
        echo '<div class="flex-1 min-w-0">';
        echo '<p class="font-medium truncate">' . htmlspecialchars($entry['title'] ?? '') . $sourceBadge . '</p>';
        echo '<p class="text-xs text-gray-400">' . htmlspecialchars($entry['creator'] ?? '—') . ' &bull; ' . htmlspecialchars($entry['timestamp'] ?? '') . '</p>';
        echo '</div>';
        echo '</div>';
    }
    echo '</div>';

    if ($timeline['hasMore']) {
        echo '<p class="text-center mt-2"><a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Student Dashboard/dashboard_view.php&gibbonPersonID=' . $gibbonPersonID . '" class="text-sm text-blue-600">' . __('View full timeline →') . '</a></p>';
    }
}
