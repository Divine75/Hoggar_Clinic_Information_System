<?php
/**
 * HCIS Dashboard (Rotation 1 Scope Overview).
 * Maintained by: Frontend & API Lead (Wornyo Divine Paul Kwabla - Rotation 1)
 */

declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/layout.php';

$user = requireLogin();
$pdo = getDbConnection();
$patientCount = (int)$pdo->query('SELECT COUNT(*) FROM patients')->fetchColumn();
$auditCount = (int)$pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();

renderHeader('Dashboard', $user, 'dashboard');
?>
<div class="card">
  <h2>Welcome, <?= htmlspecialchars($user['full_name']) ?></h2>
  <p style="color:#64748B;margin-bottom:0;">
    Active Role: <span class="badge"><?= htmlspecialchars($user['role']) ?></span>
    &nbsp;|&nbsp; Current Sprint: <strong>Rotation 1 (Weeks 1–3): Foundation &amp; Feature 1</strong>
  </p>
</div>

<div class="grid-3">
  <div class="card">
    <h3>Registered Patients</h3>
    <div style="font-size:2rem;font-weight:700;color:#0F2942;"><?= $patientCount ?></div>
    <p style="color:#64748B;font-size:0.85rem;">Deduplicated via (Name+DOB) &amp; Phone (FR-03)</p>
    <a href="patients.php" class="btn btn-primary">Open Patient Registry</a>
  </div>

  <div class="card">
    <h3>Audit Trail Entries</h3>
    <div style="font-size:2rem;font-weight:700;color:#0D9488;"><?= $auditCount ?></div>
    <p style="color:#64748B;font-size:0.85rem;">Append-only log; hard deletes prohibited (FR-NEG-04)</p>
  </div>

  <div class="card">
    <h3>Upcoming Rotations</h3>
    <p style="margin:0.4rem 0;"><span class="badge badge-locked">Rotation 2</span> Scheduling, Triage, ICD-10 &amp; SMS</p>
    <p style="margin:0.4rem 0;"><span class="badge badge-locked">Rotation 3</span> Pharmacy, Billing &amp; Payment Sandbox</p>
  </div>
</div>
<?php renderFooter(); ?>
