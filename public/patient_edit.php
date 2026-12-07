<?php
/**
 * Feature 1: Patient Profile Edit & Append-Only Audit Trail (FR-04, FR-NEG-04).
 * Maintained by: Frontend & API Lead (Wornyo Divine Paul Kwabla - Rotation 1)
 */

declare(strict_types=1);

require_once __DIR__ . '/../src/patient_service.php';
require_once __DIR__ . '/../src/layout.php';

$user = requireLogin();
$canEdit = in_array($user['role'], ['ADMIN', 'RECEPTIONIST'], true);
$pdo = getDbConnection();

$pid = trim((string)($_GET['pid'] ?? ''));
$stmt = $pdo->prepare('SELECT * FROM patients WHERE pid = :pid LIMIT 1');
$stmt->execute([':pid' => $pid]);
$patient = $stmt->fetch();

if (!$patient) {
    http_response_code(404);
    echo 'Patient not found.';
    exit;
}

$success = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canEdit) {
        $error = '403 Forbidden: Your role cannot edit patient profiles.';
    } elseif (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid CSRF token.';
    } else {
        try {
            $changes = updatePatient($pdo, $pid, $_POST, (int)$user['user_id']);
            $success = empty($changes) ? 'No fields changed.' : 'Profile updated and logged to append-only audit trail.';
            $stmt->execute([':pid' => $pid]);
            $patient = $stmt->fetch();
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}

$auditTrail = getPatientAuditTrail($pdo, $pid);
$token = csrfToken();

renderHeader("Patient {$pid}", $user, 'patients');
?>
<div style="margin-bottom:1rem;">
  <a href="patients.php" class="btn btn-outline">&larr; Back to Patient Directory</a>
</div>

<?php if ($success !== null): ?>
  <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if ($error !== null): ?>
  <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="grid-2">
  <div class="card">
    <h2>Profile: <?= htmlspecialchars($patient['pid']) ?></h2>
    <form method="post" action="patient_edit.php?pid=<?= urlencode($pid) ?>">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">
      <div class="form-grid">
        <div class="form-group">
          <label>Full Name</label>
          <input name="full_name" value="<?= htmlspecialchars($patient['full_name']) ?>" <?= $canEdit ? 'required' : 'disabled' ?>>
        </div>
        <div class="form-group">
          <label>Date of Birth</label>
          <input name="dob" type="date" value="<?= htmlspecialchars($patient['dob']) ?>" <?= $canEdit ? 'required' : 'disabled' ?>>
        </div>
        <div class="form-group">
          <label>Sex</label>
          <select name="sex" <?= $canEdit ? 'required' : 'disabled' ?>>
            <?php foreach (['Male', 'Female', 'Other'] as $s): ?>
              <option value="<?= $s ?>" <?= $patient['sex'] === $s ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Phone</label>
          <input name="phone" value="<?= htmlspecialchars($patient['phone']) ?>" <?= $canEdit ? 'required' : 'disabled' ?>>
        </div>
        <div class="form-group">
          <label>Address</label>
          <input name="address" value="<?= htmlspecialchars($patient['address']) ?>" <?= $canEdit ? 'required' : 'disabled' ?>>
        </div>
        <div class="form-group">
          <label>Next of Kin</label>
          <input name="next_of_kin" value="<?= htmlspecialchars($patient['next_of_kin']) ?>" <?= $canEdit ? 'required' : 'disabled' ?>>
        </div>
        <div class="form-group">
          <label>Payment Category</label>
          <select name="payment_category" <?= $canEdit ? 'required' : 'disabled' ?>>
            <?php foreach (['Self-Pay', 'NHIS', 'Private Insurance'] as $cat): ?>
              <option value="<?= $cat ?>" <?= $patient['payment_category'] === $cat ? 'selected' : '' ?>><?= $cat ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Known Allergies</label>
          <input name="allergies_text" value="<?= htmlspecialchars((string)($patient['allergies_text'] ?? '')) ?>" <?= $canEdit ? '' : 'disabled' ?>>
        </div>
      </div>
      <?php if ($canEdit): ?>
        <div style="margin-top:1rem;">
          <button type="submit" class="btn btn-primary">Save Changes (Logged)</button>
        </div>
      <?php endif; ?>
    </form>
  </div>

  <div class="card">
    <h2>Append-Only Audit Trail (FR-04)</h2>
    <table>
      <thead>
        <tr>
          <th>When</th>
          <th>Action</th>
          <th>Actor</th>
          <th>Details</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($auditTrail as $log): ?>
          <tr>
            <td><?= htmlspecialchars($log['created_at']) ?></td>
            <td><span class="badge"><?= htmlspecialchars($log['action_type']) ?></span></td>
            <td><?= htmlspecialchars((string)($log['actor_name'] ?? 'System')) ?></td>
            <td><code style="font-size:0.75rem;"><?= htmlspecialchars($log['changed_fields_json']) ?></code></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php renderFooter(); ?>
