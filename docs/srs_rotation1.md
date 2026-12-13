# HCIS Scoped SRS & Traceability (Rotation 1)

**Owner:** Bondong Patience (Documentation Lead, Weeks 1–3)  
**Reference:** `HCIS_MVP_Execution_Plan-v3.docx`

## Rotation 1 Implemented Requirements
| Req ID | Requirement Summary | Implementation Location |
| :--- | :--- | :--- |
| FR-01 | Auto-generate unique Patient ID (`PID-YYYY-XXXX`) | `src/patient_service.php` (`generatePatientId`) |
| FR-02 | Capture mandatory demographics & payment category | `public/patients.php`, `patients` table |
| FR-03 | Block duplicate `(full_name, dob)` or `phone` | `database/schema.sql` (`uk_patient_name_dob`, `uk_patient_phone`) + `src/patient_service.php` |
| FR-04 | Log profile creation & edits in append-only audit trail | `audit_logs` table + `src/patient_service.php` |
| FR-NEG-04 | Prohibit hard deletes on patient & audit records | No `DELETE` endpoint/UI on patients or `audit_logs` |
| FR-25 | RBAC authentication across 6 clinic roles | `users` table + `src/auth.php` + `public/login.php` |
