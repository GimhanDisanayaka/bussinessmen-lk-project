<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/google_oauth.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$notice = (string)($_SESSION['auth_notice'] ?? '');
if (!empty($_SESSION['auth_error'])) {
    $errors[] = (string)$_SESSION['auth_error'];
}
if (!empty($_SESSION['auth_errors']) && is_array($_SESSION['auth_errors'])) {
    foreach ($_SESSION['auth_errors'] as $flashErr) {
        $errors[] = (string)$flashErr;
    }
}
$savedForm = is_array($_SESSION['google_register_form'] ?? null) ? $_SESSION['google_register_form'] : null;
unset($_SESSION['auth_notice'], $_SESSION['auth_error'], $_SESSION['auth_errors'], $_SESSION['google_register_form']);

$fullName = '';
$email = '';
$phone = '';
$role = $savedForm && in_array($savedForm['role'] ?? '', ['owner', 'investor'], true) ? $savedForm['role'] : 'owner';
$businessName = $savedForm ? (string)($savedForm['business_name'] ?? '') : '';
$accepted = $savedForm ? !empty($savedForm['accepted']) : false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_post();
    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? 'owner';
    $businessName = trim($_POST['business_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $accepted = isset($_POST['accept_disclaimer']);

    if ($fullName === '' || mb_strlen($fullName) > 100) $errors[] = 'Enter your name (maximum 100 characters).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) $errors[] = 'Enter a valid email address.';
    if ($phone !== '' && mb_strlen($phone) > 20) $errors[] = 'Phone number is too long.';
    if (!in_array($role, ['owner', 'investor'], true)) $errors[] = 'Select a valid account type.';
    if ($role === 'owner' && $businessName === '') $errors[] = 'Enter your business name.';
    if ($role === 'owner' && mb_strlen($businessName) > 150) $errors[] = 'Business name is too long.';
    if (strlen($password) < 8) $errors[] = 'Password must contain at least 8 characters.';
    if ($password !== $confirmPassword) $errors[] = 'Passwords do not match.';
    if (!$accepted) $errors[] = 'You must accept the platform disclaimer to register.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $check = $pdo->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
            $check->execute([$email]);
            if ($check->fetch()) {
                throw new RuntimeException('An account with this email already exists.');
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insert = $pdo->prepare(
                "INSERT INTO users (full_name, email, password_hash, phone, role)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $insert->execute([$fullName, $email, $hash, $phone !== '' ? $phone : null, $role]);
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
            unset($_SESSION['csrf_token']);
            $_SESSION['user_id'] = $userId;
            $_SESSION['full_name'] = $fullName;
            $_SESSION['role'] = $role;

            header('Location: dashboard.php');
            exit;
        } catch (PDOException $e) {
            // Must come before RuntimeException: PDOException is a subclass of it.
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($e->getMessage());
            $errors[] = 'Registration could not be completed. Please check the database setup and try again.';
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $e->getMessage();
        }
    }
}
?>
<?php require_once __DIR__ . '/includes/layout.php'; auth_start('Create account'); ?>
  <h1>Create your account</h1>
  <p class="muted">Choose how you want to use the platform.</p>
  <?php if ($notice): ?><div class="alert"><?= h($notice) ?></div><?php endif; ?>
  <?php if ($errors): ?>
    <div class="alert alert-error"><strong>Please correct the following:</strong><ul>
      <?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?>
    </ul></div>
  <?php endif; ?>
  <form method="post" action="register.php" novalidate>
    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
    <fieldset class="roles">
      <legend>Account type</legend>
      <label><input type="radio" name="role" value="owner" <?= $role !== 'investor' ? 'checked' : '' ?>><span>Business owner<small>List my business</small></span></label>
      <label><input type="radio" name="role" value="investor" <?= $role === 'investor' ? 'checked' : '' ?>><span>Investor<small>Find businesses</small></span></label>
    </fieldset>
    <div class="row">
      <label>Full name<input type="text" name="full_name" maxlength="100" value="<?= h($fullName) ?>" required autocomplete="name"></label>
      <label>Phone (optional)<input type="tel" name="phone" maxlength="20" value="<?= h($phone) ?>" autocomplete="tel"></label>
    </div>
    <label>Email address<input type="email" name="email" maxlength="150" value="<?= h($email) ?>" required autocomplete="email"></label>
    <label id="business-field">Business name<input type="text" name="business_name" maxlength="150" value="<?= h($businessName) ?>"></label>
    <div class="row">
      <label class="password">Password (8+ characters)
        <input type="password" id="password" name="password" minlength="8" required autocomplete="new-password">
        <button type="button" data-toggle="password">Show</button>
      </label>
      <label class="password">Confirm password
        <input type="password" id="confirm" name="confirm_password" minlength="8" required autocomplete="new-password">
        <button type="button" data-toggle="confirm">Show</button>
      </label>
    </div>
    <div class="note">
      <strong>Important platform disclaimer</strong>
      <p>Bussinessmen.lk is an introduction platform only. It does not accept, hold, transfer or process investment funds, and it does not provide investment or financial advice. Users must independently verify businesses and information and seek appropriate professional advice before making decisions. No investment outcome is guaranteed.</p>
    </div>
    <label class="check" style="margin-bottom:16px"><input type="checkbox" name="accept_disclaimer" value="1" <?= $accepted ? 'checked' : '' ?> required> I have read and agree to this disclaimer.</label>
    <button class="btn full" type="submit">Create account</button>
    <p class="muted small center" style="margin:14px 0">or</p>
    <button class="btn btn-secondary full" type="submit" name="intent" value="register" formaction="google_start.php" formnovalidate><?= google_button_icon() ?>Continue with Google</button>
  </form>
  <p class="small center" style="margin-top:18px">Already registered? <a href="login.php">Log in</a></p>
  <script>
  const field = document.getElementById('business-field');
  function updateBusinessField() {
    const isOwner = document.querySelector('[name=role]:checked').value === 'owner';
    field.hidden = !isOwner;
    field.querySelector('input').required = isOwner;
  }
  document.querySelectorAll('[name=role]').forEach(r => r.addEventListener('change', updateBusinessField));
  updateBusinessField();
  </script>
<?php auth_end(); ?>
