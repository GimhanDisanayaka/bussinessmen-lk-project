<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
if (($_SESSION['role'] ?? '') !== 'admin') {
    deny_access('Access denied. This page is for administrators only.');
}
require_once __DIR__ . '/config/database.php';

$search = trim((string)($_GET['search'] ?? ''));
if (mb_strlen($search) > 150) {
    $search = mb_substr($search, 0, 150);
}
$roleFilter = (string)($_GET['role'] ?? '');
if (!in_array($roleFilter, ['owner', 'investor', 'admin'], true)) {
    $roleFilter = '';
}

$returnQuery = [];
if ($search !== '') $returnQuery['search'] = $search;
if ($roleFilter !== '') $returnQuery['role'] = $roleFilter;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_post();
    $targetId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
    $action = (string)($_POST['action'] ?? '');

    if (!$targetId || $targetId < 1 || !in_array($action, ['block', 'unblock'], true)) {
        $_SESSION['admin_users_error'] = 'Invalid user action.';
    } else {
        $pdo->beginTransaction();
        try {
            $find = $pdo->prepare(
                'SELECT user_id, email, role, account_status FROM users WHERE user_id = ? LIMIT 1 FOR UPDATE'
            );
            $find->execute([$targetId]);
            $target = $find->fetch();

            if (!$target) {
                $pdo->rollBack();
                $_SESSION['admin_users_error'] = 'User not found.';
            } elseif ($target['role'] === 'admin') {
                $pdo->rollBack();
                $_SESSION['admin_users_error'] = 'Administrator accounts cannot be blocked or modified here.';
            } else {
                $newStatus = $action === 'block' ? 'suspended' : 'active';
                $requiredStatus = $action === 'block' ? 'active' : 'suspended';

                $update = $pdo->prepare(
                    "UPDATE users
                     SET account_status = ?
                     WHERE user_id = ? AND role IN ('owner', 'investor') AND account_status = ?"
                );
                $update->execute([$newStatus, $targetId, $requiredStatus]);

                if ($update->rowCount() === 1) {
                    $verb = $action === 'block' ? 'blocked' : 'unblocked';
                    record_admin_activity($pdo, $verb, 'user', $targetId, 'Email: ' . $target['email'] . ' (status: ' . $newStatus . ')');
                    $pdo->commit();
                    $_SESSION['admin_users_notice'] = 'User account ' . $verb . ' successfully.';
                } else {
                    $pdo->rollBack();
                    $_SESSION['admin_users_error'] = 'This account is already ' . $newStatus . '.';
                }
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Admin user update failed: ' . $e->getMessage());
            $_SESSION['admin_users_error'] = 'Could not update user status. Please try again.';
        }
    }

    $redirect = 'admin_users.php' . ($returnQuery ? '?' . http_build_query($returnQuery) : '');
    header('Location: ' . $redirect);
    exit;
}

$notice = (string)($_SESSION['admin_users_notice'] ?? '');
$error = (string)($_SESSION['admin_users_error'] ?? '');
unset($_SESSION['admin_users_notice'], $_SESSION['admin_users_error']);

$counts = $pdo->query(
    "SELECT
       COUNT(*) AS total,
       SUM(account_status = 'active') AS active_count,
       SUM(account_status = 'suspended') AS suspended_count,
       SUM(role = 'admin') AS admin_count
     FROM users"
)->fetch();

