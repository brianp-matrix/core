<?php
/*
Student Dashboard module — dashboard_view.php
Unified CRM-style student view with header card, KPI tiles, and activity timeline.
*/

use Gibbon\Forms\Form;
use Gibbon\Forms\DatabaseFormFactory;
use Gibbon\Tables\DataTable;
use Gibbon\Services\Format;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\StudentDashboard\Domain\StudentSummaryGateway;
use Gibbon\Module\StudentDashboard\Domain\KPIGateway;
use Gibbon\Module\StudentDashboard\Domain\DashboardActivityGateway;
use Gibbon\Module\StudentDashboard\Domain\TimelineAggregator;

if (!isActionAccessible($guid, $connection2, '/modules/Student Dashboard/dashboard_view.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$gibbonPersonID     = $_GET['gibbonPersonID'] ?? '';
$settingGateway     = $container->get(SettingGateway::class);

// ---- If no student selected, show search/list ----
if (empty($gibbonPersonID)) {
    $page->breadcrumbs->add(__('Student Dashboard'));

    $summaryGateway = $container->get(StudentSummaryGateway::class);

    // Search form
    $search = $_GET['search'] ?? '';
    $gibbonYearGroupID = $_GET['gibbonYearGroupID'] ?? '';

    $form = Form::create('searchForm', $session->get('absoluteURL') . '/index.php', 'get');
    $form->setFactory(DatabaseFormFactory::create($pdo));
    $form->setClass('noIntBorder w-full');
    $form->setTitle(__('Search'));

    $form->addHiddenValue('q', '/modules/Student Dashboard/dashboard_view.php');

    $row = $form->addRow();
        $row->addLabel('search', __('Search'))->description(__('Name, student ID, or email'));
        $row->addTextField('search')->setValue($search);

    $row = $form->addRow();
        $row->addLabel('gibbonYearGroupID', __('Year Group'));
        $row->addSelectYearGroup('gibbonYearGroupID')->selected($gibbonYearGroupID)->placeholder();

    $row = $form->addRow();
        $row->addSearchSubmit($session, __('Clear Search'));

    echo $form->getOutput();

    // Student list
    $criteria = $summaryGateway->newQueryCriteria(true)
        ->searchBy($summaryGateway->getSearchableColumns(), $search)
        ->sortBy(['p.surname', 'p.preferredName'])
        ->filterBy('yearGroup', $gibbonYearGroupID)
        ->fromPOST();

    $students = $summaryGateway->queryStudents($criteria, $gibbonSchoolYearID);

    $table = DataTable::createPaginated('studentDashboard', $criteria);
    $table->setTitle(__('Students'));

    $table->addColumn('image_240', __('Photo'))
        ->notSortable()
        ->format(function ($student) {
            return Format::userPhoto($student['image_240'], 'sm');
        });

    $table->addColumn('student', __('Student'))
        ->sortable(['p.surname', 'p.preferredName'])
        ->format(function ($student) {
            return Format::bold(Format::name('', $student['preferredName'], $student['surname'], 'Student', true));
        });

    $table->addColumn('studentID', __('Student ID'));
    $table->addColumn('yearGroupName', __('Year Group'));
    $table->addColumn('formGroupName', __('Form Group'));
    $table->addColumn('email', __('Email'));

    $table->addActionColumn()
        ->addParam('gibbonPersonID')
        ->format(function ($student, $actions) {
            $actions->addAction('view', __('View Dashboard'))
                ->setURL('/modules/Student Dashboard/dashboard_view.php')
                ->setIcon('plus');
        });

    echo $table->render($students);
    return;
}

// ---- Student Dashboard View ----

$summaryGateway  = $container->get(StudentSummaryGateway::class);
$kpiGateway      = $container->get(KPIGateway::class);
$activityGateway = $container->get(DashboardActivityGateway::class);

$student = $summaryGateway->getStudentSummary($gibbonPersonID, $gibbonSchoolYearID);

if (empty($student)) {
    $page->addError(__('Student not found.'));
    return;
}

$page->breadcrumbs
    ->add(__('Student Dashboard'), 'dashboard_view.php')
    ->add(Format::name('', $student['preferredName'], $student['surname'], 'Student'));

$page->return->addReturns([
    'success0' => __('Activity added successfully.'),
    'error5'   => __('Activity could not be added.'),
]);

// ---- Header Card ----

$statusColours = [
    'Full'     => '#059669',
    'Expected' => '#2563EB',
    'Left'     => '#6B7280',
    'Pending Approval' => '#D97706',
];
$colour = $statusColours[$student['status']] ?? '#6B7280';

echo '<div class="flex flex-wrap gap-4 mb-4 p-4 bg-white rounded-lg border">';

// Photo
echo '<div class="flex-shrink-0">';
echo Format::userPhoto($student['image_240'], 'md');
echo '</div>';

// Info
echo '<div class="flex-1 min-w-0">';
echo '<h3 class="text-lg font-semibold m-0">' . Format::name($student['title'], $student['preferredName'], $student['surname'], 'Student') . '</h3>';

if (!empty($student['studentID'])) {
    echo '<p class="text-sm text-gray-500 mt-0.5">' . __('ID:') . ' ' . htmlspecialchars($student['studentID']) . '</p>';
}

echo '<p class="text-sm mt-1">';
if (!empty($student['email'])) {
    echo htmlspecialchars($student['email']);
}
echo '</p>';

echo '<p class="text-sm mt-1">';
if (!empty($student['yearGroupName'])) {
    echo '<strong>' . __('Year Group:') . '</strong> ' . htmlspecialchars($student['yearGroupName']);
}
if (!empty($student['formGroupName'])) {
    echo ' &bull; <strong>' . __('Form Group:') . '</strong> ' . htmlspecialchars($student['formGroupName']);
}
if (!empty($student['tutorName'])) {
    echo ' &bull; <strong>' . __('Tutor:') . '</strong> ' . htmlspecialchars($student['tutorName']);
}
echo '</p>';

if (!empty($student['houseName'])) {
    echo '<p class="text-sm mt-1"><strong>' . __('House:') . '</strong> ' . htmlspecialchars($student['houseName']) . '</p>';
}

// Pipeline info (if linked from admissions)
if (!empty($student['admissionsPipelineLeadID'])) {
    echo '<p class="text-sm mt-2">';
    echo '<strong>' . __('Programme:') . '</strong> ' . htmlspecialchars($student['programmeInterest'] ?? '—');
    echo ' &bull; <strong>' . __('Pipeline:') . '</strong> ' . htmlspecialchars($student['pipelineStatus'] ?? '—');
    echo ' &bull; <strong>' . __('Source:') . '</strong> ' . htmlspecialchars($student['pipelineSource'] ?? '—');
    if (!empty($student['pipelineDate'])) {
        echo ' &bull; <strong>' . __('Enquiry:') . '</strong> ' . Format::dateReadable($student['pipelineDate']);
    }
    echo '</p>';
}

// Personal info
echo '<p class="text-sm mt-1 text-gray-500">';
$details = [];
if (!empty($student['dob'])) {
    $age = date_diff(date_create($student['dob']), date_create('today'))->y;
    $details[] = __('DOB:') . ' ' . Format::date($student['dob']) . ' (' . $age . ')';
}
if (!empty($student['gender'])) {
    $details[] = __($student['gender']);
}
if (!empty($student['countryOfBirth'])) {
    $details[] = htmlspecialchars($student['countryOfBirth']);
}
echo implode(' &bull; ', $details);
echo '</p>';

echo '</div>';

// Status badge
echo '<div class="flex-shrink-0">';
echo '<span style="display:inline-block;padding:6px 14px;border-radius:6px;font-size:13px;font-weight:600;background:' . $colour . '20;color:' . $colour . ';border:1px solid ' . $colour . '40">'
   . htmlspecialchars(__($student['status'])) . '</span>';
echo '</div>';

echo '</div>';

// ---- KPI Tiles ----

$cacheTTL = (int) ($settingGateway->getSettingByScope('Student Dashboard', 'kpiCacheTTL') ?: 3600);
$kpis = $kpiGateway->getKPIs($gibbonPersonID, $gibbonSchoolYearID, $cacheTTL);

$attendanceThreshold  = (int) ($settingGateway->getSettingByScope('Student Dashboard', 'attendanceAlertThreshold') ?: 80);
$gradeThreshold       = (int) ($settingGateway->getSettingByScope('Student Dashboard', 'gradeAlertThreshold') ?: 50);
$behaviourThreshold   = (int) ($settingGateway->getSettingByScope('Student Dashboard', 'behaviourAlertThreshold') ?: 3);

echo '<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">';

// Attendance tile
$attVal   = $kpis['attendancePercent'];
$attColor = ($attVal !== null && $attVal < $attendanceThreshold) ? '#DC2626' : '#059669';
$attDisplay = $attVal !== null ? $attVal . '%' : '—';
echo '<div class="p-4 bg-white rounded-lg border text-center">';
echo '<p class="text-xs text-gray-500 uppercase tracking-wide">' . __('Attendance') . '</p>';
echo '<p class="text-2xl font-bold mt-1" style="color:' . $attColor . '">' . $attDisplay . '</p>';
echo '</div>';

// Grade average tile
$gradeVal   = $kpis['gradeAverage'];
$gradeColor = ($gradeVal !== null && $gradeVal < $gradeThreshold) ? '#DC2626' : '#2563EB';
$gradeDisplay = $gradeVal !== null ? $gradeVal : '—';
echo '<div class="p-4 bg-white rounded-lg border text-center">';
echo '<p class="text-xs text-gray-500 uppercase tracking-wide">' . __('Grade Avg') . '</p>';
echo '<p class="text-2xl font-bold mt-1" style="color:' . $gradeColor . '">' . $gradeDisplay . '</p>';
echo '</div>';

// Behaviour tile
$behNeg   = (int) $kpis['behaviourNegative'];
$behPos   = (int) $kpis['behaviourPositive'];
$behColor = ($behNeg > $behaviourThreshold) ? '#DC2626' : '#059669';
echo '<div class="p-4 bg-white rounded-lg border text-center">';
echo '<p class="text-xs text-gray-500 uppercase tracking-wide">' . __('Behaviour') . '</p>';
echo '<p class="text-2xl font-bold mt-1">';
echo '<span style="color:#059669">+' . $behPos . '</span>';
echo ' <span style="color:#DC2626">-' . $behNeg . '</span>';
echo '</p>';
echo '</div>';

// Documents tile
$docsOut   = (int) $kpis['outstandingDocuments'];
$docsColor = ($docsOut > 0) ? '#D97706' : '#059669';
echo '<div class="p-4 bg-white rounded-lg border text-center">';
echo '<p class="text-xs text-gray-500 uppercase tracking-wide">' . __('Outstanding Docs') . '</p>';
echo '<p class="text-2xl font-bold mt-1" style="color:' . $docsColor . '">' . $docsOut . '</p>';
echo '</div>';

echo '</div>';

// ---- Quick Links ----

echo '<div class="flex flex-wrap gap-2 mb-6">';

// Link to core student profile
echo '<a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Students/student_view_details.php&gibbonPersonID=' . $gibbonPersonID . '&allStudents=on" class="button">' . __('Full Student Profile') . '</a>';

// Link to pipeline lead if linked
if (!empty($student['admissionsPipelineLeadID'])) {
    echo '<a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/leads_manage_view.php&admissionsPipelineLeadID=' . $student['admissionsPipelineLeadID'] . '" class="button">' . __('Pipeline History') . '</a>';
}

echo '<a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Student Dashboard/comms_log.php&gibbonPersonID=' . $gibbonPersonID . '" class="button">' . __('Communication Log') . '</a>';
echo '<a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Student Dashboard/docs_vault.php&gibbonPersonID=' . $gibbonPersonID . '" class="button">' . __('Document Vault') . '</a>';

echo '</div>';

// ---- Course Enrolments ----

$courses = $pdo->select(
    "SELECT c.name AS courseName, c.nameShort AS courseShort, cc.name AS className,
            cc.nameShort AS classShort, c.description
     FROM gibbonCourseClassPerson AS ccp
     JOIN gibbonCourseClass AS cc ON cc.gibbonCourseClassID = ccp.gibbonCourseClassID
     JOIN gibbonCourse AS c ON c.gibbonCourseID = cc.gibbonCourseID
     WHERE ccp.gibbonPersonID = :gibbonPersonID
       AND c.gibbonSchoolYearID = :gibbonSchoolYearID
       AND ccp.role = 'Student'
     ORDER BY c.nameShort",
    ['gibbonPersonID' => $gibbonPersonID, 'gibbonSchoolYearID' => $gibbonSchoolYearID]
)->fetchAll();

if (!empty($courses)) {
    echo '<h3 class="text-base font-semibold mt-2 mb-3">' . __('Course Enrolments') . '</h3>';
    echo '<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 mb-6">';
    foreach ($courses as $course) {
        echo '<div class="p-3 bg-white rounded-lg border">';
        echo '<p class="text-sm font-semibold">' . htmlspecialchars($course['courseShort']) . ' — ' . htmlspecialchars($course['courseName']) . '</p>';
        echo '<p class="text-xs text-gray-500">' . __('Class:') . ' ' . htmlspecialchars($course['className']) . '</p>';
        if (!empty($course['description'])) {
            echo '<p class="text-xs text-gray-400 mt-1">' . htmlspecialchars($course['description']) . '</p>';
        }
        echo '</div>';
    }
    echo '</div>';
}

// ---- Add Activity Form ----

$noteForm = Form::create('addActivity', $session->get('absoluteURL') . '/modules/Student Dashboard/timeline_addProcess.php');
$noteForm->setTitle(__('Add Activity'));
$noteForm->addHiddenValue('address', $session->get('address'));
$noteForm->addHiddenValue('gibbonPersonID', $gibbonPersonID);

$row = $noteForm->addRow();
    $row->addLabel('type', __('Type'));
    $row->addSelect('type')->fromArray([
        'Note'           => __('Note'),
        'Email Sent'     => __('Email Sent'),
        'Phone Call'     => __('Phone Call'),
        'Meeting'        => __('Meeting'),
        'Flag'           => __('Flag'),
        'Milestone'      => __('Milestone'),
        'Other'          => __('Other'),
    ])->required()->selected('Note');

$row = $noteForm->addRow();
    $row->addLabel('title', __('Title'));
    $row->addTextField('title')->maxLength(120)->required();

$row = $noteForm->addRow();
    $row->addLabel('detail', __('Details'));
    $row->addTextArea('detail')->setRows(3);

$row = $noteForm->addRow();
    $row->addLabel('isPrivate', __('Private'))->description(__('Only visible to you and admins'));
    $row->addCheckbox('isPrivate')->setValue('Y');

$row = $noteForm->addRow();
    $row->addSubmit(__('Add Activity'));

echo $noteForm->getOutput();

// ---- Unified Activity Timeline ----

$sourcesStr     = $settingGateway->getSettingByScope('Student Dashboard', 'timelineSources') ?: 'Notes,Behaviour,Attendance,Grades,Pipeline,Communications';
$enabledSources = array_map('trim', explode(',', $sourcesStr));
$enabledSources[] = 'Activities';

$timelinePageSize = (int) ($settingGateway->getSettingByScope('Student Dashboard', 'timelinePageSize') ?: 20);

$aggregator = new TimelineAggregator($pdo);
$timeline   = $aggregator->getTimeline($gibbonPersonID, $gibbonSchoolYearID, $enabledSources, 1, $timelinePageSize);

echo '<h3 class="text-base font-semibold mt-6 mb-3">' . __('Activity Timeline') . '</h3>';

// Source filter tabs
$sourceLabels = [
    'All'            => __('All'),
    'Activities'     => __('Activities'),
    'Notes'          => __('Notes'),
    'Behaviour'      => __('Behaviour'),
    'Attendance'     => __('Attendance'),
    'Grades'         => __('Grades'),
    'Pipeline'       => __('Pipeline'),
    'Communications' => __('Comms'),
];

echo '<div class="flex flex-wrap gap-1 mb-3" id="timeline-filters">';
foreach ($sourceLabels as $key => $label) {
    if ($key !== 'All' && !in_array($key, $enabledSources)) continue;
    $activeClass = ($key === 'All') ? 'bg-blue-100 text-blue-700 border-blue-300' : 'bg-gray-100 text-gray-600 border-gray-200';
    echo '<button type="button" class="text-xs px-3 py-1 rounded border cursor-pointer timeline-filter ' . $activeClass . '" data-source="' . $key . '">' . $label . '</button>';
}
echo '</div>';

echo '<div id="timeline-container">';

if (empty($timeline['entries'])) {
    echo '<p class="text-gray-500 text-sm">' . __('No activities recorded yet.') . '</p>';
} else {
    echo '<div class="space-y-2" id="timeline-entries">';
    foreach ($timeline['entries'] as $entry) {
        echo renderTimelineEntry($entry);
    }
    echo '</div>';

    if ($timeline['hasMore']) {
        echo '<div class="text-center mt-4" id="timeline-load-more">';
        echo '<button type="button" class="button text-sm" id="load-more-btn" data-page="2">' . __('Load More') . '</button>';
        echo '</div>';
    }
}

echo '</div>';

// JavaScript for load more and filtering
$ajaxURL = $session->get('absoluteURL') . '/modules/Student Dashboard/timeline_ajax.php?gibbonPersonID=' . $gibbonPersonID;
echo <<<JS
<script>
(function() {
    var ajaxURL    = '{$ajaxURL}';
    var allEntries = [];
    var activeFilter = 'All';

    // Cache initial entries
    document.querySelectorAll('#timeline-entries .timeline-entry').forEach(function(el) {
        allEntries.push({ source: el.dataset.source, html: el.outerHTML });
    });

    // Filter buttons
    document.querySelectorAll('.timeline-filter').forEach(function(btn) {
        btn.addEventListener('click', function() {
            activeFilter = this.dataset.source;
            document.querySelectorAll('.timeline-filter').forEach(function(b) {
                b.className = b.className.replace(/bg-blue-100 text-blue-700 border-blue-300/g, 'bg-gray-100 text-gray-600 border-gray-200');
            });
            this.className = this.className.replace(/bg-gray-100 text-gray-600 border-gray-200/g, 'bg-blue-100 text-blue-700 border-blue-300');
            applyFilter();
        });
    });

    function applyFilter() {
        document.querySelectorAll('#timeline-entries .timeline-entry').forEach(function(el) {
            if (activeFilter === 'All' || el.dataset.source === activeFilter) {
                el.style.display = '';
            } else {
                el.style.display = 'none';
            }
        });
    }

    // Load more
    var loadBtn = document.getElementById('load-more-btn');
    if (loadBtn) {
        loadBtn.addEventListener('click', function() {
            var page = parseInt(this.dataset.page);
            this.textContent = 'Loading...';
            this.disabled = true;

            fetch(ajaxURL + '&page=' + page)
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.entries && data.entries.length > 0) {
                        var container = document.getElementById('timeline-entries');
                        data.entries.forEach(function(entry) {
                            var div = document.createElement('div');
                            div.innerHTML = renderEntry(entry);
                            var el = div.firstElementChild;
                            container.appendChild(el);
                            allEntries.push({ source: entry.source, html: el.outerHTML });
                        });
                        applyFilter();
                    }
                    if (data.hasMore) {
                        loadBtn.dataset.page = page + 1;
                        loadBtn.textContent = 'Load More';
                        loadBtn.disabled = false;
                    } else {
                        loadBtn.parentElement.style.display = 'none';
                    }
                });
        });
    }

    function renderEntry(e) {
        var pinClass   = e.pinned ? 'border-blue-300 bg-blue-50' : 'border-gray-200 bg-gray-50';
        var privateTag = e.private ? ' <span class="text-xs text-red-400 ml-1">[Private]</span>' : '';
        var pinnedTag  = e.pinned ? ' &bull; <span class="text-blue-500">Pinned</span>' : '';
        var detail     = e.detail ? '<p class="text-sm mt-0.5">' + escapeHtml(e.detail).replace(/\\n/g, '<br>') + '</p>' : '';
        var sourceBadge = '<span class="inline-block text-xs px-1.5 py-0.5 rounded bg-gray-200 text-gray-600 ml-1">' + escapeHtml(e.source) + '</span>';

        return '<div class="flex gap-3 p-3 rounded border timeline-entry ' + pinClass + '" data-source="' + escapeHtml(e.source) + '">'
            + '<div class="text-lg leading-none mt-0.5">' + e.icon + '</div>'
            + '<div class="flex-1">'
            + '<p class="text-sm font-semibold">' + escapeHtml(e.title) + privateTag + sourceBadge + '</p>'
            + detail
            + '<p class="text-xs text-gray-400 mt-1">' + escapeHtml(e.type) + ' &bull; ' + escapeHtml(e.creator || '\u2014') + ' &bull; ' + escapeHtml(e.timestamp) + pinnedTag + '</p>'
            + '</div></div>';
    }

    function escapeHtml(str) {
        if (!str) return '';
        var div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }
})();
</script>
JS;

