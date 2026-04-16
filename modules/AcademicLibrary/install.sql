-- AcademicLibrary module — database setup

CREATE TABLE IF NOT EXISTS `academicLibraryResource` (
    `academicLibraryResourceID` int(12) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `title`                     varchar(500) NOT NULL,
    `authors`                   text DEFAULT NULL,
    `journal`                   varchar(255) DEFAULT NULL,
    `year`                      smallint unsigned DEFAULT NULL,
    `abstract`                  text DEFAULT NULL,
    `doi`                       varchar(255) DEFAULT NULL,
    `doiURL`                    varchar(500) DEFAULT NULL COMMENT 'Publisher DOI link',
    `oaURL`                     varchar(500) DEFAULT NULL COMMENT 'Open Access PDF URL from Unpaywall',
    `localFilePath`             varchar(500) DEFAULT NULL COMMENT 'Uploaded PDF path in /uploads',
    `resourceType`              ENUM('Journal Article','Book Chapter','Conference Paper','Report','Thesis','Internal Document','Other') NOT NULL DEFAULT 'Journal Article',
    `subjectArea`               varchar(255) DEFAULT NULL,
    `courseTag`                  varchar(255) DEFAULT NULL COMMENT 'Comma-separated course short names',
    `yearLevelTag`              varchar(255) DEFAULT NULL COMMENT 'Comma-separated year level names',
    `keywords`                  text DEFAULT NULL COMMENT 'Comma-separated keywords for search',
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

-- Settings
INSERT IGNORE INTO `gibbonSetting` (`scope`,`name`,`nameDisplay`,`description`,`value`) VALUES
    ('AcademicLibrary', 'subjectAreas',    'Subject Areas',    'Comma-separated list of subject areas for tagging.', 'HPC,AI,Machine Learning,Transport,Green Digital Innovation,Numerical Modelling,Open Science,Parallel Programming'),
    ('AcademicLibrary', 'unpaywallEmail',  'Unpaywall Email',  'Email address for Unpaywall API access (required for OA lookup).', ''),
    ('AcademicLibrary', 'maxUploadMB',     'Max Upload Size',  'Maximum file size for PDF uploads in MB.', '20');
