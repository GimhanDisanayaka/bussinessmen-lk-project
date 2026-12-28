<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$role = $_SESSION['role'] ?? '';
if ($role === 'owner') {
    header('Location: owner_dashboard.php');
    exit;
}
if ($role === 'investor') {
    header('Location: investor_dashboard.php');
    exit;
}
if ($role === 'admin') {
    header('Location: admin_dashboard.php');
    exit;
}
http_response_code(403);
exit('Access denied.');
