<?php
/*
Student Dashboard module — analytics_cohort.php
Programme/cohort analytics with Chart.js visualisations.
*/

use Gibbon\Services\Format;
use Gibbon\Module\StudentDashboard\Domain\CohortAnalyticsGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Student Dashboard/analytics_cohort.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs->add(__('Cohort Analytics'));
$page->scripts->add('chart');

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$analyticsGateway   = $container->get(CohortAnalyticsGateway::class);

// ---- Summary KPI tiles ----

$totalStudents     = $analyticsGateway->getTotalStudents($gibbonSchoolYearID);
$totalLeads        = $analyticsGateway->getTotalLeads($gibbonSchoolYearID);
$totalApplications = $analyticsGateway->getTotalApplications($gibbonSchoolYearID);
$funnel            = $analyticsGateway->getPipelineFunnel($gibbonSchoolYearID);

$conversionRate = ($totalLeads > 0) ? round(($totalApplications / $totalLeads) * 100, 1) : 0;


echo '<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">';

echo '<div class="p-4 bg-white rounded-lg border text-center">';
echo '<p class="text-xs text-gray-500 uppercase tracking-wide">' . __('Total Students') . '</p>';
echo '<p class="text-2xl font-bold mt-1 text-blue-600">' . $totalStudents . '</p>';
echo '</div>';

echo '<div class="p-4 bg-white rounded-lg border text-center">';
echo '<p class="text-xs text-gray-500 uppercase tracking-wide">' . __('Pipeline Leads') . '</p>';
echo '<p class="text-2xl font-bold mt-1 text-purple-600">' . $totalLeads . '</p>';
echo '</div>';

echo '<div class="p-4 bg-white rounded-lg border text-center">';
echo '<p class="text-xs text-gray-500 uppercase tracking-wide">' . __('Applications') . '</p>';
echo '<p class="text-2xl font-bold mt-1 text-green-600">' . $totalApplications . '</p>';
echo '</div>';

echo '<div class="p-4 bg-white rounded-lg border text-center">';
echo '<p class="text-xs text-gray-500 uppercase tracking-wide">' . __('Conversion Rate') . '</p>';
echo '<p class="text-2xl font-bold mt-1 text-amber-600">' . $conversionRate . '%</p>';
echo '</div>';

echo '</div>';

// ---- Charts grid ----

echo '<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">';

// --- Chart 1: Enrolment by Year Group (bar) ---
$enrolmentByYear = $analyticsGateway->getEnrolmentByYearGroup($gibbonSchoolYearID);
$yearLabels = json_encode(array_column($enrolmentByYear, 'yearGroup'));
$yearData   = json_encode(array_map('intval', array_column($enrolmentByYear, 'total')));

echo '<div class="p-4 bg-white rounded-lg border">';
echo '<h4 class="text-sm font-semibold mb-3">' . __('Enrolment by Year Group') . '</h4>';
if (empty($enrolmentByYear)) { echo '<p class="text-gray-400 text-sm">' . __('No enrolment data yet.') . '</p>'; }
else { echo '<canvas id="chartEnrolmentYear" height="200"></canvas>'; }
echo '</div>';

// --- Chart 2: Enrolment by Programme (doughnut) ---
$enrolmentByProg = $analyticsGateway->getEnrolmentByProgramme($gibbonSchoolYearID);
$progLabels = json_encode(array_column($enrolmentByProg, 'programme'));
$progData   = json_encode(array_map('intval', array_column($enrolmentByProg, 'total')));

echo '<div class="p-4 bg-white rounded-lg border">';
echo '<h4 class="text-sm font-semibold mb-3">' . __('Enrolment by Programme') . '</h4>';
if (empty($enrolmentByProg)) { echo '<p class="text-gray-400 text-sm">' . __('No enrolment data yet.') . '</p>'; }
else { echo '<canvas id="chartEnrolmentProg" height="200"></canvas>'; }
echo '</div>';

// --- Chart 3: Pipeline Funnel (horizontal bar) ---
$funnelLabels = json_encode(array_column($funnel, 'status'));
$funnelData   = json_encode(array_map('intval', array_column($funnel, 'total')));

