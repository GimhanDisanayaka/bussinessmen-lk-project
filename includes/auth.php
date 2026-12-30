<?php
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');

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

    global $pdo;
    if (!($pdo instanceof PDO)) {
        require_once __DIR__ . '/../config/database.php';
    }

    $stmt = $pdo->prepare('SELECT account_status, role, full_name FROM users WHERE user_id = ? LIMIT 1');
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || $user['account_status'] !== 'active') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        header('Location: login.php?blocked=1');
        exit;
    }

    $_SESSION['role'] = $user['role'];
    $_SESSION['full_name'] = $user['full_name'];
}

/** 403 page with a way back, instead of bare text. */
function deny_access(string $message = 'Access denied.'): void {
    http_response_code(403);
    $known = in_array($_SESSION['role'] ?? '', ['owner', 'investor', 'admin'], true);
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Access denied</title><link rel="stylesheet" href="assets/css/app.css"></head><body><main style="max-width:480px;margin:15vh auto;padding:0 20px;text-align:center"><h1>Access denied</h1><p>'
        . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p><p><a class="btn" href="' . ($known ? 'dashboard.php">Back to your dashboard' : 'logout.php">Log out') . '</a></p></main></body></html>';
    exit;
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
