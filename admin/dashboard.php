<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

require_role(['admin']);
$pdo = get_db();

// Filter periode dashboard
$range = (string)($_GET['range'] ?? '30d');
$allowedRanges = ['7d', '30d', 'month', 'all'];
if (!in_array($range, $allowedRanges, true)) {
    $range = '30d';
}

$today = date('Y-m-d');
$whereSql = '';
$params = [];
$rangeLabel = '30 Hari Terakhir';

if ($range === '7d') {
    $startDate = date('Y-m-d', strtotime('-6 days'));
    $whereSql = 'WHERE tanggal_masuk BETWEEN :start AND :end';
    $params = [':start' => $startDate, ':end' => $today];
    $rangeLabel = '7 Hari Terakhir';
} elseif ($range === '30d') {
    $startDate = date('Y-m-d', strtotime('-29 days'));
    $whereSql = 'WHERE tanggal_masuk BETWEEN :start AND :end';
    $params = [':start' => $startDate, ':end' => $today];
    $rangeLabel = '30 Hari Terakhir';
} elseif ($range === 'month') {
    $startDate = date('Y-m-01');
    $endDate = date('Y-m-t');
    $whereSql = 'WHERE tanggal_masuk BETWEEN :start AND :end';
    $params = [':start' => $startDate, ':end' => $endDate];
    $rangeLabel = 'Bulan Ini';
} else {
    $rangeLabel = 'Semua Waktu';
}

// Total pelanggan keseluruhan
$totalPelanggan = (int)$pdo->query('SELECT COUNT(*) FROM pelanggan')->fetchColumn();

// Statistik transaksi sesuai filter periode
$kpiStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_transaksi,
        COALESCE(SUM(total_harga), 0) AS total_pendapatan,
        SUM(CASE WHEN status = 'Proses' THEN 1 ELSE 0 END) AS count_proses,
        SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) AS count_selesai,
        SUM(CASE WHEN status = 'Sudah Diambil' THEN 1 ELSE 0 END) AS count_diambil
    FROM transaksi
    {$whereSql}
");
$kpiStmt->execute($params);
$kpi = $kpiStmt->fetch() ?: [];

$totalTransaksi  = (int)($kpi['total_transaksi'] ?? 0);
$totalPendapatan = (string)($kpi['total_pendapatan'] ?? '0');
$countProses     = (int)($kpi['count_proses'] ?? 0);
$countSelesai    = (int)($kpi['count_selesai'] ?? 0);
$countDiambil    = (int)($kpi['count_diambil'] ?? 0);

