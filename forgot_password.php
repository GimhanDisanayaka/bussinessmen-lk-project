<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mailer.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

const OTP_EXPIRE_MINUTES = 10;
const OTP_MAX_ATTEMPTS = 5;
const OTP_RESEND_SECONDS = 60;
const GENERIC_SENT_MESSAGE = 'If an active account matches that email, a 6-digit verification code has been sent. It expires in 10 minutes.';

if (!isset($_SESSION['password_reset']) || !is_array($_SESSION['password_reset'])) {
    $_SESSION['password_reset'] = ['step' => 1, 'email' => '', 'last_sent_at' => 0];
}
$reset =& $_SESSION['password_reset'];
$step = (int)($reset['step'] ?? 1);
if (!in_array($step, [1, 2, 3], true)) {
    $step = 1;
    $reset['step'] = 1;
}

$error = '';
$notice = '';
$emailInput = (string)($reset['email'] ?? '');

function issue_reset_otp(PDO $pdo, string $email): void {
    $stmt = $pdo->prepare(
        "SELECT user_id, full_name, email
         FROM users
         WHERE email = ? AND account_status = 'active'
         LIMIT 1"
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if (!$user) {
        return;
    }

    $userId = (int)$user['user_id'];
    $coolStmt = $pdo->prepare(
        'SELECT 1 FROM password_reset_otps
         WHERE user_id = ? AND resend_available_at > NOW()
         LIMIT 1'
    );
    $coolStmt->execute([$userId]);
    if ($coolStmt->fetch()) {
        return;
    }

    $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $otpHash = password_hash($otp, PASSWORD_DEFAULT);

    $pdo->beginTransaction();
    try {
        $invalidate = $pdo->prepare(
            'UPDATE password_reset_otps SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL'
        );
        $invalidate->execute([$userId]);

        $insert = $pdo->prepare(
            'INSERT INTO password_reset_otps (user_id, otp_hash, attempts, expires_at, resend_available_at)
             VALUES (?, ?, 0, DATE_ADD(NOW(), INTERVAL ' . OTP_EXPIRE_MINUTES . ' MINUTE), DATE_ADD(NOW(), INTERVAL ' . OTP_RESEND_SECONDS . ' SECOND))'
        );
        $insert->execute([$userId, $otpHash]);
        $otpId = (int)$pdo->lastInsertId();
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('OTP create failed: ' . $e->getMessage());
        return;
    }

    $sent = send_password_reset_otp($user['email'], $user['full_name'], $otp);
    if (!$sent) {
        $cleanup = $pdo->prepare('DELETE FROM password_reset_otps WHERE otp_id = ?');
        $cleanup->execute([$otpId]);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_post();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'restart') {
        $reset = ['step' => 1, 'email' => '', 'last_sent_at' => 0];
        $step = 1;
        $emailInput = '';
    } elseif ($action === 'request_otp') {
        $emailInput = strtolower(trim((string)($_POST['email'] ?? '')));
        if (!filter_var($emailInput, FILTER_VALIDATE_EMAIL) || mb_strlen($emailInput) > 150) {
            $error = 'Enter a valid email address.';
        } else {
            $cooldowns = $_SESSION['password_reset_cooldowns'] ?? [];
            $lastForEmail = (int)($cooldowns[$emailInput] ?? 0);
            $wait = OTP_RESEND_SECONDS - (time() - $lastForEmail);

            if ($wait <= 0) {
                issue_reset_otp($pdo, $emailInput);
                $cooldowns[$emailInput] = time();
                $_SESSION['password_reset_cooldowns'] = $cooldowns;
                $lastForEmail = $cooldowns[$emailInput];
            }

            $reset = [
                'step' => 2,
                'email' => $emailInput,
                'last_sent_at' => $lastForEmail,
            ];
            $step = 2;
            $notice = GENERIC_SENT_MESSAGE;
        }
    } elseif ($action === 'resend_otp' && $step === 2) {
        $email = (string)($reset['email'] ?? '');
        $cooldowns = $_SESSION['password_reset_cooldowns'] ?? [];
        $lastForEmail = (int)($cooldowns[$email] ?? ($reset['last_sent_at'] ?? 0));
        $wait = OTP_RESEND_SECONDS - (time() - $lastForEmail);

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $reset = ['step' => 1, 'email' => '', 'last_sent_at' => 0];
            $step = 1;
            $error = 'Please enter your email address again.';
        } elseif ($wait > 0) {
            $error = 'Please wait ' . $wait . ' second' . ($wait === 1 ? '' : 's') . ' before requesting a new code.';
        } else {
            issue_reset_otp($pdo, $email);
            $now = time();
            $cooldowns[$email] = $now;
            $_SESSION['password_reset_cooldowns'] = $cooldowns;
            $reset['last_sent_at'] = $now;
            $notice = GENERIC_SENT_MESSAGE;
        }
    } elseif ($action === 'verify_otp' && $step === 2) {
        $email = (string)($reset['email'] ?? '');
        $code = trim((string)($_POST['otp'] ?? ''));

        if (!preg_match('/^\d{6}$/', $code)) {
            $error = 'Enter the 6-digit code sent to your email.';
        } else {
            $stmt = $pdo->prepare(
                "SELECT o.otp_id, o.user_id, o.otp_hash, o.attempts
                 FROM password_reset_otps o
                 JOIN users u ON u.user_id = o.user_id
                 WHERE u.email = ?
                   AND u.account_status = 'active'
                   AND o.used_at IS NULL
                   AND o.expires_at > NOW()
                 ORDER BY o.otp_id DESC
                 LIMIT 1"
            );
            $stmt->execute([$email]);
            $row = $stmt->fetch();

            if (!$row || (int)$row['attempts'] >= OTP_MAX_ATTEMPTS) {
                $error = 'Invalid or expired code. Please request a new code.';
            } elseif (password_verify($code, $row['otp_hash'])) {
                session_regenerate_id(true);
                $reset['step'] = 3;
                $reset['verified_otp_id'] = (int)$row['otp_id'];
                $reset['verified_user_id'] = (int)$row['user_id'];
                $step = 3;
            } else {
                $inc = $pdo->prepare(
                    'UPDATE password_reset_otps SET attempts = attempts + 1 WHERE otp_id = ? AND used_at IS NULL'
                );
                $inc->execute([(int)$row['otp_id']]);
                $error = 'Invalid or expired code. If you have reached 5 attempts, request a new code.';
            }
        }
    } elseif ($action === 'reset_password' && $step === 3) {
        $verifiedOtpId = (int)($reset['verified_otp_id'] ?? 0);
        $verifiedUserId = (int)($reset['verified_user_id'] ?? 0);
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        if ($verifiedOtpId < 1 || $verifiedUserId < 1) {
            $reset = ['step' => 1, 'email' => '', 'last_sent_at' => 0];
            $step = 1;
            $error = 'Your reset session expired. Please start again.';
        } elseif (mb_strlen($password) < 8) {
            $error = 'Password must contain at least 8 characters.';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $pdo->beginTransaction();
            try {
                $lock = $pdo->prepare(
                    'SELECT otp_id FROM password_reset_otps
                     WHERE otp_id = ? AND user_id = ? AND used_at IS NULL
                       AND expires_at > NOW() AND attempts < ' . OTP_MAX_ATTEMPTS . '
                     FOR UPDATE'
                );
                $lock->execute([$verifiedOtpId, $verifiedUserId]);

                if (!$lock->fetch()) {
                    $pdo->rollBack();
                    $reset = ['step' => 1, 'email' => '', 'last_sent_at' => 0];
                    $step = 1;
                    $error = 'This code has expired or was already used. Please request a new code.';
                } else {
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    $updateUser = $pdo->prepare(
                        "UPDATE users SET password_hash = ? WHERE user_id = ? AND account_status = 'active'"
                    );
                    $updateUser->execute([$newHash, $verifiedUserId]);

                    if ($updateUser->rowCount() !== 1) {
                        $pdo->rollBack();
                        $reset = ['step' => 1, 'email' => '', 'last_sent_at' => 0];
                        $step = 1;
                        $error = 'This account is not active. Please contact support.';
                    } else {
                        $markUsed = $pdo->prepare(
                            'UPDATE password_reset_otps SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL'
                        );
                        $markUsed->execute([$verifiedUserId]);
                        $pdo->commit();

                        unset(
                            $_SESSION['password_reset'],
                            $_SESSION['password_reset_cooldowns'],
                            $_SESSION['login_attempts'],
                            $_SESSION['csrf_token']
                        );
                        session_regenerate_id(true);
                        header('Location: login.php?reset=1');
                        exit;
                    }
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Password reset failed: ' . $e->getMessage());
                $error = 'Could not update your password. Please try again.';
            }
        }
    }
}

$resendWait = 0;
if ($step === 2) {
    $email = (string)($reset['email'] ?? '');
    $cooldowns = $_SESSION['password_reset_cooldowns'] ?? [];
    $lastForEmail = (int)($cooldowns[$email] ?? ($reset['last_sent_at'] ?? 0));
    $resendWait = max(0, OTP_RESEND_SECONDS - (time() - $lastForEmail));
}
?>
<?php require_once __DIR__ . '/includes/layout.php'; auth_start('Reset password'); ?>
  <h1>Reset password</h1>
  <?php if ($step === 1): ?>
    <p class="muted">Step 1 of 3 — Enter your account email address.</p>
  <?php elseif ($step === 2): ?>
    <p class="muted">Step 2 of 3 — Enter the 6-digit code sent to <?= h($reset['email'] ?? '') ?>.</p>
  <?php else: ?>
    <p class="muted">Step 3 of 3 — Choose a new password.</p>
  <?php endif; ?>

  <?php if ($notice): ?><div class="alert alert-success"><?= h($notice) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>

  <?php if ($step === 1): ?>
    <form method="post" action="forgot_password.php">
      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="action" value="request_otp">
      <label>Email address
        <input type="email" name="email" maxlength="150" value="<?= h($emailInput) ?>" required autocomplete="username">
      </label>
      <button class="btn full" type="submit">Send reset code</button>
    </form>
  <?php elseif ($step === 2): ?>
    <form method="post" action="forgot_password.php">
      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="action" value="verify_otp">
      <label>6-digit verification code
        <input type="text" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code" placeholder="000000">
      </label>
      <button class="btn full" type="submit">Verify code</button>
    </form>
    <div class="actions">
      <form method="post" action="forgot_password.php">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="resend_otp">
        <button class="btn btn-secondary" type="submit" id="resend-btn" data-wait="<?= (int)$resendWait ?>" <?= $resendWait > 0 ? 'disabled' : '' ?>>
          <?= $resendWait > 0 ? 'Resend code (' . (int)$resendWait . 's)' : 'Resend code' ?>
        </button>
      </form>
      <form method="post" action="forgot_password.php">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="restart">
        <button class="btn btn-secondary" type="submit">Change email</button>
      </form>
    </div>
    <script>
    (function () {
      const btn = document.getElementById('resend-btn');
      if (!btn) return;
      let wait = parseInt(btn.dataset.wait || '0', 10);
      if (wait <= 0) return;
      const timer = setInterval(() => {
        wait--;
        if (wait <= 0) {
          clearInterval(timer);
          btn.disabled = false;
          btn.textContent = 'Resend code';
        } else {
          btn.textContent = 'Resend code (' + wait + 's)';
        }
      }, 1000);
    })();
    </script>
  <?php else: ?>
    <form method="post" action="forgot_password.php">
      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="action" value="reset_password">
      <label class="password">New password (8+ characters)
        <input type="password" id="new_password" name="password" minlength="8" required autocomplete="new-password">
        <button type="button" data-toggle="new_password">Show</button>
      </label>
      <label class="password">Confirm new password
        <input type="password" id="confirm_password" name="confirm_password" minlength="8" required autocomplete="new-password">
        <button type="button" data-toggle="confirm_password">Show</button>
      </label>
      <button class="btn full" type="submit">Update password</button>
    </form>
  <?php endif; ?>

  <p class="small center" style="margin-top:18px"><a href="login.php">Back to log in</a></p>
<?php auth_end(); ?>
