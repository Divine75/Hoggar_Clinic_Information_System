<?php
/**
 * Clinical Consultation, ICD-10 Coding & E-Prescription Service (Rotation 2: FR-11, FR-12, DR-01).
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/scheduling_service.php';

function listIcd10Codes(PDO $pdo, string $query = ''): array
{
    $q = trim($query);
    if ($q === '') {
        return $pdo->query('SELECT * FROM icd10_codes ORDER BY code ASC LIMIT 100')->fetchAll();
    }
    $stmt = $pdo->prepare(
        'SELECT * FROM icd10_codes WHERE code LIKE :q OR description LIKE :q OR category LIKE :q ORDER BY code ASC LIMIT 50'
    );
    $stmt->execute([':q' => '%' . $q . '%']);
    return $stmt->fetchAll();
}

function listAvailableBatches(PDO $pdo): array
{
    return $pdo->query(
        'SELECT batch_id, drug_name, formulation, strength, qty_on_hand, unit_price, expiry_date
         FROM inventory_batches
         WHERE qty_on_hand > 0 AND expiry_date > CURDATE()
         ORDER BY drug_name ASC, expiry_date ASC'
    )->fetchAll();
}

function validateConsultationPayload(array $data): array
{
    $errors = [];
    if (trim((string)($data['chief_complaint'] ?? '')) === '') {
        $errors[] = 'Chief complaint is required.';
    }
    if (trim((string)($data['hpi'] ?? '')) === '') {
        $errors[] = 'History of present illness (HPI) is required.';
    }
    if (trim((string)($data['primary_icd10'] ?? '')) === '') {
        $errors[] = 'Primary ICD-10 diagnosis code is required.';
    }
    return $errors;
}

function saveConsultation(PDO $pdo, int $appointmentId, int $doctorId, array $data, array $prescriptions = []): int
{
    $errors = validateConsultationPayload($data);
    if ($errors) {
        throw new InvalidArgumentException(implode(' ', $errors));
    }

    $secondary = trim((string)($data['secondary_icd10'] ?? ''));
    $secondaryVal = $secondary !== '' ? $secondary : null;

    $pdo->beginTransaction();
    try {
        // Ensure appointment is in WAITING_DOC or IN_CONSULT before signing
        $apptStmt = $pdo->prepare('SELECT status FROM appointments WHERE appointment_id = :id');
        $apptStmt->execute([':id' => $appointmentId]);
        $status = $apptStmt->fetchColumn();
        if ($status === 'WAITING_DOC') {
            updateAppointmentStatus($pdo, $appointmentId, 'IN_CONSULT', $doctorId);
        } elseif ($status !== 'IN_CONSULT') {
            throw new RuntimeException("Appointment must be WAITING_DOC or IN_CONSULT (current: {$status}).");
        }

        $stmt = $pdo->prepare(
            'INSERT INTO consultations (appointment_id, doctor_id, chief_complaint, hpi, physical_findings, primary_icd10, secondary_icd10, signed_at)
             VALUES (:appt_id, :doc_id, :cc, :hpi, :findings, :icd1, :icd2, NOW())'
        );
        $stmt->execute([
            ':appt_id'  => $appointmentId,
            ':doc_id'   => $doctorId,
            ':cc'       => trim((string)$data['chief_complaint']),
            ':hpi'      => trim((string)$data['hpi']),
            ':findings' => trim((string)($data['physical_findings'] ?? '')) ?: null,
            ':icd1'     => trim((string)$data['primary_icd10']),
            ':icd2'     => $secondaryVal,
        ]);
        $consultId = (int)$pdo->lastInsertId();

        $rxStmt = $pdo->prepare(
            "INSERT INTO prescriptions (consultation_id, batch_id, route, frequency, duration, instructions, qty_prescribed, dispensed_status)
             VALUES (:cid, :bid, :route, :freq, :dur, :inst, :qty, 'PENDING')"
        );
        foreach ($prescriptions as $rx) {
            $batchId = (int)($rx['batch_id'] ?? 0);
            $qty = (int)($rx['qty_prescribed'] ?? 0);
            if ($batchId <= 0 || $qty <= 0) {
                continue;
            }
            $rxStmt->execute([
                ':cid'   => $consultId,
                ':bid'   => $batchId,
                ':route' => trim((string)($rx['route'] ?? 'Oral')),
                ':freq'  => trim((string)($rx['frequency'] ?? 'BD')),
                ':dur'   => trim((string)($rx['duration'] ?? '5 days')),
                ':inst'  => trim((string)($rx['instructions'] ?? '')) ?: null,
                ':qty'   => $qty,
            ]);
        }

        updateAppointmentStatus($pdo, $appointmentId, 'PHARM_BILLING', $doctorId);
        recordAuditLog($pdo, $doctorId, 'CREATE', 'consultations', (string)$consultId, [
            'appointment_id' => $appointmentId,
            'primary_icd10'  => trim((string)$data['primary_icd10']),
            'rx_count'       => count($prescriptions),
        ]);

        $pdo->commit();
        return $consultId;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function getConsultationByAppointment(PDO $pdo, int $appointmentId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT c.*, icd.description AS primary_icd10_desc
         FROM consultations c
         LEFT JOIN icd10_codes icd ON icd.code = c.primary_icd10
         WHERE c.appointment_id = :id LIMIT 1'
    );
    $stmt->execute([':id' => $appointmentId]);
    $row = $stmt->fetch();
    return $row ?: null;
}
