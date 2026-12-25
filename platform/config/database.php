<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    $local = [];
    $localFile = __DIR__ . '/config.local.php';
    if (is_file($localFile)) {
        $loaded = require $localFile;
        if (is_array($loaded)) $local = $loaded;
    }

    $host = getenv('DB_HOST') ?: ($local['DB_HOST'] ?? '127.0.0.1');
    $port = getenv('DB_PORT') ?: ($local['DB_PORT'] ?? '3306');
    $name = getenv('DB_NAME') ?: ($local['DB_NAME'] ?? '');
    $user = getenv('DB_USER') ?: ($local['DB_USER'] ?? '');
    $pass = getenv('DB_PASS') ?: ($local['DB_PASS'] ?? '');

    if ($name === '' || $user === '') {
        throw new RuntimeException('Database settings are missing. Configure environment variables or platform/config/config.local.php.');
    }

    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}
