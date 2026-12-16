<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$uid = (int)$_SESSION['user']['id'];
if (is_admin()) {
    $sprints = $conn->query('SELECT s.id,s.nama,p.nama_proyek FROM sprints s JOIN projects p ON p.id=s.project_id ORDER BY s.tanggal_mulai DESC');
    $baseWhere = '1=1';
    $types = '';
    $params = [];
} else {
    $q = $conn->prepare('SELECT s.id,s.nama,p.nama_proyek FROM sprints s JOIN projects p ON p.id=s.project_id WHERE p.user_id=? OR s.project_id IN (SELECT project_id FROM tasks WHERE user_id=?) ORDER BY s.tanggal_mulai DESC');
    $q->bind_param('ii', $uid, $uid);
    $q->execute();
    $sprints = $q->get_result();
    $baseWhere = '(p.user_id=? OR t.user_id=?)';
    $types = 'ii';
    $params = [$uid, $uid];
}
$sprintRows = [];
while ($x = $sprints->fetch_assoc()) $sprintRows[] = $x;
$selected = (int)($_GET['sprint_id'] ?? 0);
$sprintExists = false;
foreach ($sprintRows as $sp) if ((int)$sp['id'] === $selected) $sprintExists = true;
if (!$sprintExists) $selected = 0;
$where = $selected ? ' AND t.sprint_id=?' : '';
$sql = 'SELECT t.id,t.judul,t.status,t.prioritas,t.deadline,t.created_at,t.updated_at,p.nama_proyek,u.nama AS penanggung_jawab FROM tasks t JOIN projects p ON p.id=t.project_id LEFT JOIN users u ON u.id=t.user_id WHERE ' . (is_admin() ? '1=1' : '(p.user_id=? OR t.user_id=?)') . $where . ' ORDER BY t.created_at DESC';
$stmt = $conn->prepare($sql);
if (is_admin()) {
    if ($selected) $stmt->bind_param('i', $selected);
} else {
    if ($selected) $stmt->bind_param('iii', $uid, $uid, $selected);
    else $stmt->bind_param('ii', $uid, $uid);
}
$stmt->execute();
$tasks = [];
$res = $stmt->get_result();
while ($x = $res->fetch_assoc()) $tasks[] = $x;
$total = count($tasks);
$counts = ['todo' => 0, 'in_progress' => 0, 'done' => 0];
foreach ($tasks as $t) if (isset($counts[$t['status']])) $counts[$t['status']]++;
if (($_GET['export'] ?? '') === 'excel') {
    $filename = 'taskflow-laporan-' . date('Ymd-His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['ID', 'Tugas', 'Proyek', 'Penanggung Jawab', 'Status', 'Prioritas', 'Deadline', 'Dibuat', 'Terakhir Diperbarui'], ';');
    foreach ($tasks as $t) fputcsv($out, [$t['id'], $t['judul'], $t['nama_proyek'], $t['penanggung_jawab'], $t['status'], $t['prioritas'], $t['deadline'], $t['created_at'], $t['updated_at']], ';');
    fclose($out);
    exit;
}
$chartLabels = ['To Do', 'In Progress', 'Done'];
$chartValues = array_values($counts);
$dailyLabels = [];
$remaining = [];
$startDate = null;
$endDate = null;
$doneTasks = array_values(array_filter($tasks, fn($t) => $t['status'] === 'done'));
if ($selected) {
    $q = $conn->prepare('SELECT tanggal_mulai,tanggal_selesai FROM sprints WHERE id=?');
    $q->bind_param('i', $selected);
    $q->execute();
    $range = $q->get_result()->fetch_assoc();
    if ($range) {
        $startDate = new DateTime($range['tanggal_mulai']);
        $endDate = new DateTime($range['tanggal_selesai']);
        $span = (int)$startDate->diff($endDate)->days;
        $span = min($span, 60);
        for ($i = 0; $i <= $span; $i++) {
            $d = clone $startDate;
            $d->modify('+' . $i . ' days');
            $dailyLabels[] = $d->format('d M');
            $completed = 0;
            foreach ($doneTasks as $dt) if (substr($dt['updated_at'], 0, 10) <= $d->format('Y-m-d')) $completed++;
            $remaining[] = max(0, $total - $completed);
        }
    }
}
render_header('Laporan & Analitik'); ?>
<div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4 mb-7">
    <div>
        <p class="text-xs font-bold tracking-widest text-indigo-500 mb-2">INSIGHTS & PERFORMANCE</p>
        <h1 class="text-3xl font-black tracking-tight">Laporan & Analitik</h1>
        <p class="text-slate-500 mt-2">Pantau distribusi status, progres sprint, dan ekspor laporan.</p>
    </div>
    <div class="flex flex-wrap gap-2"><a class="btn-secondary" href="reports.php?<?= $selected ? 'sprint_id=' . $selected . '&' : '' ?>export=excel">↓ Ekspor Excel (CSV)</a><button class="btn-primary" type="button" onclick="window.print()">↗ Cetak / Simpan PDF</button></div>
</div>
<form class="card p-4 mb-6 flex flex-col sm:flex-row sm:items-end gap-3" method="get">
    <div class="flex-1"><label class="label">Filter sprint</label><select class="field" name="sprint_id">
            <option value="0">Semua tugas yang dapat diakses</option><?php foreach ($sprintRows as $sp): ?><option value="<?= (int)$sp['id'] ?>" <?= $selected === (int)$sp['id'] ? 'selected' : '' ?>><?= e($sp['nama_proyek'] . ' — ' . $sp['nama']) ?></option><?php endforeach; ?>
        </select></div><button class="btn-primary">Terapkan filter</button>
</form>
<div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    <div class="card metric-card">
        <div class="metric-label">Total tugas</div>
        <div class="metric-value"><?= $total ?></div>
        <div class="metric-note">Dalam cakupan laporan ini</div>
    </div>
    <div class="card metric-card">
        <div class="metric-label">Selesai</div>
        <div class="metric-value text-emerald-600"><?= $counts['done'] ?></div>
        <div class="metric-note"><?= $total ? round($counts['done'] / $total * 100) : 0 ?>% dari seluruh tugas</div>
    </div>
    <div class="card metric-card">
        <div class="metric-label">Sedang dikerjakan</div>
        <div class="metric-value text-amber-600"><?= $counts['in_progress'] ?></div>
        <div class="metric-note">Tugas aktif</div>
    </div>
    <div class="card metric-card">
        <div class="metric-label">Belum dimulai</div>
        <div class="metric-value"><?= $counts['todo'] ?></div>
        <div class="metric-note">Masih menunggu pengerjaan</div>
    </div>
</div>
<div class="grid xl:grid-cols-2 gap-5 mb-6">
    <section class="card p-5">
        <div class="mb-4">
            <h2 class="font-black text-lg">Distribusi status tugas</h2>
            <p class="text-sm text-slate-500 mt-1">Ringkasan status pekerjaan saat ini.</p>
        </div>
        <div class="chart-wrap"><canvas id="statusChart"></canvas></div>
    </section>
    <section class="card p-5">
        <div class="mb-4">
            <h2 class="font-black text-lg">Sprint Burndown</h2>
            <p class="text-sm text-slate-500 mt-1"><?= $selected ? 'Sisa pekerjaan berdasarkan tanggal dan estimasi ideal.' : 'Pilih sprint untuk melihat burndown chart.' ?></p>
        </div><?php if ($selected && $dailyLabels): ?><div class="chart-wrap"><canvas id="burndownChart"></canvas></div><?php else: ?><div class="min-h-64 grid place-items-center text-center text-sm text-slate-400 px-8">Pilih sprint di atas. Burndown aktual menggunakan tugas berstatus Done dan waktu pembaruan terakhir; untuk estimasi yang akurat, perbarui status tugas secara konsisten.</div><?php endif; ?>
    </section>
</div>
<section class="card overflow-hidden">
    <div class="p-5 border-b border-slate-100">
        <h2 class="font-black text-lg">Rincian tugas</h2>
        <p class="text-sm text-slate-500 mt-1">Data ini juga digunakan saat ekspor CSV.</p>
    </div>
    <div class="table-wrap">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="px-5 py-3">Tugas</th>
                    <th class="px-5 py-3">Proyek</th>
                    <th class="px-5 py-3">PIC</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3">Deadline</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100"><?php foreach ($tasks as $t): ?><tr>
                        <td class="px-5 py-4 font-semibold"><?= e($t['judul']) ?></td>
                        <td class="px-5 py-4"><?= e($t['nama_proyek']) ?></td>
                        <td class="px-5 py-4"><?= e($t['penanggung_jawab'] ?? '—') ?></td>
                        <td class="px-5 py-4"><span class="badge <?= $t['status'] === 'done' ? 'bg-emerald-50 text-emerald-700' : ($t['status'] === 'in_progress' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600') ?>"><?= e(str_replace('_', ' ', ucfirst($t['status']))) ?></span></td>
                        <td class="px-5 py-4"><?= e($t['deadline'] ?: '—') ?></td>
                    </tr><?php endforeach;
                                                        if (!$tasks): ?><tr>
                        <td colspan="5" class="px-5 py-12 text-center text-slate-400">Tidak ada data pada filter ini.</td>
                    </tr><?php endif; ?></tbody>
        </table>
    </div>
</section>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const statusCanvas = document.getElementById('statusChart');
    if (statusCanvas) new Chart(statusCanvas, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [{
                data: <?= json_encode($chartValues) ?>,
                backgroundColor: ['#a5a8bb', '#f3b64d', '#55bd91'],
                borderWidth: 0,
                hoverOffset: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        boxWidth: 8,
                        padding: 20
                    }
                }
            },
            cutout: '70%'
        }
    });
    <?php if ($selected && $dailyLabels): ?>const burn = document.getElementById('burndownChart');
    if (burn) new Chart(burn, {
        type: 'line',
        data: {
            labels: <?= json_encode($dailyLabels) ?>,
            datasets: [{
                label: 'Sisa tugas aktual',
                data: <?= json_encode($remaining) ?>,
                borderColor: '#5b5ce2',
                backgroundColor: '#5b5ce21a',
                fill: true,
                tension: .3,
                pointRadius: 2
            }, {
                label: 'Ideal',
                data: <?= json_encode(array_map(fn($i) => round($total * (1 - $i / max(1, count($dailyLabels) - 1)), 1), array_keys($dailyLabels))) ?>,
                borderColor: '#a5a8bb',
                borderDash: [5, 5],
                tension: 0,
                pointRadius: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                }
            },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        boxWidth: 8
                    }
                }
            }
        }
    });
    <?php endif; ?>
</script>
<style>
    @media print {

        .sidebar,
        .topbar,
        .page-footer,
        form,
        .btn-primary,
        .btn-secondary {
            display: none !important
        }

        .app-main {
            margin: 0
        }

        .page-content {
            padding: 0;
            max-width: none
        }

        .card {
            break-inside: avoid;
            box-shadow: none
        }

        .chart-wrap {
            min-height: 220px
        }

        body {
            background: white !important
        }
    }
</style>
<?php render_footer(); ?>