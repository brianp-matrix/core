-- Payments module — database setup

CREATE TABLE IF NOT EXISTS `paymentProgrammeFee` (
    `paymentProgrammeFeeID`  int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `gibbonSchoolYearID`     int(3) unsigned ZEROFILL NOT NULL,
    `programme`              varchar(120) NOT NULL,
    `feeAmount`              decimal(10,2) NOT NULL DEFAULT 0.00,
    `currency`               varchar(3) NOT NULL DEFAULT 'EUR',
    `description`            text DEFAULT NULL,
    `active`                 ENUM('Y','N') NOT NULL DEFAULT 'Y',
    `timestampCreated`       timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`paymentProgrammeFeeID`),
    UNIQUE KEY `year_programme` (`gibbonSchoolYearID`, `programme`),
    KEY `active` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `paymentPlanStage` (
    `paymentPlanStageID`     int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `paymentProgrammeFeeID`  int(10) unsigned ZEROFILL NOT NULL,
    `name`                   varchar(120) NOT NULL COMMENT 'e.g. Deposit, Term 1, Term 2',
    `percentAmount`          decimal(5,2) NOT NULL DEFAULT 0.00,
    `fixedAmount`            decimal(10,2) DEFAULT NULL COMMENT 'Override: if set, use this instead of percent',
    `dueDate`                date DEFAULT NULL,
    `dueTrigger`             ENUM('On Acceptance','On Enrolment','Fixed Date','Term Start') NOT NULL DEFAULT 'Fixed Date',
    `sortOrder`              smallint unsigned NOT NULL DEFAULT 0,
    `timestampCreated`       timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`paymentPlanStageID`),
    KEY `paymentProgrammeFeeID` (`paymentProgrammeFeeID`),
    KEY `sortOrder` (`sortOrder`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `paymentTransaction` (
    `paymentTransactionID`   int(12) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `gibbonPersonID`         int(10) unsigned ZEROFILL NOT NULL COMMENT 'The student',
    `paymentPlanStageID`     int(10) unsigned ZEROFILL DEFAULT NULL COMMENT 'Links to the instalment stage',
    `paymentProgrammeFeeID`  int(10) unsigned ZEROFILL DEFAULT NULL,
    `amount`                 decimal(10,2) NOT NULL,
    `currency`               varchar(3) NOT NULL DEFAULT 'EUR',
    `status`                 ENUM('Pending','Processing','Paid','Failed','Refunded','Partial Refund','Cancelled') NOT NULL DEFAULT 'Pending',
    `method`                 ENUM('Stripe','Bank Transfer','Cash','Cheque','Waiver','Other') NOT NULL DEFAULT 'Stripe',
    `stripePaymentIntentID`  varchar(255) DEFAULT NULL,
    `stripeCheckoutSessionID` varchar(255) DEFAULT NULL,
    `stripeRefundID`         varchar(255) DEFAULT NULL,
    `receiptNumber`          varchar(60) DEFAULT NULL,
    `notes`                  text DEFAULT NULL,
    `gibbonPersonIDRecorded` int(10) unsigned ZEROFILL DEFAULT NULL COMMENT 'Staff who recorded manual payment',
    `timestampPayment`       timestamp NULL DEFAULT NULL,
    `timestampCreated`       timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `timestampModified`      timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`paymentTransactionID`),
    KEY `gibbonPersonID` (`gibbonPersonID`),
    KEY `paymentPlanStageID` (`paymentPlanStageID`),
    KEY `status` (`status`),
    KEY `stripePaymentIntentID` (`stripePaymentIntentID`),
    KEY `stripeCheckoutSessionID` (`stripeCheckoutSessionID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Company / organisation billing

CREATE TABLE IF NOT EXISTS `paymentCompany` (
    `paymentCompanyID`   int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `name`               varchar(200) NOT NULL,
    `contactName`        varchar(120) DEFAULT NULL,
    `email`              varchar(120) NOT NULL,
    `phone`              varchar(30) DEFAULT NULL,
    `address`            text DEFAULT NULL,
    `notes`              text DEFAULT NULL,
    `accessID`           varchar(64) DEFAULT NULL COMMENT 'Token-based portal access identifier',
    `accessToken`        varchar(64) DEFAULT NULL COMMENT 'Token for portal URL auth',
    `timestampTokenExpire` timestamp NULL DEFAULT NULL,
    `active`             ENUM('Y','N') NOT NULL DEFAULT 'Y',
    `timestampCreated`   timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `timestampModified`  timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`paymentCompanyID`),
    UNIQUE KEY `accessID` (`accessID`),
    KEY `email` (`email`),
    KEY `active` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `paymentCompanyStudent` (
    `paymentCompanyStudentID` int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `paymentCompanyID`   int(10) unsigned ZEROFILL NOT NULL,
    `gibbonPersonID`     int(10) unsigned ZEROFILL NOT NULL,
    `gibbonSchoolYearID` int(3) unsigned ZEROFILL NOT NULL,
    `notes`              varchar(255) DEFAULT NULL,
    `timestampCreated`   timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`paymentCompanyStudentID`),
    UNIQUE KEY `company_student_year` (`paymentCompanyID`, `gibbonPersonID`, `gibbonSchoolYearID`),
    KEY `gibbonPersonID` (`gibbonPersonID`),
    KEY `gibbonSchoolYearID` (`gibbonSchoolYearID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `paymentCompanyCheckout` (
    `paymentCompanyCheckoutID` int(10) unsigned ZEROFILL NOT NULL AUTO_INCREMENT,
    `paymentCompanyID`         int(10) unsigned ZEROFILL NOT NULL,
    `stripeCheckoutSessionID`  varchar(255) DEFAULT NULL,
    `stripePaymentIntentID`    varchar(255) DEFAULT NULL,
    `totalAmount`              decimal(10,2) NOT NULL,
    `currency`                 varchar(3) NOT NULL DEFAULT 'EUR',
    `status`                   ENUM('Processing','Paid','Failed','Cancelled') NOT NULL DEFAULT 'Processing',
    `timestampCreated`         timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `timestampModified`        timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`paymentCompanyCheckoutID`),
    KEY `paymentCompanyID` (`paymentCompanyID`),
    KEY `stripeCheckoutSessionID` (`stripeCheckoutSessionID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Settings
INSERT IGNORE INTO `gibbonSetting` (`scope`,`name`,`nameDisplay`,`description`,`value`) VALUES
    ('Payments', 'stripeSecretKey',     'Stripe Secret Key',     'Stripe API secret key (sk_live_... or sk_test_...)', ''),
    ('Payments', 'stripePublishableKey','Stripe Publishable Key','Stripe publishable key (pk_live_... or pk_test_...)', ''),
    ('Payments', 'stripeWebhookSecret', 'Stripe Webhook Secret', 'Stripe webhook signing secret (whsec_...)', ''),
    ('Payments', 'currency',            'Currency',              'Default currency code (ISO 4217)', 'EUR'),
    ('Payments', 'paymentEmailNotify',  'Payment Email Notify',  'Send email confirmation on successful payment?', 'Y');
