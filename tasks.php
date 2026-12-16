<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $uid = (int)$_SESSION['user']['id'];
    if ($action === 'delete') {
        if (is_admin()) {
            $stmt = $conn->prepare('DELETE FROM tasks WHERE id=?');
            $stmt->bind_param('i', $id);
        } else {
            $stmt = $conn->prepare('DELETE FROM tasks WHERE id=? AND user_id=?');
            $stmt->bind_param('ii', $id, $uid);
        }
        $stmt->execute();
        log_activity($conn, 'Menghapus tugas #' . $id);
        flash('success', 'Jika tugas dapat dihapus, data telah diperbarui.');
    }
    header('Location: tasks.php');
    exit;
}
$projectFilter = (int)($_GET['project_id'] ?? 0);
$sql = "SELECT t.*, p.nama_proyek, u.nama AS penanggung_jawab FROM tasks t JOIN projects p ON p.id=t.project_id LEFT JOIN users u ON u.id=t.user_id";
$params = [];
$types = '';
if (!is_admin()) {
    $sql .= " WHERE (t.user_id=? OR p.user_id=?)";
    $params = [(int)$_SESSION['user']['id'], (int)$_SESSION['user']['id']];
    $types = 'ii';
}
if ($projectFilter > 0) {
    $sql .= ($types ? ' AND' : ' WHERE') . " t.project_id=?";
    $params[] = $projectFilter;
    $types .= 'i';
}
$sql .= " ORDER BY t.created_at DESC";
$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
render_header('Tugas');
?>
<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-7">
    <div>
        <p class="text-sm font-semibold text-brand mb-2">WORKSPACE</p>
        <h1 class="text-3xl font-black">Daftar tugas</h1>
        <p class="text-slate-500 mt-2">Kelola prioritas, deadline, dan penanggung jawab.</p>
    </div><a class="btn-primary" href="task_form.php">+ Tambah tugas</a>
</div>
<div class="mb-5"><input class="field max-w-sm" placeholder="Cari tugas, proyek, atau anggota..." data-search-target="#task-list"></div>
<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="px-5 py-4">Tugas</th>
                    <th class="px-5 py-4">Proyek</th>
                    <th class="px-5 py-4">Penanggung jawab</th>
                    <th class="px-5 py-4">Prioritas</th>
                    <th class="px-5 py-4">Status</th>
                    <th class="px-5 py-4">Deadline</th>
                    <th class="px-5 py-4">Aksi</th>
                </tr>
            </thead>
            <tbody id="task-list" class="divide-y divide-slate-100">
                <?php if ($result->num_rows): while ($t = $result->fetch_assoc()): ?>
                        <tr data-searchable>
                            <td class="px-5 py-4">
                                <div class="font-semibold"><?= e($t['judul']) ?></div>
                                <div class="text-xs text-slate-500 mt-1"><?= e(mb_strimwidth($t['deskripsi'] ?? '', 0, 60, '…')) ?></div>
                            </td>
                            <td class="px-5 py-4"><?= e($t['nama_proyek']) ?></td>
                            <td class="px-5 py-4"><?= e($t['penanggung_jawab'] ?? 'Belum ditentukan') ?></td>
                            <td class="px-5 py-4"><span class="badge <?= $t['prioritas'] === 'tinggi' ? 'bg-rose-50 text-rose-700' : ($t['prioritas'] === 'sedang' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600') ?>"><?= e(ucfirst($t['prioritas'])) ?></span></td>
                            <td class="px-5 py-4"><span class="badge <?= $t['status'] === 'done' ? 'bg-emerald-50 text-emerald-700' : ($t['status'] === 'in_progress' ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-600') ?>"><?= e(['todo' => 'To Do', 'in_progress' => 'In Progress', 'done' => 'Done'][$t['status']]) ?></span></td>
                            <td class="px-5 py-4 whitespace-nowrap"><?= e($t['deadline'] ?: '—') ?></td>
                            <td class="px-5 py-4">
                                <div class="flex gap-2"><a class="text-brand font-semibold" href="task_form.php?id=<?= (int)$t['id'] ?>">Edit</a>
                                    <form method="post" onsubmit="return confirm('Hapus tugas ini?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="text-rose-600 font-semibold" type="submit">Hapus</button></form>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile;
                else: ?><tr>
                        <td colspan="7" class="px-5 py-12 text-center text-slate-400">Belum ada tugas yang cocok.</td>
                    </tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php render_footer(); ?>