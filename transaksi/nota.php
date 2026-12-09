<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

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
        u.username AS petugas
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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota <?= e($trx['kode_nota']) ?> — <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(app_url('assets/css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(app_url('assets/css/print.css')) ?>">
</head>
<body class="lc-nota-body">
    <div class="lc-nota-actions no-print">
        <a href="<?= e(app_url('transaksi/detail.php?id=' . $trx['id_transaksi'])) ?>" class="lc-btn lc-btn-secondary lc-btn-sm">&larr; Kembali</a>
        <button type="button" onclick="window.print()" class="lc-btn lc-btn-primary lc-btn-sm">Cetak Nota</button>
    </div>

    <article class="lc-nota-sheet">
        <header class="lc-nota-header">
            <div>
                <h1 class="lc-nota-brand"><?= e(APP_NAME) ?></h1>
                <p class="lc-nota-sub">Nota Transaksi Laundry</p>
            </div>
            <div class="lc-nota-code">
                <span class="lc-nota-label">No. Nota</span>
                <strong class="lc-num"><?= e($trx['kode_nota']) ?></strong>
            </div>
        </header>

        <section class="lc-nota-meta">
            <div>
                <span class="lc-nota-label">Pelanggan</span>
                <strong><?= e($trx['nama_pelanggan']) ?></strong>
                <div class="lc-num"><?= e($trx['no_hp']) ?></div>
            </div>
            <div class="lc-nota-meta-right">
                <div><span class="lc-nota-label">Tanggal Masuk:</span> <?= e(format_tanggal($trx['tanggal_masuk'])) ?></div>
                <div><span class="lc-nota-label">Estimasi Selesai:</span> <?= e(format_tanggal($trx['tanggal_selesai'])) ?></div>
                <div><span class="lc-nota-label">Status:</span> <strong><?= e($trx['status']) ?></strong></div>
            </div>
        </section>

        <table class="lc-nota-table">
            <thead>
                <tr>
                    <th>Layanan</th>
                    <th class="text-end">Berat</th>
                    <th class="text-end">Harga / kg</th>
                    <th class="text-end">Total</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?= e($trx['nama_layanan']) ?></td>
                    <td class="text-end lc-num"><?= e(format_berat($trx['berat'])) ?></td>
                    <td class="text-end lc-num"><?= e(format_rupiah($trx['harga_per_kg'])) ?></td>
                    <td class="text-end lc-num"><strong><?= e(format_rupiah($trx['total_harga'])) ?></strong></td>
                </tr>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" class="text-end"><strong>Total Harga</strong></td>
                    <td class="text-end lc-num lc-nota-grand"><strong><?= e(format_rupiah($trx['total_harga'])) ?></strong></td>
                </tr>
            </tfoot>
        </table>

        <footer class="lc-nota-footer">
            <div>Dicatat oleh: <?= e($trx['petugas']) ?> &middot; <?= e(format_tanggal($trx['created_at'], true)) ?></div>
            <div>Harap membawa nota ini saat pengambilan cucian.</div>
        </footer>
    </article>
</body>
</html>
