<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/google_oauth.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = (string)($_SESSION['auth_error'] ?? '');
$notice = (string)($_SESSION['auth_notice'] ?? '');
unset($_SESSION['auth_error'], $_SESSION['auth_notice']);
$email = '';
function login_rl_path(string $ip, string $email): string {
    $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bussinessmen_login_rl';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    return $dir . DIRECTORY_SEPARATOR . hash('sha256', $ip . '|' . $email) . '.json';
}

function login_rl_is_limited(string $ip, string $email, int $window = 900, int $max = 5): bool {
    if ($email === '') return false;
    $path = login_rl_path($ip, $email);
    if (!is_file($path)) return false;
    $raw = @file_get_contents($path);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($data) || time() - (int)($data['started_at'] ?? 0) > $window) {
        return false;
    }
    return (int)($data['count'] ?? 0) >= $max;
}

function login_rl_record_failure(string $ip, string $email, int $window = 900): void {
    if ($email === '') return;
    $path = login_rl_path($ip, $email);
    $fh = @fopen($path, 'c+');
    if (!$fh) return;
    if (flock($fh, LOCK_EX)) {
        $raw = stream_get_contents($fh);
        $data = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        if (!is_array($data) || time() - (int)($data['started_at'] ?? 0) > $window) {
            $data = ['count' => 0, 'started_at' => time()];
        }
        $data['count'] = (int)$data['count'] + 1;
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($data));
        fflush($fh);
        flock($fh, LOCK_UN);
    }
    fclose($fh);
}

function login_rl_clear(string $ip, string $email): void {
    if ($email === '') return;
    $path = login_rl_path($ip, $email);
    if (is_file($path)) {
        @unlink($path);
    }
}

$clientIp = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
$attemptKey = 'login_attempts';
$attempts = $_SESSION[$attemptKey] ?? ['count' => 0, 'started_at' => time()];
if (!is_array($attempts) || time() - (int)($attempts['started_at'] ?? 0) > 900) {
    $attempts = ['count' => 0, 'started_at' => time()];
}
$rateLimited = (int)$attempts['count'] >= 5;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_post();
    $email = strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $ipEmailLimited = login_rl_is_limited($clientIp, $email);

    if ($rateLimited || $ipEmailLimited) {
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
            login_rl_clear($clientIp, $email);
            unset($_SESSION[$attemptKey], $_SESSION['csrf_token']);
            $_SESSION['user_id'] = (int)$user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            header('Location: dashboard.php');
            exit;
        }
        $attempts['count']++;
        $_SESSION[$attemptKey] = $attempts;
        login_rl_record_failure($clientIp, $email);
        $rateLimited = (int)$attempts['count'] >= 5;
        $error = $rateLimited
            ? 'Too many login attempts. Please wait 15 minutes and try again.'
            : 'Invalid email or password, or this account is not active.';
    }
}
?>
<?php require_once __DIR__ . '/includes/layout.php'; auth_start('Log in'); ?>
  <h1>Welcome back</h1>
  <p class="muted">Log in to your account.</p>
  <?php if (($_GET['reset'] ?? '') === '1'): ?><div class="alert alert-success">Your password has been reset. You can now log in.</div><?php endif; ?>
  <?php if (($_GET['blocked'] ?? '') === '1'): ?><div class="alert alert-error">Your account has been suspended or is no longer active. Please contact an administrator.</div><?php endif; ?>
  <?php if ($notice): ?><div class="alert"><?= h($notice) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
  <form method="post" action="login.php">
    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
    <label>Email address
      <input type="email" name="email" maxlength="150" value="<?= h($email) ?>" required autocomplete="username">
    </label>
    <label class="password">Password
      <input type="password" id="password" name="password" required autocomplete="current-password">
      <button type="button" data-toggle="password">Show</button>
    </label>
    <p class="small" style="margin:-8px 0 16px;text-align:right"><a href="forgot_password.php">Forgot password?</a></p>
    <button class="btn full" type="submit" <?= $rateLimited ? 'disabled' : '' ?>>Log in</button>
  </form>
  <p class="muted small center" style="margin:14px 0">or</p>
  <form method="post" action="google_start.php">
    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="intent" value="login">
    <button class="btn btn-secondary full" type="submit"><?= google_button_icon() ?>Continue with Google</button>
  </form>
  <p class="small center" style="margin-top:18px">No account yet? <a href="register.php">Create one</a></p>
<?php auth_end(); ?>
