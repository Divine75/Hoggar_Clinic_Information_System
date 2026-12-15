<?php
/**
 * Scheduling, Triage Vitals & Queue Flow Service (Rotation 2: FR-05, FR-06, FR-09, FR-NEG-03, DR-03).
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

const ALLOWED_APPOINTMENT_TRANSITIONS = [
    'SCHEDULED'     => ['CHECKED_IN'],
    'CHECKED_IN'    => ['WAITING_DOC'],
    'WAITING_DOC'   => ['IN_CONSULT'],
    'IN_CONSULT'    => ['PHARM_BILLING'],
    'PHARM_BILLING' => ['COMPLETED'],
    'COMPLETED'     => [],
];

function listDoctors(PDO $pdo): array
{
    return $pdo->query("SELECT user_id, full_name, email FROM users WHERE role = 'DOCTOR' AND is_active = 1 ORDER BY full_name")->fetchAll();
}

function listDoctorSchedules(PDO $pdo, ?int $doctorId = null): array
{
    $sql = "SELECT ds.*, u.full_name AS doctor_name
            FROM doctor_schedules ds
            JOIN users u ON u.user_id = ds.doctor_id";
    if ($doctorId !== null) {
        $stmt = $pdo->prepare($sql . ' WHERE ds.doctor_id = :doctor_id ORDER BY ds.day_of_week, ds.start_time');
        $stmt->execute([':doctor_id' => $doctorId]);
        return $stmt->fetchAll();
    }
    return $pdo->query($sql . ' ORDER BY u.full_name, ds.day_of_week, ds.start_time')->fetchAll();
}

function saveDoctorSchedule(PDO $pdo, int $doctorId, int $dayOfWeek, string $startTime, string $endTime, int $slotMinutes, int $actorId): int
{
    if ($dayOfWeek < 0 || $dayOfWeek > 6) {
        throw new InvalidArgumentException('Day of week must be between 0 (Sun) and 6 (Sat).');
    }
    if ($startTime >= $endTime) {
        throw new InvalidArgumentException('End time must be after start time.');
    }
    if ($slotMinutes < 5 || $slotMinutes > 120) {
        throw new InvalidArgumentException('Slot duration must be between 5 and 120 minutes.');
    }

    $stmt = $pdo->prepare(
        'INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, slot_minutes)
         VALUES (:doctor_id, :day_of_week, :start_time, :end_time, :slot_minutes)'
    );
    $stmt->execute([
        ':doctor_id'    => $doctorId,
        ':day_of_week'  => $dayOfWeek,
        ':start_time'   => $startTime,
        ':end_time'     => $endTime,
        ':slot_minutes' => $slotMinutes,
    ]);
    $id = (int)$pdo->lastInsertId();
    recordAuditLog($pdo, $actorId, 'CREATE', 'doctor_schedules', (string)$id, [
        'doctor_id' => $doctorId, 'day_of_week' => $dayOfWeek, 'start_time' => $startTime, 'end_time' => $endTime,
    ]);
    return $id;
}

function bookAppointment(PDO $pdo, string $pid, int $doctorId, string $slotStart, int $slotMinutes, int $actorId): int
{
    $startDt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $slotStart)
        ?: DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $slotStart);
    if (!$startDt) {
        throw new InvalidArgumentException('Invalid appointment start date/time.');
    }
    $endDt = $startDt->modify('+' . max(5, $slotMinutes) . ' minutes');
    $startStr = $startDt->format('Y-m-d H:i:s');
    $endStr = $endDt->format('Y-m-d H:i:s');

    // Prevent double-booking (FR-NEG-03)
    $dup = $pdo->prepare('SELECT appointment_id FROM appointments WHERE doctor_id = :doc AND slot_start = :slot LIMIT 1');
    $dup->execute([':doc' => $doctorId, ':slot' => $startStr]);
    if ($dup->fetch()) {
        throw new RuntimeException('Selected doctor slot is already booked.');
    }

    $stmt = $pdo->prepare(
        "INSERT INTO appointments (pid, doctor_id, slot_start, slot_end, status)
         VALUES (:pid, :doctor_id, :slot_start, :slot_end, 'SCHEDULED')"
    );
    $stmt->execute([
        ':pid'        => $pid,
        ':doctor_id'  => $doctorId,
        ':slot_start' => $startStr,
        ':slot_end'   => $endStr,
    ]);
    $apptId = (int)$pdo->lastInsertId();
    recordAuditLog($pdo, $actorId, 'CREATE', 'appointments', (string)$apptId, [
        'pid' => $pid, 'doctor_id' => $doctorId, 'slot_start' => $startStr, 'status' => 'SCHEDULED',
    ]);
    return $apptId;
}

function listAppointments(PDO $pdo, ?string $statusFilter = null): array
{
    $sql = "SELECT a.*, p.full_name AS patient_name, p.phone AS patient_phone, u.full_name AS doctor_name
            FROM appointments a
            JOIN patients p ON p.pid = a.pid
            JOIN users u ON u.user_id = a.doctor_id";
    if ($statusFilter !== null && $statusFilter !== '') {
        $stmt = $pdo->prepare($sql . ' WHERE a.status = :status ORDER BY a.slot_start ASC');
        $stmt->execute([':status' => $statusFilter]);
        return $stmt->fetchAll();
    }
    return $pdo->query($sql . ' ORDER BY a.slot_start DESC LIMIT 100')->fetchAll();
}

function updateAppointmentStatus(PDO $pdo, int $appointmentId, string $newStatus, int $actorId): void
{
    $stmt = $pdo->prepare('SELECT status FROM appointments WHERE appointment_id = :id');
    $stmt->execute([':id' => $appointmentId]);
    $current = $stmt->fetchColumn();
    if (!$current) {
        throw new RuntimeException('Appointment not found.');
    }
    $allowed = ALLOWED_APPOINTMENT_TRANSITIONS[$current] ?? [];
    if (!in_array($newStatus, $allowed, true)) {
        throw new RuntimeException("Invalid status transition from {$current} to {$newStatus}.");
    }

    $upd = $pdo->prepare('UPDATE appointments SET status = :status WHERE appointment_id = :id');
    $upd->execute([':status' => $newStatus, ':id' => $appointmentId]);
    recordAuditLog($pdo, $actorId, 'UPDATE', 'appointments', (string)$appointmentId, [
        'from' => $current, 'to' => $newStatus,
    ]);
}

function calculateBmi(float $weightKg, float $heightCm): float
{
    if ($weightKg <= 0 || $heightCm <= 0) {
        throw new InvalidArgumentException('Weight and height must be positive numbers.');
    }
    $heightM = $heightCm / 100.0;
    return round($weightKg / ($heightM * $heightM), 2);
}

function validateVitals(array $data): array
{
    $errors = [];
    $bp = trim((string)($data['bp'] ?? ''));
    if ($bp === '' || !preg_match('/^\d{2,3}\/\d{2,3}$/', $bp)) {
        $errors[] = 'Blood pressure must be in systolic/diastolic format (e.g., 120/80).';
    }
    $pulse = (int)($data['pulse'] ?? 0);
    if ($pulse < 30 || $pulse > 220) {
        $errors[] = 'Pulse must be between 30 and 220 bpm.';
    }
    $temp = (float)($data['temp'] ?? 0);
    if ($temp < 30.0 || $temp > 43.0) {
        $errors[] = 'Temperature must be between 30.0 and 43.0 °C.';
    }
    $resp = (int)($data['resp_rate'] ?? 0);
    if ($resp < 6 || $resp > 60) {
        $errors[] = 'Respiratory rate must be between 6 and 60 breaths/min.';
    }
    $spo2 = (int)($data['spo2'] ?? 0);
    if ($spo2 < 50 || $spo2 > 100) {
        $errors[] = 'SpO2 must be between 50 and 100%.';
    }
    $weight = (float)($data['weight_kg'] ?? 0);
    $height = (float)($data['height_cm'] ?? 0);
    if ($weight <= 0 || $height <= 0) {
        $errors[] = 'Weight (kg) and Height (cm) must be greater than 0.';
    }
    return $errors;
}

function recordTriageVitals(PDO $pdo, int $appointmentId, int $nurseId, array $data): int
{
    $errors = validateVitals($data);
    if ($errors) {
        throw new InvalidArgumentException(implode(' ', $errors));
    }

    $weight = (float)$data['weight_kg'];
    $height = (float)$data['height_cm'];
    $bmi = calculateBmi($weight, $height);

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO triage_vitals (appointment_id, nurse_id, bp, pulse, temp, resp_rate, spo2, weight_kg, height_cm, bmi)
             VALUES (:appt_id, :nurse_id, :bp, :pulse, :temp, :resp_rate, :spo2, :weight_kg, :height_cm, :bmi)'
        );
        $stmt->execute([
            ':appt_id'   => $appointmentId,
            ':nurse_id'  => $nurseId,
            ':bp'        => trim((string)$data['bp']),
            ':pulse'     => (int)$data['pulse'],
            ':temp'      => (float)$data['temp'],
            ':resp_rate' => (int)$data['resp_rate'],
            ':spo2'      => (int)$data['spo2'],
            ':weight_kg' => $weight,
            ':height_cm' => $height,
            ':bmi'       => $bmi,
        ]);
        $vitalId = (int)$pdo->lastInsertId();

        updateAppointmentStatus($pdo, $appointmentId, 'WAITING_DOC', $nurseId);
        recordAuditLog($pdo, $nurseId, 'CREATE', 'triage_vitals', (string)$vitalId, [
            'appointment_id' => $appointmentId, 'bmi' => $bmi,
        ]);
        $pdo->commit();
        return $vitalId;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function getVitalsByAppointment(PDO $pdo, int $appointmentId): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM triage_vitals WHERE appointment_id = :id LIMIT 1');
    $stmt->execute([':id' => $appointmentId]);
    $row = $stmt->fetch();
    return $row ?: null;
}
