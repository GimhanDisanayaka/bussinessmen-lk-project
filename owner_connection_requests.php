<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_login();
if (($_SESSION['role'] ?? '') !== 'owner') { http_response_code(403); exit('Access denied. Business owners only.'); }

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
            bl.listing_id, bl.title AS listing_title, u.full_name AS investor_name, u.email AS investor_email
     FROM connection_requests cr
     JOIN business_listings bl ON bl.listing_id = cr.listing_id
     JOIN users u ON u.user_id = cr.sender_id
     WHERE bl.user_id = ?
     ORDER BY CASE cr.request_status WHEN 'pending' THEN 0 WHEN 'accepted' THEN 1 ELSE 2 END, cr.created_at DESC"
);
$stmt->execute([$userId]);
$requests = $stmt->fetchAll();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Connection Requests | Bussinessmen.lk</title><link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
<link rel="stylesheet" href="assets/css/premium.css?v=14"><link rel="stylesheet" href="assets/css/luxe.css?v=14">
</head><body><main class="wrap">
<div class="topbar"><span class="eyebrow">BUSSINESSMEN.LK</span><a href="owner_dashboard.php">Owner Dashboard</a></div>
<p class="eyebrow">BUSINESS OWNER AREA</p><h1>Connection Requests</h1>
<p class="muted">Review investors who want to connect about your approved business listings.</p>
<?php if ($notice): ?><div class="notice"><?= h($notice) ?></div><?php endif; ?>
<?php if ($error): ?><div class="error"><?= h($error) ?></div><?php endif; ?>
<?php if (!$requests): ?><section class="request"><h3>No connection requests yet</h3><p class="meta">When an investor sends a request for one of your listings, it will appear here.</p></section>
<?php else: foreach ($requests as $r): ?>
<article class="request">
<div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
<div><h3><?= h($r['listing_title']) ?></h3><p class="meta">Investor: <?= h($r['investor_name']) ?> · <?= h($r['investor_email']) ?></p><p class="meta">Received: <?= h($r['created_at']) ?></p></div>
<div class="status"><?= h($r['request_status']) ?></div>
</div>
<p><?= nl2br(h($r['request_message'] ?? 'No message was included.')) ?></p>
<?php if ($r['request_status'] === 'pending'): ?>
<div class="actions">
<form class="inline" method="post"><input type="hidden" name="csrf_token" value="<?= h($csrf) ?>"><input type="hidden" name="request_id" value="<?= (int)$r['request_id'] ?>"><input type="hidden" name="action" value="accept"><button class="btn" type="submit">Accept Request</button></form>
<form class="inline" method="post" onsubmit="return confirm('Reject this connection request?');"><input type="hidden" name="csrf_token" value="<?= h($csrf) ?>"><input type="hidden" name="request_id" value="<?= (int)$r['request_id'] ?>"><input type="hidden" name="action" value="reject"><button class="btn btn-secondary" type="submit">Reject</button></form>
</div>
<?php elseif ($r['request_status'] === 'accepted'): ?>
<p><a class="btn" href="conversation.php?request_id=<?= (int)$r['request_id'] ?>">Open Conversation</a></p>
<?php endif; ?>
</article>
<?php endforeach; endif; ?>
</main><script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script src="assets/js/premium.js?v=14"></script>
</body></html>


