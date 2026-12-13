# Rotation 1 Test Plan (Weeks 1–3)

**Tester / QA Lead:** Obed Asomani  
**Scope:** RBAC Login (FR-25) & Feature 1: Patient Registration, Deduplication & Audit Trail (FR-01..FR-04, FR-NEG-04)

| Test ID | Requirement | Scenario | Expected Result | Status |
| :--- | :--- | :--- | :--- | :--- |
| TC-01 | FR-25 | Login with valid seed credentials (`reception@hoggarclinic.local`) | Authenticated session started; `LOGIN` recorded in `audit_logs` | Automated / Manual |
| TC-02 | FR-25 | Login with wrong password | Authentication rejected; `LOGIN_FAILED` recorded in `audit_logs` | Manual |
| TC-03 | FR-01, FR-02 | Register patient with valid demographics | Unique `PID-YYYY-XXXX` generated; `CREATE` logged in `audit_logs` | Automated |
| TC-04 | FR-03 | Register patient with duplicate `(full_name + dob)` | Blocked with `Duplicate patient blocked (FR-03)` error | Automated |
| TC-05 | FR-03 | Register patient with duplicate `phone` | Blocked with `Duplicate patient blocked (FR-03)` error | Automated |
| TC-06 | FR-04 | Update patient phone/address | Profile updated; `UPDATE` diff JSON logged in `audit_logs` | Automated |
| TC-07 | FR-NEG-04 | Attempt hard delete of patient record | No delete UI/endpoint exists | Verified by inspection |
