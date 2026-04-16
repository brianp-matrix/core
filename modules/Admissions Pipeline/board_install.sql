-- Admissions Pipeline — Board Review & Scoring tables
-- Run this after the main install.sql
-- Usage: mysql -u root YOUR_DATABASE < board_install.sql

CREATE TABLE IF NOT EXISTS `admissionsPipelineScoringCriteria` (
    `admissionsPipelineScoringCriteriaID` int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `name` varchar(120) NOT NULL,
    `description` text DEFAULT NULL,
    `maxScore` smallint unsigned NOT NULL DEFAULT 10,
    `weight` DECIMAL(3,2) NOT NULL DEFAULT 1.00,
    `programme` varchar(120) DEFAULT NULL,
    `sortOrder` smallint unsigned NOT NULL DEFAULT 0,
    `active` ENUM('Y','N') NOT NULL DEFAULT 'Y',
    `gibbonPersonIDCreated` int(10) unsigned ZEROFILL DEFAULT NULL,
    `timestampCreated` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`admissionsPipelineScoringCriteriaID`),
    KEY `active` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admissionsPipelineReviewScore` (
    `admissionsPipelineReviewScoreID` int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `admissionsPipelineLeadID` int(10) unsigned ZEROFILL NOT NULL,
    `admissionsPipelineScoringCriteriaID` int(10) unsigned ZEROFILL NOT NULL,
    `gibbonPersonID` int(10) unsigned ZEROFILL NOT NULL,
    `score` smallint unsigned DEFAULT NULL,
    `comment` text DEFAULT NULL,
    `timestampCreated` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `timestampModified` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`admissionsPipelineReviewScoreID`),
    UNIQUE KEY `lead_criteria_person` (`admissionsPipelineLeadID`, `admissionsPipelineScoringCriteriaID`, `gibbonPersonID`),
    KEY `admissionsPipelineLeadID` (`admissionsPipelineLeadID`),
    KEY `gibbonPersonID` (`gibbonPersonID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admissionsPipelineBoardDecision` (
    `admissionsPipelineBoardDecisionID` int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `admissionsPipelineLeadID` int(10) unsigned ZEROFILL NOT NULL,
    `decision` ENUM('Pending Review','Shortlisted','Interview','Conditional Offer','Unconditional Offer','Waitlisted','Rejected','Enrolled') NOT NULL DEFAULT 'Pending Review',
    `previousDecision` varchar(60) DEFAULT NULL,
    `weightedScore` DECIMAL(5,2) DEFAULT NULL,
    `reviewerCount` smallint unsigned NOT NULL DEFAULT 0,
    `notes` text DEFAULT NULL,
    `conditions` text DEFAULT NULL,
    `gibbonPersonIDDecision` int(10) unsigned ZEROFILL DEFAULT NULL,
    `timestampDecision` timestamp NULL DEFAULT NULL,
    `timestampCreated` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`admissionsPipelineBoardDecisionID`),
    UNIQUE KEY `admissionsPipelineLeadID` (`admissionsPipelineLeadID`),
    KEY `decision` (`decision`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
