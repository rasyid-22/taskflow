<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$search = trim($_GET['q'] ?? '');
$roleFilter = $_GET['role'] ?? '';
$allowedRoles = ['admin', 'anggota'];
if (!in_array($roleFilter, $allowedRoles, true)) $roleFilter = '';

$total = (int)$conn->query('SELECT COUNT(*) AS n FROM users')->fetch_assoc()['n'];
$admins = (int)$conn->query("SELECT COUNT(*) AS n FROM users WHERE role='admin'")->fetch_assoc()['n'];
$members = $total - $admins;

$sql = 'SELECT u.id, u.nama, u.email, u.role, u.created_at, (SELECT COUNT(*) FROM tasks t WHERE t.user_id=u.id) AS jumlah_tugas, (SELECT COUNT(*) FROM tasks t WHERE t.user_id=u.id AND t.status="done") AS tugas_selesai FROM users u WHERE 1=1';
$params = [];
$types = '';
if ($search !== '') {
    $sql .= ' AND (u.nama LIKE ? OR u.email LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like; $params[] = $like; $types .= 'ss';
}
if ($roleFilter !== '') {
    $sql .= ' AND u.role=?';
    $params[] = $roleFilter; $types .= 's';
}
$sql .= ' ORDER BY CASE WHEN u.role="admin" THEN 0 ELSE 1 END, u.nama ASC';
$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$users = $stmt->get_result();

render_header('Anggota Tim');
?>
<div class="member-hero mb-7">
    <div class="relative z-10">
        <p class="text-xs font-bold uppercase tracking-[.18em] text-indigo-200 mb-3">Kolaborasi tim</p>
        <h1 class="text-3xl sm:text-4xl font-black tracking-tight">Kenali tim kamu.</h1>
        <p class="text-indigo-100/80 mt-3 max-w-xl text-sm sm:text-base">Temukan anggota workspace, lihat peran, dan pantau kontribusi tugas setiap orang.</p>
    </div>
    <div class="member-hero-art" aria-hidden="true"><span>TF</span><i></i><b></b></div>
</div>

<div class="grid sm:grid-cols-3 gap-4 mb-7">
    <div class="card p-5 member-stat"><div class="flex items-center justify-between"><span class="text-sm text-slate-500">Total anggota</span><span class="member-stat-icon">♙</span></div><div class="text-3xl font-black mt-3"><?= $total ?></div><p class="text-xs text-slate-400 mt-1">Akun terdaftar di workspace</p></div>
    <div class="card p-5 member-stat"><div class="flex items-center justify-between"><span class="text-sm text-slate-500">Administrator</span><span class="member-stat-icon purple">✦</span></div><div class="text-3xl font-black mt-3"><?= $admins ?></div><p class="text-xs text-slate-400 mt-1">Mengelola workspace</p></div>
    <div class="card p-5 member-stat"><div class="flex items-center justify-between"><span class="text-sm text-slate-500">Anggota</span><span class="member-stat-icon green">◎</span></div><div class="text-3xl font-black mt-3"><?= $members ?></div><p class="text-xs text-slate-400 mt-1">Berkolaborasi dalam tugas</p></div>
</div>

<section class="card overflow-hidden">
    <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div><h2 class="font-bold text-lg">Direktori anggota</h2><p class="text-sm text-slate-500 mt-1">Daftar akun yang tergabung dalam TaskFlow.</p></div>
        <form method="get" class="flex flex-col sm:flex-row gap-2 member-filter">
            <input class="field" type="search" name="q" placeholder="Cari nama atau email..." value="<?= e($search) ?>" aria-label="Cari anggota">
            <select class="field" name="role" aria-label="Filter peran"><option value="">Semua peran</option><option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option><option value="anggota" <?= $roleFilter === 'anggota' ? 'selected' : '' ?>>Anggota</option></select>
            <button class="btn-primary" type="submit">Cari</button>
            <?php if ($search !== '' || $roleFilter !== ''): ?><a class="btn-secondary" href="anggota.php">Reset</a><?php endif; ?>
        </form>
    </div>
    <div class="member-list">
        <?php if ($users->num_rows): while ($u = $users->fetch_assoc()):
            $initials = mb_strtoupper(mb_substr($u['nama'], 0, 1));
            $percent = (int)$u['jumlah_tugas'] > 0 ? (int)round(((int)$u['tugas_selesai'] / (int)$u['jumlah_tugas']) * 100) : 0;
        ?>
        <article class="member-row">
            <div class="member-avatar <?= $u['role'] === 'admin' ? 'admin' : '' ?>"><?= e($initials) ?></div>
            <div class="member-main"><div class="flex flex-wrap items-center gap-2"><h3 class="font-bold"><?= e($u['nama']) ?></h3><span class="badge <?= $u['role'] === 'admin' ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-600' ?>"><?= e(ucfirst($u['role'])) ?></span><?php if ((int)$u['id'] === (int)$_SESSION['user']['id']): ?><span class="text-xs text-emerald-600 font-semibold">Kamu</span><?php endif; ?></div><p class="text-sm text-slate-500 mt-1 break-all"><?= e($u['email']) ?></p><p class="text-xs text-slate-400 mt-2">Bergabung <?= e(date('d M Y', strtotime($u['created_at']))) ?></p></div>
            <div class="member-work"><div class="flex items-center justify-between gap-3 text-xs mb-2"><span class="text-slate-500">Penyelesaian tugas</span><strong><?= $percent ?>%</strong></div><div class="member-progress"><span style="width:<?= $percent ?>%"></span></div><p class="text-xs text-slate-400 mt-2"><?= (int)$u['tugas_selesai'] ?> dari <?= (int)$u['jumlah_tugas'] ?> tugas selesai</p></div>
        </article>
        <?php endwhile; else: ?><div class="px-6 py-14 text-center"><div class="text-3xl mb-3">⌕</div><h3 class="font-bold">Anggota tidak ditemukan</h3><p class="text-sm text-slate-500 mt-1">Coba kata kunci atau filter peran yang lain.</p><a class="btn-secondary mt-4" href="anggota.php">Tampilkan semua anggota</a></div><?php endif; ?>
    </div>
    <div class="px-5 py-4 border-t border-slate-100 text-xs text-slate-400">Menampilkan <?= $users->num_rows ?> akun<?= $search !== '' ? ' untuk pencarian “' . e($search) . '”' : '' ?>.</div>
</section>
<?php render_footer(); ?>
