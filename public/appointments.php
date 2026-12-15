<?php
/**
 * Doctor Scheduling, Appointments & Queue Flow (Rotation 2: FR-05, FR-06, FR-NEG-03).
 */

declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/layout.php';
require_once __DIR__ . '/../src/patient_service.php';
require_once __DIR__ . '/../src/scheduling_service.php';
require_once __DIR__ . '/../src/sms_service.php';

$user = requireRole(['ADMIN', 'RECEPTIONIST', 'NURSE', 'DOCTOR']);
$pdo = getDbConnection();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'book') {
            $pid = trim((string)($_POST['pid'] ?? ''));
            $doctorId = (int)($_POST['doctor_id'] ?? 0);
            $slotStart = trim((string)($_POST['slot_start'] ?? ''));
            $apptId = bookAppointment($pdo, $pid, $doctorId, $slotStart, 15, (int)$user['user_id']);
            if (!empty($_POST['send_sms'])) {
                $pStmt = $pdo->prepare('SELECT phone FROM patients WHERE pid = :pid LIMIT 1');
                $pStmt->execute([':pid' => $pid]);
                $phone = $pStmt->fetchColumn();
                if ($phone) {
                    sendSmsNotification($pdo, (string)$phone, "Hoggar Clinic: Your appointment #{$apptId} is scheduled for {$slotStart}.", (int)$user['user_id'], "APPT-{$apptId}");
                }
            }
            $success = "Appointment #{$apptId} booked successfully.";
        } elseif ($action === 'checkin') {
            $apptId = (int)($_POST['appointment_id'] ?? 0);
            updateAppointmentStatus($pdo, $apptId, 'CHECKED_IN', (int)$user['user_id']);
            $success = "Appointment #{$apptId} checked in and queued for triage.";
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$patients = searchPatients($pdo);
$doctors = listDoctors($pdo);
$appointments = listAppointments($pdo);

renderHeader('Appointments & Scheduling', $user, 'appointments');
?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

<div class="card">
  <h2>Book Appointment</h2>
  <form method="post">
    <input type="hidden" name="action" value="book">
    <div class="grid-3">
      <div class="form-group">
        <label>Patient</label>
        <select name="pid" required>
          <option value="">-- Select Patient --</option>
          <?php foreach ($patients as $p): ?>
            <option value="<?= htmlspecialchars($p['pid']) ?>"><?= htmlspecialchars($p['full_name']) ?> (<?= htmlspecialchars($p['pid']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Doctor</label>
        <select name="doctor_id" required>
          <option value="">-- Select Doctor --</option>
          <?php foreach ($doctors as $d): ?>
            <option value="<?= (int)$d['user_id'] ?>"><?= htmlspecialchars($d['full_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Slot Start</label>
        <input type="datetime-local" name="slot_start" required>
      </div>
    </div>
    <label style="display:inline-flex;align-items:center;gap:0.4rem;margin-bottom:0.8rem;">
      <input type="checkbox" name="send_sms" value="1" checked> Send SMS Confirmation
    </label><br>
    <button type="submit" class="btn btn-primary">Book Appointment</button>
  </form>
</div>

<div class="card">
  <h2>Appointment Queue</h2>
  <table>
    <thead>
      <tr>
        <th>ID</th><th>Patient</th><th>Doctor</th><th>Slot</th><th>Status</th><th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($appointments as $a): ?>
        <tr>
          <td>#<?= (int)$a['appointment_id'] ?></td>
          <td><?= htmlspecialchars($a['patient_name']) ?> (<?= htmlspecialchars($a['pid']) ?>)</td>
          <td><?= htmlspecialchars($a['doctor_name']) ?></td>
          <td><?= htmlspecialchars($a['slot_start']) ?></td>
          <td><span class="badge"><?= htmlspecialchars($a['status']) ?></span></td>
          <td>
            <?php if ($a['status'] === 'SCHEDULED'): ?>
              <form method="post" style="display:inline;">
                <input type="hidden" name="action" value="checkin">
                <input type="hidden" name="appointment_id" value="<?= (int)$a['appointment_id'] ?>">
                <button type="submit" class="btn btn-primary">Check In</button>
              </form>
            <?php elseif ($a['status'] === 'CHECKED_IN'): ?>
              <a href="triage.php?appointment_id=<?= (int)$a['appointment_id'] ?>" class="btn btn-primary">Record Triage</a>
            <?php elseif ($a['status'] === 'WAITING_DOC' || $a['status'] === 'IN_CONSULT'): ?>
              <a href="consultation.php?appointment_id=<?= (int)$a['appointment_id'] ?>" class="btn btn-primary">Consult</a>
            <?php else: ?>
              <span style="color:#64748B;">—</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php renderFooter(); ?>
