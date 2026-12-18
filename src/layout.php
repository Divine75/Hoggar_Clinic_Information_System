<?php
/**
 * Shared UI Layout Header & Footer.
 * Maintained by: Frontend & API Lead (Wornyo Divine Paul Kwabla - Rotation 1)
 */

declare(strict_types=1);

function renderHeader(string $title, array $user, string $activeNav = 'dashboard'): void
{
    $safeTitle = htmlspecialchars($title);
    $safeName = htmlspecialchars($user['full_name']);
    $safeRole = htmlspecialchars($user['role']);
    $dashClass = $activeNav === 'dashboard' ? 'active' : '';
    $patientsClass = $activeNav === 'patients' ? 'active' : '';
    $apptsClass = $activeNav === 'appointments' ? 'active' : '';
    $triageClass = $activeNav === 'triage' ? 'active' : '';
    $consultClass = $activeNav === 'consultation' ? 'active' : '';
    $pharmClass = $activeNav === 'pharmacy' ? 'active' : '';
    $billingClass = $activeNav === 'billing' ? 'active' : '';
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{$safeTitle} — Hoggar Clinic Information System</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=2">
</head>
<body>
<header class="topbar">
  <div class="topbar-row">
    <a href="index.php" class="brand">
      <img src="../assets/images/logo.svg" alt="Hoggar Clinic Logo">
      <div>
        <div class="brand-title">Hoggar Clinic Information System</div>
        <div class="brand-sub">Full Clinic Workflow (Patients → Billing)</div>
      </div>
    </a>
    <button type="button" class="nav-toggle" id="nav-toggle" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="primary-nav">
      <span class="nav-toggle-bar"></span>
      <span class="nav-toggle-bar"></span>
      <span class="nav-toggle-bar"></span>
    </button>
  </div>
  <nav class="nav-links" id="primary-nav">
    <a href="index.php" class="{$dashClass}">Dashboard</a>
    <a href="patients.php" class="{$patientsClass}">Patients</a>
    <a href="appointments.php" class="{$apptsClass}">Appointments</a>
    <a href="triage.php" class="{$triageClass}">Triage</a>
    <a href="consultation.php" class="{$consultClass}">Consultation</a>
    <a href="pharmacy.php" class="{$pharmClass}">Pharmacy</a>
    <a href="billing.php" class="{$billingClass}">Billing</a>
    <span class="role-pill">{$safeName} · {$safeRole}</span>
    <a href="logout.php">Logout</a>
  </nav>
</header>
<main class="container">
HTML;
}

function renderFooter(): void
{
    echo <<<HTML
</main>
<script>
(function () {
  var btn = document.getElementById('nav-toggle');
  var nav = document.getElementById('primary-nav');
  if (!btn || !nav) return;
  btn.addEventListener('click', function () {
    var isOpen = nav.classList.toggle('is-open');
    btn.classList.toggle('is-open', isOpen);
    btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && nav.classList.contains('is-open')) {
      nav.classList.remove('is-open');
      btn.classList.remove('is-open');
      btn.setAttribute('aria-expanded', 'false');
    }
  });
})();
</script>
</body>
</html>
HTML;
}
