<?php
/**
 * Billing, Invoicing & Payment Sandbox Service (Rotation 3: FR-21..24, FR-NEG-05).
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/scheduling_service.php';

function calculateCopay(float $consultationFee, float $medicationTotal, string $paymentCategory): float
{
    $gross = max(0.0, $consultationFee) + max(0.0, $medicationTotal);
    return match ($paymentCategory) {
        'NHIS'              => round($gross * 0.20, 2),
        'Private Insurance' => round($gross * 0.10, 2),
        default             => round($gross, 2),
    };
}

function generateOrGetInvoice(PDO $pdo, int $appointmentId, float $consultationFee = 50.00): array
{
    $existing = $pdo->prepare('SELECT * FROM invoices_and_payments WHERE appointment_id = :id LIMIT 1');
    $existing->execute([':id' => $appointmentId]);
    $row = $existing->fetch();
    if ($row) {
        return $row;
    }

    $apptStmt = $pdo->prepare(
        'SELECT a.appointment_id, p.payment_category
         FROM appointments a
         JOIN patients p ON p.pid = a.pid
         WHERE a.appointment_id = :id LIMIT 1'
    );
    $apptStmt->execute([':id' => $appointmentId]);
    $appt = $apptStmt->fetch();
    if (!$appt) {
        throw new RuntimeException('Appointment not found.');
    }

    $medStmt = $pdo->prepare(
        'SELECT COALESCE(SUM(pr.qty_prescribed * ib.unit_price), 0)
         FROM consultations c
         JOIN prescriptions pr ON pr.consultation_id = c.consultation_id
         JOIN inventory_batches ib ON ib.batch_id = pr.batch_id
         WHERE c.appointment_id = :id'
    );
    $medStmt->execute([':id' => $appointmentId]);
    $medTotal = (float)$medStmt->fetchColumn();
    $copay = calculateCopay($consultationFee, $medTotal, (string)$appt['payment_category']);

    $ins = $pdo->prepare(
        "INSERT INTO invoices_and_payments (appointment_id, consultation_fee, medication_total, copay_amount, status)
         VALUES (:appt_id, :cfee, :mtot, :copay, 'UNPAID')"
    );
    $ins->execute([
        ':appt_id' => $appointmentId,
        ':cfee'    => $consultationFee,
        ':mtot'    => $medTotal,
        ':copay'   => $copay,
    ]);

    $existing->execute([':id' => $appointmentId]);
    return $existing->fetch();
}

function listInvoices(PDO $pdo): array
{
    return $pdo->query(
        'SELECT inv.*, a.pid, p.full_name AS patient_name, p.payment_category
         FROM invoices_and_payments inv
         JOIN appointments a ON a.appointment_id = inv.appointment_id
         JOIN patients p ON p.pid = a.pid
         ORDER BY inv.invoice_id DESC LIMIT 100'
    )->fetchAll();
}

function processSandboxPayment(PDO $pdo, int $invoiceId, string $paymentMethod, int $actorId): string
{
    if (!in_array($paymentMethod, ['Cash', 'Card', 'MoMo'], true)) {
        throw new InvalidArgumentException('Payment method must be Cash, Card, or MoMo.');
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT * FROM invoices_and_payments WHERE invoice_id = :id FOR UPDATE');
        $stmt->execute([':id' => $invoiceId]);
        $inv = $stmt->fetch();
        if (!$inv) {
            throw new RuntimeException('Invoice not found.');
        }
        if ($inv['status'] === 'PAID') {
            throw new RuntimeException('Invoice is already paid.');
        }

        $txRef = 'SBX-' . strtoupper(bin2hex(random_bytes(5)));
        $receiptNo = 'RCP-' . date('Ymd') . '-' . str_pad((string)$invoiceId, 4, '0', STR_PAD_LEFT);

        $upd = $pdo->prepare(
            "UPDATE invoices_and_payments
             SET payment_method = :method, external_tx_ref = :tx, receipt_number = :rcp, status = 'PAID', paid_at = NOW()
             WHERE invoice_id = :id"
        );
        $upd->execute([
            ':method' => $paymentMethod,
            ':tx'     => $txRef,
            ':rcp'    => $receiptNo,
            ':id'     => $invoiceId,
        ]);

        // Transition appointment to COMPLETED if currently in PHARM_BILLING
        $apptId = (int)$inv['appointment_id'];
        $statusStmt = $pdo->prepare('SELECT status FROM appointments WHERE appointment_id = :id');
        $statusStmt->execute([':id' => $apptId]);
        if ($statusStmt->fetchColumn() === 'PHARM_BILLING') {
            updateAppointmentStatus($pdo, $apptId, 'COMPLETED', $actorId);
        }

        recordAuditLog($pdo, $actorId, 'UPDATE', 'invoices_and_payments', (string)$invoiceId, [
            'status'         => 'PAID',
            'payment_method' => $paymentMethod,
            'receipt_number' => $receiptNo,
        ]);
        $pdo->commit();
        return $receiptNo;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
