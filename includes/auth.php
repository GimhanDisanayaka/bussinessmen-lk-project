<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_is_valid($token): bool {
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function require_csrf_post(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_is_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        exit('Invalid or expired form submission. Please refresh and try again.');
    }
}

function require_login(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function record_admin_activity(PDO $pdo, string $action, string $entity, int $entityId, ?string $details = null): void {
    $summary = $action . ' ' . $entity;
    $context = 'Record ID: ' . $entityId;
    if ($details !== null && $details !== '') $context .= "\n" . $details;
    $stmt = $pdo->prepare('INSERT INTO admin_activity_logs (admin_id, action, details) VALUES (?, ?, ?)');
    $stmt->execute([(int)$_SESSION['user_id'], $summary, $context]);
}
