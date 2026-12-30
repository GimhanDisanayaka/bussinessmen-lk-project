<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

if (($_SESSION['role'] ?? '') !== 'investor') {
    deny_access('Access denied. This page is for investors only.');
}

$userId = (int)$_SESSION['user_id'];

function investorPreferenceIds(PDO $pdo, string $table, string $column, int $userId): array {
    $allowed = [
        'investor_preferred_categories' => 'category_id',
        'investor_preferred_product_categories' => 'category_id',
        'investor_preferred_districts' => 'district_id',
        'investor_preferred_stages' => 'stage_id'
    ];
    if (!isset($allowed[$table]) || $allowed[$table] !== $column) return [];
    $stmt = $pdo->prepare("SELECT {$column} FROM {$table} WHERE user_id=?");
    $stmt->execute([$userId]);
    return array_map('intval', array_column($stmt->fetchAll(), $column));
}

// Load investor preferences for the recommendation preview.
$prefStmt = $pdo->prepare("SELECT min_budget, max_budget FROM investor_preferences WHERE user_id=?");
$prefStmt->execute([$userId]);
$budgetPreference = $prefStmt->fetch();

$businessPrefs = investorPreferenceIds($pdo, 'investor_preferred_categories', 'category_id', $userId);
$productPrefs = investorPreferenceIds($pdo, 'investor_preferred_product_categories', 'category_id', $userId);
$districtPrefs = investorPreferenceIds($pdo, 'investor_preferred_districts', 'district_id', $userId);
$stagePrefs = investorPreferenceIds($pdo, 'investor_preferred_stages', 'stage_id', $userId);

$recommended = [];
if ($budgetPreference) {
    $allStmt = $pdo->query(
        "SELECT bl.listing_id, bl.title, bl.description, bl.required_amount, bl.business_category_id,
                bl.product_category_id, bl.district_id, bl.stage_id,
                d.district_name, d.province_name,
                bc.category_name AS business_category,
                pc.category_name AS product_category,
                bs.stage_name
         FROM business_listings bl
         JOIN districts d ON d.district_id=bl.district_id
         JOIN categories bc ON bc.category_id=bl.business_category_id
         JOIN categories pc ON pc.category_id=bl.product_category_id
         JOIN business_stages bs ON bs.stage_id=bl.stage_id
         JOIN users u ON u.user_id=bl.user_id
         WHERE bl.listing_status='approved' AND u.account_status='active'"
    );
    $allListings = $allStmt->fetchAll();

    $preferredProvinces = [];
    if ($districtPrefs) {
        $marks = implode(',', array_fill(0, count($districtPrefs), '?'));
        $provinceStmt = $pdo->prepare("SELECT DISTINCT province_name FROM districts WHERE district_id IN ($marks)");
        $provinceStmt->execute($districtPrefs);
        $preferredProvinces = array_column($provinceStmt->fetchAll(), 'province_name');
    }

    foreach ($allListings as $item) {
        $amount = (float)$item['required_amount'];
        $min = (float)$budgetPreference['min_budget'];
        $max = (float)$budgetPreference['max_budget'];

        if ($amount >= $min && $amount <= $max) {
            $amountScore = 1.0;
        } elseif (($min > 0 && $amount >= $min * 0.8 && $amount < $min) ||
                  ($max > 0 && $amount > $max && $amount <= $max * 1.2)) {
            $amountScore = 0.5;
        } else {
            $amountScore = 0.0;
        }

        $businessScore = !$businessPrefs ? 1.0 : (in_array((int)$item['business_category_id'], $businessPrefs, true) ? 1.0 : 0.0);
        $productScore = !$productPrefs ? 1.0 : (in_array((int)$item['product_category_id'], $productPrefs, true) ? 1.0 : 0.0);
        $stageScore = !$stagePrefs ? 1.0 : (in_array((int)$item['stage_id'], $stagePrefs, true) ? 1.0 : 0.0);

        if (!$districtPrefs) {
            $locationScore = 1.0;
        } elseif (in_array((int)$item['district_id'], $districtPrefs, true)) {
            $locationScore = 1.0;
        } elseif (in_array($item['province_name'], $preferredProvinces, true)) {
            $locationScore = 0.5;
        } else {
            $locationScore = 0.0;
        }

        $item['match_score'] = (int)round(
            (30 * $amountScore) + (25 * $businessScore) + (20 * $productScore) +
            (15 * $locationScore) + (10 * $stageScore)
        );
        if ($item['match_score'] >= 80) $item['match_label'] = 'Strong Match';
        elseif ($item['match_score'] >= 50) $item['match_label'] = 'Moderate Match';
        else $item['match_label'] = 'Low Match';

        $recommended[] = $item;
    }
    usort($recommended, fn($a, $b) => $b['match_score'] <=> $a['match_score']);
    $recommended = array_slice($recommended, 0, 3);
}

// Existing browse and filter functionality.
$categories = $pdo->query("SELECT category_id, category_name FROM categories WHERE parent_id IS NULL AND status = 'active' ORDER BY category_name")->fetchAll();
$districts = $pdo->query('SELECT district_id, district_name FROM districts ORDER BY district_name')->fetchAll();

$categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT) ?: '';
$districtId = filter_input(INPUT_GET, 'district', FILTER_VALIDATE_INT) ?: '';
$maxAmount = trim($_GET['max_amount'] ?? '');
$search = trim($_GET['search'] ?? '');

