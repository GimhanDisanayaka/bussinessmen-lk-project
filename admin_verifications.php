<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
if (($_SESSION['role'] ?? '') !== 'admin') { http_response_code(403); exit('Access denied.'); }
require_once __DIR__ . '/config/database.php';
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$stmt = $pdo->query("SELECT vs.verification_id, vs.user_id, vs.br_number, vs.document_path, vs.verification_status,
                            vs.admin_notes, vs.submitted_at, u.full_name, u.email
                     FROM verification_submissions vs
                     JOIN users u ON u.user_id = vs.user_id
                     ORDER BY CASE WHEN vs.verification_status='pending' THEN 0 ELSE 1 END, vs.verification_id DESC");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Verification Review</title><link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>"><link rel="stylesheet" href="assets/css/premium.css?v=14"><link rel="stylesheet" href="assets/css/luxe.css?v=14">
</head>
<body><main class="container"><h1>Business Verification Requests</h1>
<p>Review uploaded documents carefully. Approval is an internal platform badge only, not official government verification.</p>
<?php if (($_GET['updated'] ?? '') === '1'): ?><p class="success">Verification review saved.</p><?php elseif (($_GET['updated'] ?? '') === '0'): ?><p class="error">This submission was already reviewed or could not be found.</p><?php endif; ?>
<?php if (!$rows): ?><p>No verification submissions found.</p><?php endif; ?>
<?php foreach ($rows as $r): ?>
<section class="card">
<h2><?= h($r['full_name'] ?? 'Business Owner') ?> — <?= h($r['br_number']) ?></h2>
<p>Email: <?= h($r['email']) ?> | Status: <strong><?= h($r['verification_status'] === 'reviewed' ? 'Approved' : ucfirst($r['verification_status'])) ?></strong></p>
<p>Submitted: <?= h($r['submitted_at']) ?></p>
<p><a href="admin_verification_document.php?id=<?= (int)$r['verification_id'] ?>">View supporting document</a></p>
<form method="post" action="review_verification.php">
<input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
<input type="hidden" name="verification_id" value="<?= (int)$r['verification_id'] ?>">
<label>Admin note</label><textarea name="admin_note" maxlength="500"><?= h($r['admin_notes']) ?></textarea>
<button name="decision" value="approved" type="submit">Approve</button>
<button name="decision" value="rejected" type="submit">Reject</button>
</form></section>
<?php endforeach; ?>
<p><a href="admin_dashboard.php">Back to Admin Dashboard</a></p></main><script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script src="assets/js/premium.js?v=14"></script>
</body></html>

