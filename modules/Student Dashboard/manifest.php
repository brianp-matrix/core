<?php
/*
Gibbon: the flexible, open school platform
Student Dashboard module — manifest.php
*/

$name        = 'Student Dashboard';
$description = 'Unified CRM-style student dashboard consolidating personal info, academic data, attendance, behaviour, communications, and admissions pipeline history in a single view.';
$entryURL    = 'dashboard_view.php';
$type        = 'Additional';
$category    = 'People';
$version     = '1.2.00';
$author      = 'Matrix Internet';
$url         = 'https://matrixinternet.ie';

$actionRows = [];

// --- Main dashboard ---

$actionRows[] = [
    'name'                      => 'View Student Dashboard',
    'precedence'                => 0,
    'category'                  => 'Dashboard',
    'description'               => 'View the unified student dashboard with KPIs, timeline, and consolidated student information.',
    'URLList'                   => 'dashboard_view.php,docs_vault.php,timeline_ajax.php,hook_studentProfile.php',
    'entryURL'                  => 'dashboard_view.php',
    'entrySidebar'              => 'Y',
    'menuShow'                  => 'Y',
    'defaultPermissionAdmin'    => 'Y',
    'defaultPermissionTeacher'  => 'Y',
    'defaultPermissionStudent'  => 'N',
    'defaultPermissionParent'   => 'N',
    'defaultPermissionSupport'  => 'Y',
    'categoryPermissionStaff'   => 'Y',
    'categoryPermissionStudent' => 'N',
    'categoryPermissionParent'  => 'N',
    'categoryPermissionOther'   => 'N',
];

$actionRows[] = [
    'name'                      => 'View Student Dashboard_full',
    'precedence'                => 1,
    'category'                  => 'Dashboard',
    'description'               => 'Full access to student dashboard including private notes and all data sources.',
    'URLList'                   => 'dashboard_view.php',
    'entryURL'                  => 'dashboard_view.php',
    'entrySidebar'              => 'Y',
    'menuShow'                  => 'N',
    'defaultPermissionAdmin'    => 'Y',
    'defaultPermissionTeacher'  => 'N',
    'defaultPermissionStudent'  => 'N',
    'defaultPermissionParent'   => 'N',
    'defaultPermissionSupport'  => 'N',
    'categoryPermissionStaff'   => 'Y',
    'categoryPermissionStudent' => 'N',
    'categoryPermissionParent'  => 'N',
    'categoryPermissionOther'   => 'N',
];

// --- Timeline activities ---

$actionRows[] = [
    'name'                      => 'Add Dashboard Activity',
    'precedence'                => 0,
    'category'                  => 'Dashboard',
    'description'               => 'Add notes, log communications, and record activities on the student dashboard timeline.',
    'URLList'                   => 'timeline_addProcess.php',
    'entryURL'                  => 'dashboard_view.php',
    'entrySidebar'              => 'N',
    'menuShow'                  => 'N',
    'defaultPermissionAdmin'    => 'Y',
    'defaultPermissionTeacher'  => 'Y',
    'defaultPermissionStudent'  => 'N',
    'defaultPermissionParent'   => 'N',
    'defaultPermissionSupport'  => 'Y',
    'categoryPermissionStaff'   => 'Y',
    'categoryPermissionStudent' => 'N',
    'categoryPermissionParent'  => 'N',
    'categoryPermissionOther'   => 'N',
];

// --- Communication log ---

$actionRows[] = [
    'name'                      => 'View Communication Log',
    'precedence'                => 0,
    'category'                  => 'Communications',
    'description'               => 'View full communication history for a student including emails, calls, and messages.',
    'URLList'                   => 'comms_log.php,comms_addProcess.php',
    'entryURL'                  => 'comms_log.php',
    'entrySidebar'              => 'Y',
    'menuShow'                  => 'Y',
    'defaultPermissionAdmin'    => 'Y',
    'defaultPermissionTeacher'  => 'N',
    'defaultPermissionStudent'  => 'N',
    'defaultPermissionParent'   => 'N',
    'defaultPermissionSupport'  => 'Y',
    'categoryPermissionStaff'   => 'Y',
    'categoryPermissionStudent' => 'N',
    'categoryPermissionParent'  => 'N',
    'categoryPermissionOther'   => 'N',
];

// --- Cohort analytics ---

