<?php
require_once __DIR__ . '/../src/db.php';

// Default routing: if logged in and role is admin/nhan_vien -> admin dashboard, otherwise -> public UI
$role = $_SESSION['user']['role'] ?? null;
if ($role && in_array($role, ['admin','nhan_vien'])) {
    header('Location: admin/index.php');
    exit;
}

header('Location: ./admin/index.php');
exit;
