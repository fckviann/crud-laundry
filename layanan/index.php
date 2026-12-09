<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

require_role(['admin']);
$pdo = get_db();

$stmt = $pdo->query("
    SELECT
        l.id_layanan, l.nama_layanan, l.harga_per_kg, l.status_aktif, l.updated_at,
        COUNT(t.id_transaksi) AS jumlah_transaksi
    FROM layanan l
    LEFT JOIN transaksi t ON t.id_layanan = l.id_layanan
    GROUP BY l.id_layanan
    ORDER BY l.status_aktif DESC, l.nama_layanan ASC
");
$services = $stmt->fetchAll();

render_header('Manajemen Layanan', 'layanan');
?>

<div class="lc-toolbar">
    <div class="lc-toolbar-meta">Layanan nonaktif tidak dapat dipilih pada transaksi baru, namun histori transaksi lama tetap tersimpan.</div>
    <a href="<?= e(app_url('layanan/create.php')) ?>" class="lc-btn lc-btn-primary lc-btn-sm">Tambah Layanan</a>
</div>

<section class="lc-panel">
    <?php if (empty($services)): ?>
        <div class="lc-empty-state">
            <p>Belum ada jenis layanan terdaftar.</p>
            <a href="<?= e(app_url('layanan/create.php')) ?>" class="lc-btn lc-btn-primary lc-btn-sm">Tambah Layanan Pertama</a>
        </div>
    <?php else: ?>
        <div class="lc-table-responsive">
            <table class="lc-table">
                <thead>
                    <tr>
                        <th>Nama Layanan</th>
                        <th class="text-end">Harga / kg</th>
                        <th>Status</th>
                        <th class="text-end">Digunakan</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($services as $s): ?>
                        <?php $isActive = (int)$s['status_aktif'] === 1; ?>
                        <tr>
                            <td><strong><?= e($s['nama_layanan']) ?></strong></td>
                            <td class="text-end lc-num"><?= e(format_rupiah($s['harga_per_kg'])) ?>/kg</td>
                            <td>
                                <?php if ($isActive): ?>
                                    <span class="lc-badge lc-badge-selesai"><span class="lc-dot"></span>Aktif</span>
                                <?php else: ?>
                                    <span class="lc-badge lc-badge-neutral"><span class="lc-dot"></span>Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end lc-num"><?= (int)$s['jumlah_transaksi'] ?> transaksi</td>
                            <td class="text-end">
                                <div class="lc-actions-inline">
                                    <a href="<?= e(app_url('layanan/edit.php?id=' . $s['id_layanan'])) ?>" class="lc-btn lc-btn-sm lc-btn-ghost">Edit</a>
                                    <form method="post" action="<?= e(app_url('layanan/toggle.php')) ?>" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id_layanan" value="<?= (int)$s['id_layanan'] ?>">
                                        <input type="hidden" name="action" value="toggle">
                                        <button type="submit" class="lc-btn lc-btn-sm lc-btn-outline">
                                            <?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </button>
                                    </form>
                                    <?php if ((int)$s['jumlah_transaksi'] === 0): ?>
                                        <form method="post" action="<?= e(app_url('layanan/toggle.php')) ?>" class="d-inline" data-confirm="Hapus layanan <?= e($s['nama_layanan']) ?>?">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id_layanan" value="<?= (int)$s['id_layanan'] ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <button type="submit" class="lc-btn lc-btn-sm lc-btn-danger-ghost">Hapus</button>
                                        </form>
                                    <?php endif; ?>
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
