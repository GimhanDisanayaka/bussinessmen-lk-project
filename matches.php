<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

if (($_SESSION['role'] ?? '') !== 'investor') {
    http_response_code(403);
    exit('Access denied. This page is for investors only.');
}
$userId = (int)$_SESSION['user_id'];

$prefsStmt = $pdo->prepare("SELECT min_budget, max_budget FROM investor_preferences WHERE user_id=?");
$prefsStmt->execute([$userId]);
$preferences = $prefsStmt->fetch();

function getPreferenceIds(PDO $pdo, string $table, string $column, int $userId): array {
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

$businessPrefs = getPreferenceIds($pdo, 'investor_preferred_categories', 'category_id', $userId);
$productPrefs = getPreferenceIds($pdo, 'investor_preferred_product_categories', 'category_id', $userId);
$districtPrefs = getPreferenceIds($pdo, 'investor_preferred_districts', 'district_id', $userId);
$stagePrefs = getPreferenceIds($pdo, 'investor_preferred_stages', 'stage_id', $userId);

$listings = $pdo->query(
    "SELECT bl.listing_id, bl.title, bl.description, bl.required_amount, bl.business_category_id,
            bl.product_category_id, bl.district_id, bl.stage_id, bl.created_at,
            d.district_name, d.province_name,
            bc.category_name AS business_category,
            pc.category_name AS product_category,
            bs.stage_name, u.full_name AS owner_name
     FROM business_listings bl
     JOIN districts d ON d.district_id=bl.district_id
     JOIN categories bc ON bc.category_id=bl.business_category_id
     JOIN categories pc ON pc.category_id=bl.product_category_id
     JOIN business_stages bs ON bs.stage_id=bl.stage_id
     JOIN users u ON u.user_id=bl.user_id
     WHERE bl.listing_status='approved'
     ORDER BY bl.created_at DESC"
)->fetchAll();

$preferredProvinceIds = [];
if ($districtPrefs) {
    $placeholders = implode(',', array_fill(0, count($districtPrefs), '?'));
    $provinceStmt = $pdo->prepare("SELECT DISTINCT province_name FROM districts WHERE district_id IN ($placeholders)");
    $provinceStmt->execute($districtPrefs);
    $preferredProvinceIds = array_column($provinceStmt->fetchAll(), 'province_name');
}

$results = [];
foreach ($listings as $item) {
    $amount = (float)$item['required_amount'];

    // Budget compatibility: in selected range = 1; within 20% outside = 0.5; otherwise 0.
    if (!$preferences) {
        $amountScore = 1.0;
    } else {
        $min = (float)$preferences['min_budget'];
        $max = (float)$preferences['max_budget'];
        if ($amount >= $min && $amount <= $max) {
            $amountScore = 1.0;
        } elseif (($min > 0 && $amount >= $min * 0.8 && $amount < $min) ||
                  ($max > 0 && $amount > $max && $amount <= $max * 1.2)) {
            $amountScore = 0.5;
        } else {
            $amountScore = 0.0;
        }
    }

    $businessScore = !$businessPrefs ? 1.0 : (in_array((int)$item['business_category_id'], $businessPrefs, true) ? 1.0 : 0.0);
    $productScore = !$productPrefs ? 1.0 : (in_array((int)$item['product_category_id'], $productPrefs, true) ? 1.0 : 0.0);
    $stageScore = !$stagePrefs ? 1.0 : (in_array((int)$item['stage_id'], $stagePrefs, true) ? 1.0 : 0.0);

    if (!$districtPrefs) {
        $locationScore = 1.0;
    } elseif (in_array((int)$item['district_id'], $districtPrefs, true)) {
        $locationScore = 1.0;
    } elseif (in_array($item['province_name'], $preferredProvinceIds, true)) {
        $locationScore = 0.5;
    } else {
        $locationScore = 0.0;
    }

    $score = (30 * $amountScore) + (25 * $businessScore) + (20 * $productScore) +
             (15 * $locationScore) + (10 * $stageScore);

    if ($score >= 80) $label = 'Strong Match';
    elseif ($score >= 50) $label = 'Moderate Match';
    else $label = 'Low Match';

    $item['match_score'] = (int)round($score);
    $item['match_label'] = $label;
    $results[] = $item;
}
usort($results, fn($a, $b) => $b['match_score'] <=> $a['match_score']);

$hasPreferences = (bool)$preferences;
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Recommended Matches | Bussinessmen.lk</title>
<link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">

<link rel="stylesheet" href="assets/css/premium.css?v=14"><link rel="stylesheet" href="assets/css/luxe.css?v=14">
</head>
<body>
<main class="match-wrap">
<div class="topbar"><span class="eyebrow">BUSSINESSMEN.LK</span><a href="investor_dashboard.php">Investor Dashboard</a></div>
<p class="eyebrow">SMART BUSINESS MATCHING</p>
<h1>Recommended Business Opportunities</h1>
<p class="muted">Approved listings are ranked using your saved investment preferences.</p>
<?php if (!$hasPreferences): ?>
<div class="info"><strong>Set your investment budget first.</strong><p>Your budget preferences are not saved yet. Please complete your preferences to calculate accurate matches.</p><a class="btn" href="investor_preferences.php">Set Preferences</a></div>
<?php elseif (!$results): ?>
<div class="info">There are currently no approved business listings to match with your preferences.</div>
<?php else: ?>
<div class="info"><strong>How matching works</strong><p>Budget 30% · Business category 25% · Product 20% · Location 15% · Business stage 10%.</p><p class="meta">Unselected category, product, district, or stage preferences are treated as no restriction. A budget preference is required.</p></div>
<div class="match-list">
<?php foreach ($results as $item): ?>
<article class="match-card">
<div class="match-top"><div><h3><?= h($item['title']) ?></h3><p class="meta"><?= h($item['business_category']) ?> · <?= h($item['product_category']) ?></p></div><div class="score"><?= (int)$item['match_score'] ?><small>/100</small></div></div>
<div class="match-label"><?= h($item['match_label']) ?></div>
<p class="amount">LKR <?= number_format((float)$item['required_amount'], 2) ?></p>
<p class="meta"><?= h($item['district_name']) ?>, <?= h($item['province_name']) ?> · <?= h($item['stage_name']) ?></p>
<p><?= h(mb_strimwidth($item['description'], 0, 145, '…')) ?></p>
<a class="btn" href="listing_details.php?id=<?= (int)$item['listing_id'] ?>">View Details</a>
</article>
<?php endforeach; ?>
</div>
<?php endif; ?>
<section class="disclaimer">
<strong>Important reminder</strong>
<p>Match scores are automated compatibility estimates based only on the preferences entered by the investor. They are not investment recommendations, guarantees, or assessments of business quality. Bussinessmen.lk is an introduction platform only. Independently verify all information and seek professional advice before making decisions.</p>
</section>
</main>
<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script src="assets/js/premium.js?v=14"></script>
</body></html>


