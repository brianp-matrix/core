<?php
/*
Student Dashboard module — CHANGEDB.php
Gibbon reads this file to create/upgrade module tables.
Each entry in $sql is executed in order during module install or version upgrade.
*/

$sql = [];
$count = 0;

// v1.0.00 — Initial tables
$sql[$count][0] = "1.0.00";
$sql[$count][1] = "
CREATE TABLE IF NOT EXISTS `studentDashboardActivity` (
    `studentDashboardActivityID` int(12) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `gibbonPersonID`             int(10) unsigned ZEROFILL NOT NULL,
    `gibbonPersonIDCreator`      int(10) unsigned ZEROFILL DEFAULT NULL,
    `type`                       ENUM('Note','Email Sent','Email Received','Phone Call','Meeting','Document','Flag','Milestone','Other') NOT NULL DEFAULT 'Note',
    `category`                   varchar(60) NOT NULL DEFAULT '',
    `title`                      varchar(120) NOT NULL DEFAULT '',
    `detail`                     text DEFAULT NULL,
    `isPrivate`                  ENUM('Y','N') NOT NULL DEFAULT 'N',
    `isPinned`                   ENUM('Y','N') NOT NULL DEFAULT 'N',
    `timestamp`                  timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`studentDashboardActivityID`),
    KEY `gibbonPersonID` (`gibbonPersonID`),
    KEY `type` (`type`),
    KEY `timestamp` (`timestamp`),
    KEY `person_time` (`gibbonPersonID`, `timestamp`),
    KEY `gibbonPersonIDCreator` (`gibbonPersonIDCreator`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";
$count++;

$sql[$count][0] = "1.0.00";
$sql[$count][1] = "
CREATE TABLE IF NOT EXISTS `studentDashboardCommunication` (
    `studentDashboardCommunicationID` int(12) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `gibbonPersonID`                  int(10) unsigned ZEROFILL NOT NULL,
    `gibbonPersonIDSender`            int(10) unsigned ZEROFILL DEFAULT NULL,
    `gibbonMessengerID`               int(12) unsigned ZEROFILL DEFAULT NULL,
    `direction`                       ENUM('Outbound','Inbound') NOT NULL DEFAULT 'Outbound',
    `channel`                         ENUM('Email','SMS','Phone','In Person','Other') NOT NULL DEFAULT 'Email',
    `subject`                         varchar(255) NOT NULL DEFAULT '',
    `body`                            text DEFAULT NULL,
    `recipientEmail`                  varchar(75) DEFAULT NULL,
    `timestamp`                       timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`studentDashboardCommunicationID`),
    KEY `gibbonPersonID` (`gibbonPersonID`),
    KEY `gibbonMessengerID` (`gibbonMessengerID`),
    KEY `person_time` (`gibbonPersonID`, `timestamp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";
$count++;

$sql[$count][0] = "1.0.00";
$sql[$count][1] = "
CREATE TABLE IF NOT EXISTS `studentDashboardKPI` (
    `studentDashboardKPIID`  int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `gibbonPersonID`         int(10) unsigned ZEROFILL NOT NULL,
    `gibbonSchoolYearID`     int(3) unsigned ZEROFILL NOT NULL,
    `attendancePercent`      DECIMAL(5,2) DEFAULT NULL,
    `gradeAverage`           DECIMAL(5,2) DEFAULT NULL,
    `behaviourPositive`      smallint unsigned NOT NULL DEFAULT 0,
    `behaviourNegative`      smallint unsigned NOT NULL DEFAULT 0,
    `outstandingDocuments`   smallint unsigned NOT NULL DEFAULT 0,
    `timestampComputed`      timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`studentDashboardKPIID`),
    UNIQUE KEY `person_year` (`gibbonPersonID`, `gibbonSchoolYearID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";
$count++;

$sql[$count][0] = "1.0.00";
$sql[$count][1] = "
INSERT IGNORE INTO `gibbonSetting` (`scope`,`name`,`nameDisplay`,`description`,`value`) VALUES
    ('Student Dashboard', 'timelineSources',          'Timeline Sources',          'Comma-separated list of enabled timeline sources.', 'Notes,Behaviour,Attendance,Grades,Pipeline,Communications'),
    ('Student Dashboard', 'timelinePageSize',         'Timeline Page Size',        'Number of timeline entries per page.', '20'),
    ('Student Dashboard', 'kpiCacheTTL',              'KPI Cache TTL',             'Seconds before KPI values are recomputed.', '3600'),
    ('Student Dashboard', 'attendanceAlertThreshold',  'Attendance Alert Threshold', 'Attendance percentage below which an alert is shown.', '80'),
    ('Student Dashboard', 'gradeAlertThreshold',       'Grade Alert Threshold',      'Grade average below which an alert is shown.', '50'),
    ('Student Dashboard', 'behaviourAlertThreshold',   'Behaviour Alert Threshold',  'Number of negative behaviour incidents above which an alert is shown.', '3');
";
$count++;

// v1.0.00 — Student Profile hook
$sql[$count][0] = "1.0.00";
$sql[$count][1] = "
INSERT INTO `gibbonHook` (`name`, `type`, `options`, `gibbonModuleID`)
SELECT 'Student Dashboard', 'Student Profile',
       'a:3:{s:16:\"sourceModuleName\";s:17:\"Student Dashboard\";s:18:\"sourceModuleAction\";s:22:\"View Student Dashboard\";s:19:\"sourceModuleInclude\";s:24:\"hook_studentProfile.php\";}',
       gibbonModuleID
FROM gibbonModule WHERE name = 'Student Dashboard'
ON DUPLICATE KEY UPDATE options = VALUES(options);
";
$count++;

// v1.1.00 — Elective course selection
$sql[$count][0] = "1.1.00";
$sql[$count][1] = "
ALTER TABLE `admissionsPipelineProgrammeCourse`
    ADD COLUMN `courseType` ENUM('Core','Elective') NOT NULL DEFAULT 'Core' AFTER `autoEnrol`,
    ADD COLUMN `gibbonSchoolYearTermID` int(5) unsigned ZEROFILL DEFAULT NULL AFTER `courseType`;
";
$count++;

$sql[$count][0] = "1.1.00";
$sql[$count][1] = "
CREATE TABLE IF NOT EXISTS `studentDashboardCourseSelectionWindow` (
    `studentDashboardCourseSelectionWindowID` int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `gibbonSchoolYearID`     int(3) unsigned ZEROFILL NOT NULL,
    `gibbonSchoolYearTermID` int(5) unsigned ZEROFILL NOT NULL,
    `programme`              varchar(120) NOT NULL,
    `maxElectives`           smallint unsigned NOT NULL DEFAULT 1,
    `dateOpen`               date NOT NULL,
    `dateClose`              date NOT NULL,
    `requiresApproval`       ENUM('Y','N') NOT NULL DEFAULT 'Y',
    `active`                 ENUM('Y','N') NOT NULL DEFAULT 'Y',
    `gibbonPersonIDCreated`  int(10) unsigned ZEROFILL DEFAULT NULL,
    `timestampCreated`       timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `timestampModified`      timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`studentDashboardCourseSelectionWindowID`),
    UNIQUE KEY `year_term_programme` (`gibbonSchoolYearID`, `gibbonSchoolYearTermID`, `programme`),
    KEY `active` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";
$count++;

$sql[$count][0] = "1.1.00";
$sql[$count][1] = "
CREATE TABLE IF NOT EXISTS `studentDashboardCourseSelection` (
    `studentDashboardCourseSelectionID` int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `studentDashboardCourseSelectionWindowID` int(10) unsigned ZEROFILL NOT NULL,
    `gibbonPersonID`         int(10) unsigned ZEROFILL NOT NULL,
    `gibbonCourseClassID`    int(8) unsigned ZEROFILL NOT NULL,
    `status`                 ENUM('Pending','Approved','Rejected','Withdrawn') NOT NULL DEFAULT 'Pending',
    `rejectionReason`        text DEFAULT NULL,
    `gibbonPersonIDApproved` int(10) unsigned ZEROFILL DEFAULT NULL,
    `timestampSelected`      timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `timestampDecision`      timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`studentDashboardCourseSelectionID`),
    UNIQUE KEY `window_person_class` (`studentDashboardCourseSelectionWindowID`, `gibbonPersonID`, `gibbonCourseClassID`),
    KEY `gibbonPersonID` (`gibbonPersonID`),
    KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";
$count++;

// v1.2.00 — ECTS credit tracking
$sql[$count][0] = "1.2.00";
$sql[$count][1] = "
ALTER TABLE `admissionsPipelineProgrammeCourse`
    ADD COLUMN `ects` DECIMAL(4,1) DEFAULT NULL AFTER `courseType`;
";
$count++;

$sql[$count][0] = "1.2.00";
$sql[$count][1] = "
ALTER TABLE `studentDashboardCourseSelectionWindow`
    ADD COLUMN `ectsTarget` DECIMAL(5,1) DEFAULT NULL AFTER `maxElectives`;
";
$count++;
