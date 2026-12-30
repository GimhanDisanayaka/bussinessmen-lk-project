<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

if (($_SESSION['role'] ?? '') !== 'investor') {
    deny_access('Access denied. This page is for investors only.');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$userId = (int)$_SESSION['user_id'];
$errors = [];
$success = '';

$businessCategories = $pdo->query("SELECT category_id, category_name FROM categories WHERE parent_id IS NULL AND status='active' ORDER BY category_name")->fetchAll();
$productCategories = $pdo->query("SELECT category_id, category_name FROM categories WHERE parent_id IS NOT NULL AND status='active' ORDER BY category_name")->fetchAll();
$districts = $pdo->query("SELECT district_id, district_name, province_name FROM districts ORDER BY district_name")->fetchAll();
$stages = $pdo->query("SELECT stage_id, stage_name FROM business_stages ORDER BY stage_id")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please refresh the page and try again.';
    }

    $minBudget = filter_var($_POST['min_budget'] ?? null, FILTER_VALIDATE_FLOAT);
    $maxBudget = filter_var($_POST['max_budget'] ?? null, FILTER_VALIDATE_FLOAT);
    $businessRaw = is_array($_POST['business_categories'] ?? null) ? $_POST['business_categories'] : [];
    $productRaw = is_array($_POST['product_categories'] ?? null) ? $_POST['product_categories'] : [];
    $districtRaw = is_array($_POST['districts'] ?? null) ? $_POST['districts'] : [];
    $stageRaw = is_array($_POST['stages'] ?? null) ? $_POST['stages'] : [];
    $businessIds = array_values(array_unique(array_filter(array_map('intval', $businessRaw))));
    $productIds = array_values(array_unique(array_filter(array_map('intval', $productRaw))));
    $districtIds = array_values(array_unique(array_filter(array_map('intval', $districtRaw))));
    $stageIds = array_values(array_unique(array_filter(array_map('intval', $stageRaw))));

    if ($minBudget === false || $maxBudget === false || $minBudget < 0 || $maxBudget < $minBudget) {
        $errors[] = 'Enter valid budgets. Maximum budget must be equal to or higher than minimum budget.';
    }

    $validBusiness = array_map('intval', array_column($businessCategories, 'category_id'));
    $validProducts = array_map('intval', array_column($productCategories, 'category_id'));
    $validDistricts = array_map('intval', array_column($districts, 'district_id'));
    $validStages = array_map('intval', array_column($stages, 'stage_id'));

    if (array_diff($businessIds, $validBusiness)) $errors[] = 'Invalid business category selection.';
    if (array_diff($productIds, $validProducts)) $errors[] = 'Invalid product category selection.';
    if (array_diff($districtIds, $validDistricts)) $errors[] = 'Invalid district selection.';
    if (array_diff($stageIds, $validStages)) $errors[] = 'Invalid business stage selection.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "INSERT INTO investor_preferences (user_id, min_budget, max_budget)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE min_budget=VALUES(min_budget), max_budget=VALUES(max_budget)"
            );
            $stmt->execute([$userId, $minBudget, $maxBudget]);

            $deleteQueries = [
                "DELETE FROM investor_preferred_categories WHERE user_id=?",
                "DELETE FROM investor_preferred_product_categories WHERE user_id=?",
                "DELETE FROM investor_preferred_districts WHERE user_id=?",
                "DELETE FROM investor_preferred_stages WHERE user_id=?"
            ];
            foreach ($deleteQueries as $sql) {
                $del = $pdo->prepare($sql);
                $del->execute([$userId]);
            }

            $insertMap = [
                [$businessIds, "INSERT INTO investor_preferred_categories (user_id, category_id) VALUES (?, ?)"],
                [$productIds, "INSERT INTO investor_preferred_product_categories (user_id, category_id) VALUES (?, ?)"],
                [$districtIds, "INSERT INTO investor_preferred_districts (user_id, district_id) VALUES (?, ?)"],
                [$stageIds, "INSERT INTO investor_preferred_stages (user_id, stage_id) VALUES (?, ?)"]
            ];
            foreach ($insertMap as [$ids, $sql]) {
                $ins = $pdo->prepare($sql);
                foreach ($ids as $id) $ins->execute([$userId, $id]);
            }

            $pdo->commit();
            $success = 'Your investment preferences have been saved successfully.';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($e->getMessage());
            $errors[] = 'Could not save preferences. Make sure the SQL migration has been imported, then try again.';
        }
    }
}

