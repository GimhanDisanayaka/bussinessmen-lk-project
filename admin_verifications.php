<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
if (($_SESSION['role'] ?? '') !== 'admin') { deny_access('Access denied.'); }
require_once __DIR__ . '/config/database.php';
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$stmt = $pdo->query("SELECT vs.verification_id, vs.user_id, vs.br_number, vs.document_path, vs.verification_status,
                            vs.admin_notes, vs.submitted_at, u.full_name, u.email
                     FROM verification_submissions vs
                     JOIN users u ON u.user_id = vs.user_id
                     ORDER BY CASE WHEN vs.verification_status='pending' THEN 0 ELSE 1 END, vs.verification_id DESC");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php require_once __DIR__ . '/includes/layout.php'; app_start('Verifications', 'admin_verifications.php'); ?>
<div class="narrow">
<?php page_title('Business verifications', 'Approval is an internal badge only, not government verification.'); ?>
<?php if (($_GET['updated'] ?? '') === '1'): ?><div class="alert alert-success">Verification review saved.</div><?php elseif (($_GET['updated'] ?? '') === '0'): ?><div class="alert alert-error">This submission was already reviewed or could not be found.</div><?php endif; ?>
<?php if (!$rows): ?><section class="card empty"><p class="muted">No verification submissions found.</p></section><?php endif; ?>
<?php foreach ($rows as $r): ?>
  <section class="card">
    <div class="head-row"><h3><?= h($r['full_name'] ?? 'Business Owner') ?> · <?= h($r['br_number']) ?></h3><?= status_badge($r['verification_status']) ?></div>
    <p class="meta"><?= h($r['email']) ?> · Submitted <?= h($r['submitted_at']) ?></p>
    <p><a href="admin_verification_document.php?id=<?= (int)$r['verification_id'] ?>">View supporting document</a></p>
    <form method="post" action="review_verification.php">
      <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
      <input type="hidden" name="verification_id" value="<?= (int)$r['verification_id'] ?>">
      <label>Admin note<textarea name="admin_note" maxlength="500"><?= h($r['admin_notes']) ?></textarea></label>
      <div class="actions"><button class="btn" name="decision" value="approved" type="submit">Approve</button><button class="btn btn-danger" name="decision" value="rejected" type="submit">Reject</button></div>
    </form>
  </section>
<?php endforeach; ?>
</div>
<?php app_end(); ?>
