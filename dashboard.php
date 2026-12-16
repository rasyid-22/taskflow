<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$uid = (int)$_SESSION['user']['id'];
if (is_admin()) {
  $projectCount = (int)$conn->query('SELECT COUNT(*) n FROM projects')->fetch_assoc()['n'];
  $taskCount = (int)$conn->query('SELECT COUNT(*) n FROM tasks')->fetch_assoc()['n'];
  $activeCount = (int)$conn->query("SELECT COUNT(*) n FROM tasks WHERE status='in_progress'")->fetch_assoc()['n'];
  $doneCount = (int)$conn->query("SELECT COUNT(*) n FROM tasks WHERE status='done'")->fetch_assoc()['n'];
  $stmt = $conn->prepare("SELECT t.*, p.nama_proyek, u.nama AS penanggung_jawab FROM tasks t JOIN projects p ON p.id=t.project_id LEFT JOIN users u ON u.id=t.user_id ORDER BY t.created_at DESC LIMIT 7");
  $stmt->execute();
  $recent = $stmt->get_result();
} else {
  $stmt = $conn->prepare('SELECT COUNT(*) n FROM projects WHERE user_id=?');
  $stmt->bind_param('i', $uid);
  $stmt->execute();
  $projectCount = (int)$stmt->get_result()->fetch_assoc()['n'];
  $stmt = $conn->prepare('SELECT COUNT(*) n FROM tasks WHERE user_id=?');
  $stmt->bind_param('i', $uid);
  $stmt->execute();
  $taskCount = (int)$stmt->get_result()->fetch_assoc()['n'];
  $stmt = $conn->prepare("SELECT COUNT(*) n FROM tasks WHERE user_id=? AND status='in_progress'");
  $stmt->bind_param('i', $uid);
  $stmt->execute();
  $activeCount = (int)$stmt->get_result()->fetch_assoc()['n'];
  $stmt = $conn->prepare("SELECT COUNT(*) n FROM tasks WHERE user_id=? AND status='done'");
  $stmt->bind_param('i', $uid);
  $stmt->execute();
  $doneCount = (int)$stmt->get_result()->fetch_assoc()['n'];
  $stmt = $conn->prepare("SELECT t.*, p.nama_proyek, u.nama AS penanggung_jawab FROM tasks t JOIN projects p ON p.id=t.project_id LEFT JOIN users u ON u.id=t.user_id WHERE t.user_id=? ORDER BY t.created_at DESC LIMIT 7");
  $stmt->bind_param('i', $uid);
  $stmt->execute();
  $recent = $stmt->get_result();
}
$activities = $conn->query("SELECT a.aktivitas, a.created_at, u.nama FROM activity_logs a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 5");
$memberCount = (int)$conn->query("SELECT COUNT(*) AS n FROM users")->fetch_assoc()['n'];
$latestMembers = $conn->query("SELECT id, nama, email, role, created_at FROM users ORDER BY id DESC LIMIT 5");
render_header('Dashboard');
?>
<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-8">
  <div>
    <p class="text-sm font-semibold text-brand mb-2">WORKSPACE</p>
    <h1 class="text-3xl font-black tracking-tight">Halo, <?= e($_SESSION['user']['nama']) ?> 👋</h1>
    <p class="text-slate-500 mt-2">Ini ringkasan pekerjaan kamu hari ini.</p>
  </div>
  <div class="flex gap-2"><a class="btn-secondary" href="projects.php">Lihat proyek</a><a class="btn-primary" href="task_form.php">+ Tambah tugas</a></div>
</div>
<div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-8">
  <div class="card p-5">
    <p class="text-sm text-slate-500">Proyek</p>
    <p class="text-3xl font-black mt-2"><?= $projectCount ?></p>
    <p class="text-xs text-slate-400 mt-2">Proyek yang dapat kamu akses</p>
  </div>
  <div class="card p-5">
    <p class="text-sm text-slate-500">Total tugas</p>
    <p class="text-3xl font-black mt-2"><?= $taskCount ?></p>
    <p class="text-xs text-slate-400 mt-2">Semua tugas tercatat</p>
  </div>
  <div class="card p-5">
    <p class="text-sm text-slate-500">Sedang dikerjakan</p>
    <p class="text-3xl font-black mt-2 text-amber-600"><?= $activeCount ?></p>
    <p class="text-xs text-slate-400 mt-2">Status In Progress</p>
  </div>
  <div class="card p-5">
    <p class="text-sm text-slate-500">Selesai</p>
    <p class="text-3xl font-black mt-2 text-emerald-600"><?= $doneCount ?></p>
    <p class="text-xs text-slate-400 mt-2">Status Done</p>
  </div>
