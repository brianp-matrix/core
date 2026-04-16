-- Student Dashboard module — database setup
-- Run this if the Gibbon module installer does not create tables automatically.

CREATE TABLE IF NOT EXISTS `studentDashboardActivity` (
    `studentDashboardActivityID` int(12) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `gibbonPersonID`             int(10) unsigned ZEROFILL NOT NULL COMMENT 'The student',
    `gibbonPersonIDCreator`      int(10) unsigned ZEROFILL DEFAULT NULL COMMENT 'Staff who created',
    `type`                       ENUM('Note','Email Sent','Email Received','Phone Call','Meeting','Document','Flag','Milestone','Other') NOT NULL DEFAULT 'Note',
    `category`                   varchar(60) NOT NULL DEFAULT '' COMMENT 'Sub-category for filtering',
    `title`                      varchar(120) NOT NULL DEFAULT '',
    `detail`                     text DEFAULT NULL,
    `isPrivate`                  ENUM('Y','N') NOT NULL DEFAULT 'N' COMMENT 'Only visible to creator and admins',
    `isPinned`                   ENUM('Y','N') NOT NULL DEFAULT 'N' COMMENT 'Pinned to top of timeline',
    `timestamp`                  timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`studentDashboardActivityID`),
    KEY `gibbonPersonID` (`gibbonPersonID`),
    KEY `type` (`type`),
    KEY `timestamp` (`timestamp`),
    KEY `person_time` (`gibbonPersonID`, `timestamp`),
    KEY `gibbonPersonIDCreator` (`gibbonPersonIDCreator`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `studentDashboardCommunication` (
    `studentDashboardCommunicationID` int(12) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `gibbonPersonID`                  int(10) unsigned ZEROFILL NOT NULL COMMENT 'The student',
    `gibbonPersonIDSender`            int(10) unsigned ZEROFILL DEFAULT NULL,
    `gibbonMessengerID`               int(12) unsigned ZEROFILL DEFAULT NULL COMMENT 'Link to Gibbon messenger if applicable',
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

-- Settings
INSERT IGNORE INTO `gibbonSetting` (`scope`,`name`,`nameDisplay`,`description`,`value`) VALUES
    ('Student Dashboard', 'timelineSources',          'Timeline Sources',          'Comma-separated list of enabled timeline sources.', 'Notes,Behaviour,Attendance,Grades,Pipeline,Communications'),
    ('Student Dashboard', 'timelinePageSize',         'Timeline Page Size',        'Number of timeline entries per page.', '20'),
    ('Student Dashboard', 'kpiCacheTTL',              'KPI Cache TTL',             'Seconds before KPI values are recomputed.', '3600'),
    ('Student Dashboard', 'attendanceAlertThreshold',  'Attendance Alert Threshold', 'Attendance percentage below which an alert is shown.', '80'),
    ('Student Dashboard', 'gradeAlertThreshold',       'Grade Alert Threshold',      'Grade average below which an alert is shown.', '50'),
    ('Student Dashboard', 'behaviourAlertThreshold',   'Behaviour Alert Threshold',  'Number of negative behaviour incidents above which an alert is shown.', '3');

-- Student Profile hook (inserted via CHANGEDB.php during module install; manual fallback below)
-- INSERT INTO `gibbonHook` (`name`, `type`, `options`, `gibbonModuleID`)
-- SELECT 'Student Dashboard', 'Student Profile',
--        'a:3:{s:16:"sourceModuleName";s:17:"Student Dashboard";s:18:"sourceModuleAction";s:22:"View Student Dashboard";s:19:"sourceModuleInclude";s:24:"hook_studentProfile.php";}',
--        gibbonModuleID
-- FROM gibbonModule WHERE name = 'Student Dashboard';
