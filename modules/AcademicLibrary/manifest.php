<?php
$name        = 'AcademicLibrary';
$description = 'Academic resource library with DOI lookup, Open Access integration, PDF viewer, and student search interface.';
$entryURL    = 'library_browse.php';
$type        = 'Additional';
$category    = 'Learn';
$version     = '1.0.00';
$author      = 'Matrix Internet';
$url         = 'https://matrixinternet.ie';

$actionRows = [];

$actionRows[] = [
    'name'                      => 'Browse Library',
    'precedence'                => 0,
    'category'                  => 'Library',
    'description'               => 'Search and access academic resources including journal articles, reports, and course materials.',
    'URLList'                   => 'library_browse.php,library_search_ajax.php,library_viewer.php',
    'entryURL'                  => 'library_browse.php',
    'entrySidebar'              => 'N',
    'menuShow'                  => 'Y',
    'defaultPermissionAdmin'    => 'Y',
    'defaultPermissionTeacher'  => 'Y',
    'defaultPermissionStudent'  => 'Y',
    'defaultPermissionParent'   => 'N',
    'defaultPermissionSupport'  => 'Y',
    'categoryPermissionStaff'   => 'Y',
    'categoryPermissionStudent' => 'Y',
    'categoryPermissionParent'  => 'N',
    'categoryPermissionOther'   => 'N',
];

$actionRows[] = [
    'name'                      => 'Manage Library Resources',
    'precedence'                => 0,
    'category'                  => 'Management',
    'description'               => 'Add, edit, and manage academic resources. DOI auto-fetch from Crossref and Unpaywall.',
    'URLList'                   => 'library_manage.php,library_manage_add.php,library_manage_addProcess.php,library_manage_edit.php,library_manage_editProcess.php,library_manage_delete.php,library_manage_deleteProcess.php,library_doi_ajax.php',
    'entryURL'                  => 'library_manage.php',
    'entrySidebar'              => 'Y',
    'menuShow'                  => 'Y',
    'defaultPermissionAdmin'    => 'Y',
    'defaultPermissionTeacher'  => 'Y',
    'defaultPermissionStudent'  => 'N',
    'defaultPermissionParent'   => 'N',
    'defaultPermissionSupport'  => 'N',
    'categoryPermissionStaff'   => 'Y',
    'categoryPermissionStudent' => 'N',
    'categoryPermissionParent'  => 'N',
    'categoryPermissionOther'   => 'N',
];

$actionRows[] = [
    'name'                      => 'Library Settings',
    'precedence'                => 0,
    'category'                  => 'Settings',
    'description'               => 'Configure subject areas, Unpaywall API, and upload settings.',
    'URLList'                   => 'library_settings.php,library_settingsProcess.php',
    'entryURL'                  => 'library_settings.php',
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
