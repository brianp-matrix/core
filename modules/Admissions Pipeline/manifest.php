<?php
/*
Gibbon: the flexible, open school platform
Founded by Ross Parker at ICHK Secondary.

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.
*/

$name        = 'Admissions Pipeline';
$description = 'Manages prospective student leads through the full admissions pipeline, from initial enquiry through to formal application.';
$entryURL    = 'leads_manage.php';
$type        = 'Additional';
$category    = 'Admissions';
$version     = '1.6.00';
$author      = 'Matrix Internet';
$url         = 'https://matrixinternet.ie';

// Actions (pages) this module provides — Gibbon reads this as $actionRows
$actionRows = [];

// --- Staff actions ---

$actionRows[] = [
    'name'                      => 'Manage Leads',
    'precedence'                => 0,
    'category'                  => 'Pipeline',
    'description'               => 'View, add, edit and manage all prospective student leads in the pipeline.',
    'URLList'                   => 'leads_manage.php,leads_manage_add.php,leads_manage_edit.php,leads_manage_delete.php,leads_manage_view.php',
    'entryURL'                  => 'leads_manage.php',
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
    'name'                      => 'Manage Leads_allOwners',
    'precedence'                => 1,
    'category'                  => 'Pipeline',
    'description'               => 'View and manage leads assigned to any staff member (not just own leads).',
    'URLList'                   => 'leads_manage.php',
    'entryURL'                  => 'leads_manage.php',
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

$actionRows[] = [
    'name'                      => 'Convert Lead to Application',
    'precedence'                => 0,
    'category'                  => 'Pipeline',
    'description'               => 'Convert a lead record into a formal Gibbon Admissions application.',
    'URLList'                   => 'leads_convert.php',
    'entryURL'                  => 'leads_convert.php',
    'entrySidebar'              => 'Y',
    'menuShow'                  => 'N',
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
    'name'                      => 'Pipeline Report',
    'precedence'                => 0,
    'category'                  => 'Reports',
    'description'               => 'View pipeline summary statistics, conversion funnel and lead source breakdown.',
    'URLList'                   => 'leads_report.php',
    'entryURL'                  => 'leads_report.php',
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

$actionRows[] = [
    'name'                      => 'Manage Pipeline Settings',
    'precedence'                => 0,
    'category'                  => 'Settings',
    'description'               => 'Configure pipeline stages, programmes, and notification settings.',
    'URLList'                   => 'leads_settings.php',
    'entryURL'                  => 'leads_settings.php',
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

// --- Document checklist actions ---

$actionRows[] = [
    'name'                      => 'Manage Document Templates',
    'precedence'                => 0,
    'category'                  => 'Documents',
    'description'               => 'Define, edit and organise document checklist templates per programme or year group.',
    'URLList'                   => 'docs_templates.php,docs_templates_add.php,docs_templates_edit.php,docs_templates_delete.php',
    'entryURL'                  => 'docs_templates.php',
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
    'name'                      => 'Manage Lead Documents',
    'precedence'                => 0,
    'category'                  => 'Documents',
    'description'               => 'View, upload, review and update document status for individual leads.',
    'URLList'                   => 'docs_lead.php,docs_lead_upload.php,docs_lead_review.php,docs_lead_download.php',
    'entryURL'                  => 'docs_lead.php',
    'entrySidebar'              => 'Y',
    'menuShow'                  => 'N',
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
    'name'                      => 'Document Report',
    'precedence'                => 0,
    'category'                  => 'Reports',
    'description'               => 'Missing document report across the pipeline — filterable by programme, status, and document type.',
    'URLList'                   => 'docs_report.php',
    'entryURL'                  => 'docs_report.php',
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

// --- Document checklist actions ---

$actionRows[] = [
    'name'                      => 'Manage Document Types',
    'precedence'                => 0,
    'category'                  => 'Documents',
    'description'               => 'Define the document types required per programme or form group.',
    'URLList'                   => 'docs_types.php,docs_types_add.php,docs_types_edit.php,docs_types_delete.php',
    'entryURL'                  => 'docs_types.php',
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
    'name'                      => 'Manage Documents',
    'precedence'                => 0,
    'category'                  => 'Documents',
    'description'               => 'View, upload, review and update document status for leads.',
    'URLList'                   => 'docs_manage.php,docs_upload.php,docs_review.php,docs_download.php',
    'entryURL'                  => 'docs_manage.php',
    'entrySidebar'              => 'Y',
    'menuShow'                  => 'N',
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
    'name'                      => 'Missing Documents Report',
    'precedence'                => 0,
    'category'                  => 'Documents',
    'description'               => 'Report showing leads with outstanding required documents.',
    'URLList'                   => 'docs_report_missing.php',
    'entryURL'                  => 'docs_report_missing.php',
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

// --- Grade approval & sync ---

$actionRows[] = [
    'name'                      => 'Grade Approval',
    'precedence'                => 0,
    'category'                  => 'Grades',
    'description'               => 'Review and approve grades imported from Moodle or entered manually for prospective students.',
    'URLList'                   => 'grades_approve.php,grades_approve_view.php,grades_approve_link.php,grades_approve_linkProcess.php,grades_approveProcess.php',
    'entryURL'                  => 'grades_approve.php',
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

$actionRows[] = [
    'name'                      => 'Grade Sync Settings',
    'precedence'                => 0,
    'category'                  => 'Grades',
    'description'               => 'Configure Moodle API connection and grade synchronisation settings.',
    'URLList'                   => 'grades_settings.php,grades_settingsProcess.php,grades_test.php',
    'entryURL'                  => 'grades_settings.php',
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

// --- Academic record ratification ---

$actionRows[] = [
    'name'                      => 'Academic Record Ratification',
    'precedence'                => 0,
    'category'                  => 'Grades',
    'description'               => 'Review and ratify student academic records as part of the admissions process.',
    'URLList'                   => 'ratification.php,ratification_view.php,ratification_process.php,ratification_record.php',
    'entryURL'                  => 'ratification.php',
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

$actionRows[] = [
    'name'                      => 'Ratification Configuration',
    'precedence'                => 0,
    'category'                  => 'Grades',
    'description'               => 'Define the criteria and workflow for academic record ratification.',
    'URLList'                   => 'ratification_settings.php,ratification_settings_add.php,ratification_settings_addProcess.php',
    'entryURL'                  => 'ratification_settings.php',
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

// --- Admissions board review & scoring ---

$actionRows[] = [
    'name'                      => 'Board Review',
    'precedence'                => 0,
    'category'                  => 'Admissions Board',
    'description'               => 'View the admissions board dashboard with aggregate scores, reviewer status, and decision tracking for all leads.',
    'URLList'                   => 'board_review.php,board_review_view.php,board_score.php,board_decide.php',
    'entryURL'                  => 'board_review.php',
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

$actionRows[] = [
    'name'                      => 'Board Scoring',
    'precedence'                => 0,
    'category'                  => 'Admissions Board',
    'description'               => 'Score applicants against defined criteria as a reviewer.',
    'URLList'                   => 'board_score.php',
    'entryURL'                  => 'board_score.php',
    'entrySidebar'              => 'Y',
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

$actionRows[] = [
    'name'                      => 'Board Decisions',
    'precedence'                => 0,
    'category'                  => 'Admissions Board',
    'description'               => 'Record final admissions board decisions for applicants.',
    'URLList'                   => 'board_decide.php',
    'entryURL'                  => 'board_decide.php',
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

$actionRows[] = [
    'name'                      => 'Manage Scoring Criteria',
    'precedence'                => 0,
    'category'                  => 'Admissions Board',
    'description'               => 'Define, edit, and manage the scoring rubric used by the admissions board.',
    'URLList'                   => 'board_criteria.php,board_criteria_add.php,board_criteria_edit.php,board_criteria_delete.php',
    'entryURL'                  => 'board_criteria.php',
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

// --- Enrolment & course registration ---

$actionRows[] = [
    'name'                      => 'Enrol Students',
    'precedence'                => 0,
    'category'                  => 'Enrolment',
    'description'               => 'Enrol accepted applicants as Gibbon students with year group and course registration.',
    'URLList'                   => 'enrol.php,enrol_confirm.php',
    'entryURL'                  => 'enrol.php',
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

$actionRows[] = [
    'name'                      => 'Manage Course Mappings',
    'precedence'                => 0,
    'category'                  => 'Enrolment',
    'description'               => 'Map pipeline programmes to Gibbon course classes for automatic enrolment.',
    'URLList'                   => 'enrol_courses.php,enrol_courses_add.php,enrol_courses_delete.php',
    'entryURL'                  => 'enrol_courses.php',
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

// --- Letters & transcripts ---

$actionRows[] = [
    'name'                      => 'Manage Letter Templates',
    'precedence'                => 0,
    'category'                  => 'Letters',
    'description'               => 'Create and manage letter templates for offers, enrolment confirmations, and transcripts.',
    'URLList'                   => 'letter_templates.php,letter_templates_add.php,letter_templates_edit.php,letter_templates_delete.php',
    'entryURL'                  => 'letter_templates.php',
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

$actionRows[] = [
    'name'                      => 'Generate Letters',
    'precedence'                => 0,
    'category'                  => 'Letters',
    'description'               => 'Generate and download offer letters, enrolment confirmations, and transcripts for individual or multiple leads.',
    'URLList'                   => 'letter_generate.php,letter_preview.php,letter_download.php,letter_bulk.php,letter_bulk_download.php,transcript_generate.php,transcript_download.php',
    'entryURL'                  => 'letter_bulk.php',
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

// --- Interest forms ---

$actionRows[] = [
    'name'                      => 'Manage Interest Forms',
    'precedence'                => 0,
    'category'                  => 'Pipeline',
    'description'               => 'Create, edit, and manage public interest forms that feed leads into the admissions pipeline.',
    'URLList'                   => 'interest_forms.php,interest_forms_add.php,interest_forms_edit.php,interest_forms_delete.php',
    'entryURL'                  => 'interest_forms.php',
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

// --- Eligibility ---

$actionRows[] = [
    'name'                      => 'Manage Eligibility Criteria',
    'precedence'                => 0,
    'category'                  => 'Eligibility',
    'description'               => 'Define, edit, and manage the eligibility criteria applicants must meet before proceeding to the application form.',
    'URLList'                   => 'eligibility_criteria.php,eligibility_criteria_add.php,eligibility_criteria_edit.php,eligibility_criteria_delete.php',
    'entryURL'                  => 'eligibility_criteria.php',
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

$actionRows[] = [
    'name'                      => 'Review Eligibility Submissions',
    'precedence'                => 0,
    'category'                  => 'Eligibility',
    'description'               => 'Review and approve or reject applicant eligibility self-assessments.',
    'URLList'                   => 'eligibility_review.php,eligibility_reviewProcess.php',
    'entryURL'                  => 'eligibility_review.php',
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

// --- Applicant self-service action ---
$actionRows[] = [
    'name'                      => 'View My Application Status',
    'precedence'                => 0,
    'category'                  => 'My Application',
    'description'               => 'Allows a prospective applicant to view the status of their own enquiry.',
    'URLList'                   => 'leads_applicant_view.php',
    'entryURL'                  => 'leads_applicant_view.php',
    'entrySidebar'              => 'N',
    'menuShow'                  => 'Y',
    'defaultPermissionAdmin'    => 'N',
    'defaultPermissionTeacher'  => 'N',
    'defaultPermissionStudent'  => 'Y',
    'defaultPermissionParent'   => 'Y',
    'defaultPermissionSupport'  => 'N',
    'categoryPermissionStaff'   => 'Y',
    'categoryPermissionStudent' => 'Y',
    'categoryPermissionParent'  => 'Y',
    'categoryPermissionOther'   => 'N',
];
