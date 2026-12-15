<?php
/**
 * Doctor Consultation, ICD-10 Coding & E-Prescription (Rotation 2: FR-11, FR-12, DR-01).
 */

declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/layout.php';
require_once __DIR__ . '/../src/scheduling_service.php';
require_once __DIR__ . '/../src/consultation_service.php';

$user = requireRole(['ADMIN', 'DOCTOR']);
$pdo = getDbConnection();

$error = '';
$success = '';
$selectedApptId = (int)($_GET['appointment_id'] ?? $_POST['appointment_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $prescriptions = [];
        if (!empty($_POST['rx_batch_id']) && (int)$_POST['rx_qty'] > 0) {
            $prescriptions[] = [
                'batch_id'       => (int)$_POST['rx_batch_id'],
                'route'          => $_POST['rx_route'] ?? 'Oral',
                'frequency'      => $_POST['rx_frequency'] ?? 'BD',
                'duration'       => $_POST['rx_duration'] ?? '5 days',
                'qty_prescribed' => (int)$_POST['rx_qty'],
                'instructions'   => $_POST['rx_instructions'] ?? '',
            ];
        }
        $consultId = saveConsultation($pdo, $selectedApptId, (int)$user['user_id'], $_POST, $prescriptions);
        $success = "Consultation #{$consultId} signed and sent to Pharmacy/Billing queue.";
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$waiting = array_merge(listAppointments($pdo, 'WAITING_DOC'), listAppointments($pdo, 'IN_CONSULT'));
$icdCodes = listIcd10Codes($pdo);
$batches = listAvailableBatches($pdo);
$vitals = $selectedApptId > 0 ? getVitalsByAppointment($pdo, $selectedApptId) : null;

renderHeader('Clinical Consultation', $user, 'consultation');
?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

<div class="card">
  <h2>Clinical Consultation &amp; E-Prescription</h2>
  <form method="post">
    <div class="form-group">
      <label>Patient in Doctor Queue</label>
      <select name="appointment_id" required onchange="if(this.value) window.location='consultation.php?appointment_id='+this.value;">
        <option value="">-- Select Patient --</option>
        <?php foreach ($waiting as $a): ?>
          <option value="<?= (int)$a['appointment_id'] ?>" <?= $selectedApptId === (int)$a['appointment_id'] ? 'selected' : '' ?>>
            #<?= (int)$a['appointment_id'] ?> — <?= htmlspecialchars($a['patient_name']) ?> (<?= htmlspecialchars($a['status']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <?php if ($vitals): ?>
      <div class="alert alert-success" style="margin-bottom:1rem;">
        <strong>Triage Vitals:</strong> BP <?= htmlspecialchars($vitals['bp']) ?> |
        Pulse <?= (int)$vitals['pulse'] ?> bpm | Temp <?= htmlspecialchars((string)$vitals['temp']) ?>°C |
        SpO2 <?= (int)$vitals['spo2'] ?>% | BMI <?= htmlspecialchars((string)$vitals['bmi']) ?>
      </div>
    <?php endif; ?>

    <div class="form-group"><label>Chief Complaint</label><textarea name="chief_complaint" rows="2" required></textarea></div>
    <div class="form-group"><label>History of Present Illness (HPI)</label><textarea name="hpi" rows="3" required></textarea></div>
    <div class="form-group"><label>Physical Findings</label><textarea name="physical_findings" rows="2"></textarea></div>

    <div class="grid-3">
      <div class="form-group">
        <label>Primary ICD-10 Diagnosis</label>
        <select name="primary_icd10" required>
          <option value="">-- Select ICD-10 --</option>
          <?php foreach ($icdCodes as $c): ?>
            <option value="<?= htmlspecialchars($c['code']) ?>"><?= htmlspecialchars($c['code']) ?> — <?= htmlspecialchars($c['description']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Secondary ICD-10 (Optional)</label>
        <select name="secondary_icd10">
          <option value="">-- None --</option>
          <?php foreach ($icdCodes as $c): ?>
            <option value="<?= htmlspecialchars($c['code']) ?>"><?= htmlspecialchars($c['code']) ?> — <?= htmlspecialchars($c['description']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <h3 style="margin-top:1rem;">E-Prescription (Optional)</h3>
    <div class="grid-3">
      <div class="form-group">
        <label>Medication</label>
        <select name="rx_batch_id">
          <option value="">-- None --</option>
          <?php foreach ($batches as $b): ?>
            <option value="<?= (int)$b['batch_id'] ?>"><?= htmlspecialchars($b['drug_name']) ?> <?= htmlspecialchars($b['strength']) ?> (Qty: <?= (int)$b['qty_on_hand'] ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>Route</label><input type="text" name="rx_route" value="Oral"></div>
      <div class="form-group"><label>Frequency</label><input type="text" name="rx_frequency" value="BD"></div>
      <div class="form-group"><label>Duration</label><input type="text" name="rx_duration" value="5 days"></div>
      <div class="form-group"><label>Quantity</label><input type="number" name="rx_qty" min="1" value="10"></div>
      <div class="form-group"><label>Instructions</label><input type="text" name="rx_instructions" placeholder="Take after meals"></div>
    </div>

    <button type="submit" class="btn btn-primary">Sign Consultation &amp; Send to Pharmacy/Billing</button>
  </form>
</div>
<?php renderFooter(); ?>