$sql = 'SELECT user_id, full_name, email, phone, role, account_status, created_at FROM users WHERE 1=1';
$params = [];
if ($roleFilter !== '') {
    $sql .= ' AND role = ?';
    $params[] = $roleFilter;
}
if ($search !== '') {
    $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
    $term = '%' . $escaped . '%';
    $sql .= " AND (full_name LIKE ? ESCAPE '\\\\' OR email LIKE ? ESCAPE '\\\\')";
    $params[] = $term;
    $params[] = $term;
}
$sql .= " ORDER BY CASE role WHEN 'admin' THEN 0 WHEN 'owner' THEN 1 ELSE 2 END, user_id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$roleLabels = ['owner' => 'Business owner', 'investor' => 'Investor', 'admin' => 'Administrator'];
$csrf = csrf_token();
?>
<?php require_once __DIR__ . '/includes/layout.php'; app_start('Users', 'admin_users.php');
page_title('Users', 'View accounts, search by name or email, and block or unblock owners and investors.'); ?>
<?php if ($notice): ?><div class="alert alert-success"><?= h($notice) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
<div class="stats">
  <div class="stat"><span>Total users</span><strong><?= (int)($counts['total'] ?? 0) ?></strong></div>
  <div class="stat"><span>Active</span><strong><?= (int)($counts['active_count'] ?? 0) ?></strong></div>
  <div class="stat"><span>Suspended</span><strong><?= (int)($counts['suspended_count'] ?? 0) ?></strong></div>
  <div class="stat"><span>Admins</span><strong><?= (int)($counts['admin_count'] ?? 0) ?></strong></div>
</div>
<form method="get" action="admin_users.php" class="card filters">
  <label>Search name or email<input type="text" name="search" maxlength="150" value="<?= h($search) ?>" placeholder="Name or email"></label>
  <label>Role<select name="role">
    <option value="">All roles</option>
    <option value="owner" <?= $roleFilter === 'owner' ? 'selected' : '' ?>>Business owner</option>
    <option value="investor" <?= $roleFilter === 'investor' ? 'selected' : '' ?>>Investor</option>
    <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Administrator</option>
  </select></label>
  <div class="actions">
    <button class="btn" type="submit">Apply</button>
    <a class="btn btn-secondary" href="admin_users.php">Clear</a>
  </div>
</form>
<section class="card table-wrap">
  <table>
    <thead>
      <tr>
        <th>Name</th>
        <th>Email</th>
        <th>Phone</th>
        <th>Role</th>
        <th>Status</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
    <?php if (!$users): ?>
      <tr><td colspan="6" class="muted center">No users match your search.</td></tr>
    <?php else: foreach ($users as $u): ?>
      <tr>
        <td><?= h($u['full_name']) ?></td>
        <td><?= h($u['email']) ?></td>
        <td><?= $u['phone'] !== null && $u['phone'] !== '' ? h($u['phone']) : '<span class="muted">—</span>' ?></td>
        <td><?= h($roleLabels[$u['role']] ?? $u['role']) ?></td>
        <td>
          <?php if ($u['account_status'] === 'active'): ?>
            <span class="badge badge-approved">Active</span>
          <?php else: ?>
            <span class="badge badge-rejected">Suspended</span>
          <?php endif; ?>
        </td>
        <td>
          <?php if ($u['role'] === 'admin'): ?>
            <span class="muted small">Protected</span>
          <?php elseif ($u['account_status'] === 'active'): ?>
            <form method="post" action="admin_users.php<?= $returnQuery ? '?' . h(http_build_query($returnQuery)) : '' ?>" onsubmit="return confirm('Block this user? They will be logged out and unable to sign in.');">
              <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
              <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
              <input type="hidden" name="action" value="block">
              <button class="btn btn-danger" type="submit">Block</button>
            </form>
          <?php else: ?>
            <form method="post" action="admin_users.php<?= $returnQuery ? '?' . h(http_build_query($returnQuery)) : '' ?>" onsubmit="return confirm('Unblock this user and restore their access?');">
              <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
              <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
              <input type="hidden" name="action" value="unblock">
              <button class="btn" type="submit">Unblock</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</section>
<div class="note"><strong>Blocking policy</strong><p>Blocked users are set to <code>suspended</code> (never deleted). They are logged out on their next request, cannot sign in with a password or Google, and a blocked owner's listings are hidden from investors until unblocked.</p></div>
<?php app_end(); ?>
