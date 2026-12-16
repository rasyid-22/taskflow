<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'anggota';
    if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || !in_array($role, ['admin', 'anggota'], true)) $error = 'Isi nama dan email valid, password minimal 8 karakter, serta role yang benar.';
    else {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('INSERT INTO users (nama,email,password,role) VALUES (?,?,?,?)');
            $stmt->bind_param('ssss', $nama, $email, $hash, $role);
            $stmt->execute();
            log_activity($conn, 'Menambahkan pengguna: ' . $email);
            flash('success', 'Pengguna berhasil dibuat.');
            header('Location: users.php');
            exit;
        } catch (mysqli_sql_exception $e) {
            $error = $e->getCode() === 1062 ? 'Email sudah terdaftar.' : 'Gagal menyimpan pengguna.';
        }
    }
}
$users = $conn->query('SELECT id,nama,email,role,created_at FROM users ORDER BY created_at DESC');
render_header('Pengguna');
?>
<div class="mb-7">
    <p class="text-sm font-semibold text-brand mb-2">ADMINISTRASI</p>
    <h1 class="text-3xl font-black">Pengguna</h1>
    <p class="text-slate-500 mt-2">Admin dapat membuat akun untuk anggota tim.</p>
</div>
<div class="grid lg:grid-cols-[.8fr_1.2fr] gap-6">
    <section class="card p-5 h-fit">
        <h2 class="font-bold text-lg mb-4">Tambah pengguna</h2><?php if ($error): ?><div class="bg-red-50 text-red-700 rounded-lg p-3 text-sm mb-4"><?= e($error) ?></div><?php endif; ?><form method="post" class="space-y-4"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div><label class="label">Nama</label><input class="field" name="nama" required maxlength="100"></div>
            <div><label class="label">Email</label><input class="field" type="email" name="email" required maxlength="150"></div>
            <div><label class="label">Password sementara</label><input class="field" type="password" name="password" minlength="8" required>
                <p class="text-xs text-slate-400 mt-1">Minimal 8 karakter. Bagikan dengan aman.</p>
            </div>
            <div><label class="label">Role</label><select class="field" name="role">
                    <option value="anggota">Anggota</option>
                    <option value="admin">Admin</option>
                </select></div><button class="btn-primary w-full" type="submit">Buat akun</button>
        </form>
    </section>
    <section class="card overflow-hidden">
        <div class="p-5 border-b border-slate-100">
            <h2 class="font-bold text-lg">Daftar akun</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Email</th>
                        <th class="px-4 py-3">Role</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100"><?php while ($u = $users->fetch_assoc()): ?><tr>
                            <td class="px-4 py-4 font-semibold"><?= e($u['nama']) ?></td>
                            <td class="px-4 py-4"><?= e($u['email']) ?></td>
                            <td class="px-4 py-4"><span class="badge <?= $u['role'] === 'admin' ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-600' ?>"><?= e(ucfirst($u['role'])) ?></span></td>
                        </tr><?php endwhile; ?></tbody>
            </table>
        </div>
    </section>
</div>
<?php render_footer(); ?>