<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
if (($_SESSION['role'] ?? '') !== 'owner') { deny_access('Access denied.'); }
require_once __DIR__ . '/config/database.php';
$userId = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT verification_id, br_number, document_path, verification_status, admin_notes, submitted_at
                       FROM verification_submissions WHERE user_id = ? ORDER BY verification_id DESC LIMIT 1");
$stmt->execute([$userId]);
$current = $stmt->fetch(PDO::FETCH_ASSOC);

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Refresh and try again.';
    } else {
        $br = trim($_POST['br_number'] ?? '');
        if ($br === '' || mb_strlen($br) > 80) {
            $error = 'Please enter a valid Business Registration (BR) number.';
        } elseif (!isset($_FILES['supporting_document']) || $_FILES['supporting_document']['error'] !== UPLOAD_ERR_OK) {
            $error = 'Please upload a supporting document.';
        } else {
            $f = $_FILES['supporting_document'];
            $allowed = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            if ($f['size'] > 5 * 1024 * 1024 || !isset($allowed[$ext]) || $allowed[$ext] !== $mime) {
                $error = 'Allowed files: PDF, JPG or PNG. Maximum size: 5 MB.';
            } else {
                $dir = __DIR__ . '/uploads/verification';
                if (!is_dir($dir)) { mkdir($dir, 0755, true); }
                $safeName = bin2hex(random_bytes(16)) . '.' . $ext;
                $relative = 'uploads/verification/' . $safeName;
                if (move_uploaded_file($f['tmp_name'], __DIR__ . '/' . $relative)) {
                    $insert = $pdo->prepare("INSERT INTO verification_submissions
                        (user_id, br_number, document_path, verification_status, submitted_at)
                        VALUES (?, ?, ?, 'pending', NOW())");
                    $insert->execute([$userId, $br, $relative]);
                    header('Location: verification.php?submitted=1'); exit;
                }
                $error = 'Upload failed. Check folder permissions.';
            }
        }
    }
}
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
?>
<?php require_once __DIR__ . '/includes/layout.php'; app_start('Verification', 'verification.php'); ?>
<div class="narrow">
<?php page_title('Business verification', 'Submit your BR number and one supporting document for review.'); ?>
<?php if (isset($_GET['submitted'])): ?><div class="alert alert-success">Your verification request was submitted.</div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
<?php if ($current): ?>
  <section class="card"><div class="head-row"><h2>Latest submission</h2><?= status_badge($current['verification_status']) ?></div>
    <dl class="details">
      <div><dt>BR number</dt><dd><?= h($current['br_number']) ?></dd></div>
      <div><dt>Submitted</dt><dd><?= h($current['submitted_at']) ?></dd></div>
      <?php if (!empty($current['admin_notes'])): ?><div><dt>Admin note</dt><dd><?= h($current['admin_notes']) ?></dd></div><?php endif; ?>
    </dl>
  </section>
<?php endif; ?>
<section class="card"><h2>Submit or resubmit</h2>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
    <label>Business Registration (BR) number<input name="br_number" maxlength="80" required></label>
    <label>Supporting document (PDF, JPG, PNG, max 5 MB)<input type="file" name="supporting_document" accept=".pdf,.jpg,.jpeg,.png" required></label>
    <button class="btn" type="submit">Submit for review</button>
  </form>
</section>
<div class="note"><strong>Important</strong><p>This is an internal platform review only. It is not government certification or a guarantee of business legitimacy.</p></div>
</div>
<?php app_end(); ?>
