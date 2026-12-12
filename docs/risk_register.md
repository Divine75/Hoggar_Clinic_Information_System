# HCIS Risk Register (Rotation 1 Baseline)

**Owner:** Yakubu Isaac Ngor (Project Manager, Weeks 1–3)

| Risk ID | Risk Description | Likelihood | Impact | Mitigation Strategy | Owner |
| :--- | :--- | :--- | :--- | :--- | :--- |
| R-01 | Scope creep from trying to build all 4 modules in Sprint 1 | Medium | High | Strictly enforce 1-module-per-rotation; defer Features 2–4 to Rotations 2–3. | Project Manager |
| R-02 | Uneven GitHub commit history across the 6 team members | Medium | High | Each member owns a dedicated role branch and submits PRs for their deliverables. | All Members |
| R-03 | Duplicate patient records bypassing UI validation | Low | High | Enforce composite `UNIQUE KEY (full_name, dob)` and `UNIQUE KEY (phone)` at MySQL layer (FR-03). | Backend & DB Lead |
| R-04 | Loss of role context during 3-week handover | Medium | Medium | Conduct mandatory 30-minute handover at end of Week 3 reviewing open PRs, schema, and tests. | Project Manager |
| R-05 | External SMS / Payment sandbox downtime during demo | Medium | Medium | Design external integrations behind a clean service interface with clear fallback logging (Rotations 2–3). | DB / DevOps Support |
