<?php
/**
 * Database connection helper (PDO / MySQL for XAMPP).
 * Maintained by: DB / DevOps Support (Deku Prince - Rotation 1)
 */

declare(strict_types=1);

function getDbConnection(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('HCIS_DB_HOST') ?: '127.0.0.1';
    $port = getenv('HCIS_DB_PORT') ?: '3306';
    $db   = getenv('HCIS_DB_NAME') ?: 'hcis_db';
    $user = getenv('HCIS_DB_USER') ?: 'root';
    $pass = getenv('HCIS_DB_PASS') !== false ? getenv('HCIS_DB_PASS') : '';

    $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    return $pdo;
}
