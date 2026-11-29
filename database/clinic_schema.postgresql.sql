-- PostgreSQL conversion generated from the original MySQL schema.

-- Fresh-install schema only. No clinic records or default user accounts are included.
CREATE TABLE "roles" (
    "id"          SMALLSERIAL NOT NULL,
    "name"        VARCHAR(50)      NOT NULL,
    "slug"        VARCHAR(50)      NOT NULL,
    "description" VARCHAR(255)     NULL,
    "created_at"  TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at"  TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ,
    PRIMARY KEY ("id"),
    CONSTRAINT "uk_roles_slug" UNIQUE ("slug")
);

-- ============================================================
-- TABLE: permissions
-- ============================================================
CREATE TABLE "permissions" (
    "id"          SMALLSERIAL NOT NULL,
    "name"        VARCHAR(100)      NOT NULL,
    "slug"        VARCHAR(100)      NOT NULL,
    "module"      VARCHAR(50)       NOT NULL,
    "created_at"  TIMESTAMP          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id"),
    CONSTRAINT "uk_permissions_slug" UNIQUE ("slug")
);

-- ============================================================
-- TABLE: role_permissions
-- ============================================================
CREATE TABLE "role_permissions" (
    "role_id"       SMALLINT  NOT NULL,
    "permission_id" SMALLINT NOT NULL,
    PRIMARY KEY ("role_id", "permission_id"),
    CONSTRAINT "fk_rp_role"
        FOREIGN KEY ("role_id") REFERENCES "roles" ("id") ON DELETE CASCADE,
    CONSTRAINT "fk_rp_permission"
        FOREIGN KEY ("permission_id") REFERENCES "permissions" ("id") ON DELETE CASCADE
);

-- ============================================================
-- TABLE: users
-- ============================================================
CREATE TABLE "users" (
    "id"                     SERIAL NOT NULL,
    "role_id"                SMALLINT NOT NULL,
    "name"                   VARCHAR(100)     NOT NULL,
    "email"                  VARCHAR(150)     NOT NULL,
    "phone"                  VARCHAR(20)      NULL,
    "password"               VARCHAR(255)     NOT NULL,
    "photo"                  VARCHAR(255)     NULL,
    "gender"                 TEXT NULL,
    "status"                 TEXT NOT NULL DEFAULT 'active',
    "remember_token"         VARCHAR(128)     NULL,
    "reset_token"            VARCHAR(128)     NULL,
    "reset_token_expires_at" TIMESTAMP         NULL,
    "email_verified_at"      TIMESTAMP         NULL,
    "last_login_at"          TIMESTAMP         NULL,
    "last_login_ip"          VARCHAR(45)      NULL,
    "created_at"             TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at"             TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ,
    "deleted_at"             TIMESTAMP         NULL,
    PRIMARY KEY ("id"),
    CONSTRAINT "uk_users_email" UNIQUE ("email"),



    CONSTRAINT "fk_users_role"
        FOREIGN KEY ("role_id") REFERENCES "roles" ("id")
);

-- ============================================================
-- TABLE: departments
-- ============================================================
CREATE TABLE "departments" (
    "id"          SMALLSERIAL NOT NULL,
    "name"        VARCHAR(100)      NOT NULL,
    "description" TEXT              NULL,
    "status"      TEXT NOT NULL DEFAULT 'active',
    "created_at"  TIMESTAMP          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at"  TIMESTAMP          NOT NULL DEFAULT CURRENT_TIMESTAMP ,
    "deleted_at"  TIMESTAMP          NULL,
    PRIMARY KEY ("id"),
    CONSTRAINT "uk_departments_name" UNIQUE ("name")
);

