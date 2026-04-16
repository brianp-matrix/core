<?php
/*
Gibbon: the flexible, open school platform
Admissions Pipeline module — CHANGEDB.php

Gibbon's module installer reads:
  $moduleTables[]  — CREATE TABLE and other DDL/DML statements
  $gibbonSetting[] — INSERT INTO gibbonSetting statements
*/

// ============================================================
// Tables
// ============================================================

$moduleTables[] = "CREATE TABLE IF NOT EXISTS `admissionsPipelineLead` (
    `admissionsPipelineLeadID`      int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `gibbonSchoolYearID`            int(3)  unsigned ZEROFILL NOT NULL,
    `gibbonPersonIDOwner`           int(10) unsigned ZEROFILL DEFAULT NULL COMMENT 'Admissions staff member responsible',
    `gibbonPersonIDCreated`         int(10) unsigned ZEROFILL DEFAULT NULL,
    `status`                        ENUM('New','Contacted','Interested','Visit/Interview','Applied','Withdrawn') NOT NULL DEFAULT 'New',
    `source`                        ENUM('Web Enquiry','Manual Entry','Email/Phone','Other') NOT NULL DEFAULT 'Manual Entry',
    `surname`                       varchar(60)  NOT NULL,
    `preferredName`                 varchar(60)  NOT NULL,
    `firstName`                     varchar(60)  NOT NULL DEFAULT '',
    `email`                         varchar(75)  NOT NULL DEFAULT '',
    `phone`                         varchar(30)  NOT NULL DEFAULT '',
    `dateOfBirth`                   date         DEFAULT NULL,
    `nationality`                   varchar(60)  NOT NULL DEFAULT '',
    `countryOfResidence`            varchar(60)  NOT NULL DEFAULT '',
    `programmeInterest`             varchar(120) NOT NULL DEFAULT '',
    `intakeYear`                    varchar(9)   NOT NULL DEFAULT '',
    `notes`                         text         DEFAULT NULL,
    `publicNotes`                   text         DEFAULT NULL,
    `gibbonAdmissionsApplicationID` int(10) unsigned ZEROFILL DEFAULT NULL,
    `timestampCreated`              timestamp    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `timestampModified`             timestamp    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`admissionsPipelineLeadID`),
    KEY `gibbonSchoolYearID` (`gibbonSchoolYearID`),
    KEY `gibbonPersonIDOwner` (`gibbonPersonIDOwner`),
    KEY `status` (`status`),
    KEY `source` (`source`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$moduleTables[] = "CREATE TABLE IF NOT EXISTS `admissionsPipelineActivity` (
    `admissionsPipelineActivityID`  int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `admissionsPipelineLeadID`      int(10) unsigned ZEROFILL NOT NULL,
    `gibbonPersonID`                int(10) unsigned ZEROFILL DEFAULT NULL,
    `type`                          ENUM('Note','Email','Phone','Visit','Status Change','Conversion') NOT NULL DEFAULT 'Note',
    `statusFrom`                    varchar(30) DEFAULT NULL,
    `statusTo`                      varchar(30) DEFAULT NULL,
    `detail`                        text NOT NULL,
    `timestamp`                     timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`admissionsPipelineActivityID`),
    KEY `admissionsPipelineLeadID` (`admissionsPipelineLeadID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$moduleTables[] = "CREATE TABLE IF NOT EXISTS `admissionsPipelineWebEnquiry` (
    `admissionsPipelineWebEnquiryID` int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `token`                         varchar(64)  NOT NULL UNIQUE,
    `admissionsPipelineLeadID`      int(10) unsigned ZEROFILL DEFAULT NULL,
    `surname`                       varchar(60)  NOT NULL,
    `preferredName`                 varchar(60)  NOT NULL,
    `email`                         varchar(75)  NOT NULL,
    `phone`                         varchar(30)  NOT NULL DEFAULT '',
    `programme`                     varchar(120) NOT NULL DEFAULT '',
    `message`                       text         DEFAULT NULL,
    `ipAddress`                     varchar(45)  NOT NULL DEFAULT '',
    `status`                        ENUM('Pending','Linked','Spam') NOT NULL DEFAULT 'Pending',
    `timestamp`                     timestamp    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`admissionsPipelineWebEnquiryID`),
    KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$moduleTables[] = "CREATE TABLE IF NOT EXISTS `admissionsPipelineDocumentTemplate` (
    `admissionsPipelineDocumentTemplateID` int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `name`                          varchar(120) NOT NULL,
    `description`                   text DEFAULT NULL,
    `isRequired`                    ENUM('Y','N') NOT NULL DEFAULT 'Y',
    `acceptedFileTypes`             varchar(120) NOT NULL DEFAULT 'pdf,jpg,jpeg,png,doc,docx',
    `maxFileSizeMB`                 tinyint unsigned NOT NULL DEFAULT 5,
    `scope`                         ENUM('Global','Programme','FormGroup') NOT NULL DEFAULT 'Global',
    `scopeValue`                    varchar(120) DEFAULT NULL,
    `sortOrder`                     smallint unsigned NOT NULL DEFAULT 0,
    `active`                        ENUM('Y','N') NOT NULL DEFAULT 'Y',
    `gibbonPersonIDCreated`         int(10) unsigned ZEROFILL DEFAULT NULL,
    `timestampCreated`              timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`admissionsPipelineDocumentTemplateID`),
    KEY `scope` (`scope`,`scopeValue`),
    KEY `active` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$moduleTables[] = "CREATE TABLE IF NOT EXISTS `admissionsPipelineDocumentType` (
    `admissionsPipelineDocumentTypeID` int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `name`                          varchar(120) NOT NULL,
    `description`                   text DEFAULT NULL,
    `programmeFilter`               varchar(255) DEFAULT NULL,
    `formGroupFilter`               varchar(255) DEFAULT NULL,
    `required`                      ENUM('Y','N') NOT NULL DEFAULT 'Y',
    `allowApplicantUpload`          ENUM('Y','N') NOT NULL DEFAULT 'Y',
    `acceptedFileTypes`             varchar(255) NOT NULL DEFAULT 'pdf,jpg,jpeg,png,doc,docx',
    `maxFileSizeMB`                 tinyint unsigned NOT NULL DEFAULT 5,
    `sortOrder`                     smallint unsigned NOT NULL DEFAULT 0,
    `active`                        ENUM('Y','N') NOT NULL DEFAULT 'Y',
    `gibbonPersonIDCreated`         int(10) unsigned ZEROFILL DEFAULT NULL,
    `timestampCreated`              timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`admissionsPipelineDocumentTypeID`),
    KEY `active` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$moduleTables[] = "CREATE TABLE IF NOT EXISTS `admissionsPipelineDocument` (
    `admissionsPipelineDocumentID`          int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `admissionsPipelineLeadID`              int(10) unsigned ZEROFILL NOT NULL,
    `admissionsPipelineDocumentTypeID`      int(10) unsigned ZEROFILL DEFAULT NULL,
    `admissionsPipelineDocumentTemplateID`  int(10) unsigned ZEROFILL NOT NULL,
    `status`                                ENUM('Not Submitted','Uploaded','Received','Verified','Rejected') NOT NULL DEFAULT 'Not Submitted',
    `filename`                              varchar(255) DEFAULT NULL,
    `originalFilename`                      varchar(255) DEFAULT NULL,
    `fileSizeKB`                            int unsigned DEFAULT NULL,
    `mimeType`                              varchar(80) DEFAULT NULL,
    `rejectionReason`                       text DEFAULT NULL,
    `staffNotes`                            text DEFAULT NULL,
    `gibbonPersonIDUploaded`                int(10) unsigned ZEROFILL DEFAULT NULL,
    `gibbonPersonIDReviewed`                int(10) unsigned ZEROFILL DEFAULT NULL,
    `timestampUploaded`                     timestamp NULL DEFAULT NULL,
    `timestampReviewed`                     timestamp NULL DEFAULT NULL,
    `timestampCreated`                      timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`admissionsPipelineDocumentID`),
    UNIQUE KEY `lead_template` (`admissionsPipelineLeadID`,`admissionsPipelineDocumentTemplateID`),
    KEY `admissionsPipelineLeadID` (`admissionsPipelineLeadID`),
    KEY `admissionsPipelineDocumentTypeID` (`admissionsPipelineDocumentTypeID`),
    KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$moduleTables[] = "CREATE TABLE IF NOT EXISTS `admissionsPipelineGradeImport` (
    `admissionsPipelineGradeImportID` int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `admissionsPipelineLeadID`        int(10) unsigned ZEROFILL DEFAULT NULL,
    `moodleGradeID`                   varchar(100) DEFAULT NULL COMMENT 'Unique Moodle identifier to prevent duplicates',
    `moodleUserID`                    int unsigned DEFAULT NULL,
    `subject`                         varchar(120) NOT NULL DEFAULT '',
    `grade`                           varchar(30)  NOT NULL DEFAULT '',
    `gradeMax`                        varchar(30)  DEFAULT NULL,
    `source`                          ENUM('Moodle','Manual','Import') NOT NULL DEFAULT 'Manual',
    `status`                          ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
    `notes`                           text DEFAULT NULL,
    `rawData`                         text DEFAULT NULL COMMENT 'JSON blob from Moodle for audit',
    `gibbonPersonIDApproved`          int(10) unsigned ZEROFILL DEFAULT NULL,
    `timestampApproved`               timestamp NULL DEFAULT NULL,
    `timestampCreated`                timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`admissionsPipelineGradeImportID`),
    KEY `admissionsPipelineLeadID` (`admissionsPipelineLeadID`),
    KEY `moodleGradeID` (`moodleGradeID`),
    KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$moduleTables[] = "CREATE TABLE IF NOT EXISTS `admissionsPipelineRatification` (
    `admissionsPipelineRatificationID` int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `admissionsPipelineLeadID`         int(10) unsigned ZEROFILL NOT NULL,
    `status`                           ENUM('Pending','Ratified','Rejected','Deferred') NOT NULL DEFAULT 'Pending',
    `decision`                         varchar(30) DEFAULT NULL,
    `programme`                        varchar(120) NOT NULL DEFAULT '',
    `academicYear`                     varchar(9) NOT NULL DEFAULT '',
    `notes`                            text DEFAULT NULL,
    `gibbonPersonIDDecision`           int(10) unsigned ZEROFILL DEFAULT NULL,
    `timestampDecision`                timestamp NULL DEFAULT NULL,
    `timestampCreated`                 timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`admissionsPipelineRatificationID`),
    KEY `admissionsPipelineLeadID` (`admissionsPipelineLeadID`),
    KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$moduleTables[] = "CREATE TABLE IF NOT EXISTS `admissionsPipelineRatificationCriteria` (
    `admissionsPipelineRatificationCriteriaID` int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `name`                          varchar(120) NOT NULL,
    `description`                   text DEFAULT NULL,
    `programme`                     varchar(120) DEFAULT NULL COMMENT 'NULL or empty = all programmes',
    `isRequired`                    ENUM('Y','N') NOT NULL DEFAULT 'Y',
    `sortOrder`                     smallint unsigned NOT NULL DEFAULT 0,
    `active`                        ENUM('Y','N') NOT NULL DEFAULT 'Y',
    `gibbonPersonIDCreated`         int(10) unsigned ZEROFILL DEFAULT NULL,
    `timestampCreated`              timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`admissionsPipelineRatificationCriteriaID`),
    KEY `active` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

// ============================================================
// v1.3.00 — Admissions board review & scoring
// ============================================================

$moduleTables[] = "CREATE TABLE IF NOT EXISTS `admissionsPipelineScoringCriteria` (
    `admissionsPipelineScoringCriteriaID` int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `name`                          varchar(120) NOT NULL,
    `description`                   text DEFAULT NULL,
    `maxScore`                      smallint unsigned NOT NULL DEFAULT 10,
    `weight`                        DECIMAL(3,2) NOT NULL DEFAULT 1.00,
    `programme`                     varchar(120) DEFAULT NULL,
    `sortOrder`                     smallint unsigned NOT NULL DEFAULT 0,
    `active`                        ENUM('Y','N') NOT NULL DEFAULT 'Y',
    `gibbonPersonIDCreated`         int(10) unsigned ZEROFILL DEFAULT NULL,
    `timestampCreated`              timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`admissionsPipelineScoringCriteriaID`),
    KEY `active` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$moduleTables[] = "CREATE TABLE IF NOT EXISTS `admissionsPipelineReviewScore` (
    `admissionsPipelineReviewScoreID` int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `admissionsPipelineLeadID`      int(10) unsigned ZEROFILL NOT NULL,
    `admissionsPipelineScoringCriteriaID` int(10) unsigned ZEROFILL NOT NULL,
    `gibbonPersonID`                int(10) unsigned ZEROFILL NOT NULL,
    `score`                         smallint unsigned DEFAULT NULL,
    `comment`                       text DEFAULT NULL,
    `timestampCreated`              timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `timestampModified`             timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`admissionsPipelineReviewScoreID`),
    UNIQUE KEY `lead_criteria_person` (`admissionsPipelineLeadID`, `admissionsPipelineScoringCriteriaID`, `gibbonPersonID`),
    KEY `admissionsPipelineLeadID` (`admissionsPipelineLeadID`),
    KEY `gibbonPersonID` (`gibbonPersonID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$moduleTables[] = "CREATE TABLE IF NOT EXISTS `admissionsPipelineBoardDecision` (
    `admissionsPipelineBoardDecisionID` int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `admissionsPipelineLeadID`      int(10) unsigned ZEROFILL NOT NULL,
    `decision`                      ENUM('Pending Review','Shortlisted','Interview','Conditional Offer','Unconditional Offer','Waitlisted','Rejected','Enrolled') NOT NULL DEFAULT 'Pending Review',
    `previousDecision`              varchar(60) DEFAULT NULL,
    `weightedScore`                 DECIMAL(5,2) DEFAULT NULL,
    `reviewerCount`                 smallint unsigned NOT NULL DEFAULT 0,
    `notes`                         text DEFAULT NULL,
    `conditions`                    text DEFAULT NULL,
    `gibbonPersonIDDecision`        int(10) unsigned ZEROFILL DEFAULT NULL,
    `timestampDecision`             timestamp NULL DEFAULT NULL,
    `timestampCreated`              timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`admissionsPipelineBoardDecisionID`),
    UNIQUE KEY `admissionsPipelineLeadID` (`admissionsPipelineLeadID`),
    KEY `decision` (`decision`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

// ============================================================
// v1.4.00 — Enrolment & course registration
// ============================================================

$moduleTables[] = "ALTER TABLE `admissionsPipelineLead`
    ADD COLUMN IF NOT EXISTS `gibbonPersonIDStudent` int(10) unsigned ZEROFILL DEFAULT NULL
    AFTER `gibbonAdmissionsApplicationID`";

$moduleTables[] = "CREATE TABLE IF NOT EXISTS `admissionsPipelineProgrammeCourse` (
    `admissionsPipelineProgrammeCourseID` int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `programme`                     varchar(120) NOT NULL,
    `gibbonCourseClassID`           int(8) unsigned ZEROFILL NOT NULL,
    `autoEnrol`                     ENUM('Y','N') NOT NULL DEFAULT 'Y',
    `timestampCreated`              timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`admissionsPipelineProgrammeCourseID`),
    UNIQUE KEY `programme_class` (`programme`, `gibbonCourseClassID`),
    KEY `programme` (`programme`),
    KEY `gibbonCourseClassID` (`gibbonCourseClassID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

// ============================================================
// v1.6.00 — Interest forms & eligibility system
// ============================================================

$moduleTables[] = "ALTER TABLE `admissionsPipelineLead`
    ADD COLUMN IF NOT EXISTS `gibbonFormID` int(6) unsigned ZEROFILL DEFAULT NULL
    AFTER `source`";

$moduleTables[] = "ALTER TABLE `admissionsPipelineLead`
    MODIFY COLUMN `status` ENUM('New','Contacted','Interested','Eligibility Pending','Eligible','Visit/Interview','Applied','Withdrawn') NOT NULL DEFAULT 'New'";

$moduleTables[] = "ALTER TABLE `admissionsPipelineLead`
    MODIFY COLUMN `source` ENUM('Web Enquiry','Interest Form','Manual Entry','Email/Phone','Other') NOT NULL DEFAULT 'Manual Entry'";

$moduleTables[] = "CREATE TABLE IF NOT EXISTS `admissionsPipelineEligibilityCriteria` (
    `admissionsPipelineEligibilityCriteriaID` int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `name`                          varchar(120) NOT NULL,
    `description`                   text DEFAULT NULL,
    `type`                          ENUM('yes_no','numeric_min','numeric_max','numeric_range','select_one','freetext') NOT NULL DEFAULT 'yes_no',
    `passValue`                     text DEFAULT NULL COMMENT 'JSON pass criteria',
    `programme`                     varchar(120) DEFAULT NULL COMMENT 'NULL = all programmes',
    `isRequired`                    ENUM('Y','N') NOT NULL DEFAULT 'Y',
    `sortOrder`                     smallint unsigned NOT NULL DEFAULT 0,
    `active`                        ENUM('Y','N') NOT NULL DEFAULT 'Y',
    `gibbonPersonIDCreated`         int(10) unsigned ZEROFILL DEFAULT NULL,
    `timestampCreated`              timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`admissionsPipelineEligibilityCriteriaID`),
    KEY `programme` (`programme`),
    KEY `active` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$moduleTables[] = "CREATE TABLE IF NOT EXISTS `admissionsPipelineEligibilitySubmission` (
    `admissionsPipelineEligibilitySubmissionID` int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `admissionsPipelineLeadID`      int(10) unsigned ZEROFILL NOT NULL,
    `gibbonFormID`                  int(6) unsigned ZEROFILL DEFAULT NULL COMMENT 'Interest form that originated this',
    `responses`                     text NOT NULL COMMENT 'JSON: criteriaID => response',
    `result`                        ENUM('Pending','Eligible','Ineligible','Review Required') NOT NULL DEFAULT 'Pending',
    `reviewMode`                    ENUM('self','admin','spot-check') NOT NULL DEFAULT 'self',
    `flaggedForReview`              ENUM('Y','N') NOT NULL DEFAULT 'N',
    `adminNotes`                    text DEFAULT NULL,
    `gibbonPersonIDReviewer`        int(10) unsigned ZEROFILL DEFAULT NULL,
    `timestampReviewed`             timestamp NULL DEFAULT NULL,
    `timestampCreated`              timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`admissionsPipelineEligibilitySubmissionID`),
    KEY `admissionsPipelineLeadID` (`admissionsPipelineLeadID`),
    KEY `result` (`result`),
    KEY `flaggedForReview` (`flaggedForReview`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

// ============================================================
// Settings
// ============================================================

$gibbonSetting[] = "INSERT IGNORE INTO `gibbonSetting` (`scope`,`name`,`nameDisplay`,`description`,`value`) VALUES
    ('Admissions Pipeline', 'pipelineStages',        'Pipeline stages',         'Comma-separated list of pipeline stages.', 'New,Contacted,Interested,Visit/Interview,Applied,Withdrawn'),
    ('Admissions Pipeline', 'notifyOwnerOnEnquiry',  'Notify owner on enquiry', 'Send an email to admissions staff when a new web enquiry arrives.', 'Y'),
    ('Admissions Pipeline', 'applicantTokenAccess',  'Applicant token access',  'Allow prospects to view their status via a unique email link.', 'Y'),
    ('Admissions Pipeline', 'enquiryFormIntro',      'Enquiry form intro text', 'Text shown at the top of the public web enquiry form.', 'Thank you for your interest. Please complete the form below and a member of our admissions team will be in touch.'),
    ('Admissions Pipeline', 'documentUploadPath',    'Document upload path',    'Path relative to Gibbon root where uploaded documents are stored.', '/uploads/admissions-pipeline/'),
    ('Admissions Pipeline', 'documentChecklistIntro','Document checklist intro', 'Text shown to applicants above the document upload section.', 'Please upload the required documents listed below.'),
    ('Admissions Pipeline', 'moodleBaseURL',         'Moodle Base URL',         'Full URL to the Moodle instance.', ''),
    ('Admissions Pipeline', 'moodleAPIToken',        'Moodle API Token',        'Webservice token for Moodle REST API access.', ''),
    ('Admissions Pipeline', 'gradeSyncEnabled',      'Grade Sync Enabled',      'Enable automatic grade synchronisation from Moodle.', 'N'),
    ('Admissions Pipeline', 'pipelineProgrammes',    'Pipeline Programmes',     'Comma-separated list of programmes offered. Shown as dropdown options across the module.', '')
";

$gibbonSetting[] = "INSERT IGNORE INTO `gibbonSetting` (`scope`,`name`,`nameDisplay`,`description`,`value`) VALUES
    ('Admissions Pipeline', 'eligibilityReviewMode',    'Eligibility Review Mode',    'How eligibility is reviewed: self (auto-evaluate), admin (staff reviews all), spot-check (auto with random flagging).', 'self'),
    ('Admissions Pipeline', 'eligibilitySpotCheckRate', 'Spot-check Rate',            'Percentage of submissions randomly flagged for admin review in spot-check mode (0-100).', '10'),
    ('Admissions Pipeline', 'eligibilityAutoConvert',   'Auto-convert Eligible Leads','Automatically create a formal application when a lead passes eligibility.', 'N')
";
