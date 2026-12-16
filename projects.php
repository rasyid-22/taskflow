<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'delete') {
        require_admin();
        $stmt = $conn->prepare('DELETE FROM projects WHERE id=?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        log_activity($conn, 'Menghapus proyek #' . $id);
        flash('success', 'Proyek berhasil dihapus beserta tugas di dalamnya.');
    }
    header('Location: projects.php');
    exit;
}
if (is_admin()) {
    $result = $conn->query('SELECT p.*, u.nama pembuat, (SELECT COUNT(*) FROM tasks t WHERE t.project_id=p.id) jumlah_tugas FROM projects p JOIN users u ON u.id=p.user_id ORDER BY p.created_at DESC');
} else {
    $uid = (int)$_SESSION['user']['id'];
    $stmt = $conn->prepare('SELECT p.*, u.nama pembuat, (SELECT COUNT(*) FROM tasks t WHERE t.project_id=p.id) jumlah_tugas FROM projects p JOIN users u ON u.id=p.user_id WHERE p.user_id=? OR EXISTS (SELECT 1 FROM tasks tx WHERE tx.project_id=p.id AND tx.user_id=?) ORDER BY p.created_at DESC');
    $stmt->bind_param('ii', $uid, $uid);
    $stmt->execute();
    $result = $stmt->get_result();
}
render_header('Proyek');
?>
<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-7">
    <div>
        <p class="text-sm font-semibold text-brand mb-2">WORKSPACE</p>
        <h1 class="text-3xl font-black">Proyek</h1>
        <p class="text-slate-500 mt-2">Atur tujuan dan pantau progres setiap proyek.</p>
    </div><a class="btn-primary" href="project_form.php">+ Proyek baru</a>
</div>
<div class="mb-5"><input class="field max-w-sm" placeholder="Cari proyek..." data-search-target="#project-list"></div>
<div id="project-list" class="grid md:grid-cols-2 xl:grid-cols-3 gap-4">
    <?php if ($result->num_rows): while ($p = $result->fetch_assoc()): ?>
            <article class="card p-5 flex flex-col" data-searchable>
                <div class="flex items-start justify-between gap-3"><span class="badge <?= $p['status'] === 'selesai' ? 'bg-emerald-50 text-emerald-700' : ($p['status'] === 'berjalan' ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-600') ?>"><?= e(ucfirst($p['status'])) ?></span><span class="text-xs text-slate-400"><?= (int)$p['jumlah_tugas'] ?> tugas</span></div>
                <h2 class="font-bold text-xl mt-4"><?= e($p['nama_proyek']) ?></h2>
                <p class="text-sm text-slate-500 mt-2 flex-1"><?= e($p['deskripsi'] ?: 'Belum ada deskripsi.') ?></p>
                <div class="mt-5 pt-4 border-t border-slate-100 text-xs text-slate-500 space-y-1">
                    <p>Pembuat: <?= e($p['pembuat']) ?></p>
                    <p>Mulai: <?= e($p['tanggal_mulai']) ?> · Deadline: <?= e($p['deadline'] ?: '—') ?></p>
                </div>
                <div class="flex gap-2 mt-4"><a class="btn-secondary text-sm" href="tasks.php?project_id=<?= (int)$p['id'] ?>">Lihat tugas</a><a class="btn-secondary text-sm" href="project_form.php?id=<?= (int)$p['id'] ?>">Edit</a>
                    <?php if (is_admin()): ?><form method="post" onsubmit="return confirm('Hapus proyek ini beserta tugasnya?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn-danger text-sm" type="submit">Hapus</button></form><?php endif; ?></div>
            </article>
        <?php endwhile;
    else: ?><div class="card p-10 text-center text-slate-500 md:col-span-2 xl:col-span-3">Belum ada proyek yang bisa ditampilkan.</div><?php endif; ?>
</div>
<?php render_footer(); ?>