-- ============================================================
-- TABLE: doctors
-- ============================================================
CREATE TABLE "doctors" (
    "id"                SERIAL NOT NULL,
    "user_id"           INTEGER      NULL,
    "department_id"     SMALLINT NULL,
    "doctor_id"         VARCHAR(20)       NOT NULL,
    "name"              VARCHAR(100)      NOT NULL,
    "email"             VARCHAR(150)      NULL,
    "phone"             VARCHAR(20)       NULL,
    "gender"            TEXT NULL,
    "date_of_birth"     DATE              NULL,
    "photo"             VARCHAR(255)      NULL,
    "specialization"    VARCHAR(150)      NULL,
    "qualification"     VARCHAR(255)      NULL,
    "experience_years"  SMALLINT  NOT NULL DEFAULT 0,
    "bio"               TEXT              NULL,
    "consultation_fee"  DECIMAL(10,2)     NOT NULL DEFAULT 0.00,
    "address"           TEXT              NULL,
    "status"            TEXT NOT NULL DEFAULT 'active',
    "created_at"        TIMESTAMP          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at"        TIMESTAMP          NOT NULL DEFAULT CURRENT_TIMESTAMP ,
    "deleted_at"        TIMESTAMP          NULL,
    PRIMARY KEY ("id"),
    CONSTRAINT "uk_doctors_doctor_id" UNIQUE ("doctor_id"),




    CONSTRAINT "fk_doctors_user"
        FOREIGN KEY ("user_id") REFERENCES "users" ("id") ON DELETE SET NULL,
    CONSTRAINT "fk_doctors_dept"
        FOREIGN KEY ("department_id") REFERENCES "departments" ("id") ON DELETE SET NULL
);

-- ============================================================
-- TABLE: doctor_schedules  (weekly availability per doctor)
-- ============================================================
CREATE TABLE "doctor_schedules" (
    "id"           SERIAL NOT NULL,
    "doctor_id"    INTEGER NOT NULL,
    "day_of_week"  SMALLINT NOT NULL,
    "start_time"   TIME         NOT NULL,
    "end_time"     TIME         NOT NULL,
    "slot_minutes" SMALLINT NOT NULL DEFAULT 30,
    "max_patients" SMALLINT NOT NULL DEFAULT 10,
    "is_available" BOOLEAN NOT NULL DEFAULT TRUE,
    "created_at"   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at"   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ,
    PRIMARY KEY ("id"),
    CONSTRAINT "uk_schedule_doctor_day" UNIQUE ("doctor_id", "day_of_week"),
    CONSTRAINT "fk_schedule_doctor"
        FOREIGN KEY ("doctor_id") REFERENCES "doctors" ("id") ON DELETE CASCADE
);

-- ============================================================
-- TABLE: patients
-- ============================================================
CREATE TABLE "patients" (
    "id"               SERIAL NOT NULL,
    "patient_id"       VARCHAR(20)   NOT NULL,
    "name"             VARCHAR(100)  NOT NULL,
    "email"            VARCHAR(150)  NULL,
    "phone"            VARCHAR(20)   NOT NULL,
    "phone_alt"        VARCHAR(20)   NULL,
    "gender"           TEXT NOT NULL,
    "date_of_birth"    DATE          NOT NULL,
    "blood_group"      VARCHAR(5)    NULL,
    "photo"            VARCHAR(255)  NULL,
    "address"          TEXT          NULL,
    "city"             VARCHAR(100)  NULL,
    "province"         VARCHAR(100)  NULL,
    "nationality"      VARCHAR(100)  NULL DEFAULT 'Rwandan',
    "national_id"      VARCHAR(50)   NULL,
    "marital_status"   TEXT NULL,
    "occupation"       VARCHAR(100)  NULL,
    "allergies"        TEXT          NULL,
    "chronic_diseases" TEXT          NULL,
    "emergency_contact_name"    VARCHAR(100) NULL,
    "emergency_contact_phone"   VARCHAR(20)  NULL,
    "emergency_contact_relation" VARCHAR(50) NULL,
    "insurance_provider" VARCHAR(100) NULL,
    "insurance_number"   VARCHAR(100) NULL,
    "notes"            TEXT          NULL,
    "registered_by"    INTEGER  NULL,
    "status"           TEXT NOT NULL DEFAULT 'active',
    "created_at"       TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at"       TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ,
    "deleted_at"       TIMESTAMP      NULL,
    PRIMARY KEY ("id"),
    CONSTRAINT "uk_patients_patient_id" UNIQUE ("patient_id"),





    CONSTRAINT "fk_patients_registered_by"
        FOREIGN KEY ("registered_by") REFERENCES "users" ("id") ON DELETE SET NULL
);

