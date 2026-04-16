<?php
namespace Gibbon\Module\AdmissionsPipeline;

use Gibbon\Contracts\Database\Connection;

/**
 * Self-installer: detects missing tables, columns, actions, and permissions
 * and creates them automatically. Called on first page load after a deploy.
 */
class ModuleInstaller
{
    public static function ensureInstalled(Connection $pdo, string $gibbonModuleID): void
    {
        // Run all install SQL files if tables are missing
        $tables = [
            'admissionsPipelineLead'                => 'install.sql',
            'admissionsPipelineScoringCriteria'      => 'board_install.sql',
            'admissionsPipelineProgrammeCourse'      => 'enrol_install.sql',
            'admissionsPipelineLetterTemplate'       => 'letter_install.sql',
        ];

        foreach ($tables as $table => $sqlFile) {
            $exists = $pdo->selectOne("SHOW TABLES LIKE '$table'");
            if (empty($exists)) {
                $path = __DIR__ . '/../' . $sqlFile;
                if (is_file($path)) {
                    $sql = file_get_contents($path);
                    // Split on semicolons and execute each statement
                    $statements = array_filter(array_map('trim', explode(';', $sql)));
                    foreach ($statements as $stmt) {
                        if (!empty($stmt) && stripos($stmt, '--') !== 0) {
                            try {
                                $pdo->statement($stmt);
                            } catch (\Exception $e) {
                                error_log('Admissions Pipeline auto-install: ' . $e->getMessage());
                            }
                        }
                    }
                }
            }
        }

        // Ensure gibbonPersonIDStudent column exists
        $col = $pdo->selectOne("SHOW COLUMNS FROM admissionsPipelineLead LIKE 'gibbonPersonIDStudent'");
        if (empty($col)) {
            try {
                $pdo->statement("ALTER TABLE admissionsPipelineLead ADD COLUMN gibbonPersonIDStudent int(10) unsigned ZEROFILL DEFAULT NULL AFTER gibbonAdmissionsApplicationID");
            } catch (\Exception $e) {
                // Column may already exist
            }
        }

        // Ensure all actions exist
        $actions = self::getRequiredActions();
        foreach ($actions as $action) {
            $existing = $pdo->selectOne(
                "SELECT gibbonActionID FROM gibbonAction WHERE gibbonModuleID = :mid AND name = :name",
                ['mid' => $gibbonModuleID, 'name' => $action['name']]
            );
            if (empty($existing)) {
                $action['gibbonModuleID'] = $gibbonModuleID;
                $cols = implode(', ', array_keys($action));
                $holders = implode(', ', array_map(fn($k) => ':' . $k, array_keys($action)));
                try {
                    $pdo->insert("INSERT INTO gibbonAction ($cols) VALUES ($holders)", $action);
                } catch (\Exception $e) {
                    error_log('Admissions Pipeline auto-install action: ' . $e->getMessage());
                }
            }
        }

        // Ensure admin (role 001) has permissions for all actions
        $pdo->statement(
            "INSERT IGNORE INTO gibbonPermission (gibbonRoleID, gibbonActionID)
             SELECT '001', a.gibbonActionID
             FROM gibbonAction a
             WHERE a.gibbonModuleID = :mid
               AND a.defaultPermissionAdmin = 'Y'
               AND a.gibbonActionID NOT IN (SELECT gibbonActionID FROM gibbonPermission WHERE gibbonRoleID = '001')",
            ['mid' => $gibbonModuleID]
        );

        // Seed default letter templates if table is empty
        self::seedLetterTemplates($pdo);

        // Ensure settings exist
        self::ensureSettings($pdo);
    }

    private static function seedLetterTemplates(Connection $pdo): void
    {
        $count = $pdo->selectOne("SELECT COUNT(*) FROM admissionsPipelineLetterTemplate");
        if ((int)$count > 0) return;

        $defaultsPath = __DIR__ . '/../letter_default_templates.php';
        if (!is_file($defaultsPath)) return;

        $defaults = require $defaultsPath;
        foreach ($defaults as $tpl) {
            $cols = implode(', ', array_keys($tpl));
            $holders = implode(', ', array_map(fn($k) => ':' . $k, array_keys($tpl)));
            try {
                $pdo->insert("INSERT INTO admissionsPipelineLetterTemplate ($cols, timestampCreated) VALUES ($holders, NOW())", $tpl);
            } catch (\Exception $e) {
                // Skip duplicates
            }
        }
    }