$prefStmt = $pdo->prepare("SELECT min_budget, max_budget FROM investor_preferences WHERE user_id=?");
$prefStmt->execute([$userId]);
$budget = $prefStmt->fetch() ?: ['min_budget' => '', 'max_budget' => ''];

function selectedIds(PDO $pdo, string $table, string $column, int $userId): array {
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
$selectedBusiness = selectedIds($pdo, 'investor_preferred_categories', 'category_id', $userId);
$selectedProducts = selectedIds($pdo, 'investor_preferred_product_categories', 'category_id', $userId);
$selectedDistricts = selectedIds($pdo, 'investor_preferred_districts', 'district_id', $userId);
$selectedStages = selectedIds($pdo, 'investor_preferred_stages', 'stage_id', $userId);
?>
<?php require_once __DIR__ . '/includes/layout.php'; app_start('Preferences', 'investor_preferences.php');
page_title('Investment preferences', 'These are used to calculate your match scores.'); ?>
<?php if ($success): ?><div class="alert alert-success"><?= h($success) ?></div><?php endif; ?>
<?php foreach ($errors as $error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endforeach; ?>
<form method="post">
  <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
  <section class="card"><h2>Budget</h2><div class="row">
    <label>Minimum (LKR)<input type="number" name="min_budget" min="0" step="1" required value="<?= h($budget['min_budget']) ?>" placeholder="50000"></label>
    <label>Maximum (LKR)<input type="number" name="max_budget" min="0" step="1" required value="<?= h($budget['max_budget']) ?>" placeholder="200000"></label>
  </div></section>
  <section class="card"><h2>Business categories</h2><div class="choices">
    <?php foreach ($businessCategories as $c): ?><label class="choice"><input type="checkbox" name="business_categories[]" value="<?= (int)$c['category_id'] ?>" <?= in_array((int)$c['category_id'], $selectedBusiness, true) ? 'checked' : '' ?>><?= h($c['category_name']) ?></label><?php endforeach; ?>
  </div></section>
  <section class="card"><h2>Products</h2><div class="choices">
    <?php foreach ($productCategories as $c): ?><label class="choice"><input type="checkbox" name="product_categories[]" value="<?= (int)$c['category_id'] ?>" <?= in_array((int)$c['category_id'], $selectedProducts, true) ? 'checked' : '' ?>><?= h($c['category_name']) ?></label><?php endforeach; ?>
  </div></section>
  <section class="card"><h2>Districts</h2><p class="muted">A district in the same province can get a partial location match.</p><div class="choices">
    <?php foreach ($districts as $d): ?><label class="choice"><input type="checkbox" name="districts[]" value="<?= (int)$d['district_id'] ?>" <?= in_array((int)$d['district_id'], $selectedDistricts, true) ? 'checked' : '' ?>><span><?= h($d['district_name']) ?> <small class="muted">(<?= h($d['province_name']) ?>)</small></span></label><?php endforeach; ?>
  </div></section>
  <section class="card"><h2>Business stages</h2><div class="choices">
    <?php foreach ($stages as $s): ?><label class="choice"><input type="checkbox" name="stages[]" value="<?= (int)$s['stage_id'] ?>" <?= in_array((int)$s['stage_id'], $selectedStages, true) ? 'checked' : '' ?>><?= h($s['stage_name']) ?></label><?php endforeach; ?>
  </div></section>
  <p class="muted small">Leaving a list empty does not reduce your match score.</p>
  <button class="btn" type="submit">Save preferences</button>
</form>
<?php app_end(); ?>
