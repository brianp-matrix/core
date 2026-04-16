-- Admissions Pipeline — Enrolment & Course Registration (Stage 6 & 7)
-- Run this script to add the new tables and columns required for enrolment.
-- Usage: mysql -u root YOUR_DATABASE < enrol_install.sql

-- -------------------------------------------------------------------------
-- 1. Add gibbonPersonIDStudent column to admissionsPipelineLead
-- -------------------------------------------------------------------------

ALTER TABLE `admissionsPipelineLead`
    ADD COLUMN `gibbonPersonIDStudent` int(10) unsigned ZEROFILL DEFAULT NULL
    AFTER `gibbonAdmissionsApplicationID`;

-- -------------------------------------------------------------------------
-- 2. New table: admissionsPipelineProgrammeCourse
--    Maps pipeline programmes to Gibbon course classes for auto-enrolment.
-- -------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `admissionsPipelineProgrammeCourse` (
    `admissionsPipelineProgrammeCourseID` int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `programme`          varchar(120)          NOT NULL COMMENT 'Pipeline programme name',
    `gibbonCourseClassID` int(8) unsigned ZEROFILL NOT NULL,
    `autoEnrol`          ENUM('Y','N')          NOT NULL DEFAULT 'Y'
                             COMMENT 'Whether to auto-enrol on student creation',
    `timestampCreated`   timestamp             NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`admissionsPipelineProgrammeCourseID`),
    UNIQUE KEY `programme_class` (`programme`, `gibbonCourseClassID`),
    KEY `programme` (`programme`),
    KEY `gibbonCourseClassID` (`gibbonCourseClassID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