    private static function ensureSettings(Connection $pdo): void
    {
        $settings = [
            ['pipelineStages', 'Pipeline stages', 'New,Contacted,Interested,Visit/Interview,Applied,Withdrawn'],
            ['notifyOwnerOnEnquiry', 'Notify owner on enquiry', 'Y'],
            ['applicantTokenAccess', 'Applicant token access', 'Y'],
            ['enquiryFormIntro', 'Enquiry form intro text', 'Thank you for your interest.'],
            ['documentUploadPath', 'Document upload path', '/uploads/admissions-pipeline/'],
            ['documentChecklistIntro', 'Document checklist intro', 'Please upload the required documents listed below.'],
            ['moodleBaseURL', 'Moodle Base URL', ''],
            ['moodleAPIToken', 'Moodle API Token', ''],
            ['gradeSyncEnabled', 'Grade Sync Enabled', 'N'],
            ['pipelineProgrammes', 'Pipeline Programmes', ''],
        ];
        foreach ($settings as [$name, $display, $value]) {
            try {
                $pdo->insert(
                    "INSERT IGNORE INTO gibbonSetting (scope, name, nameDisplay, description, value) VALUES ('Admissions Pipeline', :name, :display, '', :value)",
                    ['name' => $name, 'display' => $display, 'value' => $value]
                );
            } catch (\Exception $e) {}
        }
    }

