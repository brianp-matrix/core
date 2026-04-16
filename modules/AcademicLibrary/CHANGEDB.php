<?php
$sql = [];
$count = 0;

$sql[$count][0] = "1.0.00";
$sql[$count][1] = "
CREATE TABLE IF NOT EXISTS `academicLibraryResource` (
    `academicLibraryResourceID` int(12) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `title`                     varchar(500) NOT NULL,
    `authors`                   text DEFAULT NULL,
    `journal`                   varchar(255) DEFAULT NULL,
    `year`                      smallint unsigned DEFAULT NULL,
    `abstract`                  text DEFAULT NULL,
    `doi`                       varchar(255) DEFAULT NULL,
    `doiURL`                    varchar(500) DEFAULT NULL,
    `oaURL`                     varchar(500) DEFAULT NULL,
    `localFilePath`             varchar(500) DEFAULT NULL,
    `resourceType`              ENUM('Journal Article','Book Chapter','Conference Paper','Report','Thesis','Internal Document','Other') NOT NULL DEFAULT 'Journal Article',
    `subjectArea`               varchar(255) DEFAULT NULL,
    `courseTag`                  varchar(255) DEFAULT NULL,
    `yearLevelTag`              varchar(255) DEFAULT NULL,
    `keywords`                  text DEFAULT NULL,
    `issn`                      varchar(30) DEFAULT NULL,
    `publisher`                 varchar(255) DEFAULT NULL,
    `volume`                    varchar(30) DEFAULT NULL,
    `issue`                     varchar(30) DEFAULT NULL,
    `pages`                     varchar(50) DEFAULT NULL,
    `isOA`                      ENUM('Y','N') NOT NULL DEFAULT 'N',
    `active`                    ENUM('Y','N') NOT NULL DEFAULT 'Y',
    `gibbonPersonIDCreated`     int(10) unsigned ZEROFILL DEFAULT NULL,
    `timestampCreated`          timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `timestampModified`         timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`academicLibraryResourceID`),
    UNIQUE KEY `doi` (`doi`),
    KEY `active` (`active`),
    KEY `resourceType` (`resourceType`),
    FULLTEXT KEY `search_idx` (`title`, `authors`, `abstract`, `keywords`, `journal`, `subjectArea`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";
$count++;

$sql[$count][0] = "1.0.00";
$sql[$count][1] = "
INSERT IGNORE INTO `gibbonSetting` (`scope`,`name`,`nameDisplay`,`description`,`value`) VALUES
    ('AcademicLibrary', 'subjectAreas',    'Subject Areas',    'Comma-separated list of subject areas for tagging.', 'HPC,AI,Machine Learning,Transport,Green Digital Innovation,Numerical Modelling,Open Science,Parallel Programming'),
    ('AcademicLibrary', 'unpaywallEmail',  'Unpaywall Email',  'Email for Unpaywall API access.', ''),
    ('AcademicLibrary', 'maxUploadMB',     'Max Upload Size',  'Max PDF upload size in MB.', '20');
";
$count++;
