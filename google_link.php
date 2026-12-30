<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$pending = $_SESSION['google_link_pending'] ?? null;
if (!is_array($pending) || empty($pending['user_id']) || empty($pending['google_sub']) || (int)($pending['expires_at'] ?? 0) < time()) {
    unset($_SESSION['google_link_pending']);
    $_SESSION['auth_error'] = 'Your Google link request expired. Please try again.';
    header('Location: login.php');
    exit;
}

$error = '';
$locked = (int)($pending['attempts'] ?? 0) >= 5;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_post();
    $action = (string)($_POST['action'] ?? 'link');

    if ($action === 'cancel') {
        unset($_SESSION['google_link_pending']);
        header('Location: login.php');
        exit;
    }

    $password = (string)($_POST['password'] ?? '');
    if ($locked) {
        $error = 'Too many failed password attempts. Please cancel and try again.';
    } elseif ($password === '') {
        $error = 'Enter your existing account password.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT user_id, full_name, email, password_hash, role, account_status, google_sub
             FROM users WHERE user_id = ? LIMIT 1'
        );
        $stmt->execute([(int)$pending['user_id']]);
        $user = $stmt->fetch();

        if (!$user || !in_array($user['role'], ['owner', 'investor'], true) || $user['account_status'] !== 'active') {
            unset($_SESSION['google_link_pending']);
            $_SESSION['auth_error'] = 'Google Sign-In is not available for this account.';
            header('Location: login.php');
            exit;
        }

        if (!empty($user['google_sub'])) {
            unset($_SESSION['google_link_pending']);
            $_SESSION['auth_error'] = 'This account is already linked to a Google account.';
            header('Location: login.php');
            exit;
        }

        if (password_verify($password, $user['password_hash'])) {
            $update = $pdo->prepare(
                "UPDATE users
                 SET google_sub = ?
                 WHERE user_id = ? AND google_sub IS NULL AND role IN ('owner', 'investor')"
            );
            $update->execute([(string)$pending['google_sub'], (int)$user['user_id']]);

            if ($update->rowCount() !== 1) {
                unset($_SESSION['google_link_pending']);
                $_SESSION['auth_error'] = 'Could not link your Google account. Please try again.';
                header('Location: login.php');
                exit;
            }

            session_regenerate_id(true);
            unset($_SESSION['google_link_pending'], $_SESSION['login_attempts'], $_SESSION['csrf_token'], $_SESSION['google_register_form']);
            $_SESSION['user_id'] = (int)$user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];

            header('Location: dashboard.php');
            exit;
        }

        $pending['attempts'] = (int)($pending['attempts'] ?? 0) + 1;
        $_SESSION['google_link_pending'] = $pending;
        $locked = $pending['attempts'] >= 5;
        $error = $locked
            ? 'Too many failed password attempts. Please cancel and try again.'
            : 'Incorrect password. Please try again.';
    }
}
?>
<?php require_once __DIR__ . '/includes/layout.php'; auth_start('Link Google account'); ?>
  <h1>Link your Google account</h1>
  <p class="muted">An account already exists for <strong><?= h($pending['email'] ?? '') ?></strong>. Enter your existing password once to link Google Sign-In.</p>
  <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
  <form method="post" action="google_link.php">
    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="action" value="link">
    <label class="password">Account password
      <input type="password" id="link_password" name="password" required autocomplete="current-password" <?= $locked ? 'disabled' : '' ?>>
      <button type="button" data-toggle="link_password">Show</button>
    </label>
    <p class="small" style="margin:-8px 0 16px;text-align:right"><a href="forgot_password.php">Forgot password?</a></p>
    <button class="btn full" type="submit" <?= $locked ? 'disabled' : '' ?>>Link Google &amp; log in</button>
  </form>
  <form method="post" action="google_link.php" style="margin-top:10px">
    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="action" value="cancel">
    <button class="btn btn-secondary full" type="submit">Cancel</button>
  </form>
<?php auth_end(); ?>