    private static function getRequiredActions(): array
    {
        // Include manifest to get $actionRows
        $actionRows = [];
        $manifestPath = __DIR__ . '/../manifest.php';
        if (is_file($manifestPath)) {
            // Extract just the actionRows from manifest without polluting scope
            $content = file_get_contents($manifestPath);
            // We can't safely include manifest.php as it sets module-level vars
            // Instead, define the actions directly here
        }

        return [
            ['name' => 'Manage Leads', 'precedence' => 0, 'category' => 'Pipeline', 'description' => 'View, add, edit and manage all prospective student leads.', 'URLList' => 'leads_manage.php,leads_manage_add.php,leads_manage_edit.php,leads_manage_delete.php,leads_manage_view.php', 'entryURL' => 'leads_manage.php', 'entrySidebar' => 'Y', 'menuShow' => 'Y', 'defaultPermissionAdmin' => 'Y', 'defaultPermissionTeacher' => 'N', 'defaultPermissionStudent' => 'N', 'defaultPermissionParent' => 'N', 'defaultPermissionSupport' => 'Y', 'categoryPermissionStaff' => 'Y', 'categoryPermissionStudent' => 'N', 'categoryPermissionParent' => 'N', 'categoryPermissionOther' => 'N'],
            ['name' => 'Manage Leads_allOwners', 'precedence' => 1, 'category' => 'Pipeline', 'description' => 'View and manage leads assigned to any staff member.', 'URLList' => 'leads_manage.php', 'entryURL' => 'leads_manage.php', 'entrySidebar' => 'Y', 'menuShow' => 'N', 'defaultPermissionAdmin' => 'Y', 'defaultPermissionTeacher' => 'N', 'defaultPermissionStudent' => 'N', 'defaultPermissionParent' => 'N', 'defaultPermissionSupport' => 'N', 'categoryPermissionStaff' => 'Y', 'categoryPermissionStudent' => 'N', 'categoryPermissionParent' => 'N', 'categoryPermissionOther' => 'N'],
            ['name' => 'Convert Lead to Application', 'precedence' => 0, 'category' => 'Pipeline', 'description' => 'Convert a lead into a formal Gibbon application.', 'URLList' => 'leads_convert.php', 'entryURL' => 'leads_convert.php', 'entrySidebar' => 'Y', 'menuShow' => 'N', 'defaultPermissionAdmin' => 'Y', 'defaultPermissionTeacher' => 'N', 'defaultPermissionStudent' => 'N', 'defaultPermissionParent' => 'N', 'defaultPermissionSupport' => 'Y', 'categoryPermissionStaff' => 'Y', 'categoryPermissionStudent' => 'N', 'categoryPermissionParent' => 'N', 'categoryPermissionOther' => 'N'],
            ['name' => 'Pipeline Report', 'precedence' => 0, 'category' => 'Reports', 'description' => 'Pipeline summary statistics.', 'URLList' => 'leads_report.php', 'entryURL' => 'leads_report.php', 'entrySidebar' => 'Y', 'menuShow' => 'Y', 'defaultPermissionAdmin' => 'Y', 'defaultPermissionTeacher' => 'N', 'defaultPermissionStudent' => 'N', 'defaultPermissionParent' => 'N', 'defaultPermissionSupport' => 'N', 'categoryPermissionStaff' => 'Y', 'categoryPermissionStudent' => 'N', 'categoryPermissionParent' => 'N', 'categoryPermissionOther' => 'N'],
            ['name' => 'Manage Pipeline Settings', 'precedence' => 0, 'category' => 'Settings', 'description' => 'Configure pipeline settings.', 'URLList' => 'leads_settings.php', 'entryURL' => 'leads_settings.php', 'entrySidebar' => 'Y', 'menuShow' => 'Y', 'defaultPermissionAdmin' => 'Y', 'defaultPermissionTeacher' => 'N', 'defaultPermissionStudent' => 'N', 'defaultPermissionParent' => 'N', 'defaultPermissionSupport' => 'N', 'categoryPermissionStaff' => 'Y', 'categoryPermissionStudent' => 'N', 'categoryPermissionParent' => 'N', 'categoryPermissionOther' => 'N'],
            ['name' => 'Manage Document Templates', 'precedence' => 0, 'category' => 'Documents', 'description' => 'Define document checklist templates.', 'URLList' => 'docs_templates.php,docs_templates_add.php,docs_templates_edit.php,docs_templates_delete.php', 'entryURL' => 'docs_templates.php', 'entrySidebar' => 'Y', 'menuShow' => 'Y', 'defaultPermissionAdmin' => 'Y', 'defaultPermissionTeacher' => 'N', 'defaultPermissionStudent' => 'N', 'defaultPermissionParent' => 'N', 'defaultPermissionSupport' => 'Y', 'categoryPermissionStaff' => 'Y', 'categoryPermissionStudent' => 'N', 'categoryPermissionParent' => 'N', 'categoryPermissionOther' => 'N'],
            ['name' => 'Manage Lead Documents', 'precedence' => 0, 'category' => 'Documents', 'description' => 'View and manage documents for leads.', 'URLList' => 'docs_lead.php,docs_lead_upload.php,docs_lead_review.php,docs_lead_download.php', 'entryURL' => 'docs_lead.php', 'entrySidebar' => 'Y', 'menuShow' => 'N', 'defaultPermissionAdmin' => 'Y', 'defaultPermissionTeacher' => 'N', 'defaultPermissionStudent' => 'N', 'defaultPermissionParent' => 'N', 'defaultPermissionSupport' => 'Y', 'categoryPermissionStaff' => 'Y', 'categoryPermissionStudent' => 'N', 'categoryPermissionParent' => 'N', 'categoryPermissionOther' => 'N'],
            ['name' => 'Document Report', 'precedence' => 0, 'category' => 'Reports', 'description' => 'Missing document report.', 'URLList' => 'docs_report.php', 'entryURL' => 'docs_report.php', 'entrySidebar' => 'Y', 'menuShow' => 'Y', 'defaultPermissionAdmin' => 'Y', 'defaultPermissionTeacher' => 'N', 'defaultPermissionStudent' => 'N', 'defaultPermissionParent' => 'N', 'defaultPermissionSupport' => 'N', 'categoryPermissionStaff' => 'Y', 'categoryPermissionStudent' => 'N', 'categoryPermissionParent' => 'N', 'categoryPermissionOther' => 'N'],
            ['name' => 'Manage Document Types', 'precedence' => 0, 'category' => 'Documents', 'description' => 'Define document types.', 'URLList' => 'docs_types.php,docs_types_add.php,docs_types_edit.php,docs_types_delete.php', 'entryURL' => 'docs_types.php', 'entrySidebar' => 'Y', 'menuShow' => 'Y', 'defaultPermissionAdmin' => 'Y', 'defaultPermissionTeacher' => 'N', 'defaultPermissionStudent' => 'N', 'defaultPermissionParent' => 'N', 'defaultPermissionSupport' => 'Y', 'categoryPermissionStaff' => 'Y', 'categoryPermissionStudent' => 'N', 'categoryPermissionParent' => 'N', 'categoryPermissionOther' => 'N'],
            ['name' => 'Manage Documents', 'precedence' => 0, 'category' => 'Documents', 'description' => 'Upload and review documents.', 'URLList' => 'docs_manage.php,docs_upload.php,docs_review.php,docs_download.php', 'entryURL' => 'docs_manage.php', 'entrySidebar' => 'Y', 'menuShow' => 'N', 'defaultPermissionAdmin' => 'Y', 'defaultPermissionTeacher' => 'N', 'defaultPermissionStudent' => 'N', 'defaultPermissionParent' => 'N', 'defaultPermissionSupport' => 'Y', 'categoryPermissionStaff' => 'Y', 'categoryPermissionStudent' => 'N', 'categoryPermissionParent' => 'N', 'categoryPermissionOther' => 'N'],
            ['name' => 'Missing Documents Report', 'precedence' => 0, 'category' => 'Documents', 'description' => 'Outstanding documents report.', 'URLList' => 'docs_report_missing.php', 'entryURL' => 'docs_report_missing.php', 'entrySidebar' => 'Y', 'menuShow' => 'Y', 'defaultPermissionAdmin' => 'Y', 'defaultPermissionTeacher' => 'N', 'defaultPermissionStudent' => 'N', 'defaultPermissionParent' => 'N', 'defaultPermissionSupport' => 'N', 'categoryPermissionStaff' => 'Y', 'categoryPermissionStudent' => 'N', 'categoryPermissionParent' => 'N', 'categoryPermissionOther' => 'N'],
            ['name' => 'Grade Approval', 'precedence' => 0, 'category' => 'Grades', 'description' => 'Review and approve grades.', 'URLList' => 'grades_approve.php,grades_approve_view.php,grades_approve_link.php,grades_approve_linkProcess.php,grades_approveProcess.php', 'entryURL' => 'grades_approve.php', 'entrySidebar' => 'Y', 'menuShow' => 'Y', 'defaultPermissionAdmin' => 'Y', 'defaultPermissionTeacher' => 'N', 'defaultPermissionStudent' => 'N', 'defaultPermissionParent' => 'N', 'defaultPermissionSupport' => 'N', 'categoryPermissionStaff' => 'Y', 'categoryPermissionStudent' => 'N', 'categoryPermissionParent' => 'N', 'categoryPermissionOther' => 'N'],
            ['name' => 'Grade Sync Settings', 'precedence' => 0, 'category' => 'Grades', 'description' => 'Configure Moodle grade sync.', 'URLList' => 'grades_settings.php,grades_settingsProcess.php,grades_test.php', 'entryURL' => 'grades_settings.php', 'entrySidebar' => 'Y', 'menuShow' => 'Y', 'defaultPermissionAdmin' => 'Y', 'defaultPermissionTeacher' => 'N', 'defaultPermissionStudent' => 'N', 'defaultPermissionParent' => 'N', 'defaultPermissionSupport' => 'N', 'categoryPermissionStaff' => 'Y', 'categoryPermissionStudent' => 'N', 'categoryPermissionParent' => 'N', 'categoryPermissionOther' => 'N'],
            ['name' => 'Academic Record Ratification', 'precedence' => 0, 'category' => 'Grades', 'description' => 'Ratify academic records.', 'URLList' => 'ratification.php,ratification_view.php,ratification_process.php,ratification_record.php', 'entryURL' => 'ratification.php', 'entrySidebar' => 'Y', 'menuShow' => 'Y', 'defaultPermissionAdmin' => 'Y', 'defaultPermissionTeacher' => 'N', 'defaultPermissionStudent' => 'N', 'defaultPermissionParent' => 'N', 'defaultPermissionSupport' => 'N', 'categoryPermissionStaff' => 'Y', 'categoryPermissionStudent' => 'N', 'categoryPermissionParent' => 'N', 'categoryPermissionOther' => 'N'],
            ['name' => 'Ratification Configuration', 'precedence' => 0, 'category' => 'Grades', 'description' => 'Configure ratification criteria.', 'URLList' => 'ratification_settings.php,ratification_settings_add.php,ratification_settings_addProcess.php', 'entryURL' => 'ratification_settings.php', 'entrySidebar' => 'Y', 'menuShow' => 'Y', 'defaultPermissionAdmin' => 'Y', 'defaultPermissionTeacher' => 'N', 'defaultPermissionStudent' => 'N', 'defaultPermissionParent' => 'N', 'defaultPermissionSupport' => 'N', 'categoryPermissionStaff' => 'Y', 'categoryPermissionStudent' => 'N', 'categoryPermissionParent' => 'N', 'categoryPermissionOther' => 'N'],
            ['name' => 'Board Review', 'precedence' => 0, 'category' => 'Admissions Board', 'description' => 'Board dashboard with scores and decisions.', 'URLList' => 'board_review.php,board_review_view.php,board_score.php,board_decide.php', 'entryURL' => 'board_review.php', 'entrySidebar' => 'Y', 'menuShow' => 'Y', 'defaultPermissionAdmin' => 'Y', 'defaultPermissionTeacher' => 'N', 'defaultPermissionStudent' => 'N', 'defaultPermissionParent' => 'N', 'defaultPermissionSupport' => 'N', 'categoryPermissionStaff' => 'Y', 'categoryPermissionStudent' => 'N', 'categoryPermissionParent' => 'N', 'categoryPermissionOther' => 'N'],
            ['name' => 'Board Scoring', 'precedence' => 0, 'category' => 'Admissions Board', 'description' => 'Score applicants.', 'URLList' => 'board_score.php', 'entryURL' => 'board_score.php', 'entrySidebar' => 'Y', 'menuShow' => 'N', 'defaultPermissionAdmin' => 'Y', 'defaultPermissionTeacher' => 'Y', 'defaultPermissionStudent' => 'N', 'defaultPermissionParent' => 'N', 'defaultPermissionSupport' => 'Y', 'categoryPermissionStaff' => 'Y', 'categoryPermissionStudent' => 'N', 'categoryPermissionParent' => 'N', 'categoryPermissionOther' => 'N'],
            ['name' => 'Board Decisions', 'precedence' => 0, 'category' => 'Admissions Board', 'description' => 'Record board decisions.', 'URLList' => 'board_decide.php', 'entryURL' => 'board_decide.php', 'entrySidebar' => 'Y', 'menuShow' => 'N', 'defaultPermissionAdmin' => 'Y', 'defaultPermissionTeacher' => 'N', 'defaultPermissionStudent' => 'N', 'defaultPermissionParent' => 'N', 'defaultPermissionSupport' => 'N', 'categoryPermissionStaff' => 'Y', 'categoryPermissionStudent' => 'N', 'categoryPermissionParent' => 'N', 'categoryPermissionOther' => 'N'],
            ['name' => 'Manage Scoring Criteria', 'precedence' => 0, 'category' => 'Admissions Board', 'description' => 'Define scoring rubric.', 'URLList' => 'board_criteria.php,board_criteria_add.php,board_criteria_edit.php,board_criteria_delete.php', 'entryURL' => 'board_criteria.php', 'entrySidebar' => 'Y', 'menuShow' => 'Y', 'defaultPermissionAdmin' => 'Y', 'defaultPermissionTeacher' => 'N', 'defaultPermissionStudent' => 'N', 'defaultPermissionParent' => 'N', 'defaultPermissionSupport' => 'N', 'categoryPermissionStaff' => 'Y', 'categoryPermissionStudent' => 'N', 'categoryPermissionParent' => 'N', 'categoryPermissionOther' => 'N'],
            ['name' => 'Enrol Students', 'precedence' => 0, 'category' => 'Enrolment', 'description' => 'Enrol accepted applicants.', 'URLList' => 'enrol.php,enrol_confirm.php', 'entryURL' => 'enrol.php', 'entrySidebar' => 'Y', 'menuShow' => 'Y', 'defaultPermissionAdmin' => 'Y', 'defaultPermissionTeacher' => 'N', 'defaultPermissionStudent' => 'N', 'defaultPermissionParent' => 'N', 'defaultPermissionSupport' => 'N', 'categoryPermissionStaff' => 'Y', 'categoryPermissionStudent' => 'N', 'categoryPermissionParent' => 'N', 'categoryPermissionOther' => 'N'],
            ['name' => 'Manage Course Mappings', 'precedence' => 0, 'category' => 'Enrolment', 'description' => 'Map programmes to courses.', 'URLList' => 'enrol_courses.php,enrol_courses_add.php,enrol_courses_delete.php', 'entryURL' => 'enrol_courses.php', 'entrySidebar' => 'Y', 'menuShow' => 'Y', 'defaultPermissionAdmin' => 'Y', 'defaultPermissionTeacher' => 'N', 'defaultPermissionStudent' => 'N', 'defaultPermissionParent' => 'N', 'defaultPermissionSupport' => 'N', 'categoryPermissionStaff' => 'Y', 'categoryPermissionStudent' => 'N', 'categoryPermissionParent' => 'N', 'categoryPermissionOther' => 'N'],
            ['name' => 'Manage Letter Templates', 'precedence' => 0, 'category' => 'Letters', 'description' => 'Create and manage letter templates.', 'URLList' => 'letter_templates.php,letter_templates_add.php,letter_templates_edit.php,letter_templates_delete.php', 'entryURL' => 'letter_templates.php', 'entrySidebar' => 'Y', 'menuShow' => 'Y', 'defaultPermissionAdmin' => 'Y', 'defaultPermissionTeacher' => 'N', 'defaultPermissionStudent' => 'N', 'defaultPermissionParent' => 'N', 'defaultPermissionSupport' => 'N', 'categoryPermissionStaff' => 'Y', 'categoryPermissionStudent' => 'N', 'categoryPermissionParent' => 'N', 'categoryPermissionOther' => 'N'],
            ['name' => 'Generate Letters', 'precedence' => 0, 'category' => 'Letters', 'description' => 'Generate offer letters, confirmations, and transcripts.', 'URLList' => 'letter_generate.php,letter_preview.php,letter_download.php,letter_bulk.php,letter_bulk_download.php,transcript_generate.php,transcript_download.php', 'entryURL' => 'letter_bulk.php', 'entrySidebar' => 'Y', 'menuShow' => 'Y', 'defaultPermissionAdmin' => 'Y', 'defaultPermissionTeacher' => 'N', 'defaultPermissionStudent' => 'N', 'defaultPermissionParent' => 'N', 'defaultPermissionSupport' => 'Y', 'categoryPermissionStaff' => 'Y', 'categoryPermissionStudent' => 'N', 'categoryPermissionParent' => 'N', 'categoryPermissionOther' => 'N'],
            ['name' => 'View My Application Status', 'precedence' => 0, 'category' => 'My Application', 'description' => 'Applicant self-service view.', 'URLList' => 'leads_applicant_view.php', 'entryURL' => 'leads_applicant_view.php', 'entrySidebar' => 'N', 'menuShow' => 'Y', 'defaultPermissionAdmin' => 'N', 'defaultPermissionTeacher' => 'N', 'defaultPermissionStudent' => 'Y', 'defaultPermissionParent' => 'Y', 'defaultPermissionSupport' => 'N', 'categoryPermissionStaff' => 'Y', 'categoryPermissionStudent' => 'Y', 'categoryPermissionParent' => 'Y', 'categoryPermissionOther' => 'N'],
        ];
    }
}
