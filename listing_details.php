<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
if (!$isAdmin && ($_SESSION['role'] ?? '') !== 'investor') {
    deny_access('Access denied.');
}
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { http_response_code(404); exit('Listing not found.'); }

$stmt = $pdo->prepare(
    "SELECT bl.*, d.district_name, bc.category_name AS business_category,
            pc.category_name AS product_category, bs.stage_name, u.full_name AS owner_name
     FROM business_listings bl
     JOIN districts d ON d.district_id = bl.district_id
     JOIN categories bc ON bc.category_id = bl.business_category_id
     JOIN categories pc ON pc.category_id = bl.product_category_id
     JOIN business_stages bs ON bs.stage_id = bl.stage_id
     JOIN users u ON u.user_id = bl.user_id
     WHERE bl.listing_id = ? AND bl.listing_status = 'approved' AND u.account_status = 'active' LIMIT 1"
);
$stmt->execute([$id]);
$item = $stmt->fetch();
if (!$item) { http_response_code(404); exit('This listing is not available.'); }

$existing = $pdo->prepare('SELECT request_status FROM connection_requests WHERE sender_id = ? AND listing_id = ? LIMIT 1');
$existing->execute([(int)$_SESSION['user_id'], $id]);
$request = $existing->fetch();

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>
<?php require_once __DIR__ . '/includes/layout.php'; app_start($item['title'], $isAdmin ? 'matches.php' : 'investor_dashboard.php'); ?>
<div class="narrow">
  <p><a href="<?= $isAdmin ? 'matches.php' : 'investor_dashboard.php' ?>">← Back to opportunities</a></p>
  <?php page_title($item['title']); ?>
  <section class="card">
    <dl class="details">
      <div><dt>Required amount</dt><dd>LKR <?= number_format((float)$item['required_amount'], 2) ?></dd></div>
      <div><dt>Business category</dt><dd><?= h($item['business_category']) ?></dd></div>
      <div><dt>Product / service</dt><dd><?= h($item['product_category']) ?></dd></div>
      <div><dt>District</dt><dd><?= h($item['district_name']) ?></dd></div>
      <div><dt>Business stage</dt><dd><?= h($item['stage_name']) ?></dd></div>
      <div><dt>Business owner</dt><dd><?= h($item['owner_name']) ?></dd></div>
    </dl>
  </section>
  <section class="card"><h2>Business description</h2><p><?= nl2br(h($item['description'])) ?></p></section>
  <?php if ($isAdmin): ?>
  <?php elseif ($request): ?>
    <div class="alert">You have already sent a connection request. Current status: <?= status_badge($request['request_status']) ?></div>
  <?php else: ?>
    <section class="card"><h2>Request an introduction</h2>
      <form method="post" action="send_connection_request.php">
        <input type="hidden" name="listing_id" value="<?= (int)$item['listing_id'] ?>">
        <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
        <label>Message to the business owner (optional)<textarea name="request_message" rows="4" maxlength="2000" placeholder="Introduce yourself and say why you would like to connect."></textarea></label>
        <button class="btn" type="submit">Send connection request</button>
      </form>
    </section>
  <?php endif; ?>
  <?php if (!$isAdmin): ?><div class="note"><strong>Platform disclaimer</strong><p>This request only asks to be introduced to the business owner. It is not an investment commitment or offer. Bussinessmen.lk does not handle funds or provide financial advice.</p></div><?php endif; ?>
</div>
<?php app_end(); ?>
