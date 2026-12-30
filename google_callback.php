<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/google_oauth.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$oauth = $_SESSION['google_oauth'] ?? null;
unset($_SESSION['google_oauth']); // Single-use state & nonce.

if (!is_array($oauth) || empty($oauth['state']) || empty($oauth['nonce'])) {
    $_SESSION['auth_error'] = 'Google sign-in session expired. Please try again.';
    header('Location: login.php');
    exit;
}

$intent = ($oauth['intent'] ?? 'login') === 'register' ? 'register' : 'login';
$returnPage = $intent === 'register' ? 'register.php' : 'login.php';

if (time() - (int)($oauth['created_at'] ?? 0) > 600) {
    $_SESSION['auth_error'] = 'Google sign-in session expired. Please try again.';
    header('Location: ' . $returnPage);
    exit;
}

$state = (string)($_GET['state'] ?? '');
if ($state === '' || !hash_equals((string)$oauth['state'], $state)) {
    $_SESSION['auth_error'] = 'Invalid Google sign-in state. Please try again.';
    header('Location: ' . $returnPage);
    exit;
}

if (isset($_GET['error'])) {
    $_SESSION['auth_error'] = 'Google sign-in was cancelled.';
    header('Location: ' . $returnPage);
    exit;
}

$code = (string)($_GET['code'] ?? '');
if ($code === '') {
    $_SESSION['auth_error'] = 'Google did not return an authorization code. Please try again.';
    header('Location: ' . $returnPage);
    exit;
}

$cfg = google_oauth_config();
if (!google_oauth_is_configured($cfg)) {
    $_SESSION['auth_error'] = 'Google Sign-In is not configured yet.';
    header('Location: ' . $returnPage);
    exit;
}

$tokens = google_exchange_code($cfg, $code);
$idToken = (string)($tokens['id_token'] ?? '');
$identity = $idToken !== '' ? google_verify_id_token($idToken, $cfg['client_id'], (string)$oauth['nonce']) : null;

if (!$identity) {
    $_SESSION['auth_error'] = 'Could not verify your Google account. Please try again.';
    header('Location: ' . $returnPage);
    exit;
}

$googleSub = $identity['sub'];
$email = $identity['email'];
$name = $identity['name'];

// 1. Check if this Google account is already linked to a user.
$bySub = $pdo->prepare(
    'SELECT user_id, full_name, email, role, account_status, google_sub
     FROM users WHERE google_sub = ? LIMIT 1'
);
$bySub->execute([$googleSub]);
$linkedUser = $bySub->fetch();

if ($linkedUser) {
    if ($linkedUser['role'] === 'admin') {
        $_SESSION['auth_error'] = 'Google Sign-In is not allowed for administrator accounts.';
        header('Location: login.php');
        exit;
    }
    if ($linkedUser['account_status'] !== 'active') {
        $_SESSION['auth_error'] = 'This account is not active.';
        header('Location: login.php');
        exit;
    }
    session_regenerate_id(true);
    unset($_SESSION['login_attempts'], $_SESSION['csrf_token'], $_SESSION['google_register_form']);
    $_SESSION['user_id'] = (int)$linkedUser['user_id'];
    $_SESSION['full_name'] = $linkedUser['full_name'];
    $_SESSION['role'] = $linkedUser['role'];
    header('Location: dashboard.php');
    exit;
}

// 2. Check if an account already exists with the same email.
$byEmail = $pdo->prepare(
    'SELECT user_id, full_name, email, role, account_status, google_sub
     FROM users WHERE email = ? LIMIT 1'
);
$byEmail->execute([$email]);
$existingUser = $byEmail->fetch();

if ($existingUser) {
    if ($existingUser['role'] === 'admin') {
        $_SESSION['auth_error'] = 'Google Sign-In is not allowed for administrator accounts.';
        header('Location: login.php');
        exit;
    }
    if ($existingUser['account_status'] !== 'active') {
        $_SESSION['auth_error'] = 'This account is not active.';
        header('Location: login.php');
        exit;
    }
    if (!empty($existingUser['google_sub'])) {
        $_SESSION['auth_error'] = 'This email is already linked to a different Google account.';
        header('Location: login.php');
        exit;
    }

    // Existing owner or investor with no Google link yet: require password once before linking.
    $_SESSION['google_link_pending'] = [
        'user_id' => (int)$existingUser['user_id'],
        'email' => $existingUser['email'],
        'google_sub' => $googleSub,
        'expires_at' => time() + 600,
        'attempts' => 0,
    ];
    header('Location: google_link.php');
    exit;
}

// 3. No existing account: login sends user to register.php.
if ($intent === 'login') {
    $_SESSION['auth_notice'] = 'No account was found for ' . $email . '. Choose your account type, accept the disclaimer, and click Continue with Google to register.';
    header('Location: register.php');
    exit;
}

// 4. Register new owner or investor in one transaction with a random unusable password hash.
$role = (string)($oauth['role'] ?? '');
$businessName = trim((string)($oauth['business_name'] ?? ''));

if (!in_array($role, ['owner', 'investor'], true) || ($role === 'owner' && $businessName === '')) {
    $_SESSION['auth_error'] = 'Please complete your account type and disclaimer on the registration form first.';
    header('Location: register.php');
    exit;
}

$unusablePasswordHash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);

try {
    $pdo->beginTransaction();

    $insert = $pdo->prepare(
        "INSERT INTO users (full_name, email, google_sub, password_hash, phone, role)
         VALUES (?, ?, ?, ?, NULL, ?)"
    );
    $insert->execute([$name, $email, $googleSub, $unusablePasswordHash, $role]);
    $userId = (int)$pdo->lastInsertId();

    if ($role === 'owner') {
        $profile = $pdo->prepare('INSERT INTO business_profiles (user_id, business_name) VALUES (?, ?)');
        $profile->execute([$userId, $businessName]);
    } else {
        $profile = $pdo->prepare('INSERT INTO investor_profiles (user_id) VALUES (?)');
        $profile->execute([$userId]);
    }

    $consent = $pdo->prepare(
        'INSERT INTO disclaimer_acceptances (user_id, disclaimer_version) VALUES (?, ?)'
    );
    $consent->execute([$userId, '1.0']);

    $pdo->commit();

    session_regenerate_id(true);
    unset($_SESSION['login_attempts'], $_SESSION['csrf_token'], $_SESSION['google_register_form']);
    $_SESSION['user_id'] = $userId;
    $_SESSION['full_name'] = $name;
    $_SESSION['role'] = $role;

    header('Location: dashboard.php');
    exit;
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Google registration failed: ' . $e->getMessage());
    $_SESSION['auth_error'] = 'Could not complete Google registration. Make sure the Google OAuth SQL migration has been imported and try again.';
    header('Location: register.php');
    exit;
}
