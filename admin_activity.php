<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
if (($_SESSION['role'] ?? '') !== 'admin') {
    deny_access('Access denied.');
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
<?php require_once __DIR__ . '/includes/layout.php'; app_start('Activity', 'admin_activity.php'); ?>
<div class="narrow">
<?php page_title('Activity history', 'Recent review decisions by administrators.'); ?>
<?php if (!$activities): ?>
  <section class="card empty"><h3>No activity yet</h3><p class="muted">Review decisions will appear here.</p></section>
<?php else: foreach ($activities as $activity): ?>
  <article class="card">
    <h3><?= h(ucfirst($activity['action'])) ?></h3>
    <p class="meta">By <?= h($activity['full_name']) ?> · <?= h($activity['created_at']) ?></p>
    <?php if (!empty($activity['details'])): ?><p><?= nl2br(h($activity['details'])) ?></p><?php endif; ?>
  </article>
<?php endforeach; endif; ?>
<?php if ($totalPages > 1): ?>
  <nav class="pagination" aria-label="Activity pages">
    <?php if ($page > 1): ?><a class="btn btn-secondary" href="admin_activity.php?page=<?= $page - 1 ?>">Newer</a><?php endif; ?>
    <span class="muted">Page <?= $page ?> of <?= $totalPages ?></span>
    <?php if ($page < $totalPages): ?><a class="btn btn-secondary" href="admin_activity.php?page=<?= $page + 1 ?>">Older</a><?php endif; ?>
  </nav>
<?php endif; ?>
</div>
<?php app_end(); ?>
