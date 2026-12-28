<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}
require_once __DIR__ . '/config/database.php';

$perPage = 25;
$page = max(1, filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1);
$count = (int)$pdo->query('SELECT COUNT(*) FROM admin_activity_logs')->fetchColumn();
$totalPages = max(1, (int)ceil($count / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    'SELECT l.action, l.details, l.created_at, u.full_name
     FROM admin_activity_logs l
     JOIN users u ON u.user_id = l.admin_id
     ORDER BY l.created_at DESC, l.log_id DESC
     LIMIT :limit OFFSET :offset'
);
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$activities = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin Activity | Bussinessmen.lk</title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
  
<link rel="stylesheet" href="assets/css/premium.css?v=14"><link rel="stylesheet" href="assets/css/luxe.css?v=14">
</head>
<body>
<main class="activity-wrap">
  <div class="topbar"><span class="eyebrow">BUSSINESSMEN.LK · ADMIN</span><a href="admin_dashboard.php">Admin Dashboard</a></div>
  <p class="eyebrow">ADMINISTRATION</p>
  <h1>Activity History</h1>
  <p class="muted">Recent listing and business verification decisions made by administrators.</p>

  <?php if (!$activities): ?>
    <section class="activity-card"><h2>No activity recorded yet</h2><p class="muted">Admin review decisions will appear here.</p></section>
  <?php else: foreach ($activities as $activity): ?>
    <article class="activity-card">
      <h2><?= h(ucfirst($activity['action'])) ?></h2>
      <p class="activity-meta">By <?= h($activity['full_name']) ?> · <?= h($activity['created_at']) ?></p>
      <?php if (!empty($activity['details'])): ?><p class="activity-detail"><?= h($activity['details']) ?></p><?php endif; ?>
    </article>
  <?php endforeach; endif; ?>

  <?php if ($totalPages > 1): ?>
  <nav class="pagination" aria-label="Activity pages">
    <?php if ($page > 1): ?><a class="btn btn-secondary" href="admin_activity.php?page=<?= $page - 1 ?>">Newer</a><?php endif; ?>
    <span class="muted">Page <?= $page ?> of <?= $totalPages ?></span>
    <?php if ($page < $totalPages): ?><a class="btn btn-secondary" href="admin_activity.php?page=<?= $page + 1 ?>">Older</a><?php endif; ?>
  </nav>
  <?php endif; ?>
</main>
<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script src="assets/js/premium.js?v=14"></script>
</body>
</html>


