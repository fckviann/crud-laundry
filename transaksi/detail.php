<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/business.php';
require_once __DIR__ . '/../includes/layout.php';

require_role(['admin', 'kasir']);
$pdo = get_db();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'Transaksi tidak ditemukan.');
    redirect('transaksi/index.php');
}

$stmt = $pdo->prepare("
    SELECT
        t.*,
        p.nama AS nama_pelanggan, p.no_hp, p.alamat,
        l.nama_layanan,
        u.username AS nama_petugas, u.role AS role_petugas
    FROM transaksi t
    INNER JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
    INNER JOIN layanan l ON l.id_layanan = t.id_layanan
    INNER JOIN users u ON u.id_user = t.id_user
    WHERE t.id_transaksi = :id
    LIMIT 1
");
$stmt->execute([':id' => $id]);
$trx = $stmt->fetch();

if (!$trx) {
    set_flash('danger', 'Transaksi tidak ditemukan.');
    redirect('transaksi/index.php');
}

$nextStatus = allowed_next_status($trx['status']);
$steps = ['Proses', 'Selesai', 'Sudah Diambil'];
$currentIdx = array_search($trx['status'], $steps, true);

render_header('Detail Transaksi', 'transaksi');
?>

<div class="lc-toolbar">
    <a href="<?= e(app_url('transaksi/index.php')) ?>" class="lc-btn lc-btn-secondary lc-btn-sm">&larr; Kembali ke Transaksi</a>
    <div class="lc-actions-inline">
        <?php if ($nextStatus !== null): ?>
            <form method="post" action="<?= e(app_url('transaksi/update_status.php')) ?>" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="id_transaksi" value="<?= (int)$trx['id_transaksi'] ?>">
                <input type="hidden" name="next_status" value="<?= e($nextStatus) ?>">
                <input type="hidden" name="redirect_to" value="<?= e('transaksi/detail.php?id=' . $trx['id_transaksi']) ?>">
                <button type="submit" class="lc-btn lc-btn-primary lc-btn-sm">
                    Ubah Status ke <?= e($nextStatus) ?>
                </button>
            </form>
        <?php endif; ?>
        <a href="<?= e(app_url('transaksi/nota.php?id=' . $trx['id_transaksi'])) ?>" class="lc-btn lc-btn-secondary lc-btn-sm">Cetak Nota</a>
    </div>
</div>

<div class="lc-detail-grid">
    <section class="lc-panel">
        <div class="lc-panel-head">
            <div>
                <h2 class="lc-panel-title lc-num"><?= e($trx['kode_nota']) ?></h2>
            </div>
            <?= status_badge_html($trx['status']) ?>
        </div>

        <div class="lc-panel-body">
            <div class="lc-stepper" aria-label="Tahapan cucian">
                <?php foreach ($steps as $idx => $stepLabel): ?>
                    <?php
                    $stepClass = '';
                    if ($currentIdx !== false && $idx < $currentIdx) {
                        $stepClass = ' is-done';
                    } elseif ($currentIdx !== false && $idx === $currentIdx) {
                        $stepClass = ' is-current';
                    }
                    ?>
                    <div class="lc-step<?= $stepClass ?>">
                        <span class="lc-step-num"><?= $idx + 1 ?></span>
                        <span class="lc-step-label"><?= e($stepLabel) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <dl class="lc-dl" style="margin-top:24px;">
                <div>
                    <dt>Pelanggan</dt>
                    <dd>
                        <a href="<?= e(app_url('pelanggan/detail.php?id=' . $trx['id_pelanggan'])) ?>" class="lc-row-link">
                            <?= e($trx['nama_pelanggan']) ?>
                        </a>
                        <div class="lc-subtext lc-num"><?= e($trx['no_hp']) ?></div>
                    </dd>
                </div>
                <div>
                    <dt>Jenis Layanan</dt>
                    <dd><?= e($trx['nama_layanan']) ?></dd>
                </div>
                <div>
                    <dt>Berat Cucian</dt>
                    <dd class="lc-num"><?= e(format_berat($trx['berat'])) ?></dd>
                </div>
                <div>
                    <dt>Harga per Kilogram (Snapshot)</dt>
                    <dd class="lc-num"><?= e(format_rupiah($trx['harga_per_kg'])) ?>/kg</dd>
                </div>
                <div>
                    <dt>Total Harga</dt>
                    <dd class="lc-num"><strong style="font-size:1.125rem;"><?= e(format_rupiah($trx['total_harga'])) ?></strong></dd>
                </div>
                <div>
                    <dt>Tanggal Masuk</dt>
                    <dd><?= e(format_hari_tanggal($trx['tanggal_masuk'])) ?></dd>
                </div>
                <div>
                    <dt>Estimasi Selesai</dt>
                    <dd><?= e(format_hari_tanggal($trx['tanggal_selesai'])) ?></dd>
                </div>
                <div>
                    <dt>Petugas Pencatat</dt>
                    <dd><?= e($trx['nama_petugas']) ?> (<?= e(ucfirst($trx['role_petugas'])) ?>)</dd>
                </div>
                <div>
                    <dt>Waktu Pencatatan</dt>
                    <dd><?= e(format_tanggal($trx['created_at'], true)) ?></dd>
                </div>
                <div>
                    <dt>Pembaruan Terakhir</dt>
                    <dd><?= e(format_tanggal($trx['updated_at'], true)) ?></dd>
                </div>
            </dl>
        </div>
    </section>
</div>

<?php render_footer(); ?>
