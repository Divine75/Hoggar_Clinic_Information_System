<?php
/**
 * Feature 1: Patient Registration, Deduplication & Audit Trail
 * Traceability: UR-01, UR-02, FR-01..FR-04, FR-NEG-04
 * Maintained by: Backend & DB Lead (Salifu Hafsah - Rotation 1)
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/**
 * Generates a sequential PID-YYYY-XXXX identifier inside a transaction.
 */
function generatePatientId(PDO $pdo, ?string $year = null): string
{
    $yr = $year ?? date('Y');
    $prefix = "PID-{$yr}-";

    $stmt = $pdo->prepare('SELECT pid FROM patients WHERE pid LIKE :prefix ORDER BY pid DESC LIMIT 1 FOR UPDATE');
    $stmt->execute([':prefix' => $prefix . '%']);
    $lastPid = $stmt->fetchColumn();

    $nextNum = 1;
    if (is_string($lastPid) && preg_match('/^PID-\d{4}-(\d{4})$/', $lastPid, $matches)) {
        $nextNum = ((int)$matches[1]) + 1;
    }

    return $prefix . str_pad((string)$nextNum, 4, '0', STR_PAD_LEFT);
}

/**
 * Validates required patient fields and returns normalized data or throws InvalidArgumentException.
 */
function validatePatientPayload(array $input): array
{
    $required = ['full_name', 'dob', 'sex', 'address', 'phone', 'next_of_kin', 'payment_category'];
    $clean = [];

    foreach ($required as $field) {
        $val = trim((string)($input[$field] ?? ''));
        if ($val === '') {
            throw new InvalidArgumentException("Missing required field: {$field}");
        }
        $clean[$field] = $val;
    }

    $allowedSex = ['Male', 'Female', 'Other'];
    if (!in_array($clean['sex'], $allowedSex, true)) {
        throw new InvalidArgumentException('Invalid sex selection.');
    }

    $allowedCategories = ['Self-Pay', 'NHIS', 'Private Insurance'];
    if (!in_array($clean['payment_category'], $allowedCategories, true)) {
        throw new InvalidArgumentException('Invalid payment category.');
    }

    $dt = DateTime::createFromFormat('Y-m-d', $clean['dob']);
    if (!$dt || $dt->format('Y-m-d') !== $clean['dob']) {
        throw new InvalidArgumentException('Date of birth must be in YYYY-MM-DD format.');
    }

    $clean['allergies_text'] = trim((string)($input['allergies_text'] ?? ''));

    return $clean;
}

/**
 * Checks FR-03 duplicate rules: (full_name + dob) OR phone.
 */
function findDuplicatePatient(PDO $pdo, string $fullName, string $dob, string $phone, ?string $excludePid = null): ?array
{
    $sql = 'SELECT pid, full_name, dob, phone FROM patients
            WHERE ((LOWER(full_name) = LOWER(:full_name) AND dob = :dob) OR phone = :phone)';
    $params = [
        ':full_name' => $fullName,
        ':dob'       => $dob,
        ':phone'     => $phone,
    ];

    if ($excludePid !== null) {
        $sql .= ' AND pid <> :exclude_pid';
        $params[':exclude_pid'] = $excludePid;
    }

    $sql .= ' LIMIT 1';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();

    return $row ?: null;
}

/**
 * Registers a new patient atomically with deduplication (FR-03) and audit logging (FR-04).
 */
