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
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<header class="topbar">
  <a href="index.php" class="brand">
    <img src="../assets/images/logo.svg" alt="Hoggar Clinic Logo">
    <div>
      <div class="brand-title">Hoggar Clinic Information System</div>
      <div class="brand-sub">Full Clinic Workflow (Patients → Billing)</div>
    </div>
  </a>
  <nav class="nav-links">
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
</body>
</html>
HTML;
}
