<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$id=(int)($_GET['id'] ?? 0);
$editing=$id>0;
$data=['nama_proyek'=>'','deskripsi'=>'','tanggal_mulai'=>date('Y-m-d'),'deadline'=>'','status'=>'perencanaan'];
if ($editing) {
    $stmt=$conn->prepare('SELECT * FROM projects WHERE id=?'); $stmt->bind_param('i',$id); $stmt->execute(); $found=$stmt->get_result()->fetch_assoc();
    if (!$found) { http_response_code(404); exit('Proyek tidak ditemukan.'); }
    if (!is_admin() && (int)$found['user_id'] !== (int)$_SESSION['user']['id']) { http_response_code(403); exit('Hanya Admin atau pembuat proyek yang dapat mengeditnya.'); }
    $data=$found;
}
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $data['nama_proyek']=trim($_POST['nama_proyek'] ?? '');
    $data['deskripsi']=trim($_POST['deskripsi'] ?? '');
    $data['tanggal_mulai']=$_POST['tanggal_mulai'] ?? '';
    $data['deadline']=$_POST['deadline'] ?? '';
    $data['status']=$_POST['status'] ?? 'perencanaan';
    if ($data['nama_proyek']==='' || $data['tanggal_mulai']==='' || !in_array($data['status'],['perencanaan','berjalan','selesai'],true)) $error='Nama proyek, tanggal mulai, dan status harus diisi dengan benar.';
    elseif ($data['deadline']!=='' && $data['deadline'] < $data['tanggal_mulai']) $error='Deadline tidak boleh sebelum tanggal mulai.';
    else {
        $uid=(int)$_SESSION['user']['id'];
        $deadline=$data['deadline']!==''?$data['deadline']:null;
        if ($editing) {
            if (is_admin()) {
                $stmt=$conn->prepare('UPDATE projects SET nama_proyek=?, deskripsi=?, tanggal_mulai=?, deadline=?, status=? WHERE id=?');
                $stmt->bind_param('sssssi',$data['nama_proyek'],$data['deskripsi'],$data['tanggal_mulai'],$deadline,$data['status'],$id);
            } else {
                $stmt=$conn->prepare('UPDATE projects SET nama_proyek=?, deskripsi=?, tanggal_mulai=?, deadline=?, status=? WHERE id=? AND user_id=?');
                $stmt->bind_param('sssssii',$data['nama_proyek'],$data['deskripsi'],$data['tanggal_mulai'],$deadline,$data['status'],$id,$uid);
            }
            $stmt->execute(); log_activity($conn,'Memperbarui proyek: '.$data['nama_proyek']); flash('success','Proyek berhasil diperbarui.');
        } else {
            $stmt=$conn->prepare('INSERT INTO projects (user_id,nama_proyek,deskripsi,tanggal_mulai,deadline,status) VALUES (?,?,?,?,?,?)');
            $stmt->bind_param('isssss',$uid,$data['nama_proyek'],$data['deskripsi'],$data['tanggal_mulai'],$deadline,$data['status']);
            $stmt->execute(); log_activity($conn,'Membuat proyek: '.$data['nama_proyek']); flash('success','Proyek berhasil dibuat.');
        }
        header('Location: projects.php'); exit;
    }
}
render_header($editing?'Edit Proyek':'Proyek Baru');
?>
<div class="max-w-3xl mx-auto"><a href="projects.php" class="text-sm text-slate-500 hover:text-brand">← Kembali ke proyek</a><div class="mt-4 mb-6"><h1 class="text-3xl font-black"><?= $editing?'Edit proyek':'Buat proyek baru' ?></h1><p class="text-slate-500 mt-2">Isi informasi dasar agar pekerjaan tim lebih terarah.</p></div>
<div class="card p-6 sm:p-8">
<?php if ($error): ?><div class="mb-5 rounded-lg bg-red-50 p-3 text-sm text-red-700"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="space-y-5"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<div><label class="label">Nama proyek *</label><input class="field" name="nama_proyek" maxlength="150" required value="<?= e($data['nama_proyek']) ?>" placeholder="Contoh: Pengembangan TaskFlow"></div>
<div><label class="label">Deskripsi</label><textarea class="field" name="deskripsi" rows="4" placeholder="Tujuan dan ruang lingkup proyek"><?= e($data['deskripsi']) ?></textarea></div>
<div class="grid sm:grid-cols-2 gap-4"><div><label class="label">Tanggal mulai *</label><input class="field" type="date" name="tanggal_mulai" required value="<?= e($data['tanggal_mulai']) ?>"></div><div><label class="label">Deadline</label><input class="field" type="date" name="deadline" value="<?= e($data['deadline']) ?>"></div></div>
<div><label class="label">Status proyek</label><select class="field" name="status"><option value="perencanaan" <?= $data['status']==='perencanaan'?'selected':'' ?>>Perencanaan</option><option value="berjalan" <?= $data['status']==='berjalan'?'selected':'' ?>>Berjalan</option><option value="selesai" <?= $data['status']==='selesai'?'selected':'' ?>>Selesai</option></select></div>
<div class="flex gap-3 pt-2"><button class="btn-primary" type="submit"><?= $editing?'Simpan perubahan':'Buat proyek' ?></button><a class="btn-secondary" href="projects.php">Batal</a></div>
</form></div></div>
<?php render_footer(); ?>
