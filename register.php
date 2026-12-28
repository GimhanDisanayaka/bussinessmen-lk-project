<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$fullName = '';
$email = '';
$phone = '';
$role = 'owner';
$businessName = '';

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
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $e->getMessage();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($e->getMessage());
            $errors[] = 'Registration could not be completed. Please check the database setup and try again.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Create account | Bussinessmen.lk</title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
<link rel="stylesheet" href="assets/css/premium.css?v=14"><link rel="stylesheet" href="assets/css/luxe.css?v=14">
</head>
<body>
<main class="container form-wrap">
  <a class="back-link" href="index.php">← Home</a>
  <p class="eyebrow">BUSSINESSMEN.LK</p>
  <h1>Create your account</h1>
  <p class="muted">Register as a business owner or an investor.</p>

  <?php if ($errors): ?>
    <div class="alert alert-error"><strong>Please correct the following:</strong><ul>
      <?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?>
    </ul></div>
  <?php endif; ?>

  <form method="post" action="register.php" novalidate>
    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
    <label>Full name
      <input type="text" name="full_name" maxlength="100" value="<?= h($fullName) ?>" required>
    </label>
    <label>Email address
      <input type="email" name="email" maxlength="150" value="<?= h($email) ?>" required>
    </label>
    <label>Phone number (optional)
      <input type="tel" name="phone" maxlength="20" value="<?= h($phone) ?>">
    </label>
    <label>Account type
      <select name="role" id="role" required>
        <option value="owner" <?= $role === 'owner' ? 'selected' : '' ?>>Business Owner</option>
        <option value="investor" <?= $role === 'investor' ? 'selected' : '' ?>>Investor</option>
      </select>
    </label>
    <div id="business-field">
      <label>Business name
        <input type="text" name="business_name" maxlength="150" value="<?= h($businessName) ?>" placeholder="Enter your business name">
      </label>
    </div>
    <label>Password (minimum 8 characters)
      <input type="password" name="password" minlength="8" required autocomplete="new-password">
    </label>
    <label>Confirm password
      <input type="password" name="confirm_password" minlength="8" required autocomplete="new-password">
    </label>

    <div class="disclaimer">
      <strong>Important platform disclaimer</strong>
      <p>Bussinessmen.lk is an introduction platform only. It does not accept, hold, transfer or process investment funds, and it does not provide investment or financial advice. Users must independently verify businesses and information and seek appropriate professional advice before making decisions. No investment outcome is guaranteed.</p>
      <label class="check-label">
        <input type="checkbox" name="accept_disclaimer" value="1" required>
        I have read and agree to this disclaimer.
      </label>
    </div>
    <button class="btn full" type="submit">Create account</button>
  </form>
  <p class="small center">Already registered? <a href="login.php">Login here</a>.</p>
</main>
<script>
const roleSelect = document.getElementById('role');
const businessField = document.getElementById('business-field');
function updateBusinessField() {
  const isOwner = roleSelect.value === 'owner';
  businessField.hidden = !isOwner;
  businessField.querySelector('input').required = isOwner;
}
roleSelect.addEventListener('change', updateBusinessField);
updateBusinessField();
</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script src="assets/js/premium.js?v=14"></script>
</body>
</html>

