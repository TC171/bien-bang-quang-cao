<?php
// Simple PDO connection helper and session bootstrap
session_start();

$config = require __DIR__ . '/config.php';

try {
    $dsn = "mysql:host={$config['db_host']};dbname={$config['db_name']};charset={$config['db_charset']}";
    $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    // In production, don't echo errors; log them instead.
    die('Database connection failed: ' . $e->getMessage());
}

function db(): PDO
{
    global $pdo;
    return $pdo;
}
