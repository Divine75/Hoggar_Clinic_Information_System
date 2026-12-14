# Sprint 2 Plan (Rotation 2: Weeks 4–6) — Clinical Operations & Notifications

**Project Manager:** Yakubu Isaac Ngor  
**Goal:** Deliver Feature 2 (Doctor Scheduling, Triage Vitals & Queue Flow), Feature 3 (Clinical Consultation, ICD-10 & E-Prescription), and External SMS Notification Integration.

## Role Assignments (Weeks 4–6)
| Role | Member | Branch Name | Deliverables |
| :--- | :--- | :--- | :--- |
| Project Manager | Yakubu Isaac Ngor | `chore/sprint2-pm` | Sprint 2 plan, `HCIS_MVP_Execution_Plan-v3.docx`, PR reviews & merges |
| Backend & DB Lead | Salifu Hafsah | `feat/module2-backend` | `database/seed_rotation2.sql`, `src/scheduling_service.php`, `src/consultation_service.php`, `src/sms_service.php` |
| DB / DevOps Support | Deku Prince | `chore/repo-and-db-setup` | Database migrations/seeding, environment/config (`config/db.php`), repo maintenance |
| Frontend & API Lead | Wornyo Divine Paul Kwabla | `feat/module2-frontend` | `public/appointments.php`, `public/triage.php`, `public/consultation.php`, `src/layout.php`, `public/index.php`, `assets/css/style.css` |
| Tester (QA Lead) | Obed Asomani | `test/module2-qa` | `tests/run_rotation2_tests.php` |
| Documentation Lead | Bondong Patience | `docs/srs-and-uml` | Rotation 2 SRS, traceability & architecture updates |

## Scope for Rotation 2
- **Feature 2:** Doctor Scheduling, Triage Vitals & Queue Flow
- **Feature 3:** Clinical Consultation, ICD-10 & E-Prescription
- **Integration:** External SMS Notification Integration (`src/sms_service.php`)

## Deferred to Rotation 3
- **Feature 4:** Pharmacy Dispensing (`src/pharmacy_service.php`, `public/pharmacy.php`), Billing & Payment Sandbox (`src/billing_service.php`, `public/billing.php`)
