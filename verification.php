<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
if (($_SESSION['role'] ?? '') !== 'owner') { http_response_code(403); exit('Access denied.'); }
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
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Business Verification</title><link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>"><link rel="stylesheet" href="assets/css/premium.css?v=14"><link rel="stylesheet" href="assets/css/luxe.css?v=14">
</head>
<body><main class="container">
<h1>Business Verification</h1>
<p>Submit your Business Registration (BR) number and one supporting document for internal review by the Bussinessmen.lk admin team.</p>
<p><strong>Important:</strong> This is an internal platform review only. It is not government certification or a guarantee of business legitimacy.</p>
<?php if (isset($_GET['submitted'])): ?><p class="success">Your verification request was submitted.</p><?php endif; ?>
<?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
<?php if ($current): ?>
<section class="card"><h2>Latest submission</h2>
<p><strong>BR Number:</strong> <?= h($current['br_number']) ?></p>
<p><strong>Status:</strong> <?= h($current['verification_status'] === 'reviewed' ? 'Approved' : ucfirst($current['verification_status'])) ?></p>
<p><strong>Submitted:</strong> <?= h($current['submitted_at']) ?></p>
<?php if (!empty($current['admin_notes'])): ?><p><strong>Admin note:</strong> <?= h($current['admin_notes']) ?></p><?php endif; ?>
</section>
<?php endif; ?>
<section class="card"><h2>Submit / Resubmit documents</h2>
<form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
<label>Business Registration (BR) Number</label><input name="br_number" maxlength="80" required>
<label>Supporting document (PDF, JPG, PNG — max 5 MB)</label><input type="file" name="supporting_document" accept=".pdf,.jpg,.jpeg,.png" required>
<button type="submit">Submit for Review</button>
</form></section>
<p><a href="owner_dashboard.php">Back to Owner Dashboard</a></p>
</main><script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script src="assets/js/premium.js?v=14"></script>
</body></html>

