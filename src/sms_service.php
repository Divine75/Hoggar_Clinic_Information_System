<?php
/**
 * External SMS Notification Integration (Rotation 2).
 * Supports configurable HTTP gateway or local sandbox log for offline/XAMPP environments.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function sendSmsNotification(PDO $pdo, string $phone, string $message, int $actorId, string $contextId = 'SMS'): array
{
    $cleanPhone = trim($phone);
    $cleanMsg = trim($message);
    if ($cleanPhone === '' || $cleanMsg === '') {
        throw new InvalidArgumentException('Phone number and message are required for SMS.');
    }

    $gatewayUrl = getenv('HCIS_SMS_GATEWAY_URL') ?: '';
    $status = 'SANDBOX_LOGGED';
    $providerRef = 'SIM-' . strtoupper(bin2hex(random_bytes(4)));

    if ($gatewayUrl !== '') {
        $ch = curl_init($gatewayUrl);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode(['to' => $cleanPhone, 'message' => $cleanMsg]),
        ]);
        $resp = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $status = ($resp !== false && $httpCode >= 200 && $httpCode < 300) ? 'SENT' : 'FAILED_FALLBACK';
    }

    recordAuditLog($pdo, $actorId, 'CREATE', 'sms_notifications', $contextId, [
        'phone'        => $cleanPhone,
        'status'       => $status,
        'provider_ref' => $providerRef,
        'preview'      => mb_substr($cleanMsg, 0, 80),
    ]);

    return [
        'phone'        => $cleanPhone,
        'status'       => $status,
        'provider_ref' => $providerRef,
    ];
}
