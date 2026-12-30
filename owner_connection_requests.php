<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_login();
if (($_SESSION['role'] ?? '') !== 'owner') { deny_access('Access denied. Business owners only.'); }

$userId = (int)$_SESSION['user_id'];
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf_token'];
$notice = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, $_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Refresh the page and try again.';
    } else {
        $requestId = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);
        $action = $_POST['action'] ?? '';
        if (!$requestId || !in_array($action, ['accept', 'reject'], true)) {
            $error = 'Invalid request action.';
        } else {
            $newStatus = $action === 'accept' ? 'accepted' : 'rejected';
            $update = $pdo->prepare(
                "UPDATE connection_requests cr
                 JOIN business_listings bl ON bl.listing_id = cr.listing_id
                 SET cr.request_status = ?
                 WHERE cr.request_id = ? AND bl.user_id = ? AND cr.request_status = 'pending'"
            );
            $update->execute([$newStatus, $requestId, $userId]);
            if ($update->rowCount() === 1) $notice = 'Connection request ' . $newStatus . '.';
            else $error = 'This request may already have been handled, or it does not belong to your business.';
        }
    }
}

$stmt = $pdo->prepare(
    "SELECT cr.request_id, cr.request_message, cr.request_status, cr.created_at,
            bl.listing_id, bl.title AS listing_title, u.full_name AS investor_name,
            CASE WHEN cr.request_status = 'accepted' THEN u.email ELSE NULL END AS investor_email
     FROM connection_requests cr
     JOIN business_listings bl ON bl.listing_id = cr.listing_id
     JOIN users u ON u.user_id = cr.sender_id
     WHERE bl.user_id = ?
     ORDER BY CASE cr.request_status WHEN 'pending' THEN 0 WHEN 'accepted' THEN 1 ELSE 2 END, cr.created_at DESC"
);
$stmt->execute([$userId]);
$requests = $stmt->fetchAll();
?>
<?php require_once __DIR__ . '/includes/layout.php'; app_start('Connection requests', 'owner_connection_requests.php'); ?>
<div class="narrow">
<?php page_title('Connection requests', 'Investors who want to connect about your listings.'); ?>
<?php if ($notice): ?><div class="alert alert-success"><?= h($notice) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
<?php if (!$requests): ?>
  <section class="card empty"><h3>No connection requests yet</h3><p class="muted">Requests for your listings will appear here.</p></section>
<?php else: foreach ($requests as $r): ?>
  <article class="card">
    <div class="head-row"><h3><?= h($r['listing_title']) ?></h3><?= status_badge($r['request_status']) ?></div>
    <p class="meta">Investor: <?= h($r['investor_name']) ?><?= $r['request_status'] === 'accepted' && $r['investor_email'] !== null ? ' · ' . h($r['investor_email']) : '' ?> · Received: <?= h($r['created_at']) ?></p>
    <p><?= nl2br(h($r['request_message'] ?? 'No message was included.')) ?></p>
    <?php if ($r['request_status'] === 'pending'): ?>
      <div class="actions">
        <form method="post"><input type="hidden" name="csrf_token" value="<?= h($csrf) ?>"><input type="hidden" name="request_id" value="<?= (int)$r['request_id'] ?>"><input type="hidden" name="action" value="accept"><button class="btn" type="submit">Accept</button></form>
        <form method="post" onsubmit="return confirm('Reject this connection request?');"><input type="hidden" name="csrf_token" value="<?= h($csrf) ?>"><input type="hidden" name="request_id" value="<?= (int)$r['request_id'] ?>"><input type="hidden" name="action" value="reject"><button class="btn btn-danger" type="submit">Reject</button></form>
      </div>
    <?php elseif ($r['request_status'] === 'accepted'): ?>
      <div class="actions"><a class="btn" href="conversation.php?request_id=<?= (int)$r['request_id'] ?>">Open conversation</a></div>
    <?php endif; ?>
  </article>
<?php endforeach; endif; ?>
</div>
<?php app_end(); ?>