-- ============================================================
-- TABLE: appointments
-- ============================================================
CREATE TABLE "appointments" (
    "id"               SERIAL NOT NULL,
    "reference_no"     VARCHAR(30)   NOT NULL,
    "patient_id"       INTEGER  NOT NULL,
    "doctor_id"        INTEGER  NOT NULL,
    "department_id"    SMALLINT NULL,
    "appointment_date" DATE          NOT NULL,
    "appointment_time" TIME          NOT NULL,
    "duration_minutes" SMALLINT NOT NULL DEFAULT 30,
    "type"             TEXT NOT NULL DEFAULT 'consultation',
    "status"           TEXT NOT NULL DEFAULT 'pending',
    "reason"           TEXT          NULL,
    "notes"            TEXT          NULL,
    "rejection_reason" TEXT          NULL,
    "cancellation_reason" TEXT       NULL,
    "booked_by"        INTEGER  NULL,
    "approved_by"      INTEGER  NULL,
    "approved_at"      TIMESTAMP      NULL,
    "completed_at"     TIMESTAMP      NULL,
    "is_paid"          BOOLEAN NOT NULL DEFAULT FALSE,
    "reminder_sent"    BOOLEAN NOT NULL DEFAULT FALSE,
    "created_at"       TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at"       TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ,
    "deleted_at"       TIMESTAMP      NULL,
    PRIMARY KEY ("id"),
    CONSTRAINT "uk_appointments_ref" UNIQUE ("reference_no"),






    CONSTRAINT "fk_appt_patient"
        FOREIGN KEY ("patient_id") REFERENCES "patients" ("id"),
    CONSTRAINT "fk_appt_doctor"
        FOREIGN KEY ("doctor_id") REFERENCES "doctors" ("id"),
    CONSTRAINT "fk_appt_dept"
        FOREIGN KEY ("department_id") REFERENCES "departments" ("id") ON DELETE SET NULL,
    CONSTRAINT "fk_appt_booked_by"
        FOREIGN KEY ("booked_by") REFERENCES "users" ("id") ON DELETE SET NULL,
    CONSTRAINT "fk_appt_approved_by"
        FOREIGN KEY ("approved_by") REFERENCES "users" ("id") ON DELETE SET NULL
);

-- ============================================================
-- TABLE: medical_records
-- ============================================================
CREATE TABLE "medical_records" (
    "id"               SERIAL NOT NULL,
    "record_no"        VARCHAR(30)   NOT NULL,
    "patient_id"       INTEGER  NOT NULL,
    "doctor_id"        INTEGER  NOT NULL,
    "appointment_id"   INTEGER  NULL,
    "visit_date"       DATE          NOT NULL,
    "chief_complaint"  TEXT          NULL,
    "symptoms"         TEXT          NULL,
    "diagnosis"        TEXT          NOT NULL,
    "diagnosis_code"   VARCHAR(20)   NULL,
    "treatment"        TEXT          NULL,
    "clinical_notes"   TEXT          NULL,
    "vital_signs"      JSON          NULL,
    "follow_up_date"   DATE          NULL,
    "follow_up_notes"  TEXT          NULL,
    "is_confidential"  BOOLEAN NOT NULL DEFAULT FALSE,
    "created_by"       INTEGER  NULL,
    "created_at"       TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at"       TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ,
    "deleted_at"       TIMESTAMP      NULL,
    PRIMARY KEY ("id"),
    CONSTRAINT "uk_records_no" UNIQUE ("record_no"),





    CONSTRAINT "fk_records_patient"
        FOREIGN KEY ("patient_id") REFERENCES "patients" ("id"),
    CONSTRAINT "fk_records_doctor"
        FOREIGN KEY ("doctor_id") REFERENCES "doctors" ("id"),
    CONSTRAINT "fk_records_appt"
        FOREIGN KEY ("appointment_id") REFERENCES "appointments" ("id") ON DELETE SET NULL,
    CONSTRAINT "fk_records_created_by"
        FOREIGN KEY ("created_by") REFERENCES "users" ("id") ON DELETE SET NULL
);

-- ============================================================
-- TABLE: medicine_categories
-- ============================================================
CREATE TABLE "medicine_categories" (
    "id"          SMALLSERIAL NOT NULL,
    "name"        VARCHAR(100)      NOT NULL,
    "description" TEXT              NULL,
    "status"      TEXT NOT NULL DEFAULT 'active',
    "created_at"  TIMESTAMP          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at"  TIMESTAMP          NOT NULL DEFAULT CURRENT_TIMESTAMP ,
    PRIMARY KEY ("id"),
    CONSTRAINT "uk_med_cat_name" UNIQUE ("name")
);

