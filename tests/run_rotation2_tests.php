<?php
/**
 * Rotation 2 Automated Verification Tests (Scheduling, Triage Vitals, Consultation).
 * Run: C:\xa\php\php.exe tests/run_rotation2_tests.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../src/scheduling_service.php';
require_once __DIR__ . '/../src/consultation_service.php';

$passed = 0;
$failed = 0;

function assertTrue(bool $cond, string $label): void
{
    global $passed, $failed;
    if ($cond) {
        echo "[PASS] {$label}\n";
        $passed++;
    } else {
        echo "[FAIL] {$label}\n";
        $failed++;
    }
}

// 1. BMI Calculation
assertTrue(calculateBmi(70.0, 175.0) === 22.86, 'BMI calculation returns 22.86 for 70kg / 175cm');

// 2. Vitals Validation
$validVitals = [
    'bp' => '120/80', 'pulse' => 72, 'temp' => 36.8,
    'resp_rate' => 16, 'spo2' => 98, 'weight_kg' => 70, 'height_cm' => 175,
];
assertTrue(count(validateVitals($validVitals)) === 0, 'Valid triage vitals pass validation');

$badVitals = $validVitals;
$badVitals['bp'] = 'invalid';
$badVitals['spo2'] = 105;
assertTrue(count(validateVitals($badVitals)) === 2, 'Invalid BP and SpO2 are rejected');

// 3. Consultation Validation
$validConsult = ['chief_complaint' => 'Fever', 'hpi' => '2 days of fever', 'primary_icd10' => 'R50.9'];
assertTrue(count(validateConsultationPayload($validConsult)) === 0, 'Valid consultation payload passes validation');
assertTrue(count(validateConsultationPayload([])) === 3, 'Empty consultation payload is rejected with 3 errors');

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
