<?php
/**
 * Billing, Invoicing & Payment Sandbox (Rotation 3: FR-21..24, FR-NEG-05).
 */

declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/layout.php';
require_once __DIR__ . '/../src/scheduling_service.php';
require_once __DIR__ . '/../src/billing_service.php';

$user = requireRole(['ADMIN', 'BILLING', 'DOCTOR']);
$pdo = getDbConnection();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'generate') {
            $apptId = (int)($_POST['appointment_id'] ?? 0);
            $inv = generateOrGetInvoice($pdo, $apptId);
            $success = "Invoice #{$inv['invoice_id']} ready (Copay: " . number_format((float)$inv['copay_amount'], 2) . ").";
        } elseif ($action === 'pay') {
            $invoiceId = (int)($_POST['invoice_id'] ?? 0);
            $method = (string)($_POST['payment_method'] ?? 'Cash');
            $receipt = processSandboxPayment($pdo, $invoiceId, $method, (int)$user['user_id']);
            $success = "Payment recorded! Receipt: {$receipt}";
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$readyForBilling = listAppointments($pdo, 'PHARM_BILLING');
$invoices = listInvoices($pdo);

renderHeader('Billing & Payment Sandbox', $user, 'billing');
?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

<div class="card">
  <h2>Generate Invoice</h2>
  <form method="post">
    <input type="hidden" name="action" value="generate">
    <div class="form-group">
      <label>Appointment in Pharmacy/Billing Queue</label>
      <select name="appointment_id" required>
        <option value="">-- Select Appointment --</option>
        <?php foreach ($readyForBilling as $a): ?>
          <option value="<?= (int)$a['appointment_id'] ?>">
            #<?= (int)$a['appointment_id'] ?> — <?= htmlspecialchars($a['patient_name']) ?> (<?= htmlspecialchars($a['pid']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-primary">Generate / Load Invoice</button>
  </form>
</div>

<div class="card">
  <h2>Invoices &amp; Sandbox Payments</h2>
  <table>
    <thead>
      <tr>
        <th>Invoice #</th><th>Patient</th><th>Category</th><th>Consult</th><th>Meds</th><th>Copay</th><th>Status / Receipt</th><th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$invoices): ?>
        <tr><td colspan="8" style="color:#64748B;">No invoices generated yet.</td></tr>
      <?php endif; ?>
      <?php foreach ($invoices as $inv): ?>
        <tr>
          <td>#<?= (int)$inv['invoice_id'] ?></td>
          <td><?= htmlspecialchars($inv['patient_name']) ?> (<?= htmlspecialchars($inv['pid']) ?>)</td>
          <td><?= htmlspecialchars($inv['payment_category']) ?></td>
          <td><?= number_format((float)$inv['consultation_fee'], 2) ?></td>
          <td><?= number_format((float)$inv['medication_total'], 2) ?></td>
          <td><strong><?= number_format((float)$inv['copay_amount'], 2) ?></strong></td>
          <td>
            <span class="badge"><?= htmlspecialchars($inv['status']) ?></span>
            <?php if ($inv['receipt_number']): ?>
              <div style="font-size:0.8rem;color:#0D9488;"><?= htmlspecialchars($inv['receipt_number']) ?> (<?= htmlspecialchars($inv['payment_method']) ?>)</div>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($inv['status'] === 'UNPAID'): ?>
              <form method="post" style="display:inline-flex;gap:0.4rem;align-items:center;">
                <input type="hidden" name="action" value="pay">
                <input type="hidden" name="invoice_id" value="<?= (int)$inv['invoice_id'] ?>">
                <select name="payment_method" style="width:auto;">
                  <option value="Cash">Cash</option>
                  <option value="Card">Card</option>
                  <option value="MoMo">MoMo</option>
                </select>
                <button type="submit" class="btn btn-primary">Pay (Sandbox)</button>
              </form>
            <?php else: ?>
              <span style="color:#64748B;">Paid</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php renderFooter(); ?>
