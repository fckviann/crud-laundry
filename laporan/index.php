<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';
require_once __DIR__ . '/../includes/business.php';
require_once __DIR__ . '/../includes/layout.php';

require_role(['admin']);
$pdo = get_db();

$periode = (string)($_GET['periode'] ?? 'harian');
if (!in_array($periode, ['harian', 'mingguan', 'bulanan'], true)) {
    $periode = 'harian';
}

$tanggal = trim((string)($_GET['tanggal'] ?? date('Y-m-d')));
$bulan = trim((string)($_GET['bulan'] ?? date('Y-m')));

$resolved = resolve_report_period($periode, $tanggal, $bulan);
$startDate = $resolved['start'];
$endDate = $resolved['end'];
$periodLabel = $resolved['label'];

// Ringkasan agregat
$summaryStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS jumlah_transaksi,
        COALESCE(SUM(total_harga), 0) AS total_pendapatan,
        COALESCE(SUM(berat), 0) AS total_berat
    FROM transaksi
    WHERE tanggal_masuk BETWEEN :start AND :end
");
$summaryStmt->execute([':start' => $startDate, ':end' => $endDate]);
$summary = $summaryStmt->fetch() ?: [];

$jumlahTransaksi = (int)($summary['jumlah_transaksi'] ?? 0);
$totalPendapatan = (string)($summary['total_pendapatan'] ?? '0');
$totalBerat      = (string)($summary['total_berat'] ?? '0');
$avgNilai        = $jumlahTransaksi > 0 ? ((float)$totalPendapatan / $jumlahTransaksi) : 0;

