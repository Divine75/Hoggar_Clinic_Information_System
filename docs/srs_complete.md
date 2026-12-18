# Hoggar Clinic Information System (HCIS) — Software Requirements Specification (Rotations 1–3)

**Document Owner:** Obed Asomani (Documentation Lead, Rotation 3)  
**Contributors:** Bondong Patience (Documentation Lead, Rotation 1), Deku Prince (Documentation Lead, Rotation 2)  
**Reference:** `HCIS_MVP_Execution_Plan-v3.docx`

---

## 1. Team Role Rotation Matrix

| Member | Rotation 1 (Weeks 1–3) | Rotation 2 (Weeks 4–6) | Rotation 3 (Weeks 7–9) |
| :--- | :--- | :--- | :--- |
| **Yakubu Isaac Ngor** | Project Manager | Frontend & API Integration | Frontend & API Lead |
| **Salifu Hafsah** | Backend & DB Lead | Frontend & API Lead | Tester (QA Lead) |
| **Wornyo Divine Paul Kwabla** | Frontend & API Lead | Project Manager | Backend & DB Lead |
| **Obed Asomani** | Tester (QA Lead) | Backend & DB Lead | Documentation Lead |
| **Bondong Patience** | Documentation Lead | Tester (QA Lead) | Project Manager |
| **Deku Prince** | DB / DevOps Support | Documentation Lead | Backend & Sandbox Integration |

---

## 2. System Scope & Architecture Overview

HCIS is a web-based clinic management system built on **PHP 8.2 (strict types)**, **MySQL/MariaDB (PDO)**, and **responsive HTML/CSS/JS** (XAMPP/Apache).

- **Database Schema:** `database/schema.sql`, `database/seed_rotation2.sql`
- **Configuration:** `config/db.php`
- **Shared Layout & Styling:** `src/layout.php` (includes mobile hamburger navigation), `assets/css/style.css` (desktop & mobile responsive)
- **Authentication & RBAC:** `src/auth.php`, `public/login.php`, `public/logout.php`

---

## 3. Functional & Non-Functional Requirements Traceability

### 3.1 Rotation 1 — Foundation, RBAC & Patient Registry
| Req ID | Requirement Summary | Implementation Location |
| :--- | :--- | :--- |
| **FR-01** | Auto-generate unique Patient ID (`PID-YYYY-XXXX`) | `src/patient_service.php` (`generatePatientId`) |
| **FR-02** | Capture mandatory demographics & payment category | `public/patients.php`, `patients` table |
| **FR-03** | Block duplicate `(full_name, dob)` or `phone` | `database/schema.sql` (`uk_patient_name_dob`, `uk_patient_phone`), `src/patient_service.php` |
| **FR-04** | Log profile creation & edits in append-only audit trail | `audit_logs` table, `src/patient_service.php` |
| **FR-NEG-04** | Prohibit hard deletes on patient & audit records | No `DELETE` endpoint/UI on `patients` or `audit_logs` |
| **FR-25** | RBAC authentication across 6 clinic roles | `users` table, `src/auth.php`, `public/login.php` |

### 3.2 Rotation 2 — Scheduling, Triage, Consultation & SMS Sandbox
| Req ID | Requirement Summary | Implementation Location |
| :--- | :--- | :--- |
| **Feature 2** | Doctor scheduling, triage vitals (BMI, BP, SpO2), and queue flow | `src/scheduling_service.php`, `public/appointments.php`, `public/triage.php` |
| **Feature 3** | Clinical consultation, ICD-10 diagnosis, and e-prescription | `src/consultation_service.php`, `public/consultation.php` |
| **SMS Integration** | External SMS notification integration (local offline sandbox `SANDBOX_LOGGED` or configurable `HCIS_SMS_GATEWAY_URL`) | `src/sms_service.php` (`sendSmsNotification`) |

### 3.3 Rotation 3 — Pharmacy & Billing
| Req ID | Requirement Summary | Implementation Location |
| :--- | :--- | :--- |
| **Feature 4 (Pharmacy)** | Medication dispensing, batch stock validation, and expiry checks | `src/pharmacy_service.php`, `public/pharmacy.php` |
| **FR-NEG-02** | Reject expired medication batches | `src/pharmacy_service.php`, `tests/run_rotation3_tests.php` |
| **Feature 4 (Billing)** | Invoice generation and co-pay calculation (`Self-Pay` 100%, `NHIS` 20%, `Private Insurance` 10%) | `src/billing_service.php` (`calculateCopay`, `generateOrGetInvoice`), `public/billing.php` |

---

## 4. Verification & Test Coverage

| Test Suite | Scope | Verified Result |
| :--- | :--- | :--- |
| `tests/run_rotation1_tests.php` | Patient validation, PID generation, deduplication, audit trail | 9 passed, 0 failed |
| `tests/run_rotation2_tests.php` | BMI calculation, triage vitals validation, consultation payload validation | 5 passed, 0 failed |
| `tests/run_rotation3_tests.php` | Batch stock & expiry checks, co-pay calculations | 6 passed, 0 failed |
