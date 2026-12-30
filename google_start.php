<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/google_oauth.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}
require_csrf_post();

$intent = (string)($_POST['intent'] ?? 'login');
if (!in_array($intent, ['login', 'register'], true)) {
    $intent = 'login';
}

$cfg = google_oauth_config();
if (!google_oauth_is_configured($cfg)) {
    $_SESSION['auth_error'] = 'Google Sign-In is not configured yet. Add your Google OAuth credentials in config/secrets.php.';
    header('Location: ' . ($intent === 'register' ? 'register.php' : 'login.php'));
    exit;
}

$role = '';
$businessName = '';

if ($intent === 'register') {
    $role = (string)($_POST['role'] ?? 'owner');
    $businessName = trim((string)($_POST['business_name'] ?? ''));
    $accepted = isset($_POST['accept_disclaimer']);

    $errors = [];
    if (!in_array($role, ['owner', 'investor'], true)) {
        $errors[] = 'Select a valid account type (Business owner or Investor).';
    }
    if ($role === 'owner' && $businessName === '') {
        $errors[] = 'Enter your business name before continuing with Google.';
    }
    if ($role === 'owner' && mb_strlen($businessName) > 150) {
        $errors[] = 'Business name is too long (maximum 150 characters).';
    }
    if (!$accepted) {
        $errors[] = 'You must accept the platform disclaimer before continuing with Google.';
    }

    if ($errors) {
        $_SESSION['auth_errors'] = $errors;
        $_SESSION['google_register_form'] = [
            'role' => in_array($role, ['owner', 'investor'], true) ? $role : 'owner',
            'business_name' => $businessName,
            'accepted' => $accepted,
        ];
        header('Location: register.php');
        exit;
    }
}

$state = bin2hex(random_bytes(32));
$nonce = bin2hex(random_bytes(32));

$_SESSION['google_oauth'] = [
    'state' => $state,
    'nonce' => $nonce,
    'intent' => $intent,
    'role' => $role,
    'business_name' => $businessName,
    'created_at' => time(),
];

header('Location: ' . google_build_auth_url($cfg, $state, $nonce));
exit;