// Breakdown per tanggal masuk
$dailyStmt = $pdo->prepare("
    SELECT
        tanggal_masuk,
        COUNT(*) AS jumlah_transaksi,
        COALESCE(SUM(berat), 0) AS total_berat,
        COALESCE(SUM(total_harga), 0) AS total_pendapatan
    FROM transaksi
    WHERE tanggal_masuk BETWEEN :start AND :end
    GROUP BY tanggal_masuk
    ORDER BY tanggal_masuk ASC
");
$dailyStmt->execute([':start' => $startDate, ':end' => $endDate]);
$dailyRows = $dailyStmt->fetchAll();

// Daftar detail transaksi pada periode terpilih
$detailStmt = $pdo->prepare("
    SELECT
        t.id_transaksi, t.kode_nota, t.tanggal_masuk, t.berat,
        t.harga_per_kg, t.total_harga, t.status,
        p.nama AS nama_pelanggan,
        l.nama_layanan
    FROM transaksi t
    INNER JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
    INNER JOIN layanan l ON l.id_layanan = t.id_layanan
    WHERE t.tanggal_masuk BETWEEN :start AND :end
    ORDER BY t.tanggal_masuk DESC, t.id_transaksi DESC
");
$detailStmt->execute([':start' => $startDate, ':end' => $endDate]);
$transactions = $detailStmt->fetchAll();

render_header('Laporan Keuangan', 'laporan');
?>

<section class="lc-filter-bar no-print">
    <form method="get" action="" class="lc-filter-form" id="reportFilterForm">
        <div class="lc-filter-field">
            <label for="periode">Periode Laporan</label>
            <select id="periode" name="periode">
                <option value="harian"<?= $periode === 'harian' ? ' selected' : '' ?>>Harian</option>
                <option value="mingguan"<?= $periode === 'mingguan' ? ' selected' : '' ?>>Mingguan (Senin–Minggu)</option>
                <option value="bulanan"<?= $periode === 'bulanan' ? ' selected' : '' ?>>Bulanan</option>
            </select>
        </div>

        <div class="lc-filter-field" id="dateFieldWrap"<?= $periode === 'bulanan' ? ' style="display:none;"' : '' ?>>
            <label for="tanggal"><?= $periode === 'mingguan' ? 'Pilih Tanggal dalam Minggu' : 'Pilih Tanggal' ?></label>
            <input type="date" id="tanggal" name="tanggal" value="<?= e(is_valid_date($tanggal) ? $tanggal : date('Y-m-d')) ?>">
        </div>

        <div class="lc-filter-field" id="monthFieldWrap"<?= $periode !== 'bulanan' ? ' style="display:none;"' : '' ?>>
            <label for="bulan">Pilih Bulan</label>
            <input type="month" id="bulan" name="bulan" value="<?= e(is_valid_month($bulan) ? $bulan : date('Y-m')) ?>">
        </div>

        <div class="lc-filter-actions">
            <button type="submit" class="lc-btn lc-btn-primary lc-btn-sm">Tampilkan</button>
            <button type="button" onclick="window.print()" class="lc-btn lc-btn-secondary lc-btn-sm">Cetak Laporan</button>
        </div>
    </form>
</section>

<div class="lc-report-heading">
    <div>
        <span class="lc-kicker">Periode <?= e(ucfirst($periode)) ?></span>
        <h2 class="lc-report-range"><?= e($periodLabel) ?></h2>
    </div>
    <div class="lc-muted" style="font-size:0.8125rem;">
        Pendapatan adalah total nilai transaksi yang tercatat berdasarkan tanggal masuk.
    </div>
</div>

<section class="lc-kpi-grid" aria-label="Ringkasan laporan">
    <div class="lc-kpi">
        <span class="lc-kpi-label">Total Pendapatan Transaksi</span>
        <span class="lc-kpi-value lc-num"><?= e(format_rupiah($totalPendapatan)) ?></span>
    </div>
    <div class="lc-kpi">
        <span class="lc-kpi-label">Jumlah Transaksi</span>
        <span class="lc-kpi-value lc-num"><?= number_format($jumlahTransaksi, 0, ',', '.') ?></span>
    </div>
    <div class="lc-kpi">
        <span class="lc-kpi-label">Total Berat Cucian</span>
        <span class="lc-kpi-value lc-num"><?= e(format_berat($totalBerat)) ?></span>
    </div>
    <div class="lc-kpi">
        <span class="lc-kpi-label">Rata-rata / Transaksi</span>
        <span class="lc-kpi-value lc-num"><?= e(format_rupiah(number_format($avgNilai, 2, '.', ''))) ?></span>
    </div>
</section>

<?php if ($jumlahTransaksi === 0): ?>
    <section class="lc-panel">
        <div class="lc-empty-state">
            <p>Belum ada data transaksi pada periode <strong><?= e($periodLabel) ?></strong>.</p>
        </div>
    </section>
<?php else: ?>
    <section class="lc-panel">
        <div class="lc-panel-head">
            <h2 class="lc-panel-title">Ringkasan per Tanggal</h2>
        </div>
        <div class="lc-table-responsive">
            <table class="lc-table">
                <thead>
                    <tr>
                        <th>Tanggal Masuk</th>
                        <th class="text-end">Jumlah Transaksi</th>
                        <th class="text-end">Total Berat</th>
                        <th class="text-end">Pendapatan Transaksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dailyRows as $d): ?>
                        <tr>
                            <td><?= e(format_hari_tanggal($d['tanggal_masuk'])) ?></td>
                            <td class="text-end lc-num"><?= (int)$d['jumlah_transaksi'] ?></td>
                            <td class="text-end lc-num"><?= e(format_berat($d['total_berat'])) ?></td>
                            <td class="text-end lc-num"><strong><?= e(format_rupiah($d['total_pendapatan'])) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th>Total</th>
                        <th class="text-end lc-num"><?= $jumlahTransaksi ?></th>
                        <th class="text-end lc-num"><?= e(format_berat($totalBerat)) ?></th>
                        <th class="text-end lc-num"><?= e(format_rupiah($totalPendapatan)) ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    <section class="lc-panel" style="margin-top:20px;">
        <div class="lc-panel-head">
            <h2 class="lc-panel-title">Rincian Transaksi</h2>
            <span class="lc-panel-meta"><?= $jumlahTransaksi ?> transaksi</span>
        </div>
        <div class="lc-table-responsive">
            <table class="lc-table">
                <thead>
                    <tr>
                        <th>Kode Nota</th>
                        <th>Tanggal Masuk</th>
                        <th>Pelanggan</th>
                        <th>Layanan</th>
                        <th class="text-end">Berat</th>
                        <th class="text-end">Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $t): ?>
                        <tr>
                            <td>
                                <a href="<?= e(app_url('transaksi/detail.php?id=' . $t['id_transaksi'])) ?>" class="lc-code-link">
                                    <?= e($t['kode_nota']) ?>
                                </a>
                            </td>
                            <td><?= e(format_tanggal($t['tanggal_masuk'])) ?></td>
                            <td><?= e($t['nama_pelanggan']) ?></td>
                            <td><?= e($t['nama_layanan']) ?></td>
                            <td class="text-end lc-num"><?= e(format_berat($t['berat'])) ?></td>
                            <td class="text-end lc-num"><?= e(format_rupiah($t['total_harga'])) ?></td>
                            <td><?= status_badge_html($t['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php render_footer(); ?>
