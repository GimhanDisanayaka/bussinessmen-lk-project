<?php
// Shared page layout. View code only: no queries or access checks here.

function page_head(string $title, array $css = ['app']): void {
    ?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0b0b0d">
  <title><?= h($title) ?> | Bussinessmen.lk</title>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Newsreader:opsz,wght@6..72,400;6..72,500&display=swap" rel="stylesheet">
<?php foreach ($css as $name): $file = __DIR__ . '/../assets/css/' . $name . '.css'; ?>
  <link rel="stylesheet" href="assets/css/<?= h($name) ?>.css?v=<?= filemtime($file) ?>">
<?php endforeach; ?>
</head>
<?php
}

function brand(): string {
    return '<a class="brand" href="index.php"><span class="mark">B</span>Bussinessmen.lk</a>';
}

/** Dashboard shell with sidebar. The menu depends on the logged-in role. */
function app_start(string $title, string $active): void {
    $menus = [
        'owner' => [
            'owner_dashboard.php' => 'Dashboard',
            'add_listing.php' => 'Add listing',
            'owner_connection_requests.php' => 'Connection requests',
            'verification.php' => 'Verification',
        ],
        'investor' => [
            'investor_dashboard.php' => 'Dashboard',
            'matches.php' => 'Matches',
            'investor_preferences.php' => 'Preferences',
            'investor_requests.php' => 'My requests',
        ],
        'admin' => [
            'admin_dashboard.php' => 'Listings',
            'matches.php' => 'Opportunities',
            'admin_verifications.php' => 'Verifications',
            'admin_users.php' => 'Users',
            'admin_activity.php' => 'Activity',
        ],
    ];
    $role = $_SESSION['role'] ?? '';
    $labels = ['owner' => 'Business owner', 'investor' => 'Investor', 'admin' => 'Administrator'];
    page_head($title);
    ?>
<body class="app">
<aside class="sidebar">
  <?= brand() ?>
  <nav aria-label="Main">
<?php foreach ($menus[$role] ?? [] as $url => $label): ?>
    <a href="<?= h($url) ?>"<?= $url === $active ? ' class="on" aria-current="page"' : '' ?>><?= h($label) ?></a>
<?php endforeach; ?>
  </nav>
  <div class="who">
    <strong><?= h($_SESSION['full_name'] ?? '') ?></strong>
    <span><?= h($labels[$role] ?? '') ?></span>
    <a href="logout.php">Log out</a>
  </div>
</aside>
<main class="main">
<?php
}

function app_end(): void {
    echo "</main>\n</body>\n</html>\n";
}

function page_title(string $title, string $sub = '', string $action = ''): void {
    echo '<header class="page-head"><div><h1>' . h($title) . '</h1>';
    if ($sub !== '') echo '<p class="muted">' . h($sub) . '</p>';
    echo '</div>' . $action . '</header>';
}

/** Split screen used by login and register. */
function auth_start(string $title): void {
    page_head($title);
    ?>
<body class="auth">
<aside class="auth-side">
  <?= brand() ?>
  <div>
    <h2>Small capital meets big local ideas.</h2>
    <ul>
      <li>Matches with reasons you can read</li>
      <li>Listings reviewed by an administrator</li>
      <li>Connections only when both sides agree</li>
    </ul>
  </div>
  <p class="muted">An introduction platform. No money is collected or held.</p>
</aside>
<main class="auth-main"><div class="auth-box">
<?php
}

function auth_end(): void {
    ?>
</div></main>
<script>
document.querySelectorAll('[data-toggle]').forEach(btn => btn.addEventListener('click', () => {
  const input = document.getElementById(btn.dataset.toggle);
  const show = input.type === 'password';
  input.type = show ? 'text' : 'password';
  btn.textContent = show ? 'Hide' : 'Show';
}));
</script>
</body>
</html>
<?php
}

function status_badge(string $status): string {
    $label = $status === 'reviewed' ? 'Approved' : ucfirst($status);
    return '<span class="badge badge-' . h($status) . '">' . h($label) . '</span>';
}
