<?php
/**
 * Pharmacy Dispensing & Inventory Management (Rotation 3: FR-17..20, FR-NEG-02).
 */

declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/layout.php';
require_once __DIR__ . '/../src/pharmacy_service.php';

$user = requireRole(['ADMIN', 'PHARMACIST', 'DOCTOR']);
$pdo = getDbConnection();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'dispense') {
            $rxId = (int)($_POST['rx_id'] ?? 0);
            dispensePrescription($pdo, $rxId, (int)$user['user_id']);
            $success = "Prescription #{$rxId} dispensed and inventory updated.";
        } elseif ($action === 'add_batch') {
            $batchId = addInventoryBatch($pdo, $_POST, (int)$user['user_id']);
            $success = "Medication batch #{$batchId} added to inventory.";
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$pendingRx = listPendingPrescriptions($pdo);
$batches = listInventoryBatches($pdo);

renderHeader('Pharmacy & Inventory', $user, 'pharmacy');
?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

<div class="card">
  <h2>Pending E-Prescriptions</h2>
  <table>
    <thead>
      <tr>
        <th>Rx #</th><th>Patient</th><th>Medication</th><th>Dosage</th><th>Qty</th><th>Stock / Expiry</th><th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$pendingRx): ?>
        <tr><td colspan="7" style="color:#64748B;">No pending prescriptions.</td></tr>
      <?php endif; ?>
      <?php foreach ($pendingRx as $rx): ?>
        <tr>
          <td>#<?= (int)$rx['rx_id'] ?></td>
          <td><?= htmlspecialchars($rx['patient_name']) ?> (<?= htmlspecialchars($rx['pid']) ?>)</td>
          <td><?= htmlspecialchars($rx['drug_name']) ?> <?= htmlspecialchars($rx['strength']) ?></td>
          <td><?= htmlspecialchars($rx['route']) ?> · <?= htmlspecialchars($rx['frequency']) ?> · <?= htmlspecialchars($rx['duration']) ?></td>
          <td><?= (int)$rx['qty_prescribed'] ?></td>
          <td><?= (int)$rx['qty_on_hand'] ?> left (Exp: <?= htmlspecialchars($rx['expiry_date']) ?>)</td>
          <td>
            <form method="post" style="display:inline;">
              <input type="hidden" name="action" value="dispense">
              <input type="hidden" name="rx_id" value="<?= (int)$rx['rx_id'] ?>">
              <button type="submit" class="btn btn-primary">Dispense</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="card">
  <h2>Add Medication Batch</h2>
  <form method="post">
    <input type="hidden" name="action" value="add_batch">
    <div class="grid-3">
      <div class="form-group"><label>Drug Name</label><input type="text" name="drug_name" required></div>
      <div class="form-group"><label>Formulation</label><input type="text" name="formulation" placeholder="Tablet / Capsule" required></div>
      <div class="form-group"><label>Strength</label><input type="text" name="strength" placeholder="500mg" required></div>
      <div class="form-group"><label>Barcode</label><input type="text" name="barcode" required></div>
      <div class="form-group"><label>Expiry Date</label><input type="date" name="expiry_date" required></div>
      <div class="form-group"><label>Qty On Hand</label><input type="number" name="qty_on_hand" min="0" required></div>
      <div class="form-group"><label>Unit Price (GHS)</label><input type="number" step="0.01" name="unit_price" min="0" required></div>
    </div>
    <button type="submit" class="btn btn-primary">Add Batch</button>
  </form>
</div>

<div class="card">
  <h2>Inventory Batches</h2>
  <table>
    <thead>
      <tr><th>ID</th><th>Drug</th><th>Strength</th><th>Barcode</th><th>Expiry</th><th>Qty</th><th>Unit Price</th></tr>
    </thead>
    <tbody>
      <?php foreach ($batches as $b): ?>
        <tr>
          <td>#<?= (int)$b['batch_id'] ?></td>
          <td><?= htmlspecialchars($b['drug_name']) ?> (<?= htmlspecialchars($b['formulation']) ?>)</td>
          <td><?= htmlspecialchars($b['strength']) ?></td>
          <td><?= htmlspecialchars($b['barcode']) ?></td>
          <td><?= htmlspecialchars($b['expiry_date']) ?></td>
          <td><?= (int)$b['qty_on_hand'] ?></td>
          <td><?= number_format((float)$b['unit_price'], 2) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php renderFooter(); ?>
