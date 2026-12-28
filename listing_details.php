<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

if (($_SESSION['role'] ?? '') !== 'investor') {
    http_response_code(403);
    exit('Access denied.');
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
     WHERE bl.listing_id = ? AND bl.listing_status = 'approved' LIMIT 1"
);
$stmt->execute([$id]);
$item = $stmt->fetch();
if (!$item) { http_response_code(404); exit('This listing is not available.'); }

$existing = $pdo->prepare('SELECT request_status FROM connection_requests WHERE sender_id = ? AND listing_id = ? LIMIT 1');
$existing->execute([(int)$_SESSION['user_id'], $id]);
$request = $existing->fetch();

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($item['title']) ?> | Bussinessmen.lk</title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
<link rel="stylesheet" href="assets/css/premium.css?v=14"><link rel="stylesheet" href="assets/css/luxe.css?v=14">
</head>
<body>
<main class="container form-wrap">
  <a class="back-link" href="investor_dashboard.php">← Back to opportunities</a>
  <p class="eyebrow">BUSINESS OPPORTUNITY</p>
  <h1><?= h($item['title']) ?></h1>
  <section class="panel">
    <p><strong>Required amount:</strong> LKR <?= number_format((float)$item['required_amount'], 2) ?></p>
    <p><strong>Business category:</strong> <?= h($item['business_category']) ?></p>
    <p><strong>Product / service:</strong> <?= h($item['product_category']) ?></p>
    <p><strong>District:</strong> <?= h($item['district_name']) ?></p>
    <p><strong>Business stage:</strong> <?= h($item['stage_name']) ?></p>
    <p><strong>Business owner:</strong> <?= h($item['owner_name']) ?></p>
  </section>
  <h2>Business Description</h2>
  <p><?= nl2br(h($item['description'])) ?></p>

  <?php if ($request): ?>
    <div class="alert">You have already sent a connection request. Current status: <strong><?= h($request['request_status']) ?></strong>.</div>
  <?php else: ?>
    <h2>Request an Introduction</h2>
    <form method="post" action="send_connection_request.php">
      <input type="hidden" name="listing_id" value="<?= (int)$item['listing_id'] ?>">
      <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
      <label>Message to the business owner (optional)
        <textarea name="request_message" rows="4" maxlength="2000" placeholder="Briefly introduce yourself and explain why you would like to connect."></textarea>
      </label>
      <button class="btn full" type="submit">Send Connection Request</button>
    </form>
  <?php endif; ?>

  <section class="disclaimer">
    <strong>Platform disclaimer</strong>
    <p>This request only asks to be introduced to the business owner. It is not an investment commitment or offer. Bussinessmen.lk does not handle funds or provide financial advice.</p>
  </section>
</main>
<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script src="assets/js/premium.js?v=14"></script>
</body>
</html>

