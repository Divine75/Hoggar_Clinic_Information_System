-- Hoggar Clinic Information System (HCIS) MVP Schema
-- 11 Normalized Tables matching HCIS_MVP_Execution_Plan-v3.docx
-- Stack: MySQL / MariaDB (XAMPP)

CREATE DATABASE IF NOT EXISTS hcis_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hcis_db;

-- 1. USERS (RBAC across 6 clinic roles: FR-25, NFR-PR-SC-01)
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('ADMIN', 'RECEPTIONIST', 'NURSE', 'DOCTOR', 'PHARMACIST', 'BILLING') NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. PATIENTS (FR-01 to FR-04, FR-NEG-04: composite UK on full_name+dob & UK on phone)
CREATE TABLE IF NOT EXISTS patients (
    pid VARCHAR(16) PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    dob DATE NOT NULL,
    sex ENUM('Male', 'Female', 'Other') NOT NULL,
    address VARCHAR(255) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    next_of_kin VARCHAR(150) NOT NULL,
    payment_category ENUM('Self-Pay', 'NHIS', 'Private Insurance') NOT NULL DEFAULT 'Self-Pay',
    allergies_text TEXT NULL,
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_patient_name_dob (full_name, dob),
    UNIQUE KEY uk_patient_phone (phone),
    CONSTRAINT fk_patient_created_by FOREIGN KEY (created_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- 3. DOCTOR SCHEDULES (Rotation 2: FR-05)
CREATE TABLE IF NOT EXISTS doctor_schedules (
    schedule_id INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id INT NOT NULL,
    day_of_week TINYINT NOT NULL COMMENT '0=Sun .. 6=Sat',
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    slot_minutes TINYINT NOT NULL DEFAULT 15,
    CONSTRAINT fk_sched_doctor FOREIGN KEY (doctor_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- 4. APPOINTMENTS (Rotation 2: FR-06, FR-NEG-03)
CREATE TABLE IF NOT EXISTS appointments (
    appointment_id INT AUTO_INCREMENT PRIMARY KEY,
    pid VARCHAR(16) NOT NULL,
    doctor_id INT NOT NULL,
    slot_start DATETIME NOT NULL,
    slot_end DATETIME NOT NULL,
    status ENUM('SCHEDULED', 'CHECKED_IN', 'WAITING_DOC', 'IN_CONSULT', 'PHARM_BILLING', 'COMPLETED') NOT NULL DEFAULT 'SCHEDULED',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_doctor_slot (doctor_id, slot_start),
    CONSTRAINT fk_appt_patient FOREIGN KEY (pid) REFERENCES patients(pid),
    CONSTRAINT fk_appt_doctor FOREIGN KEY (doctor_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- 5. TRIAGE VITALS (Rotation 2: FR-09, DR-03)
CREATE TABLE IF NOT EXISTS triage_vitals (
    vital_id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL UNIQUE,
    nurse_id INT NOT NULL,
    bp VARCHAR(20) NOT NULL,
    pulse INT NOT NULL,
    temp DECIMAL(4,1) NOT NULL,
    resp_rate INT NOT NULL,
    spo2 INT NOT NULL,
    weight_kg DECIMAL(5,2) NOT NULL,
    height_cm DECIMAL(5,2) NOT NULL,
    bmi DECIMAL(5,2) NOT NULL,
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_vitals_appt FOREIGN KEY (appointment_id) REFERENCES appointments(appointment_id),
    CONSTRAINT fk_vitals_nurse FOREIGN KEY (nurse_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- 6. ICD-10 CODES (Rotation 2: DR-01)
CREATE TABLE IF NOT EXISTS icd10_codes (
    code VARCHAR(10) PRIMARY KEY,
    description VARCHAR(255) NOT NULL,
    category VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

-- 7. CONSULTATIONS (Rotation 2: FR-11, DR-01)
CREATE TABLE IF NOT EXISTS consultations (
    consultation_id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL UNIQUE,
    doctor_id INT NOT NULL,
    chief_complaint TEXT NOT NULL,
    hpi TEXT NOT NULL,
    physical_findings TEXT NULL,
    primary_icd10 VARCHAR(10) NOT NULL,
    secondary_icd10 VARCHAR(10) NULL,
    signed_at TIMESTAMP NULL,
    CONSTRAINT fk_consult_appt FOREIGN KEY (appointment_id) REFERENCES appointments(appointment_id),
    CONSTRAINT fk_consult_doc FOREIGN KEY (doctor_id) REFERENCES users(user_id),
    CONSTRAINT fk_consult_icd1 FOREIGN KEY (primary_icd10) REFERENCES icd10_codes(code),
    CONSTRAINT fk_consult_icd2 FOREIGN KEY (secondary_icd10) REFERENCES icd10_codes(code)
) ENGINE=InnoDB;

-- 8. INVENTORY BATCHES (Rotation 3: FR-20, FR-NEG-02)
CREATE TABLE IF NOT EXISTS inventory_batches (
    batch_id INT AUTO_INCREMENT PRIMARY KEY,
    drug_name VARCHAR(150) NOT NULL,
    formulation VARCHAR(80) NOT NULL,
    strength VARCHAR(50) NOT NULL,
    barcode VARCHAR(64) NOT NULL UNIQUE,
    expiry_date DATE NOT NULL,
    qty_on_hand INT NOT NULL DEFAULT 0,
    unit_price DECIMAL(10,2) NOT NULL
) ENGINE=InnoDB;

-- 9. PRESCRIPTIONS (Rotation 2/3: FR-12, FR-17..19)
CREATE TABLE IF NOT EXISTS prescriptions (
    rx_id INT AUTO_INCREMENT PRIMARY KEY,
    consultation_id INT NOT NULL,
    batch_id INT NOT NULL,
    route VARCHAR(50) NOT NULL,
    frequency VARCHAR(50) NOT NULL,
    duration VARCHAR(50) NOT NULL,
    instructions TEXT NULL,
    qty_prescribed INT NOT NULL,
    dispensed_status ENUM('PENDING', 'DISPENSED') NOT NULL DEFAULT 'PENDING',
    dispensed_by INT NULL,
    dispensed_at TIMESTAMP NULL,
    CONSTRAINT fk_rx_consult FOREIGN KEY (consultation_id) REFERENCES consultations(consultation_id),
    CONSTRAINT fk_rx_batch FOREIGN KEY (batch_id) REFERENCES inventory_batches(batch_id),
    CONSTRAINT fk_rx_dispensed_by FOREIGN KEY (dispensed_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- 10. INVOICES AND PAYMENTS (Rotation 3: FR-21..24, FR-NEG-05)
CREATE TABLE IF NOT EXISTS invoices_and_payments (
    invoice_id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL UNIQUE,
    consultation_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    medication_total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    copay_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    payment_method ENUM('Cash', 'Card', 'MoMo') NULL,
    external_tx_ref VARCHAR(120) NULL,
    receipt_number VARCHAR(40) NULL UNIQUE,
    status ENUM('UNPAID', 'PAID') NOT NULL DEFAULT 'UNPAID',
    paid_at TIMESTAMP NULL,
    CONSTRAINT fk_inv_appt FOREIGN KEY (appointment_id) REFERENCES appointments(appointment_id)
) ENGINE=InnoDB;

-- 11. AUDIT LOGS (Append-Only: FR-04, FR-NEG-04)
CREATE TABLE IF NOT EXISTS audit_logs (
    log_id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action_type ENUM('CREATE', 'UPDATE', 'LOGIN', 'LOGIN_FAILED') NOT NULL,
    table_name VARCHAR(64) NOT NULL,
    record_id VARCHAR(64) NOT NULL,
    changed_fields_json JSON NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- Seed Demo Users (Password: Password123!)
INSERT IGNORE INTO users (full_name, email, password_hash, role) VALUES
('Yakubu Isaac Ngor', 'admin@hoggarclinic.local', '$2y$10$PzYxl965.Dyn0AwuTkVypOyxwp2c3ROEiZSqjb9amjIrT37Bj0lKm', 'ADMIN'),
('Wornyo Divine Paul Kwabla', 'reception@hoggarclinic.local', '$2y$10$PzYxl965.Dyn0AwuTkVypOyxwp2c3ROEiZSqjb9amjIrT37Bj0lKm', 'RECEPTIONIST'),
('Bondong Patience', 'nurse@hoggarclinic.local', '$2y$10$PzYxl965.Dyn0AwuTkVypOyxwp2c3ROEiZSqjb9amjIrT37Bj0lKm', 'NURSE'),
('Salifu Hafsah', 'doctor@hoggarclinic.local', '$2y$10$PzYxl965.Dyn0AwuTkVypOyxwp2c3ROEiZSqjb9amjIrT37Bj0lKm', 'DOCTOR'),
('Deku Prince', 'pharmacy@hoggarclinic.local', '$2y$10$PzYxl965.Dyn0AwuTkVypOyxwp2c3ROEiZSqjb9amjIrT37Bj0lKm', 'PHARMACIST'),
('Obed Asomani', 'billing@hoggarclinic.local', '$2y$10$PzYxl965.Dyn0AwuTkVypOyxwp2c3ROEiZSqjb9amjIrT37Bj0lKm', 'BILLING');
