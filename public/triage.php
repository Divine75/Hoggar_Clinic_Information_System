<?php
/**
 * Nurse Triage Vitals & BMI Entry (Rotation 2: FR-09, DR-03).
 */

declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/layout.php';
require_once __DIR__ . '/../src/scheduling_service.php';

$user = requireRole(['ADMIN', 'NURSE', 'DOCTOR']);
$pdo = getDbConnection();

$error = '';
$success = '';
$selectedApptId = (int)($_GET['appointment_id'] ?? $_POST['appointment_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $vitalId = recordTriageVitals($pdo, $selectedApptId, (int)$user['user_id'], $_POST);
        $success = "Triage vitals #{$vitalId} recorded. Patient moved to WAITING_DOC queue.";
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$checkedIn = listAppointments($pdo, 'CHECKED_IN');
renderHeader('Triage Vitals', $user, 'triage');
?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

<div class="card">
  <h2>Record Triage Vitals</h2>
  <form method="post">
    <div class="form-group">
      <label>Checked-In Appointment</label>
      <select name="appointment_id" required>
        <option value="">-- Select Checked-In Patient --</option>
        <?php foreach ($checkedIn as $a): ?>
          <option value="<?= (int)$a['appointment_id'] ?>" <?= $selectedApptId === (int)$a['appointment_id'] ? 'selected' : '' ?>>
            #<?= (int)$a['appointment_id'] ?> — <?= htmlspecialchars($a['patient_name']) ?> (<?= htmlspecialchars($a['slot_start']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="grid-3">
      <div class="form-group"><label>Blood Pressure (e.g. 120/80)</label><input type="text" name="bp" placeholder="120/80" required></div>
      <div class="form-group"><label>Pulse (bpm)</label><input type="number" name="pulse" min="30" max="220" required></div>
      <div class="form-group"><label>Temperature (°C)</label><input type="number" step="0.1" name="temp" min="30" max="43" required></div>
      <div class="form-group"><label>Respiratory Rate (/min)</label><input type="number" name="resp_rate" min="6" max="60" required></div>
      <div class="form-group"><label>SpO2 (%)</label><input type="number" name="spo2" min="50" max="100" required></div>
      <div class="form-group"><label>Weight (kg)</label><input type="number" step="0.1" name="weight_kg" min="1" required></div>
      <div class="form-group"><label>Height (cm)</label><input type="number" step="0.1" name="height_cm" min="30" required></div>
    </div>
    <button type="submit" class="btn btn-primary">Save Vitals &amp; Queue for Doctor</button>
  </form>
</div>
<?php renderFooter(); ?>
