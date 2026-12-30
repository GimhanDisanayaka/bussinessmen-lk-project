<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_login();
if (($_SESSION['role'] ?? '') !== 'investor') { deny_access('Access denied. Investors only.'); }
$userId = (int)$_SESSION['user_id'];
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf_token'];
$notice = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, $_POST['csrf_token'] ?? '')) $error = 'Invalid request. Refresh the page and try again.';
    else {
        $requestId = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);
        $action = $_POST['action'] ?? '';
        if (!$requestId || $action !== 'cancel') $error = 'Invalid action.';
        else {
            $up = $pdo->prepare("UPDATE connection_requests SET request_status='cancelled' WHERE request_id=? AND sender_id=? AND request_status='pending'");
            $up->execute([$requestId, $userId]);
            if ($up->rowCount() === 1) $notice = 'Your request has been cancelled.';
            else $error = 'Only pending requests that you sent can be cancelled.';
        }
    }
}
$stmt = $pdo->prepare(
    "SELECT cr.request_id, cr.request_message, cr.request_status, cr.created_at,
            bl.title AS listing_title, bl.listing_id, owner.full_name AS owner_name,
            owner.account_status AS owner_status
     FROM connection_requests cr
     JOIN business_listings bl ON bl.listing_id=cr.listing_id
     JOIN users owner ON owner.user_id=bl.user_id
     WHERE cr.sender_id=?
     ORDER BY cr.created_at DESC"
);
$stmt->execute([$userId]); $requests = $stmt->fetchAll();
?>
<?php require_once __DIR__ . '/includes/layout.php'; app_start('My requests', 'investor_requests.php'); ?>
<div class="narrow">
<?php page_title('My connection requests', 'Requests you have sent to business owners.'); ?>
<?php if ($notice): ?><div class="alert alert-success"><?= h($notice) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
<?php if (!$requests): ?>
  <section class="card empty"><h3>No requests yet</h3><p class="muted">Open an approved listing and send a connection request.</p><a class="btn" href="investor_dashboard.php">Browse listings</a></section>
<?php else: foreach ($requests as $r): ?>
  <article class="card">
    <div class="head-row"><h3><?= h($r['listing_title']) ?></h3><?= status_badge($r['request_status']) ?></div>
    <p class="meta">Business owner: <?= h($r['owner_name']) ?> · Sent: <?= h($r['created_at']) ?></p>
    <p><?= nl2br(h($r['request_message'] ?? 'No message included.')) ?></p>
    <div class="actions">
      <?php if ($r['request_status'] === 'pending'): ?>
        <form method="post" onsubmit="return confirm('Cancel this connection request?');"><input type="hidden" name="csrf_token" value="<?= h($csrf) ?>"><input type="hidden" name="request_id" value="<?= (int)$r['request_id'] ?>"><input type="hidden" name="action" value="cancel"><button class="btn btn-danger" type="submit">Cancel request</button></form>
      <?php elseif ($r['request_status'] === 'accepted' && $r['owner_status'] === 'active'): ?>
        <a class="btn" href="conversation.php?request_id=<?= (int)$r['request_id'] ?>">Open conversation</a>
      <?php elseif ($r['request_status'] === 'accepted'): ?>
        <span class="muted small">Messaging unavailable (account suspended).</span>
      <?php endif; ?>
      <?php if ($r['owner_status'] === 'active'): ?>
      <a class="btn btn-secondary" href="listing_details.php?id=<?= (int)$r['listing_id'] ?>">View listing</a>
      <?php endif; ?>
    </div>
  </article>
<?php endforeach; endif; ?>
</div>
<?php app_end(); ?>