/**
 * Render a single timeline entry as HTML (server-side for initial load).
 */
function renderTimelineEntry($entry) {
    $pinClass   = ($entry['pinned'] ?? false) ? 'border-blue-300 bg-blue-50' : 'border-gray-200 bg-gray-50';
    $privateTag = ($entry['private'] ?? false) ? ' <span class="text-xs text-red-400 ml-1">[' . __('Private') . ']</span>' : '';
    $pinnedTag  = ($entry['pinned'] ?? false) ? ' &bull; <span class="text-blue-500">' . __('Pinned') . '</span>' : '';
    $sourceBadge = '<span class="inline-block text-xs px-1.5 py-0.5 rounded bg-gray-200 text-gray-600 ml-1">' . htmlspecialchars($entry['source']) . '</span>';

    $html  = '<div class="flex gap-3 p-3 rounded border timeline-entry ' . $pinClass . '" data-source="' . htmlspecialchars($entry['source']) . '">';
    $html .= '<div class="text-lg leading-none mt-0.5">' . ($entry['icon'] ?? '&#8226;') . '</div>';
    $html .= '<div class="flex-1">';

    $html .= '<p class="text-sm font-semibold">' . htmlspecialchars($entry['title'] ?? '') . $privateTag . $sourceBadge . '</p>';

    if (!empty($entry['detail'])) {
        $html .= '<p class="text-sm mt-0.5">' . nl2br(htmlspecialchars($entry['detail'])) . '</p>';
    }

    $html .= '<p class="text-xs text-gray-400 mt-1">';
    $html .= htmlspecialchars($entry['type'] ?? '');
    $html .= ' &bull; ' . htmlspecialchars($entry['creator'] ?? '—');
    $html .= ' &bull; ' . htmlspecialchars($entry['timestamp'] ?? '');
    $html .= $pinnedTag;
    $html .= '</p>';

    $html .= '</div></div>';

    return $html;
}