echo '<div class="p-4 bg-white rounded-lg border">';
echo '<h4 class="text-sm font-semibold mb-3">' . __('Pipeline Conversion Funnel') . '</h4>';
if (empty($funnel)) { echo '<p class="text-gray-400 text-sm">' . __('No pipeline data yet.') . '</p>'; }
else { echo '<canvas id="chartFunnel" height="200"></canvas>'; }
echo '</div>';

// --- Chart 4: Board Decisions (doughnut) ---
$decisions = $analyticsGateway->getBoardDecisions($gibbonSchoolYearID);
$decLabels = json_encode(array_column($decisions, 'decision'));
$decData   = json_encode(array_map('intval', array_column($decisions, 'total')));

echo '<div class="p-4 bg-white rounded-lg border">';
echo '<h4 class="text-sm font-semibold mb-3">' . __('Board Decisions') . '</h4>';
if (empty($decisions)) { echo '<p class="text-gray-400 text-sm">' . __('No board decisions yet.') . '</p>'; }
else { echo '<canvas id="chartDecisions" height="200"></canvas>'; }
echo '</div>';

// --- Chart 5: Attendance by Year Group (bar) ---
$attendanceByYear = $analyticsGateway->getAttendanceByYearGroup($gibbonSchoolYearID);
$attLabels = json_encode(array_column($attendanceByYear, 'yearGroup'));
$attData   = json_encode(array_map('floatval', array_column($attendanceByYear, 'attendancePercent')));

echo '<div class="p-4 bg-white rounded-lg border">';
echo '<h4 class="text-sm font-semibold mb-3">' . __('Attendance % by Year Group') . '</h4>';
if (empty($attendanceByYear)) { echo '<p class="text-gray-400 text-sm">' . __('No attendance data yet.') . '</p>'; }
else { echo '<canvas id="chartAttendance" height="200"></canvas>'; }
echo '</div>';

// --- Chart 6: Gender Breakdown (pie) ---
$genderData = $analyticsGateway->getGenderBreakdown($gibbonSchoolYearID);
$genLabels  = json_encode(array_column($genderData, 'gender'));
$genData    = json_encode(array_map('intval', array_column($genderData, 'total')));

echo '<div class="p-4 bg-white rounded-lg border">';
echo '<h4 class="text-sm font-semibold mb-3">' . __('Gender Breakdown') . '</h4>';
if (empty($genderData)) { echo '<p class="text-gray-400 text-sm">' . __('No student data yet.') . '</p>'; }
else { echo '<canvas id="chartGender" height="200"></canvas>'; }
echo '</div>';

echo '</div>'; // close grid

// --- Chart 7: Enrolment by Form Group (full width bar) ---
$enrolmentByForm = $analyticsGateway->getEnrolmentByFormGroup($gibbonSchoolYearID);
$formLabels = json_encode(array_column($enrolmentByForm, 'formGroup'));
$formData   = json_encode(array_map('intval', array_column($enrolmentByForm, 'total')));

echo '<div class="p-4 bg-white rounded-lg border mb-6">';
echo '<h4 class="text-sm font-semibold mb-3">' . __('Enrolment by Form Group') . '</h4>';
if (empty($enrolmentByForm)) { echo '<p class="text-gray-400 text-sm">' . __('No enrolment data yet.') . '</p>'; }
else { echo '<canvas id="chartEnrolmentForm" height="120"></canvas>'; }
echo '</div>';

// --- Behaviour breakdown table ---
$behaviourData = $analyticsGateway->getBehaviourSummary($gibbonSchoolYearID);

