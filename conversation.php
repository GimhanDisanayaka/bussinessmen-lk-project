<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_login();
$userId = (int)$_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['owner', 'investor'], true)) { http_response_code(403); exit('Access denied.'); }
$requestId = filter_input(INPUT_GET, 'request_id', FILTER_VALIDATE_INT);
if (!$requestId) { http_response_code(400); exit('Invalid conversation.'); }

$access = $pdo->prepare(
    "SELECT cr.request_id, cr.sender_id, cr.request_status, bl.title, bl.user_id AS owner_id,
            investor.full_name AS investor_name, owner.full_name AS owner_name
     FROM connection_requests cr
     JOIN business_listings bl ON bl.listing_id=cr.listing_id
     JOIN users investor ON investor.user_id=cr.sender_id
     JOIN users owner ON owner.user_id=bl.user_id
     WHERE cr.request_id=?"
);
$access->execute([$requestId]); $conversation = $access->fetch();
if (!$conversation || !in_array($userId, [(int)$conversation['sender_id'], (int)$conversation['owner_id']], true)) {
    http_response_code(403); exit('You are not a participant in this conversation.');
}
if ($conversation['request_status'] !== 'accepted') {
    http_response_code(403); exit('Messaging is available only after the business owner accepts the connection request.');
}
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf_token']; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, $_POST['csrf_token'] ?? '')) $error = 'Invalid request. Refresh and try again.';
    else {
        $message = trim($_POST['message'] ?? '');
        if ($message === '' || mb_strlen($message) > 3000) $error = 'Enter a message of 1 to 3000 characters.';
        else {
            $insert = $pdo->prepare("INSERT INTO messages (request_id, sender_id, message) VALUES (?, ?, ?)");
            $insert->execute([$requestId, $userId, $message]);
            header('Location: conversation.php?request_id=' . $requestId);
            exit;
        }
    }
}
$msgStmt = $pdo->prepare("SELECT m.message_id, m.sender_id, m.message, m.sent_at, u.full_name
                          FROM messages m JOIN users u ON u.user_id=m.sender_id
                          WHERE m.request_id=? ORDER BY m.sent_at ASC, m.message_id ASC");
$msgStmt->execute([$requestId]); $messages = $msgStmt->fetchAll();
$back = $role === 'owner' ? 'owner_connection_requests.php' : 'investor_requests.php';
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Conversation | Bussinessmen.lk</title><link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
<link rel="stylesheet" href="assets/css/premium.css?v=14"><link rel="stylesheet" href="assets/css/luxe.css?v=14">
</head><body><main class="wrap">
<div class="topbar"><span class="eyebrow">BUSSINESSMEN.LK</span><a href="<?= h($back) ?>">Back to Requests</a></div>
<p class="eyebrow">PRIVATE CONNECTION</p><h1><?= h($conversation['title']) ?></h1>
<p class="muted">Investor: <?= h($conversation['investor_name']) ?> · Business owner: <?= h($conversation['owner_name']) ?></p>
<div class="chat">
<?php if (!$messages): ?><p class="muted">No messages yet. Start the conversation below.</p><?php endif; ?>
<?php foreach ($messages as $m): ?><div class="msg <?= (int)$m['sender_id'] === $userId ? 'mine' : '' ?>">
<div class="meta"><?= h($m['full_name']) ?> · <?= h($m['sent_at']) ?></div>
<div><?= nl2br(h($m['message'])) ?></div></div><?php endforeach; ?>
</div>
<?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
<form class="compose" method="post"><input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
<label for="message">Your message</label><textarea id="message" name="message" maxlength="3000" required placeholder="Write a message to the other participant..."></textarea>
<button class="btn" type="submit">Send Message</button></form>
<p class="muted">Keep communication respectful. Do not share passwords or sensitive personal information. Bussinessmen.lk does not process payments or investments.</p>
</main><script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script src="assets/js/premium.js?v=14"></script>
</body></html>


