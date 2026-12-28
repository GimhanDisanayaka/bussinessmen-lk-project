<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin_dashboard.php');
    exit;
}

$token = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    http_response_code(400);
    exit('Invalid form submission. Please return to the dashboard and try again.');
}

$listingId = filter_input(INPUT_POST, 'listing_id', FILTER_VALIDATE_INT);
$decision = $_POST['decision'] ?? '';
if (!$listingId || !in_array($decision, ['approved', 'rejected'], true)) {
    http_response_code(400);
    exit('Invalid listing review request.');
}

$pdo->beginTransaction();
$stmt = $pdo->prepare(
    "UPDATE business_listings
     SET listing_status = ?
     WHERE listing_id = ? AND listing_status = 'pending'"
);
$stmt->execute([$decision, $listingId]);
if ($stmt->rowCount() === 1) {
    record_admin_activity($pdo, $decision, 'business_listing', (int)$listingId);
}
$pdo->commit();

header('Location: admin_dashboard.php?updated=' . ($stmt->rowCount() === 1 ? '1' : '0'));
exit;
