<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$user = require_role(['admin', 'kasir']);
$pdo = get_db();

$q = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = ITEMS_PER_PAGE;
$offset = ($page - 1) * $perPage;

$whereSql = '';
$params = [];
if ($q !== '') {
    $whereSql = 'WHERE p.nama LIKE :q1 OR p.no_hp LIKE :q2';
    $params[':q1'] = '%' . $q . '%';
    $params[':q2'] = '%' . $q . '%';
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM pelanggan p {$whereSql}");
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

$sql = "
    SELECT
        p.id_pelanggan, p.nama, p.alamat, p.no_hp, p.created_at,
        COUNT(t.id_transaksi) AS jumlah_transaksi
    FROM pelanggan p
    LEFT JOIN transaksi t ON t.id_pelanggan = p.id_pelanggan
    {$whereSql}
    GROUP BY p.id_pelanggan
    ORDER BY p.created_at DESC, p.id_pelanggan DESC
    LIMIT :limit OFFSET :offset
";
$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$customers = $stmt->fetchAll();

render_header('Data Pelanggan', 'pelanggan');
?>

<div class="lc-toolbar">
    <form method="get" action="" class="lc-search-bar">
        <input
            type="search"
            name="q"
            value="<?= e($q) ?>"
            placeholder="Cari nama atau nomor HP..."
            aria-label="Cari pelanggan"
        >
        <button type="submit" class="lc-btn lc-btn-secondary lc-btn-sm">Cari</button>
        <?php if ($q !== ''): ?>
            <a href="<?= e(app_url('pelanggan/index.php')) ?>" class="lc-btn lc-btn-ghost lc-btn-sm">Reset</a>
        <?php endif; ?>
    </form>

    <a href="<?= e(app_url('pelanggan/create.php')) ?>" class="lc-btn lc-btn-primary lc-btn-sm">Tambah Pelanggan</a>
</div>

<section class="lc-panel">
    <?php if (empty($customers)): ?>
        <div class="lc-empty-state">
            <?php if ($q !== ''): ?>
                <p>Tidak ditemukan pelanggan dengan kata kunci "<strong><?= e($q) ?></strong>".</p>
                <a href="<?= e(app_url('pelanggan/index.php')) ?>" class="lc-btn lc-btn-secondary lc-btn-sm">Tampilkan Semua</a>
            <?php else: ?>
                <p>Belum ada data pelanggan.</p>
                <a href="<?= e(app_url('pelanggan/create.php')) ?>" class="lc-btn lc-btn-primary lc-btn-sm">Tambah Pelanggan Pertama</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="lc-table-responsive">
            <table class="lc-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Nomor HP</th>
                        <th>Alamat</th>
                        <th class="text-end">Transaksi</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customers as $c): ?>
                        <tr>
                            <td>
                                <a href="<?= e(app_url('pelanggan/detail.php?id=' . $c['id_pelanggan'])) ?>" class="lc-row-link">
                                    <?= e($c['nama']) ?>
                                </a>
                            </td>
                            <td class="lc-num"><?= e($c['no_hp']) ?></td>
                            <td class="lc-cell-truncate"><?= e($c['alamat'] !== '' && $c['alamat'] !== null ? $c['alamat'] : '-') ?></td>
                            <td class="text-end lc-num"><?= (int)$c['jumlah_transaksi'] ?></td>
                            <td class="text-end">
                                <div class="lc-actions-inline">
                                    <a href="<?= e(app_url('pelanggan/detail.php?id=' . $c['id_pelanggan'])) ?>" class="lc-btn lc-btn-sm lc-btn-ghost">Detail</a>
                                    <?php if ($user['role'] === 'admin'): ?>
                                        <a href="<?= e(app_url('pelanggan/edit.php?id=' . $c['id_pelanggan'])) ?>" class="lc-btn lc-btn-sm lc-btn-ghost">Edit</a>
                                        <form method="post" action="<?= e(app_url('pelanggan/delete.php')) ?>" class="d-inline" data-confirm="Hapus data pelanggan <?= e($c['nama']) ?>?">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id_pelanggan" value="<?= (int)$c['id_pelanggan'] ?>">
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

        <div class="lc-panel-foot">
            <span class="lc-muted">Menampilkan <?= count($customers) ?> dari <?= $totalRows ?> pelanggan</span>
            <?= render_pagination($page, $totalPages, 'pelanggan/index.php', ['q' => $q]) ?>
        </div>
    <?php endif; ?>
</section>

<?php render_footer(); ?>