if (!empty($behaviourData)) {
    echo '<div class="p-4 bg-white rounded-lg border mb-6">';
    echo '<h4 class="text-sm font-semibold mb-3">' . __('Top Behaviour Descriptors') . '</h4>';
    echo '<table class="w-full text-sm">';
    echo '<thead><tr class="border-b"><th class="text-left py-1">' . __('Type') . '</th><th class="text-left py-1">' . __('Descriptor') . '</th><th class="text-right py-1">' . __('Count') . '</th></tr></thead>';
    echo '<tbody>';
    foreach ($behaviourData as $b) {
        $typeColor = ($b['type'] === 'Positive') ? 'text-green-600' : (($b['type'] === 'Negative') ? 'text-red-600' : 'text-gray-600');
        echo '<tr class="border-b border-gray-100">';
        echo '<td class="py-1 ' . $typeColor . '">' . htmlspecialchars(__($b['type'])) . '</td>';
        echo '<td class="py-1">' . htmlspecialchars($b['descriptor']) . '</td>';
        echo '<td class="py-1 text-right font-semibold">' . (int) $b['total'] . '</td>';
        echo '</tr>';
    }
    echo '</tbody></table>';
    echo '</div>';
}

// ---- Chart.js initialization ----

$chartColors     = "['#2563EB','#059669','#D97706','#DC2626','#7C3AED','#EC4899','#14B8A6','#F97316','#6366F1','#84CC16','#06B6D4','#EF4444']";
$funnelColors    = "['#6B7280','#2563EB','#7C3AED','#D97706','#059669','#DC2626']";
$decisionColors  = "['#9CA3AF','#3B82F6','#8B5CF6','#F59E0B','#10B981','#6366F1','#EF4444','#059669']";

echo <<<JS
<script>
(function initCharts() {
    // If Chart.js isn't loaded yet, wait and retry
    if (typeof Chart === 'undefined') {
        setTimeout(initCharts, 100);
        return;
    }

    var colors = {$chartColors};
    var funnelColors = {$funnelColors};
    var decisionColors = {$decisionColors};

    function safeChart(id, config) {
        var el = document.getElementById(id);
        if (el) new Chart(el, config);
    }

    // 1. Enrolment by Year Group
    safeChart('chartEnrolmentYear', {
        type: 'bar',
        data: { labels: {$yearLabels}, datasets: [{ label: 'Students', data: {$yearData}, backgroundColor: colors[0], borderRadius: 4 }] },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });

    // 2. Enrolment by Programme
    safeChart('chartEnrolmentProg', {
        type: 'doughnut',
        data: { labels: {$progLabels}, datasets: [{ data: {$progData}, backgroundColor: colors }] },
        options: { responsive: true, plugins: { legend: { position: 'right' } } }
    });

    // 3. Pipeline Funnel
    safeChart('chartFunnel', {
        type: 'bar',
        data: { labels: {$funnelLabels}, datasets: [{ label: 'Leads', data: {$funnelData}, backgroundColor: funnelColors, borderRadius: 4 }] },
        options: { indexAxis: 'y', responsive: true, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
    });

    // 4. Board Decisions
    safeChart('chartDecisions', {
        type: 'doughnut',
        data: { labels: {$decLabels}, datasets: [{ data: {$decData}, backgroundColor: decisionColors }] },
        options: { responsive: true, plugins: { legend: { position: 'right' } } }
    });

    // 5. Attendance by Year Group
    safeChart('chartAttendance', {
        type: 'bar',
        data: { labels: {$attLabels}, datasets: [{ label: 'Attendance %', data: {$attData}, backgroundColor: function(ctx) { return ctx.raw < 80 ? '#DC2626' : '#059669'; }, borderRadius: 4 }] },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, max: 100 } } }
    });

    // 6. Gender Breakdown
    safeChart('chartGender', {
        type: 'pie',
        data: { labels: {$genLabels}, datasets: [{ data: {$genData}, backgroundColor: ['#2563EB','#EC4899','#9CA3AF','#7C3AED'] }] },
        options: { responsive: true, plugins: { legend: { position: 'right' } } }
    });

    // 7. Enrolment by Form Group
    safeChart('chartEnrolmentForm', {
        type: 'bar',
        data: { labels: {$formLabels}, datasets: [{ label: 'Students', data: {$formData}, backgroundColor: colors[1], borderRadius: 4 }] },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
})();
</script>
JS;
