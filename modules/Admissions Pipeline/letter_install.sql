-- Admissions Pipeline — Stage 9: Transcript & Document Generation
-- Creates the admissionsPipelineLetterTemplate table.
-- Run this if upgrading from a version prior to letter/transcript generation.

CREATE TABLE IF NOT EXISTS `admissionsPipelineLetterTemplate` (
    `admissionsPipelineLetterTemplateID` int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `name` varchar(120) NOT NULL,
    `type` ENUM('Offer','Conditional Offer','Enrolment','Transcript','Custom') NOT NULL DEFAULT 'Custom',
    `bodyHtml` text NOT NULL,
    `headerHtml` text DEFAULT NULL,
    `footerHtml` text DEFAULT NULL,
    `active` ENUM('Y','N') NOT NULL DEFAULT 'Y',
    `gibbonPersonIDCreated` int(10) unsigned ZEROFILL DEFAULT NULL,
    `timestampCreated` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`admissionsPipelineLetterTemplateID`),
    KEY `type` (`type`),
    KEY `active` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
