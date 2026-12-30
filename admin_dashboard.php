<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

if (($_SESSION['role'] ?? '') !== 'admin') {
    deny_access('Access denied. This page is for administrators only.');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$stmt = $pdo->query(
    "SELECT bl.listing_id, bl.title, bl.description, bl.required_amount, bl.created_at,
            d.district_name, bc.category_name AS business_category,
            pc.category_name AS product_category, bs.stage_name,
            u.full_name AS owner_name, u.email AS owner_email
     FROM business_listings bl
     JOIN districts d ON d.district_id = bl.district_id
     JOIN categories bc ON bc.category_id = bl.business_category_id
     JOIN categories pc ON pc.category_id = bl.product_category_id
     JOIN business_stages bs ON bs.stage_id = bl.stage_id
     JOIN users u ON u.user_id = bl.user_id
     WHERE bl.listing_status = 'pending'
     ORDER BY bl.created_at ASC"
);
$pendingListings = $stmt->fetchAll();

$counts = $pdo->query(
    "SELECT
       COUNT(*) AS total,
       SUM(listing_status = 'pending') AS pending,
       SUM(listing_status = 'approved') AS approved,
       SUM(listing_status = 'rejected') AS rejected
     FROM business_listings"
)->fetch();

$recentStmt = $pdo->query(
    "SELECT bl.listing_id, bl.title, bl.listing_status, bl.created_at, u.full_name AS owner_name
     FROM business_listings bl
     JOIN users u ON u.user_id = bl.user_id
     ORDER BY bl.created_at DESC
     LIMIT 8"
);
$recent = $recentStmt->fetchAll();
?>
<?php require_once __DIR__ . '/includes/layout.php'; app_start('Listings', 'admin_dashboard.php');
page_title('Listing review', 'Approve or reject new business listings.'); ?>
<?php if (isset($_GET['updated'])): ?>
  <div class="alert"><?= $_GET['updated'] === '1' ? 'Listing status updated.' : 'This listing was already reviewed or could not be found.' ?></div>
<?php endif; ?>
<div class="stats">
  <div class="stat"><span>All listings</span><strong><?= (int)($counts['total'] ?? 0) ?></strong></div>
  <div class="stat"><span>Pending</span><strong><?= (int)($counts['pending'] ?? 0) ?></strong></div>
  <div class="stat"><span>Approved</span><strong><?= (int)($counts['approved'] ?? 0) ?></strong></div>
  <div class="stat"><span>Rejected</span><strong><?= (int)($counts['rejected'] ?? 0) ?></strong></div>
</div>
<h2>Pending listings</h2>
<?php if (!$pendingListings): ?>
  <section class="card empty"><h3>No pending listings</h3><p class="muted">Nothing is waiting for review.</p></section>
<?php else: foreach ($pendingListings as $item): ?>
  <article class="card">
    <div class="head-row"><h3><?= h($item['title']) ?></h3><span class="amount">LKR <?= number_format((float)$item['required_amount'], 2) ?></span></div>
    <p class="meta"><?= h($item['owner_name']) ?> (<?= h($item['owner_email']) ?>) · <?= h(date('Y-m-d H:i', strtotime($item['created_at']))) ?></p>
    <p class="meta"><?= h($item['business_category']) ?> · <?= h($item['product_category']) ?> · <?= h($item['district_name']) ?> · <?= h($item['stage_name']) ?></p>
    <p><?= nl2br(h($item['description'])) ?></p>
    <form method="post" action="review_listing.php" class="actions">
      <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
      <input type="hidden" name="listing_id" value="<?= (int)$item['listing_id'] ?>">
      <button class="btn" type="submit" name="decision" value="approved">Approve</button>
      <button class="btn btn-danger" type="submit" name="decision" value="rejected" onclick="return confirm('Are you sure you want to reject this listing?')">Reject</button>
    </form>
  </article>
<?php endforeach; endif; ?>
<h2 style="margin-top:28px">Recent listings</h2>
<section class="card table-wrap"><table>
  <thead><tr><th>Business</th><th>Owner</th><th>Status</th></tr></thead>
  <tbody>
  <?php foreach ($recent as $item): ?>
    <tr><td><?= h($item['title']) ?></td><td><?= h($item['owner_name']) ?></td><td><?= status_badge($item['listing_status']) ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$recent): ?><tr><td colspan="3">No listings have been submitted yet.</td></tr><?php endif; ?>
  </tbody>
</table></section>
<div class="note"><strong>Admin review notice</strong><p>Approval is an internal platform review only. It is not government certification, financial due diligence, or a guarantee of business performance or investment outcomes.</p></div>
<?php app_end(); ?>