-- ============================================================
-- TABLE: medicines
-- ============================================================
CREATE TABLE "medicines" (
    "id"                  SERIAL NOT NULL,
    "category_id"         SMALLINT NULL,
    "medicine_code"       VARCHAR(30)       NOT NULL,
    "name"                VARCHAR(150)      NOT NULL,
    "generic_name"        VARCHAR(150)      NULL,
    "brand_name"          VARCHAR(150)      NULL,
    "dosage_form"         VARCHAR(50)       NULL,
    "strength"            VARCHAR(50)       NULL,
    "unit"                VARCHAR(30)       NOT NULL DEFAULT 'tablet',
    "manufacturer"        VARCHAR(150)      NULL,
    "description"         TEXT              NULL,
    "price_per_unit"      DECIMAL(10,2)     NOT NULL DEFAULT 0.00,
    "quantity_in_stock"   INTEGER      NOT NULL DEFAULT 0,
    "reorder_level"       INTEGER      NOT NULL DEFAULT 10,
    "expiry_date"         DATE              NULL,
    "batch_number"        VARCHAR(50)       NULL,
    "requires_prescription" BOOLEAN NOT NULL DEFAULT TRUE,
    "status"              TEXT NOT NULL DEFAULT 'active',
    "created_at"          TIMESTAMP          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at"          TIMESTAMP          NOT NULL DEFAULT CURRENT_TIMESTAMP ,
    "deleted_at"          TIMESTAMP          NULL,
    PRIMARY KEY ("id"),
    CONSTRAINT "uk_medicines_code" UNIQUE ("medicine_code"),





    CONSTRAINT "fk_medicines_cat"
        FOREIGN KEY ("category_id") REFERENCES "medicine_categories" ("id") ON DELETE SET NULL
);

-- ============================================================
-- TABLE: prescriptions
-- ============================================================
CREATE TABLE "prescriptions" (
    "id"              SERIAL NOT NULL,
    "prescription_no" VARCHAR(30)  NOT NULL,
    "record_id"       INTEGER NOT NULL,
    "patient_id"      INTEGER NOT NULL,
    "doctor_id"       INTEGER NOT NULL,
    "prescribed_date" DATE         NOT NULL,
    "notes"           TEXT         NULL,
    "status"          TEXT NOT NULL DEFAULT 'pending',
    "dispensed_by"    INTEGER NULL,
    "dispensed_at"    TIMESTAMP     NULL,
    "created_at"      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at"      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ,
    PRIMARY KEY ("id"),
    CONSTRAINT "uk_prescription_no" UNIQUE ("prescription_no"),




    CONSTRAINT "fk_presc_record"
        FOREIGN KEY ("record_id") REFERENCES "medical_records" ("id"),
    CONSTRAINT "fk_presc_patient"
        FOREIGN KEY ("patient_id") REFERENCES "patients" ("id"),
    CONSTRAINT "fk_presc_doctor"
        FOREIGN KEY ("doctor_id") REFERENCES "doctors" ("id"),
    CONSTRAINT "fk_presc_dispensed_by"
        FOREIGN KEY ("dispensed_by") REFERENCES "users" ("id") ON DELETE SET NULL
);

-- ============================================================
-- TABLE: prescription_items
-- ============================================================
CREATE TABLE "prescription_items" (
    "id"              SERIAL NOT NULL,
    "prescription_id" INTEGER NOT NULL,
    "medicine_id"     INTEGER NOT NULL,
    "dosage"          VARCHAR(100) NOT NULL,
    "frequency"       VARCHAR(50)  NULL,
    "duration_days"   SMALLINT NULL,
    "quantity"        SMALLINT NOT NULL DEFAULT 1,
    "quantity_dispensed" SMALLINT NOT NULL DEFAULT 0,
    "instructions"    TEXT         NULL,
    "created_at"      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id"),


    CONSTRAINT "fk_presci_presc"
        FOREIGN KEY ("prescription_id") REFERENCES "prescriptions" ("id") ON DELETE CASCADE,
    CONSTRAINT "fk_presci_medicine"
        FOREIGN KEY ("medicine_id") REFERENCES "medicines" ("id")
);