function registerPatient(PDO $pdo, array $input, int $actorUserId): string
{
    $data = validatePatientPayload($input);

    $pdo->beginTransaction();
    try {
        $dup = findDuplicatePatient($pdo, $data['full_name'], $data['dob'], $data['phone']);
        if ($dup !== null) {
            throw new RuntimeException(
                "Duplicate patient blocked (FR-03): matches existing PID {$dup['pid']} ({$dup['full_name']}, {$dup['phone']})."
            );
        }

        $pid = generatePatientId($pdo);

        $stmt = $pdo->prepare(
            'INSERT INTO patients (pid, full_name, dob, sex, address, phone, next_of_kin, payment_category, allergies_text, created_by)
             VALUES (:pid, :full_name, :dob, :sex, :address, :phone, :next_of_kin, :payment_category, :allergies_text, :created_by)'
        );
        $stmt->execute([
            ':pid'              => $pid,
            ':full_name'        => $data['full_name'],
            ':dob'              => $data['dob'],
            ':sex'              => $data['sex'],
            ':address'          => $data['address'],
            ':phone'            => $data['phone'],
            ':next_of_kin'      => $data['next_of_kin'],
            ':payment_category' => $data['payment_category'],
            ':allergies_text'   => $data['allergies_text'] !== '' ? $data['allergies_text'] : null,
            ':created_by'       => $actorUserId,
        ]);

        recordAuditLog($pdo, $actorUserId, 'CREATE', 'patients', $pid, $data);

        $pdo->commit();
        return $pid;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Updates an existing patient profile and records changed fields in append-only audit_logs (FR-04).
 * Hard deletes are prohibited (FR-NEG-04).
 */
function updatePatient(PDO $pdo, string $pid, array $input, int $actorUserId): array
{
    $data = validatePatientPayload($input);

    $pdo->beginTransaction();
    try {
        $existingStmt = $pdo->prepare('SELECT * FROM patients WHERE pid = :pid LIMIT 1 FOR UPDATE');
        $existingStmt->execute([':pid' => $pid]);
        $existing = $existingStmt->fetch();

        if (!$existing) {
            throw new RuntimeException("Patient {$pid} not found.");
        }

        $dup = findDuplicatePatient($pdo, $data['full_name'], $data['dob'], $data['phone'], $pid);
        if ($dup !== null) {
            throw new RuntimeException(
                "Duplicate patient blocked (FR-03): conflicts with existing PID {$dup['pid']}."
            );
        }

        $changes = [];
        foreach ($data as $field => $newValue) {
            $oldValue = (string)($existing[$field] ?? '');
            if ($oldValue !== $newValue) {
                $changes[$field] = ['old' => $oldValue, 'new' => $newValue];
            }
        }

        $upd = $pdo->prepare(
            'UPDATE patients
             SET full_name = :full_name, dob = :dob, sex = :sex, address = :address,
                 phone = :phone, next_of_kin = :next_of_kin, payment_category = :payment_category,
                 allergies_text = :allergies_text
             WHERE pid = :pid'
        );
        $upd->execute([
            ':pid'              => $pid,
            ':full_name'        => $data['full_name'],
            ':dob'              => $data['dob'],
            ':sex'              => $data['sex'],
            ':address'          => $data['address'],
            ':phone'            => $data['phone'],
            ':next_of_kin'      => $data['next_of_kin'],
            ':payment_category' => $data['payment_category'],
            ':allergies_text'   => $data['allergies_text'] !== '' ? $data['allergies_text'] : null,
        ]);

        if (!empty($changes)) {
            recordAuditLog($pdo, $actorUserId, 'UPDATE', 'patients', $pid, $changes);
        }

        $pdo->commit();
        return $changes;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function searchPatients(PDO $pdo, string $query = ''): array
{
    $q = trim($query);
    if ($q === '') {
        $stmt = $pdo->query('SELECT * FROM patients ORDER BY created_at DESC LIMIT 50');
        return $stmt->fetchAll();
    }

    $like = '%' . $q . '%';
    $stmt = $pdo->prepare(
        'SELECT * FROM patients
         WHERE pid LIKE :q1 OR full_name LIKE :q2 OR phone LIKE :q3
         ORDER BY created_at DESC LIMIT 50'
    );
    $stmt->execute([':q1' => $like, ':q2' => $like, ':q3' => $like]);
    return $stmt->fetchAll();
}

function getPatientAuditTrail(PDO $pdo, string $pid): array
{
    $stmt = $pdo->prepare(
        'SELECT a.*, u.full_name AS actor_name, u.role AS actor_role
         FROM audit_logs a
         LEFT JOIN users u ON a.user_id = u.user_id
         WHERE a.table_name = "patients" AND a.record_id = :pid
         ORDER BY a.created_at DESC, a.log_id DESC'
    );
    $stmt->execute([':pid' => $pid]);
    return $stmt->fetchAll();
}
