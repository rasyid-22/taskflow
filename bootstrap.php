<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}
require_once __DIR__ . '/../config/database.php';

function e($value): string
{
  return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function is_logged_in(): bool
{
  return isset($_SESSION['user']['id']);
}
function require_login(): void
{
  if (!is_logged_in()) {
    header('Location: login.php');
    exit;
  }
}
function is_admin(): bool
{
  return is_logged_in() && $_SESSION['user']['role'] === 'admin';
}
function require_admin(): void
{
  require_login();
  if (!is_admin()) {
    http_response_code(403);
    exit('Akses ditolak. Halaman ini khusus Admin.');
  }
}
function csrf_token(): string
{
  if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  }
  return $_SESSION['csrf_token'];
}
function verify_csrf(): void
{
  $token = $_POST['csrf_token'] ?? '';
  if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
    http_response_code(419);
    exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
  }
}
function flash(string $type, string $message): void
{
  $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function log_activity(mysqli $conn, string $activity): void
{
  if (is_logged_in()) {
    $stmt = $conn->prepare('INSERT INTO activity_logs (user_id, aktivitas) VALUES (?, ?)');
    $uid = (int)$_SESSION['user']['id'];
    $stmt->bind_param('is', $uid, $activity);
    $stmt->execute();
  }
}
function render_header(string $title): void
{
  $user = $_SESSION['user'] ?? null;
  $flash = $_SESSION['flash'] ?? null;
  unset($_SESSION['flash']);
?>
  <!doctype html>
  <html lang="id">

  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · TaskFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
      tailwind.config = {
        theme: {
          extend: {
            colors: {
              ink: '#172033',
              brand: '#5b5ce2',
              canvas: '#f5f6fb'
            }
          }
        }
      };
    </script>
    <link rel="stylesheet" href="assets/css/style.css">
    <script>
      try {
        if (localStorage.getItem('taskflow-theme') === 'dark') document.documentElement.classList.add('dark')
      } catch (e) {}
    </script>
  </head>

  <body class="bg-canvas text-ink min-h-screen">
    <?php if ($user): ?>
      <div class="app-shell">
        <aside class="sidebar" id="sidebar">
          <a href="dashboard.php" class="brand-lockup"><span class="brand-mark">T</span><span>Task<span class="brand-accent">Flow</span><small>WORKSPACE</small></span></a>
          <div class="side-caption">WORKSPACE</div>
          <nav class="side-nav">
            <a class="side-link <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php"><span>◫</span> Overview</a>
            <a class="side-link <?= basename($_SERVER['PHP_SELF']) === 'anggota.php' ? 'active' : '' ?>" href="anggota.php"><span>♙</span> Anggota Tim</a>
            <a class="side-link <?= in_array(basename($_SERVER['PHP_SELF']), ['projects.php', 'project_form.php']) ? 'active' : '' ?>" href="projects.php"><span>▦</span> Proyek</a>
            <a class="side-link <?= in_array(basename($_SERVER['PHP_SELF']), ['tasks.php', 'task_form.php']) ? 'active' : '' ?>" href="tasks.php"><span>☷</span> Semua Tugas</a>
            <a class="side-link <?= basename($_SERVER['PHP_SELF']) === 'kanban.php' ? 'active' : '' ?>" href="kanban.php"><span>▤</span> Kanban Board</a>
            <a class="side-link <?= basename($_SERVER['PHP_SELF']) === 'backlog.php' ? 'active' : '' ?>" href="backlog.php"><span>◷</span> Product Backlog</a>
            <a class="side-link <?= basename($_SERVER['PHP_SELF']) === 'sprints.php' ? 'active' : '' ?>" href="sprints.php"><span>⟳</span> Sprint Planning</a>
            <a class="side-link <?= basename($_SERVER['PHP_SELF']) === 'reports.php' ? 'active' : '' ?>" href="reports.php"><span>▥</span> Laporan & Analitik</a>
            <?php if (is_admin()): ?><a class="side-link <?= basename($_SERVER['PHP_SELF']) === 'users.php' ? 'active' : '' ?>" href="users.php"><span>♙</span> Pengguna</a><?php endif; ?>
          </nav>
          <div class="sidebar-bottom">
            <div class="help-card">
              <div class="help-icon">✦</div><strong>Keep it moving</strong>
              <p>Progres kecil setiap hari membawa hasil besar.</p>
            </div>
            <div class="profile-row">
              <div class="avatar"><?= e(mb_strtoupper(mb_substr($user['nama'], 0, 1))) ?></div>
              <div class="profile-meta"><strong><?= e($user['nama']) ?></strong><small><?= e(ucfirst($user['role'])) ?></small></div>
              <form method="post" action="logout.php"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="logout-icon" title="Keluar" aria-label="Keluar">↗</button></form>
            </div>
          </div>
        </aside>
        <div class="app-main">
          <header class="topbar"><button class="mobile-menu" id="mobileMenu" aria-label="Buka menu">☰</button>
            <div><span class="topbar-eyebrow">TASKFLOW / <?= e(strtoupper($title)) ?></span>
              <div class="topbar-title"><?= e($title) ?></div>
            </div>
            <div class="topbar-actions"><button class="theme-toggle" type="button" id="themeToggle" title="Ganti tema">☼ <span>Tema</span></button>
              <div class="topbar-avatar"><?= e(mb_strtoupper(mb_substr($user['nama'], 0, 1))) ?></div>
            </div>
          </header>
          <main class="page-content">
          <?php else: ?><main class="max-w-7xl mx-auto px-4 sm:px-6 py-8"><?php endif; ?>
            <?php if ($flash): ?><div class="mb-6 rounded-xl px-4 py-3 <?= $flash['type'] === 'error' ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' ?>"><?= e($flash['message']) ?></div><?php endif; ?>
          <?php
        }
        function render_footer(): void
        { ?>
            </main><?php if (is_logged_in()): ?><footer class="page-footer">TaskFlow · Plan together. Deliver better.</footer>
        </div>
      </div><?php else: ?><footer class="max-w-7xl mx-auto px-4 sm:px-6 pb-8 text-xs text-slate-400">TaskFlow · Kelola tugas, capai tujuan.</footer><?php endif; ?>
    <script src="assets/js/app.js"></script>
  </body>

  </html><?php
        }