-- ============================================================
-- TABLE: inventory_movements  (stock in/out ledger)
-- ============================================================
CREATE TABLE "inventory_movements" (
    "id"              SERIAL NOT NULL,
    "medicine_id"     INTEGER  NOT NULL,
    "type"            TEXT NOT NULL,
    "quantity"        INT           NOT NULL,
    "balance_after"   INTEGER  NOT NULL,
    "unit_cost"       DECIMAL(10,2) NULL,
    "reference"       VARCHAR(100)  NULL,
    "reason"          TEXT          NULL,
    "performed_by"    INTEGER  NULL,
    "created_at"      TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id"),



    CONSTRAINT "fk_inv_medicine"
        FOREIGN KEY ("medicine_id") REFERENCES "medicines" ("id"),
    CONSTRAINT "fk_inv_performed_by"
        FOREIGN KEY ("performed_by") REFERENCES "users" ("id") ON DELETE SET NULL
);

-- ============================================================
-- TABLE: invoices
-- ============================================================
CREATE TABLE "invoices" (
    "id"              SERIAL NOT NULL,
    "invoice_no"      VARCHAR(30)    NOT NULL,
    "patient_id"      INTEGER   NOT NULL,
    "appointment_id"  INTEGER   NULL,
    "subtotal"        DECIMAL(12,2)  NOT NULL DEFAULT 0.00,
    "discount_type"   TEXT NULL,
    "discount_value"  DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    "discount_amount" DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    "tax_rate"        DECIMAL(5,2)   NOT NULL DEFAULT 0.00,
    "tax_amount"      DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    "total_amount"    DECIMAL(12,2)  NOT NULL DEFAULT 0.00,
    "amount_paid"     DECIMAL(12,2)  NOT NULL DEFAULT 0.00,
    "balance_due"     DECIMAL(12,2)  NOT NULL DEFAULT 0.00,
    "payment_status"  TEXT NOT NULL DEFAULT 'pending',
    "due_date"        DATE           NULL,
    "notes"           TEXT           NULL,
    "created_by"      INTEGER   NULL,
    "created_at"      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at"      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ,
    "deleted_at"      TIMESTAMP       NULL,
    PRIMARY KEY ("id"),
    CONSTRAINT "uk_invoice_no" UNIQUE ("invoice_no"),




    CONSTRAINT "fk_invoice_patient"
        FOREIGN KEY ("patient_id") REFERENCES "patients" ("id"),
    CONSTRAINT "fk_invoice_appointment"
        FOREIGN KEY ("appointment_id") REFERENCES "appointments" ("id") ON DELETE SET NULL,
    CONSTRAINT "fk_invoice_created_by"
        FOREIGN KEY ("created_by") REFERENCES "users" ("id") ON DELETE SET NULL
);

-- ============================================================
-- TABLE: invoice_items
-- ============================================================
CREATE TABLE "invoice_items" (
    "id"           SERIAL NOT NULL,
    "invoice_id"   INTEGER  NOT NULL,
    "item_type"    TEXT NOT NULL DEFAULT 'consultation',
    "description"  VARCHAR(255)  NOT NULL,
    "quantity"     DECIMAL(8,2)  NOT NULL DEFAULT 1.00,
    "unit_price"   DECIMAL(10,2) NOT NULL,
    "total_price"  DECIMAL(10,2) NOT NULL,
    "created_at"   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id"),

    CONSTRAINT "fk_inv_items_invoice"
        FOREIGN KEY ("invoice_id") REFERENCES "invoices" ("id") ON DELETE CASCADE
);

-- ============================================================
-- TABLE: payments
-- ============================================================
CREATE TABLE "payments" (
    "id"             SERIAL NOT NULL,
    "payment_no"     VARCHAR(30)    NOT NULL,
    "invoice_id"     INTEGER   NOT NULL,
    "patient_id"     INTEGER   NOT NULL,
    "amount_paid"    DECIMAL(12,2)  NOT NULL,
    "payment_method" TEXT NOT NULL DEFAULT 'cash',
    "transaction_ref" VARCHAR(100)  NULL,
    "payment_date"   DATE           NOT NULL,
    "notes"          TEXT           NULL,
    "received_by"    INTEGER   NULL,
    "created_at"     TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at"     TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ,
    PRIMARY KEY ("id"),
    CONSTRAINT "uk_payment_no" UNIQUE ("payment_no"),



    CONSTRAINT "fk_payment_invoice"
        FOREIGN KEY ("invoice_id") REFERENCES "invoices" ("id"),
    CONSTRAINT "fk_payment_patient"
        FOREIGN KEY ("patient_id") REFERENCES "patients" ("id"),
    CONSTRAINT "fk_payment_received_by"
        FOREIGN KEY ("received_by") REFERENCES "users" ("id") ON DELETE SET NULL
);

