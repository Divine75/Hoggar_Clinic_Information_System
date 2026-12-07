<?php
/**
 * RBAC Login Page (FR-25).
 * Maintained by: Frontend & API Lead (Wornyo Divine Paul Kwabla - Rotation 1)
 */

declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';

if (currentUser() !== null) {
    header('Location: index.php');
    exit;
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid session token. Please refresh and try again.';
    } else {
        $email = (string)($_POST['email'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        try {
            $pdo = getDbConnection();
            $user = authenticateUser($pdo, $email, $password);
            if ($user === null) {
                $error = 'Invalid email or password, or account disabled.';
            } else {
                loginUserSession($user);
                header('Location: index.php');
                exit;
            }
        } catch (Throwable $e) {
            $error = 'Database connection error. Ensure MySQL is running and schema.sql is imported.';
        }
    }
}
$token = csrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In — Hoggar Clinic Information System</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="login-wrap">
  <div class="card login-card">
    <div style="display:flex;align-items:center;gap:0.75rem;margin-bottom:1rem;">
      <img src="../assets/images/logo.svg" alt="Hoggar Clinic Logo" style="width:46px;height:46px;">
      <div>
        <h2 style="margin:0;">Hoggar Clinic (HCIS)</h2>
        <div style="font-size:0.85rem;color:#64748B;">Role-Based Access Sign In (FR-25)</div>
      </div>
    </div>

    <?php if ($error !== null): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" action="login.php">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">
      <div class="form-group" style="margin-bottom:0.85rem;">
        <label for="email">Clinic Email</label>
        <input id="email" name="email" type="email" required placeholder="reception@hoggarclinic.local">
      </div>
      <div class="form-group" style="margin-bottom:1rem;">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required placeholder="Password123!">
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;">Sign In</button>
    </form>

    <div class="alert alert-info" style="margin-top:1rem;margin-bottom:0;font-size:0.8rem;">
      Demo password: <code>Password123!</code><br>
      Roles: <code>admin@</code>, <code>reception@</code>, <code>nurse@</code>, <code>doctor@</code>, <code>pharmacy@</code>, <code>billing@hoggarclinic.local</code>
    </div>
  </div>
</div>
</body>
</html>
