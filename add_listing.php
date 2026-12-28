<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

if (($_SESSION['role'] ?? '') !== 'owner') {
    http_response_code(403);
    exit('Access denied. Only business owners can create listings.');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$parents = $pdo->query("SELECT category_id, category_name FROM categories WHERE parent_id IS NULL AND status = 'active' ORDER BY category_name")->fetchAll();
$products = $pdo->query("SELECT category_id, parent_id, category_name FROM categories WHERE parent_id IS NOT NULL AND status = 'active' ORDER BY category_name")->fetchAll();
$districts = $pdo->query('SELECT district_id, district_name FROM districts ORDER BY district_name')->fetchAll();
$stages = $pdo->query('SELECT stage_id, stage_name FROM business_stages ORDER BY stage_id')->fetchAll();

$errors = [];
$title = '';
$description = '';
$businessCategory = '';
$productCategory = '';
$districtId = '';
$requiredAmount = '';
$stageId = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $businessCategory = (string)($_POST['business_category_id'] ?? '');
    $productCategory = (string)($_POST['product_category_id'] ?? '');
    $districtId = (string)($_POST['district_id'] ?? '');
    $requiredAmount = trim($_POST['required_amount'] ?? '');
    $stageId = (string)($_POST['stage_id'] ?? '');
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) $errors[] = 'Invalid form submission. Refresh the page and try again.';
    if ($title === '' || mb_strlen($title) > 200) $errors[] = 'Enter a listing title (maximum 200 characters).';
    if ($description === '') $errors[] = 'Enter a business description.';
    if (!is_numeric($requiredAmount) || (float)$requiredAmount <= 0 || (float)$requiredAmount > 9999999999.99) $errors[] = 'Enter a valid required amount in LKR.';

    $validParent = false;
    foreach ($parents as $p) if ((string)$p['category_id'] === $businessCategory) $validParent = true;
    if (!$validParent) $errors[] = 'Select a valid business category.';

    $validProduct = false;
    foreach ($products as $p) {
        if ((string)$p['category_id'] === $productCategory && (string)$p['parent_id'] === $businessCategory) $validProduct = true;
    }
    if (!$validProduct) $errors[] = 'Select a product category under the chosen business category.';

    $validDistrict = false;
    foreach ($districts as $d) if ((string)$d['district_id'] === $districtId) $validDistrict = true;
    if (!$validDistrict) $errors[] = 'Select a valid district.';

    $validStage = false;
    foreach ($stages as $s) if ((string)$s['stage_id'] === $stageId) $validStage = true;
    if (!$validStage) $errors[] = 'Select a valid business stage.';

    if (!$errors) {
        $stmt = $pdo->prepare(
            "INSERT INTO business_listings
             (user_id, title, description, business_category_id, product_category_id, district_id, required_amount, stage_id, listing_status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')"
        );
        $stmt->execute([
            (int)$_SESSION['user_id'], $title, $description,
            (int)$businessCategory, (int)$productCategory, (int)$districtId,
            (float)$requiredAmount, (int)$stageId
        ]);
        unset($_SESSION['csrf_token']);
        header('Location: owner_dashboard.php?created=1');
        exit;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Add Business Listing | Bussinessmen.lk</title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
<link rel="stylesheet" href="assets/css/premium.css?v=14"><link rel="stylesheet" href="assets/css/luxe.css?v=14">
</head>
<body>
<main class="container form-wrap">
  <a class="back-link" href="owner_dashboard.php">← Back to dashboard</a>
  <p class="eyebrow">BUSINESS OWNER AREA</p>
  <h1>Add a business listing</h1>
  <p class="muted">Provide accurate information about your business opportunity. New listings are submitted for admin review.</p>

  <?php if ($errors): ?>
    <div class="alert alert-error"><strong>Please correct the following:</strong><ul>
      <?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?>
    </ul></div>
  <?php endif; ?>

  <form method="post" action="add_listing.php">
    <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
    <label>Listing title
      <input type="text" name="title" maxlength="200" value="<?= h($title) ?>" required placeholder="e.g. Organic Spice Packing Business">
    </label>
    <label>Business description
      <textarea name="description" rows="5" required placeholder="Describe your business, products, current situation and how the requested investment would be used."><?= h($description) ?></textarea>
    </label>
    <label>Business category
      <select name="business_category_id" id="business-category" required>
        <option value="">Select business category</option>
        <?php foreach ($parents as $p): ?>
          <option value="<?= (int)$p['category_id'] ?>" <?= $businessCategory == $p['category_id'] ? 'selected' : '' ?>><?= h($p['category_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Product / service category
      <select name="product_category_id" id="product-category" required>
        <option value="">Select product category</option>
        <?php foreach ($products as $p): ?>
          <option value="<?= (int)$p['category_id'] ?>" data-parent="<?= (int)$p['parent_id'] ?>" <?= $productCategory == $p['category_id'] ? 'selected' : '' ?>><?= h($p['category_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>District
      <select name="district_id" required>
        <option value="">Select district</option>
        <?php foreach ($districts as $d): ?>
          <option value="<?= (int)$d['district_id'] ?>" <?= $districtId == $d['district_id'] ? 'selected' : '' ?>><?= h($d['district_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Required investment amount (LKR)
      <input type="number" name="required_amount" min="1" step="0.01" value="<?= h($requiredAmount) ?>" required placeholder="150000">
    </label>
    <label>Business stage
      <select name="stage_id" required>
        <option value="">Select business stage</option>
        <?php foreach ($stages as $s): ?>
          <option value="<?= (int)$s['stage_id'] ?>" <?= $stageId == $s['stage_id'] ? 'selected' : '' ?>><?= h($s['stage_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <div class="disclaimer">
      <strong>Before submitting</strong>
      <p>Your listing will initially have <strong>Pending</strong> status until an administrator reviews it. This is an internal platform review only; it is not official government verification and does not guarantee an investment.</p>
    </div>
    <button class="btn full" type="submit">Submit listing for review</button>
  </form>
</main>
<script>
const businessSelect = document.getElementById('business-category');
const productSelect = document.getElementById('product-category');
function filterProducts() {
  const parentId = businessSelect.value;
  let selectedStillVisible = false;
  [...productSelect.options].forEach(option => {
    if (!option.value) return;
    const visible = option.dataset.parent === parentId;
    option.hidden = !visible;
    if (visible && option.selected) selectedStillVisible = true;
  });
  if (!selectedStillVisible) productSelect.value = '';
}
businessSelect.addEventListener('change', filterProducts);
filterProducts();
</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script src="assets/js/premium.js?v=14"></script>
</body>
</html>

