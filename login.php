<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (is_logged_in()) {
  header('Location: dashboard.php');
  exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  verify_csrf();
  $email = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';
  if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    $error = 'Masukkan email dan password yang valid.';
  } else {
    $stmt = $conn->prepare('SELECT id, nama, email, password, role FROM users WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    if ($user && password_verify($password, $user['password'])) {
      session_regenerate_id(true);
      $_SESSION['user'] = ['id' => (int)$user['id'], 'nama' => $user['nama'], 'email' => $user['email'], 'role' => $user['role']];
      log_activity($conn, 'Login ke TaskFlow');
      header('Location: dashboard.php');
      exit;
    }
    $error = 'Email atau password salah.';
  }
}
render_header('Masuk');
?>
<div class="min-h-[72vh] grid lg:grid-cols-2 gap-8 items-center">
  <section class="hidden lg:block">
    <div class="inline-flex items-center gap-2 rounded-full bg-indigo-50 text-indigo-700 px-3 py-1 text-sm font-semibold mb-5">Workspace yang lebih teratur</div>
    <h1 class="text-5xl font-black tracking-tight leading-tight mb-5">Semua proyek.<br><span class="text-brand">Satu alur kerja.</span></h1>
    <p class="text-slate-500 text-lg max-w-lg">Atur prioritas, pantau progres, dan selesaikan pekerjaan bersama tim melalui satu dashboard.</p>
    <div class="grid grid-cols-3 gap-3 mt-10 max-w-lg">
      <div class="card p-4">
        <div class="text-2xl font-black">01</div>
        <div class="text-xs text-slate-500 mt-1">Rencanakan</div>
      </div>
      <div class="card p-4">
        <div class="text-2xl font-black">02</div>
        <div class="text-xs text-slate-500 mt-1">Kerjakan</div>
      </div>
      <div class="card p-4">
        <div class="text-2xl font-black">03</div>
        <div class="text-xs text-slate-500 mt-1">Selesaikan</div>
      </div>
    </div>
  </section>
  <section class="card p-6 sm:p-9 max-w-md w-full mx-auto">
    <a href="login.php" class="font-black text-2xl tracking-tight"><span class="text-brand">Task</span>Flow</a>
    <h2 class="text-2xl font-bold mt-7">Selamat datang</h2>
    <p class="text-slate-500 text-sm mt-2 mb-6">Masuk untuk melanjutkan ke workspace kamu.</p>
    <?php if ($error): ?><div class="mb-4 rounded-lg bg-red-50 border border-red-100 p-3 text-sm text-red-700"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="space-y-4">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <div><label class="label" for="email">Email</label><input class="field" id="email" name="email" type="email" required autocomplete="username" placeholder="nama@email.com" value="<?= e($_POST['email'] ?? '') ?>"></div>
      <div><label class="label" for="password">Password</label><input class="field" id="password" name="password" type="password" required autocomplete="current-password" placeholder="Masukkan password"></div>
      <button class="btn-primary w-full py-3" type="submit">Masuk ke TaskFlow</button>
    </form>
  </section>
</div>
<?php render_footer(); ?>