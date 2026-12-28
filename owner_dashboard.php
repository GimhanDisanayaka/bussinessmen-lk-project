<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

if (($_SESSION['role'] ?? '') !== 'owner') {
    http_response_code(403);
    exit('Access denied. This page is for business owners only.');
}

$userId = (int)$_SESSION['user_id'];
$profileStmt = $pdo->prepare('SELECT business_name FROM business_profiles WHERE user_id = ?');
$profileStmt->execute([$userId]);
$profile = $profileStmt->fetch();
$businessName = $profile['business_name'] ?? 'My Business';

$listStmt = $pdo->prepare(
    "SELECT bl.listing_id, bl.title, bl.required_amount, bl.listing_status, bl.created_at,
            d.district_name, bc.category_name AS business_category,
            pc.category_name AS product_category, bs.stage_name
     FROM business_listings bl
     JOIN districts d ON d.district_id = bl.district_id
     JOIN categories bc ON bc.category_id = bl.business_category_id
     JOIN categories pc ON pc.category_id = bl.product_category_id
     JOIN business_stages bs ON bs.stage_id = bl.stage_id
     WHERE bl.user_id = ?
     ORDER BY bl.created_at DESC"
);
$listStmt->execute([$userId]);
$listings = $listStmt->fetchAll();

$countStmt = $pdo->prepare(
    "SELECT
       COUNT(*) AS total,
       SUM(listing_status = 'pending') AS pending,
       SUM(listing_status = 'approved') AS approved
     FROM business_listings WHERE user_id = ?"
);
$countStmt->execute([$userId]);
$counts = $countStmt->fetch();

$requestCountStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM connection_requests cr
     JOIN business_listings bl ON bl.listing_id = cr.listing_id
     WHERE bl.user_id = ? AND cr.request_status = 'pending'"
);
$requestCountStmt->execute([$userId]);
$pendingRequests = (int)$requestCountStmt->fetchColumn();
function status_class(string $status): string {
    return match ($status) {
        'approved' => 'status-approved',
        'rejected' => 'status-rejected',
        'closed' => 'status-closed',
        default => 'status-pending'
    };
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Business Owner Dashboard | Bussinessmen.lk</title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
  
<link rel="stylesheet" href="assets/css/premium.css?v=14"><link rel="stylesheet" href="assets/css/luxe.css?v=14">
</head>
<body class="dash">
<main class="container dashboard">
  <div class="topbar"><span class="eyebrow">BUSSINESSMEN.LK</span><nav><a href="verification.php">Business Verification</a> &nbsp; <a href="owner_connection_requests.php">Connection Requests (<?= $pendingRequests ?> pending)</a> &nbsp; <a href="logout.php">Logout</a></nav></div>
  <p class="eyebrow">BUSINESS OWNER AREA</p>
  <h1>Welcome, <?= h($_SESSION['full_name'] ?? 'Business Owner') ?></h1>
  <p class="muted">Manage your business profile and investment opportunity listings.</p>

  <section class="panel">
    <p class="small">BUSINESS PROFILE</p>
    <h2><?= h($businessName) ?></h2>
    <p class="muted">Your registered business profile.</p>
  </section>

  <div class="stats">
    <div class="stat"><span class="muted">Total listings</span><strong><?= (int)($counts['total'] ?? 0) ?></strong></div>
    <div class="stat"><span class="muted">Pending review</span><strong><?= (int)($counts['pending'] ?? 0) ?></strong></div>
    <div class="stat"><span class="muted">Approved listings</span><strong><?= (int)($counts['approved'] ?? 0) ?></strong></div>
  </div>

  <div class="topbar">
    <h2>My Business Listings</h2>
    <a class="btn" href="add_listing.php">+ Add Listing</a>
  </div>

  <?php if (!$listings): ?>
    <section class="panel">
      <h3>No listings yet</h3>
      <p>Create your first business opportunity listing. It will be submitted as pending for admin review.</p>
      <a class="btn" href="add_listing.php">Create First Listing</a>
    </section>
  <?php else: ?>
    <?php foreach ($listings as $item): ?>
      <article class="listing">
        <div class="listing-head">
          <h3><?= h($item['title']) ?></h3>
          <span class="status <?= status_class($item['listing_status']) ?>"><?= h($item['listing_status']) ?></span>
        </div>
        <p class="meta"><?= h($item['business_category']) ?> · <?= h($item['product_category']) ?> · <?= h($item['district_name']) ?></p>
        <p>Required amount: <strong>LKR <?= number_format((float)$item['required_amount'], 2) ?></strong></p>
        <p class="meta">Stage: <?= h($item['stage_name']) ?> · Created: <?= h(date('Y-m-d', strtotime($item['created_at']))) ?></p>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>

  <section class="disclaimer">
    <strong>Platform reminder</strong>
    <p>Bussinessmen.lk is an introduction platform only. It does not process investments or provide financial advice. Listing approval is an internal platform review and is not a government certification or guarantee.</p>
  </section>
</main>
<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script src="assets/js/premium.js?v=14"></script>
</body>
</html>