$actionRows[] = [
    'name'                      => 'Cohort Analytics',
    'precedence'                => 0,
    'category'                  => 'Analytics',
    'description'               => 'View programme and cohort analytics including enrolment breakdowns, attendance trends, and conversion rates.',
    'URLList'                   => 'analytics_cohort.php',
    'entryURL'                  => 'analytics_cohort.php',
    'entrySidebar'              => 'Y',
    'menuShow'                  => 'Y',
    'defaultPermissionAdmin'    => 'Y',
    'defaultPermissionTeacher'  => 'N',
    'defaultPermissionStudent'  => 'N',
    'defaultPermissionParent'   => 'N',
    'defaultPermissionSupport'  => 'N',
    'categoryPermissionStaff'   => 'Y',
    'categoryPermissionStudent' => 'N',
    'categoryPermissionParent'  => 'N',
    'categoryPermissionOther'   => 'N',
];

// --- Course Selection ---

$actionRows[] = [
    'name'                      => 'Manage Elective Configuration',
    'precedence'                => 0,
    'category'                  => 'Course Selection',
    'description'               => 'Configure elective selection windows, manage core/elective course designations, and set per-programme rules.',
    'URLList'                   => 'elective_windows.php,elective_windows_add.php,elective_windows_addProcess.php,elective_windows_edit.php,elective_windows_editProcess.php,elective_windows_delete.php,elective_windows_deleteProcess.php,elective_courses.php,elective_courses_editProcess.php',
    'entryURL'                  => 'elective_windows.php',
    'entrySidebar'              => 'Y',
    'menuShow'                  => 'Y',
    'defaultPermissionAdmin'    => 'Y',
    'defaultPermissionTeacher'  => 'N',
    'defaultPermissionStudent'  => 'N',
    'defaultPermissionParent'   => 'N',
    'defaultPermissionSupport'  => 'Y',
    'categoryPermissionStaff'   => 'Y',
    'categoryPermissionStudent' => 'N',
    'categoryPermissionParent'  => 'N',
    'categoryPermissionOther'   => 'N',
];

$actionRows[] = [
    'name'                      => 'Approve Elective Selections',
    'precedence'                => 0,
    'category'                  => 'Course Selection',
    'description'               => 'Review and approve or reject student elective course selections.',
    'URLList'                   => 'elective_approve.php,elective_approve_process.php,elective_selectProcess.php',
    'entryURL'                  => 'elective_approve.php',
    'entrySidebar'              => 'Y',
    'menuShow'                  => 'Y',
    'defaultPermissionAdmin'    => 'Y',
    'defaultPermissionTeacher'  => 'N',
    'defaultPermissionStudent'  => 'N',
    'defaultPermissionParent'   => 'N',
    'defaultPermissionSupport'  => 'Y',
    'categoryPermissionStaff'   => 'Y',
    'categoryPermissionStudent' => 'N',
    'categoryPermissionParent'  => 'N',
    'categoryPermissionOther'   => 'N',
];

$actionRows[] = [
    'name'                      => 'Select Electives',
    'precedence'                => 0,
    'category'                  => 'Course Selection',
    'description'               => 'Students can view available elective courses and submit their selections for each term.',
    'URLList'                   => 'elective_select.php',
    'entryURL'                  => 'elective_select.php',
    'entrySidebar'              => 'N',
    'menuShow'                  => 'Y',
    'defaultPermissionAdmin'    => 'Y',
    'defaultPermissionTeacher'  => 'N',
    'defaultPermissionStudent'  => 'Y',
    'defaultPermissionParent'   => 'N',
    'defaultPermissionSupport'  => 'N',
    'categoryPermissionStaff'   => 'Y',
    'categoryPermissionStudent' => 'Y',
    'categoryPermissionParent'  => 'N',
    'categoryPermissionOther'   => 'N',
];

// --- Settings ---

$actionRows[] = [
    'name'                      => 'Dashboard Settings',
    'precedence'                => 0,
    'category'                  => 'Settings',
    'description'               => 'Configure student dashboard display options, timeline sources, and KPI thresholds.',
    'URLList'                   => 'settings.php,settingsProcess.php',
    'entryURL'                  => 'settings.php',
    'entrySidebar'              => 'Y',
    'menuShow'                  => 'Y',
    'defaultPermissionAdmin'    => 'Y',
    'defaultPermissionTeacher'  => 'N',
    'defaultPermissionStudent'  => 'N',
    'defaultPermissionParent'   => 'N',
    'defaultPermissionSupport'  => 'N',
    'categoryPermissionStaff'   => 'Y',
    'categoryPermissionStudent' => 'N',
    'categoryPermissionParent'  => 'N',
    'categoryPermissionOther'   => 'N',
];
