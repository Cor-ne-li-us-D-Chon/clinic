-- Fresh-install schema only. No clinic records or default user accounts are included.
CREATE DATABASE IF NOT EXISTS `clinic_db`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE `clinic_db`;

CREATE TABLE `roles` (
    `id`          TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(50)      NOT NULL,
    `slug`        VARCHAR(50)      NOT NULL,
    `description` VARCHAR(255)     NULL,
    `created_at`  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_roles_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: permissions
-- ============================================================
CREATE TABLE `permissions` (
    `id`          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(100)      NOT NULL,
    `slug`        VARCHAR(100)      NOT NULL,
    `module`      VARCHAR(50)       NOT NULL,
    `created_at`  DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_permissions_slug` (`slug`),
    KEY `idx_permissions_module` (`module`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: role_permissions
-- ============================================================
CREATE TABLE `role_permissions` (
    `role_id`       TINYINT UNSIGNED  NOT NULL,
    `permission_id` SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (`role_id`, `permission_id`),
    CONSTRAINT `fk_rp_role`
        FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_rp_permission`
        FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: users
-- ============================================================
CREATE TABLE `users` (
    `id`                     INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `role_id`                TINYINT UNSIGNED NOT NULL,
    `name`                   VARCHAR(100)     NOT NULL,
    `email`                  VARCHAR(150)     NOT NULL,
    `phone`                  VARCHAR(20)      NULL,
    `password`               VARCHAR(255)     NOT NULL,
    `photo`                  VARCHAR(255)     NULL,
    `gender`                 ENUM('male','female','other') NULL,
    `status`                 ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `remember_token`         VARCHAR(128)     NULL,
    `reset_token`            VARCHAR(128)     NULL,
    `reset_token_expires_at` DATETIME         NULL,
    `email_verified_at`      DATETIME         NULL,
    `last_login_at`          DATETIME         NULL,
    `last_login_ip`          VARCHAR(45)      NULL,
    `created_at`             DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`             DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at`             DATETIME         NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_users_email` (`email`),
    KEY `idx_users_role` (`role_id`),
    KEY `idx_users_status` (`status`),
    KEY `idx_users_deleted` (`deleted_at`),
    CONSTRAINT `fk_users_role`
        FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: departments
-- ============================================================
CREATE TABLE `departments` (
    `id`          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(100)      NOT NULL,
    `description` TEXT              NULL,
    `status`      ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at`  DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at`  DATETIME          NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_departments_name` (`name`),
    KEY `idx_departments_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: doctors
-- ============================================================
CREATE TABLE `doctors` (
    `id`                INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    `user_id`           INT UNSIGNED      NULL COMMENT 'Linked user account',
    `department_id`     SMALLINT UNSIGNED NULL,
    `doctor_id`         VARCHAR(20)       NOT NULL COMMENT 'e.g. DOC-001',
    `name`              VARCHAR(100)      NOT NULL,
    `email`             VARCHAR(150)      NULL,
    `phone`             VARCHAR(20)       NULL,
    `gender`            ENUM('male','female','other') NULL,
    `date_of_birth`     DATE              NULL,
    `photo`             VARCHAR(255)      NULL,
    `specialization`    VARCHAR(150)      NULL,
    `qualification`     VARCHAR(255)      NULL,
    `experience_years`  TINYINT UNSIGNED  NOT NULL DEFAULT 0,
    `bio`               TEXT              NULL,
    `consultation_fee`  DECIMAL(10,2)     NOT NULL DEFAULT 0.00,
    `address`           TEXT              NULL,
    `status`            ENUM('active','inactive','on_leave') NOT NULL DEFAULT 'active',
    `created_at`        DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at`        DATETIME          NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_doctors_doctor_id` (`doctor_id`),
    KEY `idx_doctors_user` (`user_id`),
    KEY `idx_doctors_dept` (`department_id`),
    KEY `idx_doctors_status` (`status`),
    KEY `idx_doctors_deleted` (`deleted_at`),
    CONSTRAINT `fk_doctors_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_doctors_dept`
        FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: doctor_schedules  (weekly availability per doctor)
-- ============================================================
CREATE TABLE `doctor_schedules` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `doctor_id`    INT UNSIGNED NOT NULL,
    `day_of_week`  TINYINT UNSIGNED NOT NULL COMMENT '0=Sun,1=Mon,...,6=Sat',
    `start_time`   TIME         NOT NULL,
    `end_time`     TIME         NOT NULL,
    `slot_minutes` TINYINT UNSIGNED NOT NULL DEFAULT 30,
    `max_patients` TINYINT UNSIGNED NOT NULL DEFAULT 10,
    `is_available` TINYINT(1)   NOT NULL DEFAULT 1,
    `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_schedule_doctor_day` (`doctor_id`, `day_of_week`),
    CONSTRAINT `fk_schedule_doctor`
        FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: patients
-- ============================================================
CREATE TABLE `patients` (
    `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `patient_id`       VARCHAR(20)   NOT NULL COMMENT 'e.g. PAT-20240101-0001',
    `name`             VARCHAR(100)  NOT NULL,
    `email`            VARCHAR(150)  NULL,
    `phone`            VARCHAR(20)   NOT NULL,
    `phone_alt`        VARCHAR(20)   NULL,
    `gender`           ENUM('male','female','other') NOT NULL,
    `date_of_birth`    DATE          NOT NULL,
    `blood_group`      VARCHAR(5)    NULL,
    `photo`            VARCHAR(255)  NULL,
    `address`          TEXT          NULL,
    `city`             VARCHAR(100)  NULL,
    `province`         VARCHAR(100)  NULL,
    `nationality`      VARCHAR(100)  NULL DEFAULT 'Rwandan',
    `national_id`      VARCHAR(50)   NULL,
    `marital_status`   ENUM('single','married','divorced','widowed','other') NULL,
    `occupation`       VARCHAR(100)  NULL,
    `allergies`        TEXT          NULL,
    `chronic_diseases` TEXT          NULL,
    `emergency_contact_name`    VARCHAR(100) NULL,
    `emergency_contact_phone`   VARCHAR(20)  NULL,
    `emergency_contact_relation` VARCHAR(50) NULL,
    `insurance_provider` VARCHAR(100) NULL,
    `insurance_number`   VARCHAR(100) NULL,
    `notes`            TEXT          NULL,
    `registered_by`    INT UNSIGNED  NULL,
    `status`           ENUM('active','inactive','deceased') NOT NULL DEFAULT 'active',
    `created_at`       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at`       DATETIME      NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_patients_patient_id` (`patient_id`),
    KEY `idx_patients_phone` (`phone`),
    KEY `idx_patients_email` (`email`),
    KEY `idx_patients_name` (`name`),
    KEY `idx_patients_status` (`status`),
    KEY `idx_patients_deleted` (`deleted_at`),
    CONSTRAINT `fk_patients_registered_by`
        FOREIGN KEY (`registered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: appointments
-- ============================================================
CREATE TABLE `appointments` (
    `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `reference_no`     VARCHAR(30)   NOT NULL,
    `patient_id`       INT UNSIGNED  NOT NULL,
    `doctor_id`        INT UNSIGNED  NOT NULL,
    `department_id`    SMALLINT UNSIGNED NULL,
    `appointment_date` DATE          NOT NULL,
    `appointment_time` TIME          NOT NULL,
    `duration_minutes` TINYINT UNSIGNED NOT NULL DEFAULT 30,
    `type`             ENUM('consultation','follow_up','emergency','routine_checkup','specialist') NOT NULL DEFAULT 'consultation',
    `status`           ENUM('pending','approved','rejected','cancelled','completed','no_show') NOT NULL DEFAULT 'pending',
    `reason`           TEXT          NULL,
    `notes`            TEXT          NULL,
    `rejection_reason` TEXT          NULL,
    `cancellation_reason` TEXT       NULL,
    `booked_by`        INT UNSIGNED  NULL,
    `approved_by`      INT UNSIGNED  NULL,
    `approved_at`      DATETIME      NULL,
    `completed_at`     DATETIME      NULL,
    `is_paid`          TINYINT(1)    NOT NULL DEFAULT 0,
    `reminder_sent`    TINYINT(1)    NOT NULL DEFAULT 0,
    `created_at`       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at`       DATETIME      NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_appointments_ref` (`reference_no`),
    KEY `idx_appt_patient`   (`patient_id`),
    KEY `idx_appt_doctor`    (`doctor_id`),
    KEY `idx_appt_date`      (`appointment_date`),
    KEY `idx_appt_status`    (`status`),
    KEY `idx_appt_deleted`   (`deleted_at`),
    KEY `idx_appt_date_doctor` (`doctor_id`, `appointment_date`),
    CONSTRAINT `fk_appt_patient`
        FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`),
    CONSTRAINT `fk_appt_doctor`
        FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`),
    CONSTRAINT `fk_appt_dept`
        FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_appt_booked_by`
        FOREIGN KEY (`booked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_appt_approved_by`
        FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: medical_records
-- ============================================================
CREATE TABLE `medical_records` (
    `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `record_no`        VARCHAR(30)   NOT NULL,
    `patient_id`       INT UNSIGNED  NOT NULL,
    `doctor_id`        INT UNSIGNED  NOT NULL,
    `appointment_id`   INT UNSIGNED  NULL,
    `visit_date`       DATE          NOT NULL,
    `chief_complaint`  TEXT          NULL,
    `symptoms`         TEXT          NULL,
    `diagnosis`        TEXT          NOT NULL,
    `diagnosis_code`   VARCHAR(20)   NULL COMMENT 'ICD-10 code',
    `treatment`        TEXT          NULL,
    `clinical_notes`   TEXT          NULL,
    `vital_signs`      JSON          NULL COMMENT '{"bp":"120/80","temp":"36.5","pulse":"72","weight":"70","height":"170"}',
    `follow_up_date`   DATE          NULL,
    `follow_up_notes`  TEXT          NULL,
    `is_confidential`  TINYINT(1)    NOT NULL DEFAULT 0,
    `created_by`       INT UNSIGNED  NULL,
    `created_at`       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at`       DATETIME      NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_records_no` (`record_no`),
    KEY `idx_records_patient`    (`patient_id`),
    KEY `idx_records_doctor`     (`doctor_id`),
    KEY `idx_records_appt`       (`appointment_id`),
    KEY `idx_records_visit_date` (`visit_date`),
    KEY `idx_records_deleted`    (`deleted_at`),
    CONSTRAINT `fk_records_patient`
        FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`),
    CONSTRAINT `fk_records_doctor`
        FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`),
    CONSTRAINT `fk_records_appt`
        FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_records_created_by`
        FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: medicine_categories
-- ============================================================
CREATE TABLE `medicine_categories` (
    `id`          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(100)      NOT NULL,
    `description` TEXT              NULL,
    `status`      ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at`  DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_med_cat_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: medicines
-- ============================================================
CREATE TABLE `medicines` (
    `id`                  INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    `category_id`         SMALLINT UNSIGNED NULL,
    `medicine_code`       VARCHAR(30)       NOT NULL,
    `name`                VARCHAR(150)      NOT NULL,
    `generic_name`        VARCHAR(150)      NULL,
    `brand_name`          VARCHAR(150)      NULL,
    `dosage_form`         VARCHAR(50)       NULL COMMENT 'tablet,capsule,syrup,injection,cream,etc',
    `strength`            VARCHAR(50)       NULL COMMENT 'e.g. 500mg, 250mg/5ml',
    `unit`                VARCHAR(30)       NOT NULL DEFAULT 'tablet',
    `manufacturer`        VARCHAR(150)      NULL,
    `description`         TEXT              NULL,
    `price_per_unit`      DECIMAL(10,2)     NOT NULL DEFAULT 0.00,
    `quantity_in_stock`   INT UNSIGNED      NOT NULL DEFAULT 0,
    `reorder_level`       INT UNSIGNED      NOT NULL DEFAULT 10,
    `expiry_date`         DATE              NULL,
    `batch_number`        VARCHAR(50)       NULL,
    `requires_prescription` TINYINT(1)      NOT NULL DEFAULT 1,
    `status`              ENUM('active','inactive','discontinued') NOT NULL DEFAULT 'active',
    `created_at`          DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`          DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at`          DATETIME          NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_medicines_code` (`medicine_code`),
    KEY `idx_medicines_cat`    (`category_id`),
    KEY `idx_medicines_name`   (`name`),
    KEY `idx_medicines_status` (`status`),
    KEY `idx_medicines_expiry` (`expiry_date`),
    KEY `idx_medicines_deleted` (`deleted_at`),
    CONSTRAINT `fk_medicines_cat`
        FOREIGN KEY (`category_id`) REFERENCES `medicine_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: prescriptions
-- ============================================================
CREATE TABLE `prescriptions` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `prescription_no` VARCHAR(30)  NOT NULL,
    `record_id`       INT UNSIGNED NOT NULL,
    `patient_id`      INT UNSIGNED NOT NULL,
    `doctor_id`       INT UNSIGNED NOT NULL,
    `prescribed_date` DATE         NOT NULL,
    `notes`           TEXT         NULL,
    `status`          ENUM('pending','dispensed','partially_dispensed','cancelled') NOT NULL DEFAULT 'pending',
    `dispensed_by`    INT UNSIGNED NULL,
    `dispensed_at`    DATETIME     NULL,
    `created_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_prescription_no` (`prescription_no`),
    KEY `idx_presc_record`  (`record_id`),
    KEY `idx_presc_patient` (`patient_id`),
    KEY `idx_presc_doctor`  (`doctor_id`),
    KEY `idx_presc_status`  (`status`),
    CONSTRAINT `fk_presc_record`
        FOREIGN KEY (`record_id`) REFERENCES `medical_records` (`id`),
    CONSTRAINT `fk_presc_patient`
        FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`),
    CONSTRAINT `fk_presc_doctor`
        FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`),
    CONSTRAINT `fk_presc_dispensed_by`
        FOREIGN KEY (`dispensed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: prescription_items
-- ============================================================
CREATE TABLE `prescription_items` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `prescription_id` INT UNSIGNED NOT NULL,
    `medicine_id`     INT UNSIGNED NOT NULL,
    `dosage`          VARCHAR(100) NOT NULL COMMENT 'e.g. 1 tablet twice daily',
    `frequency`       VARCHAR(50)  NULL COMMENT 'e.g. BID, TID, QD',
    `duration_days`   TINYINT UNSIGNED NULL,
    `quantity`        SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `quantity_dispensed` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `instructions`    TEXT         NULL,
    `created_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_presci_presc`    (`prescription_id`),
    KEY `idx_presci_medicine` (`medicine_id`),
    CONSTRAINT `fk_presci_presc`
        FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_presci_medicine`
        FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: inventory_movements  (stock in/out ledger)
-- ============================================================
CREATE TABLE `inventory_movements` (
    `id`              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `medicine_id`     INT UNSIGNED  NOT NULL,
    `type`            ENUM('in','out','adjustment','expired','returned') NOT NULL,
    `quantity`        INT           NOT NULL COMMENT 'Negative for out',
    `balance_after`   INT UNSIGNED  NOT NULL,
    `unit_cost`       DECIMAL(10,2) NULL,
    `reference`       VARCHAR(100)  NULL COMMENT 'Invoice#, Prescription#, etc.',
    `reason`          TEXT          NULL,
    `performed_by`    INT UNSIGNED  NULL,
    `created_at`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_inv_medicine` (`medicine_id`),
    KEY `idx_inv_type`     (`type`),
    KEY `idx_inv_date`     (`created_at`),
    CONSTRAINT `fk_inv_medicine`
        FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`),
    CONSTRAINT `fk_inv_performed_by`
        FOREIGN KEY (`performed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: invoices
-- ============================================================
CREATE TABLE `invoices` (
    `id`              INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    `invoice_no`      VARCHAR(30)    NOT NULL,
    `patient_id`      INT UNSIGNED   NOT NULL,
    `appointment_id`  INT UNSIGNED   NULL,
    `subtotal`        DECIMAL(12,2)  NOT NULL DEFAULT 0.00,
    `discount_type`   ENUM('fixed','percent') NULL,
    `discount_value`  DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    `discount_amount` DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    `tax_rate`        DECIMAL(5,2)   NOT NULL DEFAULT 0.00,
    `tax_amount`      DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    `total_amount`    DECIMAL(12,2)  NOT NULL DEFAULT 0.00,
    `amount_paid`     DECIMAL(12,2)  NOT NULL DEFAULT 0.00,
    `balance_due`     DECIMAL(12,2)  NOT NULL DEFAULT 0.00,
    `payment_status`  ENUM('pending','partial','paid','waived','cancelled') NOT NULL DEFAULT 'pending',
    `due_date`        DATE           NULL,
    `notes`           TEXT           NULL,
    `created_by`      INT UNSIGNED   NULL,
    `created_at`      DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at`      DATETIME       NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_invoice_no` (`invoice_no`),
    KEY `idx_invoice_patient`        (`patient_id`),
    KEY `idx_invoice_appointment`    (`appointment_id`),
    KEY `idx_invoice_payment_status` (`payment_status`),
    KEY `idx_invoice_deleted`        (`deleted_at`),
    CONSTRAINT `fk_invoice_patient`
        FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`),
    CONSTRAINT `fk_invoice_appointment`
        FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_invoice_created_by`
        FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: invoice_items
-- ============================================================
CREATE TABLE `invoice_items` (
    `id`           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `invoice_id`   INT UNSIGNED  NOT NULL,
    `item_type`    ENUM('consultation','medicine','lab_test','procedure','other') NOT NULL DEFAULT 'consultation',
    `description`  VARCHAR(255)  NOT NULL,
    `quantity`     DECIMAL(8,2)  NOT NULL DEFAULT 1.00,
    `unit_price`   DECIMAL(10,2) NOT NULL,
    `total_price`  DECIMAL(10,2) NOT NULL,
    `created_at`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_inv_items_invoice` (`invoice_id`),
    CONSTRAINT `fk_inv_items_invoice`
        FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: payments
-- ============================================================
CREATE TABLE `payments` (
    `id`             INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    `payment_no`     VARCHAR(30)    NOT NULL,
    `invoice_id`     INT UNSIGNED   NOT NULL,
    `patient_id`     INT UNSIGNED   NOT NULL,
    `amount_paid`    DECIMAL(12,2)  NOT NULL,
    `payment_method` ENUM('cash','card','mobile_money','bank_transfer','insurance','waiver') NOT NULL DEFAULT 'cash',
    `transaction_ref` VARCHAR(100)  NULL,
    `payment_date`   DATE           NOT NULL,
    `notes`          TEXT           NULL,
    `received_by`    INT UNSIGNED   NULL,
    `created_at`     DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_payment_no` (`payment_no`),
    KEY `idx_payment_invoice`  (`invoice_id`),
    KEY `idx_payment_patient`  (`patient_id`),
    KEY `idx_payment_date`     (`payment_date`),
    CONSTRAINT `fk_payment_invoice`
        FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`),
    CONSTRAINT `fk_payment_patient`
        FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`),
    CONSTRAINT `fk_payment_received_by`
        FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: notifications
-- ============================================================
CREATE TABLE `notifications` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `type`       VARCHAR(50)  NOT NULL COMMENT 'appointment_reminder,low_stock,payment_due,etc.',
    `title`      VARCHAR(150) NOT NULL,
    `message`    TEXT         NOT NULL,
    `icon`       VARCHAR(50)  NULL DEFAULT 'bell',
    `link`       VARCHAR(255) NULL,
    `is_read`    TINYINT(1)   NOT NULL DEFAULT 0,
    `read_at`    DATETIME     NULL,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_notif_user`    (`user_id`),
    KEY `idx_notif_is_read` (`is_read`),
    KEY `idx_notif_type`    (`type`),
    CONSTRAINT `fk_notif_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: activity_logs  (Audit Trail)
-- ============================================================
CREATE TABLE `activity_logs` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NULL,
    `action`      VARCHAR(50)  NOT NULL COMMENT 'created,updated,deleted,login,logout,etc.',
    `module`      VARCHAR(50)  NOT NULL COMMENT 'patients,appointments,billing,auth,etc.',
    `record_id`   INT UNSIGNED NULL,
    `details`     JSON         NULL,
    `ip_address`  VARCHAR(45)  NULL,
    `user_agent`  VARCHAR(255) NULL,
    `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_log_user`    (`user_id`),
    KEY `idx_log_action`  (`action`),
    KEY `idx_log_module`  (`module`),
    KEY `idx_log_date`    (`created_at`),
    CONSTRAINT `fk_log_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: settings
-- ============================================================
CREATE TABLE `settings` (
    `id`          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `key`         VARCHAR(100)      NOT NULL,
    `value`       TEXT              NULL,
    `group`       VARCHAR(50)       NOT NULL DEFAULT 'general',
    `label`       VARCHAR(100)      NULL,
    `type`        VARCHAR(20)       NOT NULL DEFAULT 'text' COMMENT 'text,number,boolean,json',
    `updated_by`  INT UNSIGNED      NULL,
    `updated_at`  DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_settings_key` (`key`),
    KEY `idx_settings_group` (`group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: password_resets  (token store)
-- ============================================================
CREATE TABLE `password_resets` (
    `email`      VARCHAR(150) NOT NULL,
    `token`      VARCHAR(128) NOT NULL,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`email`),
    KEY `idx_pr_token` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: reports  (saved report snapshots)
-- ============================================================
CREATE TABLE `reports` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `type`        VARCHAR(50)  NOT NULL,
    `title`       VARCHAR(150) NOT NULL,
    `filters`     JSON         NULL,
    `result_data` LONGTEXT     NULL,
    `generated_by` INT UNSIGNED NULL,
    `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_reports_type` (`type`),
    KEY `idx_reports_user` (`generated_by`),
    CONSTRAINT `fk_reports_user`
        FOREIGN KEY (`generated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- SEED DATA
-- ============================================================

-- ─── Roles ───────────────────────────────────────────────────────────────────
INSERT INTO `roles` (`name`, `slug`, `description`) VALUES
('Administrator', 'admin', 'Full system access'),
('Receptionist', 'receptionist', 'Manages patients and appointments'),
('Doctor', 'doctor', 'Manages medical records and consultations'),
('Pharmacist', 'pharmacist', 'Manages pharmacy and prescriptions'),
('Accountant', 'accountant', 'Manages billing and payments');

INSERT INTO `departments` (`name`, `description`) VALUES
('General Practice', 'General outpatient care');

INSERT INTO `settings` (`key`, `value`, `group`, `label`, `type`) VALUES
('clinic_name', 'Carepoint Clinic', 'general', 'Clinic Name', 'text'),
('clinic_slogan', '', 'general', 'Clinic Slogan', 'text'),
('clinic_email', '', 'general', 'Contact Email', 'text'),
('clinic_phone', '', 'general', 'Contact Phone', 'text'),
('clinic_address', '', 'general', 'Address', 'text'),
('clinic_logo', '', 'general', 'Logo Path', 'text'),
('default_currency', 'RWF', 'general', 'Default Currency', 'text'),
('tax_rate', '0', 'general', 'Default Tax Rate (%)', 'number'),
('appt_slot_minutes', '30', 'appointments', 'Default Slot Duration (min)', 'number'),
('appt_max_per_day', '20', 'appointments', 'Max Appointments Per Day', 'number'),
('appt_advance_days', '30', 'appointments', 'Max Days in Advance', 'number'),
('appt_auto_approve', '0', 'appointments', 'Auto-Approve Appointments', 'boolean'),
('email_notifications', '0', 'notifications', 'Email Notifications Enabled', 'boolean'),
('sms_notifications', '0', 'notifications', 'SMS Notifications Enabled', 'boolean'),
('low_stock_threshold', '10', 'notifications', 'Low Stock Alert Threshold', 'number'),
('maintenance_mode', '0', 'system', 'Maintenance Mode', 'boolean'),
('app_version', '1.0.0', 'system', 'Application Version', 'text'),
('date_format', 'Y-m-d', 'system', 'Date Format', 'text'),
('time_format', 'H:i', 'system', 'Time Format', 'text');