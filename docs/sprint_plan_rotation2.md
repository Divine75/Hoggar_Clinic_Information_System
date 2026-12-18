# Sprint 2 Plan (Rotation 2: Weeks 4–6) — Clinical Operations & Notifications

**Project Manager:** Wornyo Divine Paul Kwabla  
**Goal:** Deliver Feature 2 (Doctor Scheduling, Triage Vitals & Queue Flow), Feature 3 (Clinical Consultation, ICD-10 & E-Prescription), and External SMS Notification Integration.

## Role Assignments (Weeks 4–6)
| Role | Member | Previous Role (R1) | Branch Name | Deliverables |
| :--- | :--- | :--- | :--- | :--- |
| Project Manager | Wornyo Divine Paul Kwabla | Frontend & API Lead | `chore/sprint2-pm` | Sprint 2 plan, coordination, PR reviews & merges |
| Backend & DB Lead | Yakubu Isaac Ngor | Project Manager | `feat/module2-backend` | `src/scheduling_service.php`, `src/consultation_service.php`, `src/sms_service.php` |
| Frontend & API Lead | Deku Prince | DB / DevOps Support | `feat/module2-frontend` | `public/appointments.php`, `public/triage.php`, `public/consultation.php`, `src/layout.php`, `public/index.php`, `assets/css/style.css` |
| DB / DevOps Support | Bondong Patience | Documentation Lead | `chore/rotation2-db-setup` | `database/seed_rotation2.sql`, DB migrations/seeding, `config/db.php` |
| Tester (QA Lead) | Salifu Hafsah | Backend & DB Lead | `test/module2-qa` | `tests/run_rotation2_tests.php` |
| Documentation Lead | Obed Asomani | Tester (QA Lead) | `docs/srs-and-uml` | Rotation 2 SRS, traceability & architecture updates |

## Scope for Rotation 2
- **Feature 2:** Doctor Scheduling, Triage Vitals & Queue Flow
- **Feature 3:** Clinical Consultation, ICD-10 & E-Prescription
- **Integration:** External SMS Notification Integration (`src/sms_service.php`)

## Deferred to Rotation 3
- **Feature 4:** Pharmacy Dispensing (`src/pharmacy_service.php`, `public/pharmacy.php`), Billing & Payment Sandbox (`src/billing_service.php`, `public/billing.php`)
