<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$uid = (int)$_SESSION['user']['id'];
function can_access_project(mysqli $conn, int $projectId, int $uid, bool $admin): bool
{
    if ($admin) {
        $s = $conn->prepare('SELECT id FROM projects WHERE id=?');
        $s->bind_param('i', $projectId);
    } else {
        $s = $conn->prepare('SELECT id FROM projects WHERE id=? AND user_id=?');
        $s->bind_param('ii', $projectId, $uid);
    }
    $s->execute();
    return $s->get_result()->num_rows > 0;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'save';
    $id = (int)($_POST['id'] ?? 0);
    $projectId = (int)($_POST['project_id'] ?? 0);
    if (!can_access_project($conn, $projectId, $uid, is_admin())) {
        flash('error', 'Kamu tidak memiliki akses ke proyek tersebut.');
        header('Location: sprints.php');
        exit;
    }
    if ($action === 'save') {
        $name = trim($_POST['nama'] ?? '');
        $goal = trim($_POST['tujuan'] ?? '');
        $start = $_POST['tanggal_mulai'] ?? '';
        $end = $_POST['tanggal_selesai'] ?? '';
        $status = $_POST['status'] ?? 'planning';
        if ($name === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end) || $end < $start || !in_array($status, ['planning', 'active', 'completed'], true)) {
            flash('error', 'Periksa nama, tanggal, dan status sprint.');
            header('Location: sprints.php');
            exit;
        }
        if ($id) {
            $q = $conn->prepare('SELECT id FROM sprints WHERE id=? AND project_id=?');
            $q->bind_param('ii', $id, $projectId);
            $q->execute();
            if (!$q->get_result()->num_rows) {
                flash('error', 'Sprint tidak ditemukan.');
                header('Location: sprints.php');
                exit;
            }
            $q = $conn->prepare('UPDATE sprints SET nama=?,tujuan=?,tanggal_mulai=?,tanggal_selesai=?,status=? WHERE id=? AND project_id=?');
            $q->bind_param('sssssii', $name, $goal, $start, $end, $status, $id, $projectId);
            $q->execute();
            log_activity($conn, 'Memperbarui sprint ' . $name);
        } else {
            $q = $conn->prepare('INSERT INTO sprints(project_id,nama,tujuan,tanggal_mulai,tanggal_selesai,status,created_by) VALUES(?,?,?,?,?,?,?)');
            $q->bind_param('isssssi', $projectId, $name, $goal, $start, $end, $status, $uid);
            $q->execute();
            log_activity($conn, 'Membuat sprint ' . $name);
        }
        flash('success', 'Sprint berhasil disimpan.');
        header('Location: sprints.php');
        exit;
    } elseif ($action === 'notes') {
        $review = trim($_POST['review'] ?? '');
        $retro = trim($_POST['retrospective'] ?? '');
        $q = $conn->prepare('UPDATE sprints SET review=?,retrospective=? WHERE id=? AND project_id=?');
        $q->bind_param('ssii', $review, $retro, $id, $projectId);
        $q->execute();
        log_activity($conn, 'Memperbarui Sprint Review dan Retrospective #' . $id);
        flash('success', 'Review dan retrospective tersimpan.');
        header('Location: sprints.php');
        exit;
    } elseif ($action === 'delete') {
        if (!is_admin()) {
            flash('error', 'Hanya Admin yang dapat menghapus sprint.');
            header('Location: sprints.php');
            exit;
        }
        $q = $conn->prepare('DELETE FROM sprints WHERE id=? AND project_id=?');
        $q->bind_param('ii', $id, $projectId);
        $q->execute();
        log_activity($conn, 'Menghapus sprint #' . $id);
        flash('success', 'Sprint dihapus; tugas kembali ke Product Backlog.');
        header('Location: sprints.php');
        exit;
    }
}
if (is_admin()) {
    $projects = $conn->query('SELECT id,nama_proyek FROM projects ORDER BY nama_proyek');
    $q = $conn->query('SELECT s.*,p.nama_proyek,(SELECT COUNT(*) FROM tasks t WHERE t.sprint_id=s.id) total_tasks,(SELECT COUNT(*) FROM tasks t WHERE t.sprint_id=s.id AND t.status="done") done_tasks FROM sprints s JOIN projects p ON p.id=s.project_id ORDER BY FIELD(s.status,"active","planning","completed"),s.tanggal_mulai DESC');
} else {
    $ps = $conn->prepare('SELECT id,nama_proyek FROM projects WHERE user_id=? ORDER BY nama_proyek');
    $ps->bind_param('i', $uid);
    $ps->execute();
    $projects = $ps->get_result();
    $q = $conn->prepare('SELECT s.*,p.nama_proyek,(SELECT COUNT(*) FROM tasks t WHERE t.sprint_id=s.id) total_tasks,(SELECT COUNT(*) FROM tasks t WHERE t.sprint_id=s.id AND t.status="done") done_tasks FROM sprints s JOIN projects p ON p.id=s.project_id WHERE p.user_id=? ORDER BY FIELD(s.status,"active","planning","completed"),s.tanggal_mulai DESC');
    $q->bind_param('i', $uid);
    $q->execute();
    $q = $q->get_result();
}
$projectRows = [];
while ($x = $projects->fetch_assoc()) $projectRows[] = $x;
$sprints = [];
while ($x = $q->fetch_assoc()) $sprints[] = $x;
$edit = null;
if (isset($_GET['edit'])) foreach ($sprints as $sp) if ((int)$sp['id'] === (int)$_GET['edit']) $edit = $sp;
render_header('Sprint Planning'); ?>
<div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4 mb-7">
    <div>
        <p class="text-xs font-bold tracking-widest text-indigo-500 mb-2">SCRUM FRAMEWORK</p>
        <h1 class="text-3xl font-black tracking-tight">Sprint Planning</h1>
        <p class="text-slate-500 mt-2">Rencanakan siklus kerja, tetapkan tujuan, lalu evaluasi hasilnya.</p>
    </div><a href="backlog.php" class="btn-secondary">Lihat Product Backlog →</a>
