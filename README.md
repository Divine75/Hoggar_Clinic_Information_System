# Hoggar Clinic Information System (HCIS) — MVP

**Stack:** PHP 8.2 + MySQL (XAMPP)  
**Team Size:** 6 Members (3-Week Role Rotation)  
**Current Phase:** Rotation 1 (Weeks 1–3) — Sprint 1: Foundation, RBAC Login & Feature 1 (Patient Registration & Deduplication)

## Local Setup (XAMPP)
1. Start **Apache** and **MySQL** in XAMPP Control Panel.
2. Open **phpMyAdmin** (`http://localhost/phpmyadmin`) or MySQL CLI and run `database/schema.sql` to create `hcis_db`, all 11 normalized tables, and seed accounts.
3. Copy `config/db.example.php` to `config/db.php` (if needed; default XAMPP `root` with empty password is preconfigured in `config/db.php`).
4. Open the web app at:
   - `http://localhost/Hoggar_Clinic_Information_System/public/`

## Seed Demo Accounts (Rotation 1)
All demo accounts use password: `Password123!`

| Role | Email | Capabilities (Rotation 1) |
| :--- | :--- | :--- |
| `ADMIN` | `admin@hoggarclinic.local` | Full system access + view audit logs |
| `RECEPTIONIST` | `reception@hoggarclinic.local` | Register, search, and edit patients |
| `NURSE` | `nurse@hoggarclinic.local` | View patient directory (Triage in Rotation 2) |
| `DOCTOR` | `doctor@hoggarclinic.local` | View patient directory (Consultation in Rotation 2) |
| `PHARMACIST` | `pharmacy@hoggarclinic.local` | View dashboard (Dispensing in Rotation 3) |
| `BILLING` | `billing@hoggarclinic.local` | View dashboard (Billing in Rotation 3) |

## Running Rotation 1 Automated Tests
```powershell
C:\xa\php\php.exe tests/run_rotation1_tests.php
```
