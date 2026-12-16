<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$uid = (int)$_SESSION['user']['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? 'todo';
    if (!in_array($status, ['todo', 'in_progress', 'done'], true)) {
        flash('error', 'Status tidak valid.');
        header('Location: kanban.php');
        exit;
    }
    if (is_admin()) {
        $stmt = $conn->prepare('UPDATE tasks SET status=? WHERE id=?');
        $stmt->bind_param('si', $status, $id);
    } else {
        $stmt = $conn->prepare('UPDATE tasks t JOIN projects p ON p.id=t.project_id SET t.status=? WHERE t.id=? AND (t.user_id=? OR p.user_id=?)');
        $stmt->bind_param('siii', $status, $id, $uid, $uid);
    }
    $stmt->execute();
    if ($stmt->affected_rows >= 0) {
        log_activity($conn, 'Mengubah status tugas #' . $id . ' menjadi ' . $status);
        flash('success', 'Status tugas diperbarui.');
    }
    header('Location: kanban.php');
    exit;
}
if (is_admin()) {
    $result = $conn->query('SELECT t.*,p.nama_proyek,u.nama penanggung_jawab FROM tasks t JOIN projects p ON p.id=t.project_id LEFT JOIN users u ON u.id=t.user_id ORDER BY t.deadline IS NULL,t.deadline');
} else {
    $stmt = $conn->prepare('SELECT t.*,p.nama_proyek,u.nama penanggung_jawab FROM tasks t JOIN projects p ON p.id=t.project_id LEFT JOIN users u ON u.id=t.user_id WHERE t.user_id=? OR p.user_id=? ORDER BY t.deadline IS NULL,t.deadline');
    $stmt->bind_param('ii', $uid, $uid);
    $stmt->execute();
    $result = $stmt->get_result();
}
$columns = ['todo' => ['To Do', 'bg-slate-400'], 'in_progress' => ['In Progress', 'bg-amber-500'], 'done' => ['Done', 'bg-emerald-500']];
$tasks = ['todo' => [], 'in_progress' => [], 'done' => []];
while ($row = $result->fetch_assoc()) $tasks[$row['status']][] = $row;
render_header('Kanban Board'); ?>
<div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4 mb-7">
    <div>
        <p class="text-xs font-bold tracking-widest text-indigo-500 mb-2">VISUAL WORKFLOW</p>
        <h1 class="text-3xl font-black tracking-tight">Kanban Board</h1>
        <p class="text-slate-500 mt-2">Seret kartu ke kolom lain untuk memperbarui status tugas.</p>
    </div><a href="task_form.php" class="btn-primary">＋ Tambah tugas</a>
</div>
<div class="grid lg:grid-cols-3 gap-4 items-start"><?php foreach ($columns as $key => $col): ?><section class="kanban-column" data-kanban-column="<?= e($key) ?>">
            <div class="flex items-center justify-between px-2 py-2 mb-3">
                <div class="flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full <?= $col[1] ?>"></span>
                    <h2 class="font-bold"><?= e($col[0]) ?></h2>
                </div><span class="text-xs font-bold text-slate-500"><?= count($tasks[$key]) ?></span>
            </div>
            <div class="space-y-3"><?php foreach ($tasks[$key] as $t): ?><article class="card task-card p-4" data-kanban-card data-task-id="<?= (int)$t['id'] ?>" data-status="<?= e($key) ?>">
                        <div class="flex justify-between gap-2"><span class="badge <?= $t['prioritas'] === 'tinggi' ? 'bg-rose-50 text-rose-700' : ($t['prioritas'] === 'sedang' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600') ?>"><?= e(ucfirst($t['prioritas'])) ?></span><a class="text-xs text-indigo-500 font-semibold" href="task_form.php?id=<?= (int)$t['id'] ?>">Edit ↗</a></div>
                        <h3 class="font-bold mt-3"><?= e($t['judul']) ?></h3>
                        <p class="text-xs text-slate-500 mt-1"><?= e($t['nama_proyek']) ?></p>
                        <div class="text-xs text-slate-500 mt-3 space-y-1">
                            <p>Penanggung jawab: <?= e($t['penanggung_jawab'] ?? 'Belum ditentukan') ?></p>
                            <p>Deadline: <?= e($t['deadline'] ?: '—') ?></p>
                        </div>
                        <form method="post" class="mt-4" id="kanban-move-<?= (int)$t['id'] ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><label class="label text-xs">Status</label><select class="field text-sm" name="status" onchange="this.form.requestSubmit()"><?php foreach ($columns as $s => $c): ?><option value="<?= e($s) ?>" <?= $key === $s ? 'selected' : '' ?>><?= e($c[0]) ?></option><?php endforeach; ?></select></form>
                    </article><?php endforeach;
                                                        if (!count($tasks[$key])): ?><div class="border border-dashed border-slate-300 rounded-xl p-6 text-center text-sm text-slate-400">Lepas tugas di sini</div><?php endif; ?></div>
        </section><?php endforeach; ?></div>
<?php render_footer(); ?>