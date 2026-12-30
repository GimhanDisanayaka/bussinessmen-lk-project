<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_login();
$userId = (int)$_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['owner', 'investor'], true)) { deny_access('Access denied.'); }
$requestId = filter_input(INPUT_GET, 'request_id', FILTER_VALIDATE_INT);
if (!$requestId) { http_response_code(400); exit('Invalid conversation.'); }

$access = $pdo->prepare(
    "SELECT cr.request_id, cr.sender_id, cr.request_status, bl.title, bl.user_id AS owner_id,
            investor.full_name AS investor_name, owner.full_name AS owner_name,
            investor.account_status AS investor_status, owner.account_status AS owner_status
     FROM connection_requests cr
     JOIN business_listings bl ON bl.listing_id=cr.listing_id
     JOIN users investor ON investor.user_id=cr.sender_id
     JOIN users owner ON owner.user_id=bl.user_id
     WHERE cr.request_id=?"
);
$access->execute([$requestId]); $conversation = $access->fetch();
if (!$conversation || !in_array($userId, [(int)$conversation['sender_id'], (int)$conversation['owner_id']], true)) {
    deny_access('You are not a participant in this conversation.');
}
if ($conversation['request_status'] !== 'accepted') {
    deny_access('Messaging is available only after the business owner accepts the connection request.');
}
if ($conversation['investor_status'] !== 'active' || $conversation['owner_status'] !== 'active') {
    deny_access('Messaging is unavailable because a participant account is suspended.');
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
<?php require_once __DIR__ . '/includes/layout.php'; app_start('Conversation', $role === 'owner' ? 'owner_connection_requests.php' : 'investor_requests.php'); ?>
<div class="narrow">
<p><a href="<?= h($back) ?>">← Back to requests</a></p>
<?php page_title($conversation['title'], 'Investor: ' . $conversation['investor_name'] . ' · Owner: ' . $conversation['owner_name']); ?>
<section class="card"><div class="chat">
  <?php if (!$messages): ?><p class="muted center">No messages yet. Start the conversation below.</p><?php endif; ?>
  <?php foreach ($messages as $m): ?><div class="msg <?= (int)$m['sender_id'] === $userId ? 'mine' : '' ?>">
    <div class="meta"><?= h($m['full_name']) ?> · <?= h($m['sent_at']) ?></div>
    <div><?= nl2br(h($m['message'])) ?></div></div><?php endforeach; ?>
</div></section>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
<form class="card" method="post"><input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
  <label for="message">Your message<textarea id="message" name="message" maxlength="3000" required placeholder="Write a message"></textarea></label>
  <button class="btn" type="submit">Send</button>
</form>
<p class="muted small">Do not share passwords or sensitive personal information. Bussinessmen.lk does not process payments or investments.</p>
</div>
<script>const chat=document.querySelector('.chat');chat.scrollTop=chat.scrollHeight;</script>
<?php app_end(); ?>
