-- ============================================================
-- Patient Portal Migration
-- Run this against clinic_db ONCE to extend the system
-- with Patient Account functionality.
-- ============================================================

USE `clinic_db`;

-- ============================================================
-- TABLE: patient_accounts
-- Separate login credentials for the patient-facing portal.
-- Linked 1:1 with the existing patients table.
-- ============================================================
CREATE TABLE IF NOT EXISTS `patient_accounts` (
    `id`                      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `patient_id`              INT UNSIGNED  NOT NULL  COMMENT 'FK → patients.id',
    `email`                   VARCHAR(150)  NOT NULL,
    `password`                VARCHAR(255)  NOT NULL,
    `status`                  ENUM('pending','active','suspended') NOT NULL DEFAULT 'pending'
                              COMMENT 'pending = awaiting admin approval',
    `email_verified_at`       DATETIME      NULL,
    `remember_token`          VARCHAR(128)  NULL,
    `reset_token`             VARCHAR(128)  NULL,
    `reset_token_expires_at`  DATETIME      NULL,
    `approved_by`             INT UNSIGNED  NULL  COMMENT 'FK → users.id (admin who approved)',
    `approved_at`             DATETIME      NULL,
    `last_login_at`           DATETIME      NULL,
    `last_login_ip`           VARCHAR(45)   NULL,
    `login_attempts`          TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `locked_until`            DATETIME      NULL,
    `created_at`              DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`              DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_pa_patient`  (`patient_id`),
    UNIQUE KEY `uk_pa_email`    (`email`),
    KEY `idx_pa_status`         (`status`),
    KEY `idx_pa_reset_token`    (`reset_token`),
    CONSTRAINT `fk_pa_patient`
        FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pa_approved_by`
        FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: patient_notifications
-- Separate notification stream for portal patients.
-- (The existing notifications table is keyed to users.id)
-- ============================================================
CREATE TABLE IF NOT EXISTS `patient_notifications` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `account_id`  INT UNSIGNED NOT NULL  COMMENT 'FK → patient_accounts.id',
    `type`        VARCHAR(50)  NOT NULL,
    `title`       VARCHAR(150) NOT NULL,
    `message`     TEXT         NOT NULL,
    `icon`        VARCHAR(50)  NULL DEFAULT 'bell',
    `link`        VARCHAR(255) NULL,
    `is_read`     TINYINT(1)   NOT NULL DEFAULT 0,
    `read_at`     DATETIME     NULL,
    `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_pn_account`  (`account_id`),
    KEY `idx_pn_is_read`  (`is_read`),
    CONSTRAINT `fk_pn_account`
        FOREIGN KEY (`account_id`) REFERENCES `patient_accounts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: portal_announcements
-- Admin-published clinic-wide announcements shown on portal.
-- ============================================================
CREATE TABLE IF NOT EXISTS `portal_announcements` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title`        VARCHAR(200) NOT NULL,
    `body`         TEXT         NOT NULL,
    `type`         ENUM('info','warning','success','danger') NOT NULL DEFAULT 'info',
    `is_published` TINYINT(1)   NOT NULL DEFAULT 1,
    `published_at` DATETIME     NULL,
    `expires_at`   DATETIME     NULL,
    `created_by`   INT UNSIGNED NULL,
    `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_ann_published`  (`is_published`),
    KEY `idx_ann_expires`    (`expires_at`),
    CONSTRAINT `fk_ann_creator`
        FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Insert a starter announcement (optional)
-- ============================================================
INSERT IGNORE INTO `portal_announcements`
    (`title`, `body`, `type`, `is_published`, `published_at`)
VALUES
    ('Welcome to the Patient Portal',
     'You can now book appointments, view your medical history, and manage your profile online. Welcome to our digital clinic experience!',
     'info', 1, NOW());