-- ============================================================
-- TABLE: notifications
-- ============================================================
CREATE TABLE "notifications" (
    "id"         SERIAL NOT NULL,
    "user_id"    INTEGER NOT NULL,
    "type"       VARCHAR(50)  NOT NULL,
    "title"      VARCHAR(150) NOT NULL,
    "message"    TEXT         NOT NULL,
    "icon"       VARCHAR(50)  NULL DEFAULT 'bell',
    "link"       VARCHAR(255) NULL,
    "is_read"    BOOLEAN NOT NULL DEFAULT FALSE,
    "read_at"    TIMESTAMP     NULL,
    "created_at" TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id"),



    CONSTRAINT "fk_notif_user"
        FOREIGN KEY ("user_id") REFERENCES "users" ("id") ON DELETE CASCADE
);

-- ============================================================
-- TABLE: activity_logs  (Audit Trail)
-- ============================================================
CREATE TABLE "activity_logs" (
    "id"          SERIAL NOT NULL,
    "user_id"     INTEGER NULL,
    "action"      VARCHAR(50)  NOT NULL,
    "module"      VARCHAR(50)  NOT NULL,
    "record_id"   INTEGER NULL,
    "details"     JSON         NULL,
    "ip_address"  VARCHAR(45)  NULL,
    "user_agent"  VARCHAR(255) NULL,
    "created_at"  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id"),




    CONSTRAINT "fk_log_user"
        FOREIGN KEY ("user_id") REFERENCES "users" ("id") ON DELETE SET NULL
);

-- ============================================================
-- TABLE: settings
-- ============================================================
CREATE TABLE "settings" (
    "id"          SMALLSERIAL NOT NULL,
    "key"         VARCHAR(100)      NOT NULL,
    "value"       TEXT              NULL,
    "group"       VARCHAR(50)       NOT NULL DEFAULT 'general',
    "label"       VARCHAR(100)      NULL,
    "type"        VARCHAR(20)       NOT NULL DEFAULT 'text',
    "updated_by"  INTEGER      NULL,
    "updated_at"  TIMESTAMP          NOT NULL DEFAULT CURRENT_TIMESTAMP ,
    PRIMARY KEY ("id"),
    CONSTRAINT "uk_settings_key" UNIQUE ("key")
);

-- ============================================================
-- TABLE: password_resets  (token store)
-- ============================================================
CREATE TABLE "password_resets" (
    "email"      VARCHAR(150) NOT NULL,
    "token"      VARCHAR(128) NOT NULL,
    "created_at" TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("email")
);

-- ============================================================
-- TABLE: reports  (saved report snapshots)
-- ============================================================
CREATE TABLE "reports" (
    "id"          SERIAL NOT NULL,
    "type"        VARCHAR(50)  NOT NULL,
    "title"       VARCHAR(150) NOT NULL,
    "filters"     JSON         NULL,
    "result_data" TEXT     NULL,
    "generated_by" INTEGER NULL,
    "created_at"  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id"),


    CONSTRAINT "fk_reports_user"
        FOREIGN KEY ("generated_by") REFERENCES "users" ("id") ON DELETE SET NULL
);


-- ============================================================
-- SEED DATA
-- ============================================================

-- ─── Roles ───────────────────────────────────────────────────────────────────
INSERT INTO "roles" ("name", "slug", "description") VALUES
('Administrator', 'admin', 'Full system access'),
('Receptionist', 'receptionist', 'Manages patients and appointments'),
('Doctor', 'doctor', 'Manages medical records and consultations'),
('Pharmacist', 'pharmacist', 'Manages pharmacy and prescriptions'),
('Accountant', 'accountant', 'Manages billing and payments');

INSERT INTO "departments" ("name", "description") VALUES
('General Practice', 'General outpatient care');

INSERT INTO "settings" ("key", "value", "group", "label", "type") VALUES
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
