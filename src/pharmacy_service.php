<?php
/**
 * Pharmacy Inventory & E-Prescription Dispensing Service (Rotation 3: FR-17..20, FR-NEG-02).
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function listInventoryBatches(PDO $pdo): array
{
    return $pdo->query(
        'SELECT * FROM inventory_batches ORDER BY drug_name ASC, expiry_date ASC'
    )->fetchAll();
}

function addInventoryBatch(PDO $pdo, array $data, int $actorId): int
{
    $drugName = trim((string)($data['drug_name'] ?? ''));
    $formulation = trim((string)($data['formulation'] ?? ''));
    $strength = trim((string)($data['strength'] ?? ''));
    $barcode = trim((string)($data['barcode'] ?? ''));
    $expiryDate = trim((string)($data['expiry_date'] ?? ''));
    $qty = (int)($data['qty_on_hand'] ?? 0);
    $unitPrice = (float)($data['unit_price'] ?? 0);

    if ($drugName === '' || $formulation === '' || $strength === '' || $barcode === '' || $expiryDate === '') {
        throw new InvalidArgumentException('All medication batch fields are required.');
    }
    if ($qty < 0 || $unitPrice < 0) {
        throw new InvalidArgumentException('Quantity and unit price must be non-negative.');
    }

    $stmt = $pdo->prepare(
        'INSERT INTO inventory_batches (drug_name, formulation, strength, barcode, expiry_date, qty_on_hand, unit_price)
         VALUES (:drug, :form, :strength, :barcode, :expiry, :qty, :price)'
    );
    $stmt->execute([
        ':drug'     => $drugName,
        ':form'     => $formulation,
        ':strength' => $strength,
        ':barcode'  => $barcode,
        ':expiry'   => $expiryDate,
        ':qty'      => $qty,
        ':price'    => $unitPrice,
    ]);
    $batchId = (int)$pdo->lastInsertId();
    recordAuditLog($pdo, $actorId, 'CREATE', 'inventory_batches', (string)$batchId, [
        'drug_name' => $drugName, 'barcode' => $barcode, 'qty_on_hand' => $qty,
    ]);
    return $batchId;
}

function listPendingPrescriptions(PDO $pdo): array
{
    return $pdo->query(
        "SELECT pr.*, ib.drug_name, ib.strength, ib.qty_on_hand, ib.expiry_date, ib.unit_price,
                c.appointment_id, p.pid, p.full_name AS patient_name
         FROM prescriptions pr
         JOIN inventory_batches ib ON ib.batch_id = pr.batch_id
         JOIN consultations c ON c.consultation_id = pr.consultation_id
         JOIN appointments a ON a.appointment_id = c.appointment_id
         JOIN patients p ON p.pid = a.pid
         WHERE pr.dispensed_status = 'PENDING'
         ORDER BY pr.rx_id ASC"
    )->fetchAll();
}

function validateDispenseEligibility(int $qtyOnHand, int $qtyPrescribed, string $expiryDate): array
{
    $errors = [];
    if ($qtyPrescribed <= 0) {
        $errors[] = 'Prescribed quantity must be positive.';
    }
    if ($qtyOnHand < $qtyPrescribed) {
        $errors[] = 'Insufficient stock on hand for this batch.';
    }
    if ($expiryDate <= date('Y-m-d')) {
        $errors[] = 'Cannot dispense from an expired medication batch (FR-NEG-02).';
    }
    return $errors;
}

function dispensePrescription(PDO $pdo, int $rxId, int $pharmacistId): void
{
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            "SELECT pr.rx_id, pr.batch_id, pr.qty_prescribed, pr.dispensed_status,
                    ib.qty_on_hand, ib.expiry_date
             FROM prescriptions pr
             JOIN inventory_batches ib ON ib.batch_id = pr.batch_id
             WHERE pr.rx_id = :rx_id FOR UPDATE"
        );
        $stmt->execute([':rx_id' => $rxId]);
        $rx = $stmt->fetch();
        if (!$rx) {
            throw new RuntimeException('Prescription not found.');
        }
        if ($rx['dispensed_status'] === 'DISPENSED') {
            throw new RuntimeException('Prescription has already been dispensed.');
        }

        $errors = validateDispenseEligibility((int)$rx['qty_on_hand'], (int)$rx['qty_prescribed'], (string)$rx['expiry_date']);
        if ($errors) {
            throw new RuntimeException(implode(' ', $errors));
        }

        $updBatch = $pdo->prepare('UPDATE inventory_batches SET qty_on_hand = qty_on_hand - :qty WHERE batch_id = :bid');
        $updBatch->execute([':qty' => (int)$rx['qty_prescribed'], ':bid' => (int)$rx['batch_id']]);

        $updRx = $pdo->prepare("UPDATE prescriptions SET dispensed_status = 'DISPENSED', dispensed_by = :uid, dispensed_at = NOW() WHERE rx_id = :rx_id");
        $updRx->execute([':uid' => $pharmacistId, ':rx_id' => $rxId]);

        recordAuditLog($pdo, $pharmacistId, 'UPDATE', 'prescriptions', (string)$rxId, [
            'dispensed_status' => 'DISPENSED',
            'qty_deducted'     => (int)$rx['qty_prescribed'],
        ]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
