<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_login();
if (($_SESSION['role'] ?? '') !== 'investor') { http_response_code(403); exit('Access denied. Investors only.'); }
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
            bl.title AS listing_title, bl.listing_id, owner.full_name AS owner_name
     FROM connection_requests cr
     JOIN business_listings bl ON bl.listing_id=cr.listing_id
     JOIN users owner ON owner.user_id=bl.user_id
     WHERE cr.sender_id=?
     ORDER BY cr.created_at DESC"
);
$stmt->execute([$userId]); $requests = $stmt->fetchAll();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>My Connection Requests | Bussinessmen.lk</title><link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
<link rel="stylesheet" href="assets/css/premium.css?v=14"><link rel="stylesheet" href="assets/css/luxe.css?v=14">
</head><body><main class="wrap">
<div class="topbar"><span class="eyebrow">BUSSINESSMEN.LK</span><a href="investor_dashboard.php">Investor Dashboard</a></div>
<p class="eyebrow">INVESTOR AREA</p><h1>My Connection Requests</h1>
<p class="muted">Track the requests you have sent to business owners.</p>
<?php if ($notice): ?><div class="notice"><?= h($notice) ?></div><?php endif; ?>
<?php if ($error): ?><div class="error"><?= h($error) ?></div><?php endif; ?>
<?php if (!$requests): ?><section class="request"><h3>You have not sent any connection requests</h3><p class="meta">Visit an approved listing and use the Send Connection Request option.</p></section>
<?php else: foreach ($requests as $r): ?>
<article class="request">
<div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
<div><h3><?= h($r['listing_title']) ?></h3><p class="meta">Business owner: <?= h($r['owner_name']) ?> · Sent: <?= h($r['created_at']) ?></p></div>
<div class="status"><?= h($r['request_status']) ?></div>
</div>
<p><?= nl2br(h($r['request_message'] ?? 'No message included.')) ?></p>
<div class="actions">
<?php if ($r['request_status'] === 'pending'): ?>
<form method="post" onsubmit="return confirm('Cancel this connection request?');"><input type="hidden" name="csrf_token" value="<?= h($csrf) ?>"><input type="hidden" name="request_id" value="<?= (int)$r['request_id'] ?>"><input type="hidden" name="action" value="cancel"><button class="btn btn-secondary" type="submit">Cancel Request</button></form>
<?php elseif ($r['request_status'] === 'accepted'): ?>
<a class="btn" href="conversation.php?request_id=<?= (int)$r['request_id'] ?>">Open Conversation</a>
<?php endif; ?>
<a class="btn btn-secondary" href="listing_details.php?id=<?= (int)$r['listing_id'] ?>">View Listing</a>
</div>
</article>
<?php endforeach; endif; ?>
</main><script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script src="assets/js/premium.js?v=14"></script>
</body></html>


