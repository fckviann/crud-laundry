<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/business.php';

require_role(['kasir', 'admin']);
$pdo = get_db();

$today = date('Y-m-d');

$stmtToday = $pdo->prepare('SELECT COUNT(*) FROM transaksi WHERE tanggal_masuk = :today');
$stmtToday->execute([':today' => $today]);
$todayCount = (int)$stmtToday->fetchColumn();

$statusStmt = $pdo->query("
    SELECT
        SUM(CASE WHEN status = 'Proses' THEN 1 ELSE 0 END) AS count_proses,
        SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) AS count_selesai,
        SUM(CASE WHEN status = 'Sudah Diambil' AND DATE(updated_at) = CURDATE() THEN 1 ELSE 0 END) AS taken_today
    FROM transaksi
");
$counts = $statusStmt->fetch() ?: [];
$countProses  = (int)($counts['count_proses'] ?? 0);
$countSelesai = (int)($counts['count_selesai'] ?? 0);
$takenToday   = (int)($counts['taken_today'] ?? 0);

// Antrean aktif: Proses & Selesai (menunggu pengambilan)
$queueStmt = $pdo->query("
    SELECT
        t.id_transaksi, t.kode_nota, t.berat, t.total_harga,
        t.tanggal_masuk, t.tanggal_selesai, t.status,
        p.nama AS nama_pelanggan, p.no_hp,
        l.nama_layanan
    FROM transaksi t
    INNER JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
    INNER JOIN layanan l ON l.id_layanan = t.id_layanan
    WHERE t.status IN ('Proses', 'Selesai')
    ORDER BY FIELD(t.status, 'Proses', 'Selesai'), t.tanggal_selesai ASC, t.id_transaksi DESC
    LIMIT 12
");
$activeQueue = $queueStmt->fetchAll();

render_header('Dashboard Operasional', 'dashboard');
?>

<section class="lc-kpi-grid" aria-label="Ringkasan operasional">
    <div class="lc-kpi">
        <span class="lc-kpi-label">Transaksi Hari Ini</span>
        <span class="lc-kpi-value lc-num"><?= $todayCount ?></span>
    </div>
    <div class="lc-kpi">
        <span class="lc-kpi-label">Cucian Dalam Proses</span>
        <span class="lc-kpi-value lc-num text-amber"><?= $countProses ?></span>
    </div>
    <div class="lc-kpi">
        <span class="lc-kpi-label">Siap Diambil (Selesai)</span>
        <span class="lc-kpi-value lc-num text-green"><?= $countSelesai ?></span>
    </div>
    <div class="lc-kpi">
        <span class="lc-kpi-label">Diambil Hari Ini</span>
        <span class="lc-kpi-value lc-num text-blue"><?= $takenToday ?></span>
    </div>
</section>

<div class="lc-quick-actions">
    <a href="<?= e(app_url('transaksi/create.php')) ?>" class="lc-btn lc-btn-primary">Buat Transaksi Baru</a>
    <a href="<?= e(app_url('pelanggan/create.php')) ?>" class="lc-btn lc-btn-secondary">Tambah Pelanggan</a>
    <a href="<?= e(app_url('transaksi/index.php?status=Selesai')) ?>" class="lc-btn lc-btn-secondary">Lihat Menunggu Pengambilan</a>
</div>

<section class="lc-panel">
    <div class="lc-panel-head">
        <h2 class="lc-panel-title">Antrean Cucian Aktif</h2>
        <a href="<?= e(app_url('transaksi/index.php')) ?>" class="lc-link">Semua Transaksi</a>
    </div>

    <?php if (empty($activeQueue)): ?>
        <div class="lc-empty-state">
            <p>Tidak ada cucian yang sedang diproses atau menunggu pengambilan.</p>
            <a href="<?= e(app_url('transaksi/create.php')) ?>" class="lc-btn lc-btn-primary lc-btn-sm">Catat Transaksi Baru</a>
        </div>
    <?php else: ?>
        <div class="lc-table-responsive">
            <table class="lc-table">
                <thead>
                    <tr>
                        <th>Kode Nota</th>
                        <th>Pelanggan</th>
                        <th>Layanan</th>
                        <th class="text-end">Total</th>
                        <th>Estimasi Selesai</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($activeQueue as $row): ?>
                        <?php $nextStatus = allowed_next_status($row['status']); ?>
                        <tr>
                            <td>
                                <a href="<?= e(app_url('transaksi/detail.php?id=' . $row['id_transaksi'])) ?>" class="lc-code-link">
                                    <?= e($row['kode_nota']) ?>
                                </a>
                            </td>
                            <td>
                                <div><?= e($row['nama_pelanggan']) ?></div>
                                <div class="lc-subtext"><?= e($row['no_hp']) ?></div>
                            </td>
                            <td><?= e($row['nama_layanan']) ?> (<?= e(format_berat($row['berat'])) ?>)</td>
                            <td class="text-end lc-num"><?= e(format_rupiah($row['total_harga'])) ?></td>
                            <td><?= e(format_tanggal($row['tanggal_selesai'])) ?></td>
                            <td><?= status_badge_html($row['status']) ?></td>
                            <td class="text-end">
                                <div class="lc-actions-inline">
                                    <?php if ($nextStatus !== null): ?>
                                        <form method="post" action="<?= e(app_url('transaksi/update_status.php')) ?>" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id_transaksi" value="<?= (int)$row['id_transaksi'] ?>">
                                            <input type="hidden" name="next_status" value="<?= e($nextStatus) ?>">
                                            <input type="hidden" name="redirect_to" value="kasir/dashboard.php">
                                            <button type="submit" class="lc-btn lc-btn-sm lc-btn-outline">
                                                Tandai <?= e($nextStatus) ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <a href="<?= e(app_url('transaksi/nota.php?id=' . $row['id_transaksi'])) ?>" class="lc-btn lc-btn-sm lc-btn-ghost">Nota</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php render_footer(); ?>
