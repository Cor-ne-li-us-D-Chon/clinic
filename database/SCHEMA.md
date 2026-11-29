# Clinic Management System — Database Schema

**Database:** `clinic_db`  
**Engine:** InnoDB · **Charset:** utf8mb4 · **Collation:** utf8mb4_unicode_ci  
**Tables:** 23 · **Foreign Keys:** 35

---

## Entity Relationship Overview

```
roles (1) ──────────────────── (N) users
                                      │
                         ┌────────────┼─────────────────────┐
                         │            │                      │
                     patients      doctors              (action actor)
                         │            │
                         └────┬───────┘
                              │
                         appointments ──── departments
                              │
                    ┌─────────┤
                    │         │
               medical_records  invoices ──── invoice_items
                    │              │
               prescriptions    payments
                    │
          prescription_items ──── medicines ──── medicine_categories
                                       │
                               inventory_movements

 users ──── notifications
 users ──── activity_logs
 settings (standalone KV store)
 reports (standalone snapshots)
 password_resets (standalone)
 role_permissions (roles ↔ permissions M:M)
```

---

## Tables

### `roles`
| Column | Type | Description |
|--------|------|-------------|
| id | TINYINT UNSIGNED PK | Auto-increment |
| name | VARCHAR(50) | Display name |
| slug | VARCHAR(50) UNIQUE | Machine-readable key |
| description | VARCHAR(255) | Role description |

**Seed:** administrator, receptionist, doctor, pharmacist, accountant

---

### `users`
| Column | Type | Notes |
|--------|------|-------|
| id | INT UNSIGNED PK | |
| role_id | FK → roles | |
| name | VARCHAR(100) | |
| email | VARCHAR(150) UNIQUE | |
| password | VARCHAR(255) | bcrypt hashed |
| status | ENUM active/inactive | |
| reset_token | VARCHAR(128) | Password reset |
| last_login_at | DATETIME | |
| deleted_at | DATETIME | Soft delete |

---

### `patients`
| Column | Type | Notes |
|--------|------|-------|
| id | INT UNSIGNED PK | |
| patient_id | VARCHAR(20) UNIQUE | PAT-YYYYMMDD-XXXX |
| name, phone, email | | Required |
| date_of_birth | DATE | |
| blood_group | VARCHAR(5) | A+, O-, etc. |
| emergency_contact_* | | Name, phone, relation |
| chronic_diseases, allergies | TEXT | |
| status | ENUM active/inactive/deceased | |
| deleted_at | DATETIME | Soft delete |

---

### `doctors`
| Column | Type | Notes |
|--------|------|-------|
| id | INT UNSIGNED PK | |
| doctor_id | VARCHAR(20) UNIQUE | DOC-XXX |
| user_id | FK → users NULL | Linked account |
| department_id | FK → departments | |
| specialization | VARCHAR(150) | |
| consultation_fee | DECIMAL(10,2) | |
| status | ENUM active/inactive/on_leave | |

---

### `doctor_schedules`
Weekly availability per doctor per day. Used for slot generation.
- Unique constraint on (doctor_id, day_of_week)
- `slot_minutes`: appointment duration
- `max_patients`: daily cap

---

### `appointments`
| Column | Type | Notes |
|--------|------|-------|
| reference_no | VARCHAR(30) UNIQUE | APT-YYYYMMDD-XXXX |
| patient_id | FK → patients | |
| doctor_id | FK → doctors | |
| appointment_date + time | | Conflict checked at booking |
| status | ENUM pending/approved/rejected/cancelled/completed/no_show | |
| type | ENUM consultation/follow_up/emergency/routine/specialist | |

**Indexes:** doctor+date composite for conflict detection

---

### `medical_records`
| Column | Type | Notes |
|--------|------|-------|
| record_no | VARCHAR(30) UNIQUE | |
| vital_signs | JSON | bp, temp, pulse, weight, height |
| diagnosis_code | VARCHAR(20) | ICD-10 |
| is_confidential | TINYINT(1) | Restricted view |

---

### `medicines` + `medicine_categories`
- 20 seed medicines across 12 categories
- `reorder_level` triggers low-stock alerts
- `expiry_date` tracked for expiry alerts
- `requires_prescription` flag

### `inventory_movements`
Full stock ledger: in/out/adjustment/expired/returned entries.

---

### `invoices` + `invoice_items`
- Supports fixed and percentage discounts
- Tax rate configurable per invoice
- `payment_status`: pending/partial/paid/waived/cancelled
- Line items typed: consultation/medicine/lab_test/procedure/other

### `payments`
- Multiple payments per invoice (partial payments)
- Payment methods: cash/card/mobile_money/bank_transfer/insurance/waiver

---

### `prescriptions` + `prescription_items`
- Linked to medical_records
- Tracks `quantity_dispensed` per item
- Status: pending/dispensed/partially_dispensed/cancelled

---

### `notifications`
User-scoped notification feed with read/unread tracking.

### `activity_logs`
Immutable audit trail. JSON `details` field stores before/after values.

### `settings`
Key-value store with 19 default settings across 4 groups: general, appointments, notifications, system.

---

## Default Credentials

| Role | Email | Password |
|------|-------|----------|
| Administrator | admin@clinic.rw | Admin@123! |
| Receptionist | receptionist@clinic.rw | Recept@123! |
| Doctor | doctor@clinic.rw | Doctor@123! |
| Pharmacist | pharmacist@clinic.rw | Pharma@123! |
| Accountant | accountant@clinic.rw | Acct@123! |

---

## Installation

```bash
# Option 1: MySQL CLI
mysql -u root -p < database/clinic_db.sql

# Option 2: PHP Installer (localhost only)
http://localhost/Clinic-System/database/install.php

# Option 3: phpMyAdmin
# Import database/clinic_db.sql via Import tab
```

> **Delete `database/install.php` after first run.**
