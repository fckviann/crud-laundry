<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$user = require_role(['admin', 'kasir']);
$pdo = get_db();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'Pelanggan tidak ditemukan.');
    redirect('pelanggan/index.php');
}

$stmt = $pdo->prepare('SELECT * FROM pelanggan WHERE id_pelanggan = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$pelanggan = $stmt->fetch();

if (!$pelanggan) {
    set_flash('danger', 'Pelanggan tidak ditemukan.');
    redirect('pelanggan/index.php');
}

$trxStmt = $pdo->prepare("
    SELECT
        t.id_transaksi, t.kode_nota, t.berat, t.harga_per_kg, t.total_harga,
        t.tanggal_masuk, t.tanggal_selesai, t.status,
        l.nama_layanan
    FROM transaksi t
    INNER JOIN layanan l ON l.id_layanan = t.id_layanan
    WHERE t.id_pelanggan = :id
    ORDER BY t.tanggal_masuk DESC, t.id_transaksi DESC
");
$trxStmt->execute([':id' => $id]);
$transactions = $trxStmt->fetchAll();

render_header('Detail Pelanggan', 'pelanggan');
?>

<div class="lc-toolbar">
    <a href="<?= e(app_url('pelanggan/index.php')) ?>" class="lc-btn lc-btn-secondary lc-btn-sm">&larr; Kembali ke Daftar</a>
    <div class="lc-actions-inline">
        <a href="<?= e(app_url('transaksi/create.php?id_pelanggan=' . $id)) ?>" class="lc-btn lc-btn-primary lc-btn-sm">Buat Transaksi</a>
        <?php if ($user['role'] === 'admin'): ?>
            <a href="<?= e(app_url('pelanggan/edit.php?id=' . $id)) ?>" class="lc-btn lc-btn-secondary lc-btn-sm">Edit</a>
        <?php endif; ?>
    </div>
</div>

<section class="lc-panel" style="max-width:720px;">
    <div class="lc-panel-head">
        <h2 class="lc-panel-title"><?= e($pelanggan['nama']) ?></h2>
        <span class="lc-panel-meta">ID #<?= (int)$pelanggan['id_pelanggan'] ?></span>
    </div>
    <div class="lc-panel-body">
        <dl class="lc-dl">
            <div>
                <dt>Nomor HP</dt>
                <dd class="lc-num"><?= e($pelanggan['no_hp']) ?></dd>
            </div>
            <div>
                <dt>Alamat</dt>
                <dd><?= e($pelanggan['alamat'] !== null && $pelanggan['alamat'] !== '' ? $pelanggan['alamat'] : '-') ?></dd>
            </div>
            <div>
                <dt>Terdaftar Sejak</dt>
                <dd><?= e(format_tanggal($pelanggan['created_at'], true)) ?></dd>
            </div>
            <div>
                <dt>Total Transaksi</dt>
                <dd class="lc-num"><?= count($transactions) ?> transaksi</dd>
            </div>
        </dl>
    </div>
</section>

<section class="lc-panel" style="margin-top:20px;">
    <div class="lc-panel-head">
        <h2 class="lc-panel-title">Riwayat Transaksi</h2>
    </div>

    <?php if (empty($transactions)): ?>
        <div class="lc-empty-state">
            <p>Pelanggan ini belum memiliki riwayat transaksi.</p>
        </div>
    <?php else: ?>
        <div class="lc-table-responsive">
            <table class="lc-table">
                <thead>
                    <tr>
                        <th>Kode Nota</th>
                        <th>Layanan</th>
                        <th class="text-end">Berat</th>
                        <th class="text-end">Total</th>
                        <th>Tanggal Masuk</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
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
                            <td><?= e($t['nama_layanan']) ?></td>
                            <td class="text-end lc-num"><?= e(format_berat($t['berat'])) ?></td>
                            <td class="text-end lc-num"><?= e(format_rupiah($t['total_harga'])) ?></td>
                            <td><?= e(format_tanggal($t['tanggal_masuk'])) ?></td>
                            <td><?= status_badge_html($t['status']) ?></td>
                            <td class="text-end">
                                <a href="<?= e(app_url('transaksi/nota.php?id=' . $t['id_transaksi'])) ?>" class="lc-btn lc-btn-sm lc-btn-ghost">Nota</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php render_footer(); ?>
