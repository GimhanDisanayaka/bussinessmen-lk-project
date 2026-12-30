<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

if (($_SESSION['role'] ?? '') !== 'owner') {
    deny_access('Access denied. This page is for business owners only.');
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
<?php require_once __DIR__ . '/includes/layout.php'; app_start('Dashboard', 'owner_dashboard.php');
page_title('Welcome, ' . ($_SESSION['full_name'] ?? 'Business Owner'), $businessName, '<a class="btn" href="add_listing.php">+ Add listing</a>'); ?>
<?php if (isset($_GET['created'])): ?><div class="alert alert-success">Listing submitted. It is waiting for admin review.</div><?php endif; ?>
<div class="stats">
  <div class="stat"><span>Total listings</span><strong><?= (int)($counts['total'] ?? 0) ?></strong></div>
  <div class="stat"><span>Pending review</span><strong><?= (int)($counts['pending'] ?? 0) ?></strong></div>
  <div class="stat"><span>Approved</span><strong><?= (int)($counts['approved'] ?? 0) ?></strong></div>
  <div class="stat"><span>New connection requests</span><strong><?= $pendingRequests ?></strong></div>
</div>
<h2>My business listings</h2>
<?php if (!$listings): ?>
  <section class="card empty"><h3>No listings yet</h3><p class="muted">Create your first listing. An administrator will review it.</p><a class="btn" href="add_listing.php">Create first listing</a></section>
<?php else: ?>
  <div class="grid">
  <?php foreach ($listings as $item): ?>
    <article class="card">
      <div class="head-row"><h3><?= h($item['title']) ?></h3><?= status_badge($item['listing_status']) ?></div>
      <p class="meta"><?= h($item['business_category']) ?> · <?= h($item['product_category']) ?> · <?= h($item['district_name']) ?></p>
      <p class="amount">LKR <?= number_format((float)$item['required_amount'], 2) ?></p>
      <p class="meta">Stage: <?= h($item['stage_name']) ?> · Created <?= h(date('Y-m-d', strtotime($item['created_at']))) ?></p>
    </article>
  <?php endforeach; ?>
  </div>
<?php endif; ?>
<div class="note"><strong>Platform reminder</strong><p>Bussinessmen.lk is an introduction platform only. It does not process investments or provide financial advice. Listing approval is an internal platform review and is not a government certification or guarantee.</p></div>
<?php app_end(); ?>