// Data grafik per tanggal masuk
$chartStmt = $pdo->prepare("
    SELECT
        tanggal_masuk,
        COUNT(*) AS jumlah_transaksi,
        COALESCE(SUM(total_harga), 0) AS total_pendapatan
    FROM transaksi
    {$whereSql}
    GROUP BY tanggal_masuk
    ORDER BY tanggal_masuk ASC
    LIMIT 31
");
$chartStmt->execute($params);
$chartRows = $chartStmt->fetchAll();

$chartLabels = [];
$chartRevenue = [];
$chartCounts = [];
foreach ($chartRows as $r) {
    $chartLabels[] = date('d/m', strtotime($r['tanggal_masuk']));
    $chartRevenue[] = (float)$r['total_pendapatan'];
    $chartCounts[] = (int)$r['jumlah_transaksi'];
}

// Transaksi terbaru
$recentStmt = $pdo->query("
    SELECT
        t.id_transaksi, t.kode_nota, t.berat, t.total_harga,
        t.tanggal_masuk, t.status,
        p.nama AS nama_pelanggan,
        l.nama_layanan
    FROM transaksi t
    INNER JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
    INNER JOIN layanan l ON l.id_layanan = t.id_layanan
    ORDER BY t.created_at DESC, t.id_transaksi DESC
    LIMIT 6
");
$recentTransactions = $recentStmt->fetchAll();

$chartPayload = [
    'labels'  => $chartLabels,
    'revenue' => $chartRevenue,
    'counts'  => $chartCounts,
    'status'  => [
        ['label' => 'Proses', 'value' => $countProses, 'color' => '#F59E0B'],
        ['label' => 'Selesai', 'value' => $countSelesai, 'color' => '#16A34A'],
        ['label' => 'Sudah Diambil', 'value' => $countDiambil, 'color' => '#2563EB'],
    ],
];

render_header('Dashboard Admin', 'dashboard', ['assets/js/charts.js']);
?>

<div class="lc-toolbar">
    <div class="lc-segmented" role="group" aria-label="Filter periode">
        <a href="?range=7d" class="lc-seg-item<?= $range === '7d' ? ' is-active' : '' ?>">7 Hari</a>
        <a href="?range=30d" class="lc-seg-item<?= $range === '30d' ? ' is-active' : '' ?>">30 Hari</a>
        <a href="?range=month" class="lc-seg-item<?= $range === 'month' ? ' is-active' : '' ?>">Bulan Ini</a>
        <a href="?range=all" class="lc-seg-item<?= $range === 'all' ? ' is-active' : '' ?>">Semua</a>
    </div>
    <div class="lc-toolbar-meta">Periode: <strong><?= e($rangeLabel) ?></strong></div>
</div>

<section class="lc-kpi-grid" aria-label="Ringkasan statistik">
    <div class="lc-kpi">
        <span class="lc-kpi-label">Pendapatan Transaksi</span>
        <span class="lc-kpi-value lc-num"><?= e(format_rupiah($totalPendapatan)) ?></span>
    </div>
    <div class="lc-kpi">
        <span class="lc-kpi-label">Total Transaksi</span>
        <span class="lc-kpi-value lc-num"><?= number_format($totalTransaksi, 0, ',', '.') ?></span>
    </div>
    <div class="lc-kpi">
        <span class="lc-kpi-label">Total Pelanggan</span>
        <span class="lc-kpi-value lc-num"><?= number_format($totalPelanggan, 0, ',', '.') ?></span>
    </div>
    <div class="lc-kpi">
        <span class="lc-kpi-label">Proses / Selesai / Diambil</span>
        <span class="lc-kpi-value lc-kpi-split lc-num">
            <span class="text-amber"><?= $countProses ?></span>
            <span class="lc-sep">/</span>
            <span class="text-green"><?= $countSelesai ?></span>
            <span class="lc-sep">/</span>
            <span class="text-blue"><?= $countDiambil ?></span>
        </span>
    </div>
</section>

<section class="lc-chart-grid">
    <div class="lc-panel">
        <div class="lc-panel-head">
            <h2 class="lc-panel-title">Pendapatan per Tanggal</h2>
            <span class="lc-panel-meta"><?= e($rangeLabel) ?></span>
        </div>
        <div class="lc-chart-wrap" id="revenueChartWrap">
            <?php if (empty($chartRows)): ?>
                <div class="lc-empty-inline">Belum ada data transaksi pada periode ini.</div>
            <?php else: ?>
                <canvas id="revenueChart" height="230"></canvas>
            <?php endif; ?>
        </div>
    </div>

    <div class="lc-panel">
        <div class="lc-panel-head">
            <h2 class="lc-panel-title">Distribusi Status</h2>
            <span class="lc-panel-meta"><?= $totalTransaksi ?> transaksi</span>
        </div>
        <div class="lc-chart-wrap" id="statusChartWrap">
            <?php if ($totalTransaksi === 0): ?>
                <div class="lc-empty-inline">Belum ada data status cucian.</div>
            <?php else: ?>
                <canvas id="statusChart" height="230"></canvas>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="lc-panel" style="margin-top:20px;">
    <div class="lc-panel-head">
        <h2 class="lc-panel-title">Jumlah Transaksi per Tanggal</h2>
        <span class="lc-panel-meta"><?= e($rangeLabel) ?></span>
    </div>
    <div class="lc-chart-wrap" id="countChartWrap">
        <?php if (empty($chartRows)): ?>
            <div class="lc-empty-inline">Belum ada data transaksi pada periode ini.</div>
        <?php else: ?>
            <canvas id="countChart" height="190"></canvas>
        <?php endif; ?>
    </div>
</section>

<section class="lc-panel" style="margin-top:20px;">
    <div class="lc-panel-head">
        <h2 class="lc-panel-title">Transaksi Terbaru</h2>
        <a href="<?= e(app_url('transaksi/index.php')) ?>" class="lc-link">Lihat Semua</a>
    </div>

    <?php if (empty($recentTransactions)): ?>
        <div class="lc-empty-state">
            <p>Belum ada transaksi tercatat.</p>
            <a href="<?= e(app_url('transaksi/create.php')) ?>" class="lc-btn lc-btn-primary lc-btn-sm">Buat Transaksi Pertama</a>
        </div>
    <?php else: ?>
        <div class="lc-table-responsive">
            <table class="lc-table">
                <thead>
                    <tr>
                        <th>Kode Nota</th>
                        <th>Pelanggan</th>
                        <th>Layanan</th>
                        <th class="text-end">Berat</th>
                        <th class="text-end">Total</th>
                        <th>Tanggal Masuk</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentTransactions as $trx): ?>
                        <tr>
                            <td>
                                <a href="<?= e(app_url('transaksi/detail.php?id=' . $trx['id_transaksi'])) ?>" class="lc-code-link">
                                    <?= e($trx['kode_nota']) ?>
                                </a>
                            </td>
                            <td><?= e($trx['nama_pelanggan']) ?></td>
                            <td><?= e($trx['nama_layanan']) ?></td>
                            <td class="text-end lc-num"><?= e(format_berat($trx['berat'])) ?></td>
                            <td class="text-end lc-num"><?= e(format_rupiah($trx['total_harga'])) ?></td>
                            <td><?= e(format_tanggal($trx['tanggal_masuk'])) ?></td>
                            <td><?= status_badge_html($trx['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<script>
window.LC_DASHBOARD_DATA = <?= json_encode($chartPayload, JSON_UNESCAPED_UNICODE) ?>;
</script>

<?php render_footer(); ?>
