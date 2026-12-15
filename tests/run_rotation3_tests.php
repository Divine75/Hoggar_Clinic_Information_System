<?php
/**
 * Rotation 3 Automated Verification Tests (Pharmacy Dispensing & Billing/Copay).
 * Run: C:\xa\php\php.exe tests/run_rotation3_tests.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../src/pharmacy_service.php';
require_once __DIR__ . '/../src/billing_service.php';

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

// 1. Pharmacy Dispense Eligibility
assertTrue(count(validateDispenseEligibility(20, 10, '2028-12-31')) === 0, 'Valid batch with sufficient stock and future expiry passes');
assertTrue(count(validateDispenseEligibility(5, 10, '2028-12-31')) === 1, 'Insufficient stock is rejected');
assertTrue(count(validateDispenseEligibility(20, 10, '2020-01-01')) === 1, 'Expired batch is rejected (FR-NEG-02)');

// 2. Copay Calculation
assertTrue(calculateCopay(50.00, 30.00, 'Self-Pay') === 80.00, 'Self-Pay copay is 100% (80.00)');
assertTrue(calculateCopay(50.00, 30.00, 'NHIS') === 16.00, 'NHIS copay is 20% (16.00)');
assertTrue(calculateCopay(50.00, 30.00, 'Private Insurance') === 8.00, 'Private Insurance copay is 10% (8.00)');

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