</div>
<div class="grid lg:grid-cols-[1.5fr_1fr] gap-6">
  <section class="card overflow-hidden">
    <div class="p-5 border-b border-slate-100 flex items-center justify-between">
      <div>
        <h2 class="font-bold text-lg">Tugas terbaru</h2>
        <p class="text-sm text-slate-500 mt-1">Pantau pekerjaan yang terakhir ditambahkan.</p>
      </div><a href="tasks.php" class="text-sm text-brand font-semibold">Semua tugas →</a>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-slate-500">
          <tr>
            <th class="px-5 py-3 font-semibold">Tugas</th>
            <th class="px-5 py-3 font-semibold">Status</th>
            <th class="px-5 py-3 font-semibold">Deadline</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php if ($recent->num_rows): while ($t = $recent->fetch_assoc()): ?>
              <tr>
                <td class="px-5 py-4">
                  <div class="font-semibold"><?= e($t['judul']) ?></div>
                  <div class="text-xs text-slate-500 mt-1"><?= e($t['nama_proyek']) ?></div>
                </td>
                <td class="px-5 py-4"><?= status_badge($t['status']) ?></td>
                <td class="px-5 py-4 text-slate-500"><?= e($t['deadline'] ?: '—') ?></td>
              </tr>
            <?php endwhile;
          else: ?><tr>
              <td colspan="3" class="px-5 py-10 text-center text-slate-400">Belum ada tugas. Tambahkan tugas pertamamu.</td>
            </tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
  <section class="card p-5">
    <h2 class="font-bold text-lg">Aktivitas terbaru</h2>
    <p class="text-sm text-slate-500 mt-1 mb-5">Riwayat aktivitas workspace.</p>
    <div class="space-y-4"><?php if ($activities->num_rows): while ($a = $activities->fetch_assoc()): ?><div class="flex gap-3">
            <div class="w-2 h-2 rounded-full bg-brand mt-2 shrink-0"></div>
            <div>
              <p class="text-sm font-medium"><?= e($a['aktivitas']) ?></p>
              <p class="text-xs text-slate-400 mt-1"><?= e($a['nama'] ?? 'Pengguna dihapus') ?> · <?= e($a['created_at']) ?></p>
            </div>
          </div><?php endwhile;
                            else: ?><p class="text-sm text-slate-400">Belum ada aktivitas.</p><?php endif; ?></div>
  </section>
</div>

<section class="card overflow-hidden mt-6">
  <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
      <h2 class="font-bold text-lg">Anggota tim</h2>
      <p class="text-sm text-slate-500 mt-1">Kenali anggota yang tergabung dalam workspace TaskFlow.</p>
    </div>
    <a href="anggota.php" class="btn-primary">Lihat semua anggota →</a>
  </div>
  <div class="p-5">
    <div class="flex flex-wrap items-center gap-3 mb-5">
      <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-700 flex items-center justify-center text-xl">♙</div>
      <div>
        <p class="text-2xl font-black"><?= $memberCount ?></p>
        <p class="text-xs text-slate-500">Total akun terdaftar</p>
      </div>
    </div>
    <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-3">
      <?php if ($latestMembers && $latestMembers->num_rows): while ($member = $latestMembers->fetch_assoc()):
        $memberInitial = function_exists('mb_substr') ? mb_strtoupper(mb_substr($member['nama'], 0, 1)) : strtoupper(substr($member['nama'], 0, 1));
      ?>
        <div class="flex items-center gap-3 rounded-xl border border-slate-100 p-3 min-w-0">
          <div class="w-10 h-10 shrink-0 rounded-full flex items-center justify-center font-bold <?= $member['role'] === 'admin' ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-100 text-slate-600' ?>"><?= e($memberInitial) ?></div>
          <div class="min-w-0 flex-1">
            <p class="font-semibold text-sm truncate"><?= e($member['nama']) ?><?php if ((int)$member['id'] === $uid): ?> <span class="text-xs text-emerald-600">(Kamu)</span><?php endif; ?></p>
            <p class="text-xs text-slate-500 truncate"><?= e($member['email']) ?></p>
          </div>
          <span class="text-xs rounded-full px-2 py-1 <?= $member['role'] === 'admin' ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-600' ?>"><?= e(ucfirst($member['role'])) ?></span>
        </div>
      <?php endwhile; else: ?>
        <p class="text-sm text-slate-400">Belum ada anggota yang terdaftar.</p>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php
function status_badge($status)
{
  $styles = ['todo' => 'bg-slate-100 text-slate-600', 'in_progress' => 'bg-amber-50 text-amber-700', 'done' => 'bg-emerald-50 text-emerald-700'];
  $labels = ['todo' => 'To Do', 'in_progress' => 'In Progress', 'done' => 'Done'];
  return '<span class="badge ' . ($styles[$status] ?? $styles['todo']) . '">' . e($labels[$status] ?? $status) . '</span>';
}
render_footer();
?>