</div>
<div class="grid xl:grid-cols-[.85fr_1.15fr] gap-6 items-start">
    <section class="card p-5">
        <h2 class="text-lg font-black mb-1"><?= $edit ? 'Edit sprint' : 'Buat sprint baru' ?></h2>
        <p class="text-sm text-slate-500 mb-5">Tentukan target dan periode sprint.</p>
        <form method="post" class="space-y-4"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
            <div><label class="label">Proyek</label><select class="field" name="project_id" required><?php foreach ($projectRows as $pr): ?><option value="<?= (int)$pr['id'] ?>" <?= (int)($edit['project_id'] ?? ($_GET['project_id'] ?? 0)) === (int)$pr['id'] ? 'selected' : '' ?>><?= e($pr['nama_proyek']) ?></option><?php endforeach; ?></select></div>
            <div><label class="label">Nama sprint</label><input class="field" name="nama" required maxlength="150" placeholder="Contoh: Sprint 01 — Fondasi" value="<?= e($edit['nama'] ?? '') ?>"></div>
            <div><label class="label">Tujuan sprint</label><textarea class="field" name="tujuan" rows="3" placeholder="Hasil yang ingin dicapai..."><?= e($edit['tujuan'] ?? '') ?></textarea></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label">Tanggal mulai</label><input class="field" type="date" name="tanggal_mulai" required value="<?= e($edit['tanggal_mulai'] ?? date('Y-m-d')) ?>"></div>
                <div><label class="label">Tanggal selesai</label><input class="field" type="date" name="tanggal_selesai" required value="<?= e($edit['tanggal_selesai'] ?? date('Y-m-d', strtotime('+13 days'))) ?>"></div>
            </div>
            <div><label class="label">Status</label><select class="field" name="status">
                    <option value="planning" <?= ($edit['status'] ?? 'planning') === 'planning' ? 'selected' : '' ?>>Planning</option>
                    <option value="active" <?= ($edit['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="completed" <?= ($edit['status'] ?? '') === 'completed' ? 'selected' : '' ?>>Completed</option>
                </select></div>
            <div class="flex gap-2"><button class="btn-primary" type="submit">Simpan sprint</button><?php if ($edit): ?><a class="btn-secondary" href="sprints.php">Batal</a><?php endif; ?></div>
        </form>
    </section>
    <section class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-black">Sprint yang berjalan & tersimpan</h2><span class="badge bg-indigo-50 text-indigo-700"><?= count($sprints) ?> sprint</span>
        </div><?php foreach ($sprints as $sp): $percent = (int)$sp['total_tasks'] ? round(100 * $sp['done_tasks'] / $sp['total_tasks']) : 0; ?><article class="card p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-xs text-indigo-500 font-bold mb-1"><?= e($sp['nama_proyek']) ?></div>
                        <h3 class="text-lg font-black"><?= e($sp['nama']) ?></h3>
                        <p class="text-xs text-slate-500 mt-1"><?= e($sp['tanggal_mulai']) ?> — <?= e($sp['tanggal_selesai']) ?></p>
                    </div><span class="badge <?= $sp['status'] === 'active' ? 'bg-indigo-50 text-indigo-700' : ($sp['status'] === 'completed' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600') ?>"><?= e(ucfirst($sp['status'])) ?></span>
                </div><?php if ($sp['tujuan']): ?><p class="text-sm text-slate-500 mt-3"><?= nl2br(e($sp['tujuan'])) ?></p><?php endif; ?><div class="mt-4">
                    <div class="flex justify-between text-xs text-slate-500 mb-2"><span>Progress sprint</span><span><?= $sp['done_tasks'] ?>/<?= $sp['total_tasks'] ?> tugas · <?= $percent ?>%</span></div>
                    <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full rounded-full bg-indigo-500" style="width:<?= $percent ?>%"></div>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2 mt-4"><a class="btn-secondary text-xs" href="backlog.php">Sprint Backlog</a><a class="btn-secondary text-xs" href="sprints.php?edit=<?= (int)$sp['id'] ?>">Edit</a></div>
                <form method="post" class="mt-4 border-t border-slate-100 pt-4 space-y-3"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="notes"><input type="hidden" name="id" value="<?= (int)$sp['id'] ?>"><input type="hidden" name="project_id" value="<?= (int)$sp['project_id'] ?>">
                    <div><label class="label">Sprint Review — hasil dan feedback</label><textarea class="field" name="review" rows="2" placeholder="Apa yang berhasil diselesaikan? Apa feedback stakeholder?"><?= e($sp['review'] ?? '') ?></textarea></div>
                    <div><label class="label">Retrospective — evaluasi tim</label><textarea class="field" name="retrospective" rows="2" placeholder="Apa yang berjalan baik, kendala, dan perbaikan sprint berikutnya?"><?= e($sp['retrospective'] ?? '') ?></textarea></div>
                    <div class="flex items-center justify-between gap-2"><button class="btn-primary text-xs">Simpan evaluasi</button><?php if (is_admin()): ?><button class="btn-danger text-xs" type="submit" name="action" value="delete" formnovalidate onclick="return confirm('Hapus sprint ini? Tugas akan kembali ke Product Backlog.')">Hapus sprint</button><?php endif; ?></div>
                </form>
            </article><?php endforeach;
                    if (!$sprints): ?><div class="card p-10 text-center text-slate-400">Belum ada sprint. Buat sprint pertama menggunakan formulir.</div><?php endif; ?>
    </section>
</div>
<?php render_footer(); ?>