<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
$editing = $id > 0;
$uid = (int)$_SESSION['user']['id'];
$data = ['project_id' => (int)($_GET['project_id'] ?? 0), 'user_id' => '', 'judul' => '', 'deskripsi' => '', 'prioritas' => 'sedang', 'status' => 'todo', 'deadline' => ''];
if ($editing) {
    $stmt = $conn->prepare('SELECT t.* FROM tasks t JOIN projects p ON p.id=t.project_id WHERE t.id=? AND (?=1 OR t.user_id=? OR p.user_id=?)');
    $admin = is_admin() ? 1 : 0;
    $stmt->bind_param('iiii', $id, $admin, $uid, $uid);
    $stmt->execute();
    $found = $stmt->get_result()->fetch_assoc();
    if (!$found) {
        http_response_code(404);
        exit('Tugas tidak ditemukan atau kamu tidak memiliki akses.');
    }
    $data = $found;
}
if (is_admin()) {
    $projects = $conn->query('SELECT id,nama_proyek FROM projects ORDER BY nama_proyek');
    $users = $conn->query("SELECT id,nama FROM users ORDER BY nama");
} else {
    $stmt = $conn->prepare('SELECT id,nama_proyek FROM projects WHERE user_id=? OR EXISTS (SELECT 1 FROM tasks t WHERE t.project_id=projects.id AND t.user_id=?) ORDER BY nama_proyek');
    $stmt->bind_param('ii', $uid, $uid);
    $stmt->execute();
    $projects = $stmt->get_result();
    $stmt = $conn->prepare("SELECT id,nama FROM users WHERE id=?");
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $users = $stmt->get_result();
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $data['project_id'] = (int)($_POST['project_id'] ?? 0);
    $data['user_id'] = (int)($_POST['user_id'] ?? 0) ?: null;
    $data['judul'] = trim($_POST['judul'] ?? '');
    $data['deskripsi'] = trim($_POST['deskripsi'] ?? '');
    $data['prioritas'] = $_POST['prioritas'] ?? 'sedang';
    $data['status'] = $_POST['status'] ?? 'todo';
    $data['deadline'] = $_POST['deadline'] ?? '';
    $projectOk = false;
    if (is_admin()) {
        $check = $conn->prepare('SELECT id FROM projects WHERE id=?');
        $check->bind_param('i', $data['project_id']);
    } else {
        $check = $conn->prepare('SELECT id FROM projects WHERE id=? AND (user_id=? OR EXISTS (SELECT 1 FROM tasks t WHERE t.project_id=projects.id AND t.user_id=?))');
        $check->bind_param('iii', $data['project_id'], $uid, $uid);
    }
    $check->execute();
    $projectOk = (bool)$check->get_result()->fetch_assoc();
    if ($data['judul'] === '' || !$projectOk || !in_array($data['prioritas'], ['rendah', 'sedang', 'tinggi'], true) || !in_array($data['status'], ['todo', 'in_progress', 'done'], true)) $error = 'Lengkapi judul, pilih proyek yang valid, dan periksa pilihan status/prioritas.';
    else {
        if (!is_admin()) $data['user_id'] = $uid;
        $assignee = $data['user_id'];
        $deadline = $data['deadline'] !== '' ? $data['deadline'] : null;
        if ($assignee !== null) {
            $check = $conn->prepare('SELECT id FROM users WHERE id=?');
            $check->bind_param('i', $assignee);
            $check->execute();
            if (!$check->get_result()->fetch_assoc()) $assignee = null;
        }
        if ($editing) {
            $stmt = $conn->prepare('UPDATE tasks SET project_id=?, user_id=?, judul=?, deskripsi=?, prioritas=?, status=?, deadline=? WHERE id=?');
            $stmt->bind_param('iisssssi', $data['project_id'], $assignee, $data['judul'], $data['deskripsi'], $data['prioritas'], $data['status'], $deadline, $id);
            $stmt->execute();
            log_activity($conn, 'Memperbarui tugas: ' . $data['judul']);
            flash('success', 'Tugas berhasil diperbarui.');
        } else {
            $stmt = $conn->prepare('INSERT INTO tasks (project_id,user_id,judul,deskripsi,prioritas,status,deadline) VALUES (?,?,?,?,?,?,?)');
            $stmt->bind_param('iisssss', $data['project_id'], $assignee, $data['judul'], $data['deskripsi'], $data['prioritas'], $data['status'], $deadline);
            $stmt->execute();
            log_activity($conn, 'Membuat tugas: ' . $data['judul']);
            flash('success', 'Tugas berhasil dibuat.');
        }
        header('Location: tasks.php');
        exit;
    }
}
render_header($editing ? 'Edit Tugas' : 'Tugas Baru');
?>
<div class="max-w-3xl mx-auto"><a href="tasks.php" class="text-sm text-slate-500 hover:text-brand">← Kembali ke tugas</a>
    <div class="mt-4 mb-6">
        <h1 class="text-3xl font-black"><?= $editing ? 'Edit tugas' : 'Tambah tugas baru' ?></h1>
        <p class="text-slate-500 mt-2">Tentukan detail pekerjaan agar tim tahu apa yang harus dilakukan.</p>
    </div>
    <div class="card p-6 sm:p-8">
        <?php if ($error): ?><div class="mb-5 rounded-lg bg-red-50 p-3 text-sm text-red-700"><?= e($error) ?></div><?php endif; ?>
        <form method="post" class="space-y-5"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div><label class="label">Judul tugas *</label><input class="field" name="judul" required maxlength="200" value="<?= e($data['judul']) ?>" placeholder="Contoh: Membuat halaman dashboard"></div>
            <div><label class="label">Deskripsi</label><textarea class="field" name="deskripsi" rows="3"><?= e($data['deskripsi']) ?></textarea></div>
            <div><label class="label">Proyek *</label><select class="field" name="project_id" required>
                    <option value="">Pilih proyek</option><?php while ($p = $projects->fetch_assoc()): ?><option value="<?= (int)$p['id'] ?>" <?= (int)$data['project_id'] === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['nama_proyek']) ?></option><?php endwhile; ?>
                </select></div>
            <div><label class="label">Penanggung jawab</label><select class="field" name="user_id">
                    <option value="">Belum ditentukan</option><?php while ($u = $users->fetch_assoc()): ?><option value="<?= (int)$u['id'] ?>" <?= (int)$data['user_id'] === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['nama']) ?></option><?php endwhile; ?>
                </select></div>
            <div class="grid sm:grid-cols-3 gap-4">
                <div><label class="label">Prioritas</label><select class="field" name="prioritas"><?php foreach (['rendah' => 'Rendah', 'sedang' => 'Sedang', 'tinggi' => 'Tinggi'] as $k => $v): ?><option value="<?= $k ?>" <?= $data['prioritas'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
                <div><label class="label">Status</label><select class="field" name="status"><?php foreach (['todo' => 'To Do', 'in_progress' => 'In Progress', 'done' => 'Done'] as $k => $v): ?><option value="<?= $k ?>" <?= $data['status'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
                <div><label class="label">Deadline</label><input class="field" type="date" name="deadline" value="<?= e($data['deadline']) ?>"></div>
            </div>
            <div class="flex gap-3 pt-2"><button class="btn-primary" type="submit"><?= $editing ? 'Simpan perubahan' : 'Simpan tugas' ?></button><a class="btn-secondary" href="tasks.php">Batal</a></div>
        </form>
    </div>
</div>
<?php render_footer(); ?>