<?php
/**
 * RBAC Authentication & Audit Helper (FR-25, FR-04, FR-NEG-04).
 * Maintained by: Backend & DB Lead (Salifu Hafsah - Rotation 1)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function currentUser(): ?array
{
    startSecureSession();
    return $_SESSION['user'] ?? null;
}

function requireLogin(): array
{
    $user = currentUser();
    if ($user === null) {
        header('Location: login.php');
        exit;
    }
    return $user;
}

function requireRole(array $allowedRoles): array
{
    $user = requireLogin();
    if (!in_array($user['role'], $allowedRoles, true)) {
        http_response_code(403);
        echo '403 Forbidden: Your role (' . htmlspecialchars($user['role']) . ') cannot access this resource.';
        exit;
    }
    return $user;
}

function recordAuditLog(PDO $pdo, ?int $userId, string $actionType, string $tableName, string $recordId, array $changedFields): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO audit_logs (user_id, action_type, table_name, record_id, changed_fields_json)
         VALUES (:user_id, :action_type, :table_name, :record_id, :changed_fields)'
    );
    $stmt->execute([
        ':user_id'        => $userId,
        ':action_type'    => $actionType,
        ':table_name'     => $tableName,
        ':record_id'      => $recordId,
        ':changed_fields' => json_encode($changedFields, JSON_UNESCAPED_UNICODE),
    ]);
}

function authenticateUser(PDO $pdo, string $email, string $password): ?array
{
    $stmt = $pdo->prepare('SELECT user_id, full_name, email, password_hash, role, is_active FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => trim($email)]);
    $user = $stmt->fetch();

    if (!$user || (int)$user['is_active'] !== 1 || !password_verify($password, $user['password_hash'])) {
        recordAuditLog($pdo, $user ? (int)$user['user_id'] : null, 'LOGIN_FAILED', 'users', $email, ['email' => $email]);
        return null;
    }

    recordAuditLog($pdo, (int)$user['user_id'], 'LOGIN', 'users', (string)$user['user_id'], ['role' => $user['role']]);

    unset($user['password_hash']);
    return $user;
}

function loginUserSession(array $user): void
{
    startSecureSession();
    session_regenerate_id(true);
    $_SESSION['user'] = $user;
}

function logoutUserSession(): void
{
    startSecureSession();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function csrfToken(): string
{
    startSecureSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool
{
    startSecureSession();
    return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
