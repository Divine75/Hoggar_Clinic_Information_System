<?php
/**
 * Feature 1: Patient Registration, Search & Deduplication (FR-01..FR-04).
 * Maintained by: Frontend & API Lead (Wornyo Divine Paul Kwabla - Rotation 1)
 */

declare(strict_types=1);

require_once __DIR__ . '/../src/patient_service.php';
require_once __DIR__ . '/../src/layout.php';

$user = requireLogin();
$canEdit = in_array($user['role'], ['ADMIN', 'RECEPTIONIST'], true);
$pdo = getDbConnection();

$success = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canEdit) {
        $error = '403 Forbidden: Only ADMIN or RECEPTIONIST can register patients.';
    } elseif (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid CSRF token.';
    } else {
        try {
            $newPid = registerPatient($pdo, $_POST, (int)$user['user_id']);
            $success = "Patient registered successfully with ID: {$newPid}";
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}

$search = (string)($_GET['q'] ?? '');
$patients = searchPatients($pdo, $search);
$token = csrfToken();

renderHeader('Patient Registry', $user, 'patients');
?>

<?php if ($success !== null): ?>
  <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if ($error !== null): ?>
  <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($canEdit): ?>
<div class="card">
  <h2>Register New Patient (FR-01 to FR-03)</h2>
  <form method="post" action="patients.php">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">
    <div class="form-grid">
      <div class="form-group">
        <label for="full_name">Full Name *</label>
        <input id="full_name" name="full_name" required>
      </div>
      <div class="form-group">
        <label for="dob">Date of Birth *</label>
        <input id="dob" name="dob" type="date" required>
      </div>
      <div class="form-group">
        <label for="sex">Sex *</label>
        <select id="sex" name="sex" required>
          <option value="Male">Male</option>
          <option value="Female">Female</option>
          <option value="Other">Other</option>
        </select>
      </div>
      <div class="form-group">
        <label for="phone">Phone Number *</label>
        <input id="phone" name="phone" required placeholder="+233...">
      </div>
      <div class="form-group">
        <label for="address">Residential Address *</label>
        <input id="address" name="address" required>
      </div>
      <div class="form-group">
        <label for="next_of_kin">Next of Kin *</label>
        <input id="next_of_kin" name="next_of_kin" required>
      </div>
      <div class="form-group">
        <label for="payment_category">Payment Category *</label>
        <select id="payment_category" name="payment_category" required>
          <option value="Self-Pay">Self-Pay (100%)</option>
          <option value="NHIS">NHIS (20% Co-pay)</option>
          <option value="Private Insurance">Private Insurance (10% Co-pay)</option>
        </select>
      </div>
      <div class="form-group">
        <label for="allergies_text">Known Drug Allergies</label>
        <input id="allergies_text" name="allergies_text" placeholder="e.g., Penicillin, Sulfa (optional)">
      </div>
    </div>
    <div style="margin-top:1rem;">
      <button type="submit" class="btn btn-primary">Register Patient</button>
    </div>
  </form>
</div>
<?php else: ?>
<div class="alert alert-info">
  Read-only view for role <strong><?= htmlspecialchars($user['role']) ?></strong>. Only Receptionist or Admin can register/edit patients.
</div>
<?php endif; ?>

<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;margin-bottom:1rem;">
    <h2 style="margin:0;">Patient Directory</h2>
    <form method="get" action="patients.php" style="display:flex;gap:0.5rem;">
      <input name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search PID, name, or phone...">
      <button type="submit" class="btn btn-secondary">Search</button>
    </form>
  </div>

  <table>
    <thead>
      <tr>
        <th>PID</th>
        <th>Full Name</th>
        <th>DOB</th>
        <th>Phone</th>
        <th>Payment</th>
        <th>Allergies</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($patients)): ?>
        <tr><td colspan="7" style="text-align:center;color:#64748B;">No patients found.</td></tr>
      <?php else: ?>
        <?php foreach ($patients as $p): ?>
          <tr>
            <td><strong><?= htmlspecialchars($p['pid']) ?></strong></td>
            <td><?= htmlspecialchars($p['full_name']) ?></td>
            <td><?= htmlspecialchars($p['dob']) ?></td>
            <td><?= htmlspecialchars($p['phone']) ?></td>
            <td><span class="badge"><?= htmlspecialchars($p['payment_category']) ?></span></td>
            <td>
              <?php if (!empty($p['allergies_text'])): ?>
                <span class="badge badge-allergy"><?= htmlspecialchars($p['allergies_text']) ?></span>
              <?php else: ?>
                <span style="color:#94A3B8;">None</span>
              <?php endif; ?>
            </td>
            <td>
              <a href="patient_edit.php?pid=<?= urlencode($p['pid']) ?>" class="btn btn-outline" style="padding:0.3rem 0.65rem;font-size:0.8rem;">
                <?= $canEdit ? 'Edit / Audit' : 'View / Audit' ?>
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php renderFooter(); ?>
