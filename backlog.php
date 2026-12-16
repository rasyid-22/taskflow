<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$uid = (int)$_SESSION['user']['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $taskId = (int)($_POST['task_id'] ?? 0);
    $sprintId = (int)($_POST['sprint_id'] ?? 0);
    $valid = false;
    if (is_admin()) {
        $q = $conn->prepare('SELECT id,project_id FROM tasks WHERE id=?');
        $q->bind_param('i', $taskId);
    } else {
        $q = $conn->prepare('SELECT t.id,t.project_id FROM tasks t JOIN projects p ON p.id=t.project_id WHERE t.id=? AND (t.user_id=? OR p.user_id=?)');
        $q->bind_param('iii', $taskId, $uid, $uid);
    }
    $q->execute();
    $task = $q->get_result()->fetch_assoc();
    if ($task) {
        if ($sprintId === 0) {
            $q = $conn->prepare('UPDATE tasks SET sprint_id=NULL WHERE id=?');
            $q->bind_param('i', $taskId);
            $q->execute();
            $valid = true;
        } else {
            $q = $conn->prepare('SELECT id FROM sprints WHERE id=? AND project_id=?');
            $q->bind_param('ii', $sprintId, $task['project_id']);
            $q->execute();
            if ($q->get_result()->num_rows) {
                $q = $conn->prepare('UPDATE tasks SET sprint_id=? WHERE id=?');
                $q->bind_param('ii', $sprintId, $taskId);
                $q->execute();
                $valid = true;
            }
        }
    }
    flash($valid ? 'success' : 'error', $valid ? 'Backlog berhasil diperbarui.' : 'Tugas atau sprint tidak valid.');
    if ($valid) log_activity($conn, 'Memindahkan tugas #' . $taskId . ' pada backlog');
    header('Location: backlog.php');
    exit;
}
if (is_admin()) {
    $projects = $conn->query('SELECT id,nama_proyek FROM projects ORDER BY nama_proyek');
    $tasks = $conn->query('SELECT t.*,p.nama_proyek,u.nama AS penanggung_jawab FROM tasks t JOIN projects p ON p.id=t.project_id LEFT JOIN users u ON u.id=t.user_id ORDER BY t.sprint_id IS NOT NULL,t.created_at DESC');
    $sprints = $conn->query("SELECT s.*,p.nama_proyek FROM sprints s JOIN projects p ON p.id=s.project_id ORDER BY s.tanggal_mulai DESC");
} else {
    $q = $conn->prepare('SELECT id,nama_proyek FROM projects WHERE user_id=? OR id IN (SELECT project_id FROM tasks WHERE user_id=?) ORDER BY nama_proyek');
    $q->bind_param('ii', $uid, $uid);
    $q->execute();
    $projects = $q->get_result();
    $q = $conn->prepare('SELECT DISTINCT t.*,p.nama_proyek,u.nama AS penanggung_jawab FROM tasks t JOIN projects p ON p.id=t.project_id LEFT JOIN users u ON u.id=t.user_id WHERE t.user_id=? OR p.user_id=? ORDER BY t.sprint_id IS NOT NULL,t.created_at DESC');
    $q->bind_param('ii', $uid, $uid);
    $q->execute();
    $tasks = $q->get_result();
    $q = $conn->prepare('SELECT s.*,p.nama_proyek FROM sprints s JOIN projects p ON p.id=s.project_id WHERE p.user_id=? OR s.project_id IN (SELECT project_id FROM tasks WHERE user_id=?) ORDER BY s.tanggal_mulai DESC');
    $q->bind_param('ii', $uid, $uid);
    $q->execute();
    $sprints = $q->get_result();
}
$sprintRows = [];
while ($s = $sprints->fetch_assoc()) $sprintRows[] = $s;
$taskRows = [];
while ($t = $tasks->fetch_assoc()) $taskRows[] = $t;
render_header('Product Backlog'); ?>
<div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4 mb-7">
    <div>
        <p class="text-xs font-bold tracking-widest text-indigo-500 mb-2">AGILE WORKSPACE</p>
        <h1 class="text-3xl font-black tracking-tight">Product Backlog</h1>
        <p class="text-slate-500 mt-2">Atur prioritas pekerjaan dan masukkan tugas ke sprint yang sesuai.</p>
    </div><a href="task_form.php" class="btn-primary">＋ Tambah tugas</a>
