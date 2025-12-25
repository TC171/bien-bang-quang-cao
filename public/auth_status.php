<?php
require_once __DIR__ . '/../src/db.php';

header('Content-Type: application/json; charset=utf-8');

$resp = ['logged_in' => false];
if (!empty($_SESSION['user'])) {
    $resp = [
        'logged_in' => true,
        'user' => [
            'id' => $_SESSION['user']['id'] ?? null,
            'username' => $_SESSION['user']['username'] ?? null,
            'role' => $_SESSION['user']['role'] ?? null,
        ],
    ];
}

echo json_encode($resp);
exit;

