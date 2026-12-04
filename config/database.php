<?php
declare(strict_types=1);

$secretsFile = __DIR__ . '/secrets.php';
$secrets = is_file($secretsFile) ? (require $secretsFile) : [];

define('DB_HOST', (string)(getenv('DB_HOST') ?: ($secrets['db_host'] ?? '127.0.0.1')));
define('DB_PORT', (string)(getenv('DB_PORT') ?: ($secrets['db_port'] ?? '3306')));
define('DB_NAME', (string)(getenv('DB_NAME') ?: ($secrets['db_name'] ?? 'modhupur_db')));
define('DB_USER', (string)(getenv('DB_USER') ?: ($secrets['db_user'] ?? 'root')));
define('DB_PASS', (string)(getenv('DB_PASS') ?: ($secrets['db_pass'] ?? '')));

function get_secrets(): array
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    $file = __DIR__ . '/secrets.php';
    $cached = is_file($file) ? (require $file) : [];
    return is_array($cached) ? $cached : [];
}

function get_pdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    return $pdo;
}