</div>
<div class="grid md:grid-cols-3 gap-4 mb-7">
    <div class="card metric-card">
        <div class="metric-label">Total backlog</div>
        <div class="metric-value"><?= count($taskRows) ?></div>
        <div class="metric-note">Tugas yang dapat kamu akses</div>
    </div>
    <div class="card metric-card">
        <div class="metric-label">Belum masuk sprint</div>
        <div class="metric-value"><?= count(array_filter($taskRows, fn($t) => empty($t['sprint_id']))) ?></div>
        <div class="metric-note">Siap untuk direncanakan</div>
    </div>
    <div class="card metric-card">
        <div class="metric-label">Sprint tersedia</div>
        <div class="metric-value"><?= count($sprintRows) ?></div>
        <div class="metric-note">Sprint pada proyek</div>
    </div>
</div>
<div class="card overflow-hidden">
    <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="font-bold text-lg">Daftar pekerjaan</h2>
            <p class="text-sm text-slate-500 mt-1">Pilih sprint untuk menjadikan tugas bagian dari Sprint Backlog.</p>
        </div><input class="field sm:max-w-xs" placeholder="Cari tugas..." data-search-target="#backlogRows">
    </div>
    <div class="table-wrap">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="px-5 py-3">Tugas</th>
                    <th class="px-5 py-3">Proyek</th>
                    <th class="px-5 py-3">Prioritas</th>
                    <th class="px-5 py-3">Sprint Backlog</th>
                </tr>
            </thead>
            <tbody id="backlogRows" class="divide-y divide-slate-100">
                <?php foreach ($taskRows as $t): ?><tr data-searchable>
                        <td class="px-5 py-4">
                            <div class="font-bold"><?= e($t['judul']) ?></div>
                            <div class="text-xs text-slate-400 mt-1"><?= e($t['penanggung_jawab'] ?? 'Belum ditugaskan') ?> · <?= e($t['status']) ?></div>
                        </td>
                        <td class="px-5 py-4"><?= e($t['nama_proyek']) ?></td>
                        <td class="px-5 py-4"><span class="badge <?= $t['prioritas'] === 'tinggi' ? 'bg-rose-50 text-rose-700' : ($t['prioritas'] === 'sedang' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600') ?>"><?= e(ucfirst($t['prioritas'])) ?></span></td>
                        <td class="px-5 py-4">
                            <form method="post" class="flex gap-2 min-w-56"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="task_id" value="<?= (int)$t['id'] ?>"><select class="field text-xs" name="sprint_id">
                                    <option value="0">Product Backlog</option><?php foreach ($sprintRows as $sp) if ((int)$sp['project_id'] === (int)$t['project_id']): ?><option value="<?= (int)$sp['id'] ?>" <?= (int)$t['sprint_id'] === (int)$sp['id'] ? 'selected' : '' ?>><?= e($sp['nama']) ?></option><?php endif; ?>
                                </select><button class="btn-secondary text-xs">Simpan</button></form>
                        </td>
                    </tr><?php endforeach;
                        if (!$taskRows): ?><tr>
                        <td colspan="4" class="px-5 py-12 text-center text-slate-400">Belum ada tugas. Tambahkan tugas terlebih dahulu.</td>
                    </tr><?php endif; ?></tbody>
        </table>
    </div>
</div>
<div class="mt-8">
    <div class="flex items-center justify-between mb-4">
        <div>
            <h2 class="text-xl font-black">Sprint Backlog</h2>
            <p class="text-sm text-slate-500 mt-1">Tugas dikelompokkan berdasarkan sprint.</p>
        </div><a class="btn-secondary" href="sprints.php">Kelola sprint →</a>
    </div>
    <div class="grid lg:grid-cols-2 gap-4"><?php foreach ($sprintRows as $sp): $list = array_values(array_filter($taskRows, fn($t) => (int)$t['sprint_id'] === (int)$sp['id'])); ?><section class="card p-5">
                <div class="flex justify-between gap-3">
                    <div>
                        <h3 class="font-bold"><?= e($sp['nama']) ?></h3>
                        <p class="text-xs text-slate-500 mt-1"><?= e($sp['nama_proyek']) ?> · <?= e($sp['tanggal_mulai']) ?> – <?= e($sp['tanggal_selesai']) ?></p>
                    </div><span class="badge <?= $sp['status'] === 'active' ? 'bg-indigo-50 text-indigo-700' : ($sp['status'] === 'completed' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600') ?>"><?= e(ucfirst($sp['status'])) ?></span>
                </div>
                <div class="mt-4 space-y-2"><?php foreach ($list as $t): ?><div class="rounded-lg bg-slate-50 px-3 py-2 flex items-center justify-between gap-3"><span class="text-sm font-medium"><?= e($t['judul']) ?></span><span class="text-xs text-slate-500"><?= e($t['status']) ?></span></div><?php endforeach;
                                                                                                                                                                                                                                                                                                    if (!$list): ?><p class="text-sm text-slate-400 py-3">Belum ada tugas dalam sprint ini.</p><?php endif; ?></div>
            </section><?php endforeach; ?></div>
</div>
<?php render_footer(); ?>