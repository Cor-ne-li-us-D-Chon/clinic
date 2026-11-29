-- PostgreSQL conversion generated from the original MySQL schema.

-- ============================================================
-- Patient Portal Migration
-- Run this against clinic_db ONCE to extend the system
-- with Patient Account functionality.
-- ============================================================

-- ============================================================
-- TABLE: patient_accounts
-- Separate login credentials for the patient-facing portal.
-- Linked 1:1 with the existing patients table.
-- ============================================================
CREATE TABLE IF NOT EXISTS "patient_accounts" (
    "id"                      SERIAL NOT NULL,
    "patient_id"              INTEGER  NOT NULL,
    "email"                   VARCHAR(150)  NOT NULL,
    "password"                VARCHAR(255)  NOT NULL,
    "status"                  TEXT NOT NULL DEFAULT 'pending',
    "email_verified_at"       TIMESTAMP      NULL,
    "remember_token"          VARCHAR(128)  NULL,
    "reset_token"             VARCHAR(128)  NULL,
    "reset_token_expires_at"  TIMESTAMP      NULL,
    "approved_by"             INTEGER  NULL,
    "approved_at"             TIMESTAMP      NULL,
    "last_login_at"           TIMESTAMP      NULL,
    "last_login_ip"           VARCHAR(45)   NULL,
    "login_attempts"          SMALLINT NOT NULL DEFAULT 0,
    "locked_until"            TIMESTAMP      NULL,
    "created_at"              TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at"              TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ,
    PRIMARY KEY ("id"),
    CONSTRAINT "uk_pa_patient" UNIQUE ("patient_id"),
    CONSTRAINT "uk_pa_email" UNIQUE ("email"),


    CONSTRAINT "fk_pa_patient"
        FOREIGN KEY ("patient_id") REFERENCES "patients" ("id") ON DELETE CASCADE,
    CONSTRAINT "fk_pa_approved_by"
        FOREIGN KEY ("approved_by") REFERENCES "users" ("id") ON DELETE SET NULL
);

-- ============================================================
-- TABLE: patient_notifications
-- Separate notification stream for portal patients.
-- (The existing notifications table is keyed to users.id)
-- ============================================================
CREATE TABLE IF NOT EXISTS "patient_notifications" (
    "id"          SERIAL NOT NULL,
    "account_id"  INTEGER NOT NULL,
    "type"        VARCHAR(50)  NOT NULL,
    "title"       VARCHAR(150) NOT NULL,
    "message"     TEXT         NOT NULL,
    "icon"        VARCHAR(50)  NULL DEFAULT 'bell',
    "link"        VARCHAR(255) NULL,
    "is_read"     BOOLEAN NOT NULL DEFAULT FALSE,
    "read_at"     TIMESTAMP     NULL,
    "created_at"  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id"),


    CONSTRAINT "fk_pn_account"
        FOREIGN KEY ("account_id") REFERENCES "patient_accounts" ("id") ON DELETE CASCADE
);

-- ============================================================
-- TABLE: portal_announcements
-- Admin-published clinic-wide announcements shown on portal.
-- ============================================================
CREATE TABLE IF NOT EXISTS "portal_announcements" (
    "id"           SERIAL NOT NULL,
    "title"        VARCHAR(200) NOT NULL,
    "body"         TEXT         NOT NULL,
    "type"         TEXT NOT NULL DEFAULT 'info',
    "is_published" BOOLEAN NOT NULL DEFAULT TRUE,
    "published_at" TIMESTAMP     NULL,
    "expires_at"   TIMESTAMP     NULL,
    "created_by"   INTEGER NULL,
    "created_at"   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at"   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ,
    PRIMARY KEY ("id"),


    CONSTRAINT "fk_ann_creator"
        FOREIGN KEY ("created_by") REFERENCES "users" ("id") ON DELETE SET NULL
);

-- ============================================================
-- Insert a starter announcement (optional)
-- ============================================================
INSERT INTO "portal_announcements"
    ("title", "body", "type", "is_published", "published_at")
VALUES
    ('Welcome to the Patient Portal',
     'You can now book appointments, view your medical history, and manage your profile online. Welcome to our digital clinic experience!',
     'info', TRUE, CURRENT_TIMESTAMP);
