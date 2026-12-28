<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$email = '';
$attemptKey = 'login_attempts';
$attempts = $_SESSION[$attemptKey] ?? ['count' => 0, 'started_at' => time()];
if (!is_array($attempts) || time() - (int)($attempts['started_at'] ?? 0) > 900) {
    $attempts = ['count' => 0, 'started_at' => time()];
}
$rateLimited = (int)$attempts['count'] >= 5;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_post();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($rateLimited) {
        $error = 'Too many login attempts. Please wait 15 minutes and try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Enter your email address and password.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT user_id, full_name, email, password_hash, role, account_status
             FROM users WHERE email = ? LIMIT 1'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash']) && $user['account_status'] === 'active') {
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                $rehash = $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?');
                $rehash->execute([password_hash($password, PASSWORD_DEFAULT), (int)$user['user_id']]);
            }
            session_regenerate_id(true);
            unset($_SESSION[$attemptKey], $_SESSION['csrf_token']);
            $_SESSION['user_id'] = (int)$user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            header('Location: dashboard.php');
            exit;
        }
        $attempts['count']++;
        $_SESSION[$attemptKey] = $attempts;
        $error = 'Invalid email or password, or this account is not active.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login | Bussinessmen.lk</title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
<link rel="stylesheet" href="assets/css/premium.css?v=14"><link rel="stylesheet" href="assets/css/luxe.css?v=14">
</head>
<body>
<main class="container form-wrap">
  <a class="back-link" href="index.php">← Home</a>
  <p class="eyebrow">BUSSINESSMEN.LK</p>
  <h1>Welcome back</h1>
  <p class="muted">Login to your account.</p>
  <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
  <form method="post" action="login.php">
    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
    <label>Email address
      <input type="email" name="email" maxlength="150" value="<?= h($email) ?>" required autocomplete="username">
    </label>
    <label>Password
      <input type="password" name="password" required autocomplete="current-password">
    </label>
    <button class="btn full" type="submit" <?= $rateLimited ? 'disabled' : '' ?>>Login</button>
  </form>
  <p class="small center">Don't have an account? <a href="register.php">Register here</a>.</p>
</main>
<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script src="assets/js/premium.js?v=14"></script>
</body>
</html>

