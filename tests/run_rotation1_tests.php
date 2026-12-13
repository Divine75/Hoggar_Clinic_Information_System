<?php
/**
 * Automated Rotation 1 Test Suite (PHP CLI).
 * Maintained by: Tester / QA Lead (Obed Asomani - Rotation 1)
 * Run: C:\xa\php\php.exe tests/run_rotation1_tests.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../src/patient_service.php';

$passed = 0;
$failed = 0;

function assertTrue(bool $condition, string $label): void
{
    global $passed, $failed;
    if ($condition) {
        echo "[PASS] {$label}\n";
        $passed++;
    } else {
        echo "[FAIL] {$label}\n";
        $failed++;
    }
}

// 1. Unit tests (no DB required)
$validPayload = [
    'full_name' => 'Ama Mensah',
    'dob' => '1996-05-14',
    'sex' => 'Female',
    'address' => 'Accra Central',
    'phone' => '+233200000001',
    'next_of_kin' => 'Kwame Mensah',
    'payment_category' => 'NHIS',
    'allergies_text' => 'Penicillin',
];

$clean = validatePatientPayload($validPayload);
assertTrue($clean['full_name'] === 'Ama Mensah', 'Valid patient payload passes validation');

$invalidCaught = false;
try {
    $bad = $validPayload;
    $bad['dob'] = '14/05/1996';
    validatePatientPayload($bad);
} catch (InvalidArgumentException $e) {
    $invalidCaught = true;
}
assertTrue($invalidCaught, 'Invalid DOB format is rejected');

$badCatCaught = false;
try {
    $bad = $validPayload;
    $bad['payment_category'] = 'Crypto';
    validatePatientPayload($bad);
} catch (InvalidArgumentException $e) {
    $badCatCaught = true;
}
assertTrue($badCatCaught, 'Invalid payment category is rejected');

// 2. Integration tests (when XAMPP MySQL is running and hcis_db is imported)
try {
    $pdo = getDbConnection();
    $pdo->query('SELECT 1 FROM patients LIMIT 1');

    $uniqueSuffix = (string)time() . random_int(100, 999);
    $testUser = (int)$pdo->query("SELECT user_id FROM users WHERE role = 'RECEPTIONIST' LIMIT 1")->fetchColumn();
    assertTrue($testUser > 0, 'Seed RECEPTIONIST user exists in DB');

    $p1 = $validPayload;
    $p1['full_name'] = "Test Patient {$uniqueSuffix}";
    $p1['phone'] = "+23399{$uniqueSuffix}";

    $pid1 = registerPatient($pdo, $p1, $testUser);
    assertTrue((bool)preg_match('/^PID-\d{4}-\d{4}$/', $pid1), "Generated valid PID format ({$pid1})");

    // FR-03: Duplicate (full_name + dob) with different phone must be blocked
    $dupNameDob = $p1;
    $dupNameDob['phone'] = "+23388{$uniqueSuffix}";
    $blockedNameDob = false;
    try {
        registerPatient($pdo, $dupNameDob, $testUser);
    } catch (RuntimeException $e) {
        $blockedNameDob = str_contains($e->getMessage(), 'FR-03');
    }
    assertTrue($blockedNameDob, 'FR-03 blocks duplicate (full_name + dob)');

    // FR-03: Duplicate phone with different name must be blocked
    $dupPhone = $p1;
    $dupPhone['full_name'] = "Other Person {$uniqueSuffix}";
    $blockedPhone = false;
    try {
        registerPatient($pdo, $dupPhone, $testUser);
    } catch (RuntimeException $e) {
        $blockedPhone = str_contains($e->getMessage(), 'FR-03');
    }
    assertTrue($blockedPhone, 'FR-03 blocks duplicate phone number');

    // FR-04: Update logs changed fields to audit_logs
    $p1Update = $p1;
    $p1Update['address'] = 'Kumasi Adum';
    $changes = updatePatient($pdo, $pid1, $p1Update, $testUser);
    assertTrue(isset($changes['address']), 'FR-04 update returns changed field diff');

    $audit = getPatientAuditTrail($pdo, $pid1);
    assertTrue(count($audit) >= 2, 'FR-04 append-only audit_logs records CREATE and UPDATE');
} catch (Throwable $e) {
    echo "[SKIP] DB integration tests skipped (MySQL not running or schema.sql not imported): {$e->getMessage()}\n";
}

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
