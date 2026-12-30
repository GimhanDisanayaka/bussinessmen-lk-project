<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

if (($_SESSION['role'] ?? '') !== 'investor') {
    deny_access('Access denied.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: investor_dashboard.php');
    exit;
}
$token = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    http_response_code(400);
    exit('Invalid form submission. Please go back and try again.');
}
$listingId = filter_input(INPUT_POST, 'listing_id', FILTER_VALIDATE_INT);
$message = trim($_POST['request_message'] ?? '');
if (!$listingId || mb_strlen($message) > 2000) {
    header('Location: investor_dashboard.php');
    exit;
}

$check = $pdo->prepare("SELECT bl.listing_id FROM business_listings bl JOIN users u ON u.user_id = bl.user_id WHERE bl.listing_id = ? AND bl.listing_status = 'approved' AND u.account_status = 'active'");
$check->execute([$listingId]);
if (!$check->fetch()) {
    http_response_code(404);
    exit('This business listing is not available.');
}

try {
    $insert = $pdo->prepare(
        "INSERT INTO connection_requests (sender_id, listing_id, request_message)
         VALUES (?, ?, ?)"
    );
    $insert->execute([(int)$_SESSION['user_id'], $listingId, $message !== '' ? $message : null]);
    header('Location: listing_details.php?id=' . $listingId . '&request=sent');
    exit;
} catch (PDOException $e) {
    // A unique key prevents duplicate requests for the same investor and listing.
    if ($e->getCode() === '23000') {
        header('Location: listing_details.php?id=' . $listingId . '&request=exists');
        exit;
    }
    error_log($e->getMessage());
    http_response_code(500);
    exit('Could not send the request. Please try again later.');
}
