<?php
use Core\Helpers as H;
H::ensureSession();
$u = H::user();
$isAdmin = !empty($u) && (($u['role'] ?? '') === 'admin' || ($u['is_admin'] ?? 0)==1);

// expose CSRF to JS in a meta tag (helps AJAX)
$csrfToken = method_exists('\Core\Helpers','csrfToken') ? \Core\Helpers::csrfToken() : ($_SESSION['csrf_token'] ?? '');
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title><?= H::h($title ?? 'Agile Readiness Tool') ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES) ?>">
  <link rel="stylesheet" href="assets/style.css">
  <script defer src="assets/app.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
  <div class="header">
    <div class="brand"><a href="?route=home">Agile Readiness</a></div>
    <nav class="nav">
      <?php if($isAdmin): ?>
        <a href="?route=dashboard">Admin</a>
        <a href="?route=admin_tests">Manage tests</a>
        <a href="?route=admin_courses">Manage courses</a>
        <a href="?route=admin_analytics">Analytics</a>
      <?php else: ?>
        <a href="?route=dashboard">Dashboard</a>
        <a href="?route=courses">Courses</a>
        <a href="?route=tests">Tests</a>
      <?php endif; ?>
    </nav>
    <div class="user-nav">
      <?php if($u): ?>
        <span class="badge"><?= H::h($u['email'] ?? '') ?></span>
        <a href="?route=logout" class="btn link">Logout</a>
      <?php else: ?>
        <a href="?route=login" class="btn link">Login</a>
        <a href="?route=register" class="btn link">Register</a>
      <?php endif; ?>
    </div>
  </div>
  <div class="container">
    <?= $content ?? '' ?>
  </div>
  <footer>© <?= date('Y') ?> Agile Readiness</footer>

  <script defer src="assets/admin.js"></script>
  <script defer src="assets/ux.js"></script>
</body>
</html>