$sql = "SELECT bl.listing_id, bl.title, bl.description, bl.required_amount, bl.created_at,
               d.district_name, bc.category_name AS business_category,
               pc.category_name AS product_category, bs.stage_name,
               u.full_name AS owner_name
        FROM business_listings bl
        JOIN districts d ON d.district_id = bl.district_id
        JOIN categories bc ON bc.category_id = bl.business_category_id
        JOIN categories pc ON pc.category_id = bl.product_category_id
        JOIN business_stages bs ON bs.stage_id = bl.stage_id
        JOIN users u ON u.user_id = bl.user_id
        WHERE bl.listing_status = 'approved' AND u.account_status = 'active'";
$params = [];
if ($categoryId !== '') { $sql .= " AND bl.business_category_id = ?"; $params[] = $categoryId; }
if ($districtId !== '') { $sql .= " AND bl.district_id = ?"; $params[] = $districtId; }
if ($maxAmount !== '' && is_numeric($maxAmount) && (float)$maxAmount >= 0) {
    $sql .= " AND bl.required_amount <= ?";
    $params[] = (float)$maxAmount;
}
if ($search !== '') {
    $sql .= " AND (bl.title LIKE ? OR bl.description LIKE ? OR pc.category_name LIKE ?)";
    $term = '%' . $search . '%';
    array_push($params, $term, $term, $term);
}
$sql .= " ORDER BY bl.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$listings = $stmt->fetchAll();
$count = (int)$pdo->query("SELECT COUNT(*) FROM business_listings bl JOIN users u ON u.user_id = bl.user_id WHERE bl.listing_status = 'approved' AND u.account_status = 'active'")->fetchColumn();
?>
<?php require_once __DIR__ . '/includes/layout.php'; app_start('Dashboard', 'investor_dashboard.php');
page_title('Welcome, ' . ($_SESSION['full_name'] ?? 'Investor'), $count . ' approved listing' . ($count === 1 ? '' : 's') . ' available', '<a class="btn btn-secondary" href="investor_preferences.php">Edit preferences</a>'); ?>
<div class="section-head"><h2>Recommended for you</h2><a href="matches.php">View all matches →</a></div>
<?php if (!$budgetPreference): ?>
  <section class="card empty"><h3>Set your investment preferences</h3><p class="muted">Add your budget and interests to see recommendations.</p><a class="btn" href="investor_preferences.php">Set preferences</a></section>
<?php elseif (!$recommended): ?>
  <section class="card empty"><p class="muted">There are no approved listings to match yet.</p></section>
<?php else: ?>
  <div class="grid">
  <?php foreach ($recommended as $item): ?>
    <article class="card">
      <div class="head-row"><span class="badge"><?= h($item['match_label']) ?></span><span class="score"><?= (int)$item['match_score'] ?><small>/100</small></span></div>
      <div class="meter"><i style="width:<?= (int)$item['match_score'] ?>%"></i></div>
      <h3><?= h($item['title']) ?></h3>
      <p class="meta"><?= h($item['business_category']) ?> · <?= h($item['product_category']) ?></p>
      <p class="amount">LKR <?= number_format((float)$item['required_amount'], 2) ?></p>
      <p class="meta"><?= h($item['district_name']) ?>, <?= h($item['province_name']) ?> · <?= h($item['stage_name']) ?></p>
      <a class="btn" href="listing_details.php?id=<?= (int)$item['listing_id'] ?>">View details</a>
    </article>
  <?php endforeach; ?>
  </div>
<?php endif; ?>
<h2>Browse opportunities</h2>
<form method="get" class="card filters">
  <label>Search<input type="text" name="search" value="<?= h($search) ?>" placeholder="Business or product"></label>
  <label>Category<select name="category"><option value="">All categories</option>
    <?php foreach ($categories as $c): ?><option value="<?= (int)$c['category_id'] ?>" <?= (string)$categoryId === (string)$c['category_id'] ? 'selected' : '' ?>><?= h($c['category_name']) ?></option><?php endforeach; ?>
  </select></label>
  <label>District<select name="district"><option value="">All districts</option>
    <?php foreach ($districts as $d): ?><option value="<?= (int)$d['district_id'] ?>" <?= (string)$districtId === (string)$d['district_id'] ? 'selected' : '' ?>><?= h($d['district_name']) ?></option><?php endforeach; ?>
  </select></label>
  <label>Maximum amount (LKR)<input type="number" name="max_amount" min="0" step="0.01" value="<?= h($maxAmount) ?>"></label>
  <div class="actions"><button class="btn" type="submit">Apply</button><a class="btn btn-secondary" href="investor_dashboard.php">Clear</a></div>
</form>
<?php if (!$listings): ?>
  <section class="card empty"><h3>No matching listings</h3><p class="muted">Try changing your filters.</p></section>
<?php else: ?>
  <div class="grid">
  <?php foreach ($listings as $item): ?>
    <article class="card">
      <h3><?= h($item['title']) ?></h3>
      <p class="meta"><?= h($item['business_category']) ?> · <?= h($item['product_category']) ?></p>
      <p class="amount">LKR <?= number_format((float)$item['required_amount'], 2) ?></p>
      <p class="meta"><?= h($item['district_name']) ?> · <?= h($item['stage_name']) ?></p>
      <p><?= h(mb_strimwidth($item['description'], 0, 150, '…')) ?></p>
      <a class="btn btn-secondary" href="listing_details.php?id=<?= (int)$item['listing_id'] ?>">View details</a>
    </article>
  <?php endforeach; ?>
  </div>
<?php endif; ?>
<div class="note"><strong>Important reminder</strong><p>Match scores are automated compatibility estimates based only on preferences entered by the investor. They are not investment recommendations, guarantees, or assessments of business quality. Bussinessmen.lk is an introduction platform only. It does not process investments or provide investment advice. Independently verify all business information and seek professional advice before making decisions. Approval is an internal platform review, not a government certification or guarantee.</p></div>
<?php app_end(); ?>
