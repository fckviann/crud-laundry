<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';
require_once __DIR__ . '/../includes/business.php';
require_once __DIR__ . '/../includes/layout.php';

require_role(['admin', 'kasir']);
$pdo = get_db();

$q = trim((string)($_GET['q'] ?? ''));
$status = (string)($_GET['status'] ?? '');
$dateFrom = trim((string)($_GET['dari'] ?? ''));
$dateTo = trim((string)($_GET['sampai'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = ITEMS_PER_PAGE;

$validStatuses = ['Proses', 'Selesai', 'Sudah Diambil'];
if (!in_array($status, $validStatuses, true)) {
    $status = '';
}
if ($dateFrom !== '' && !is_valid_date($dateFrom)) {
    $dateFrom = '';
}
if ($dateTo !== '' && !is_valid_date($dateTo)) {
    $dateTo = '';
}

$conditions = [];
$params = [];

if ($q !== '') {
    $conditions[] = '(t.kode_nota LIKE :q1 OR p.nama LIKE :q2 OR p.no_hp LIKE :q3)';
    $params[':q1'] = '%' . $q . '%';
    $params[':q2'] = '%' . $q . '%';
    $params[':q3'] = '%' . $q . '%';
}

if ($status !== '') {
    $conditions[] = 't.status = :status';
    $params[':status'] = $status;
}

if ($dateFrom !== '' && $dateTo !== '') {
    $conditions[] = 't.tanggal_masuk BETWEEN :dari AND :sampai';
    $params[':dari'] = $dateFrom;
    $params[':sampai'] = $dateTo;
} elseif ($dateFrom !== '') {
    $conditions[] = 't.tanggal_masuk >= :dari';
    $params[':dari'] = $dateFrom;
} elseif ($dateTo !== '') {
    $conditions[] = 't.tanggal_masuk <= :sampai';
    $params[':sampai'] = $dateTo;
}

$whereSql = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

$countSql = "
    SELECT COUNT(*)
    FROM transaksi t
    INNER JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
    {$whereSql}
";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$listSql = "
    SELECT
        t.id_transaksi, t.kode_nota, t.berat, t.harga_per_kg, t.total_harga,
        t.tanggal_masuk, t.tanggal_selesai, t.status,
        p.nama AS nama_pelanggan, p.no_hp,
        l.nama_layanan,
        u.username AS petugas
    FROM transaksi t
    INNER JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
    INNER JOIN layanan l ON l.id_layanan = t.id_layanan
    INNER JOIN users u ON u.id_user = t.id_user
    {$whereSql}
    ORDER BY t.tanggal_masuk DESC, t.id_transaksi DESC
    LIMIT :limit OFFSET :offset
";
$stmt = $pdo->prepare($listSql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$transactions = $stmt->fetchAll();

$hasFilter = ($q !== '' || $status !== '' || $dateFrom !== '' || $dateTo !== '');
$queryParams = ['q' => $q, 'status' => $status, 'dari' => $dateFrom, 'sampai' => $dateTo];

render_header('Data Transaksi', 'transaksi');
?>

<section class="lc-filter-bar">
    <form method="get" action="" class="lc-filter-form">
        <div class="lc-filter-field lc-filter-grow">
            <label for="q">Cari Nota / Pelanggan</label>
            <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Kode nota, nama, atau no HP...">
        </div>
        <div class="lc-filter-field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Semua Status</option>
                <?php foreach ($validStatuses as $st): ?>
                    <option value="<?= e($st) ?>"<?= $status === $st ? ' selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="lc-filter-field">
            <label for="dari">Tanggal Dari</label>
            <input type="date" id="dari" name="dari" value="<?= e($dateFrom) ?>">
        </div>
        <div class="lc-filter-field">
            <label for="sampai">Sampai</label>
            <input type="date" id="sampai" name="sampai" value="<?= e($dateTo) ?>">
        </div>
        <div class="lc-filter-actions">
            <button type="submit" class="lc-btn lc-btn-primary lc-btn-sm">Terapkan</button>
            <?php if ($hasFilter): ?>
                <a href="<?= e(app_url('transaksi/index.php')) ?>" class="lc-btn lc-btn-ghost lc-btn-sm">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="lc-panel">
    <?php if (empty($transactions)): ?>
        <div class="lc-empty-state">
            <?php if ($hasFilter): ?>
                <p>Tidak ditemukan transaksi sesuai filter yang dipilih.</p>
                <a href="<?= e(app_url('transaksi/index.php')) ?>" class="lc-btn lc-btn-secondary lc-btn-sm">Reset Filter</a>
            <?php else: ?>
                <p>Belum ada transaksi laundry tercatat.</p>
                <a href="<?= e(app_url('transaksi/create.php')) ?>" class="lc-btn lc-btn-primary lc-btn-sm">Buat Transaksi Pertama</a>
            <?php endif; ?>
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
                        <th>Masuk / Estimasi</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $t): ?>
                        <?php $nextStatus = allowed_next_status($t['status']); ?>
                        <tr>
                            <td>
                                <a href="<?= e(app_url('transaksi/detail.php?id=' . $t['id_transaksi'])) ?>" class="lc-code-link">
                                    <?= e($t['kode_nota']) ?>
                                </a>
                            </td>
                            <td>
                                <div><?= e($t['nama_pelanggan']) ?></div>
                                <div class="lc-subtext"><?= e($t['no_hp']) ?></div>
                            </td>
                            <td>
                                <div><?= e($t['nama_layanan']) ?></div>
                                <div class="lc-subtext lc-num"><?= e(format_rupiah($t['harga_per_kg'])) ?>/kg</div>
                            </td>
                            <td class="text-end lc-num"><?= e(format_berat($t['berat'])) ?></td>
                            <td class="text-end lc-num"><strong><?= e(format_rupiah($t['total_harga'])) ?></strong></td>
                            <td>
                                <div><?= e(format_tanggal($t['tanggal_masuk'])) ?></div>
                                <div class="lc-subtext">Est: <?= e(format_tanggal($t['tanggal_selesai'])) ?></div>
                            </td>
                            <td><?= status_badge_html($t['status']) ?></td>
                            <td class="text-end">
                                <div class="lc-actions-inline">
                                    <?php if ($nextStatus !== null): ?>
                                        <form method="post" action="<?= e(app_url('transaksi/update_status.php')) ?>" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id_transaksi" value="<?= (int)$t['id_transaksi'] ?>">
                                            <input type="hidden" name="next_status" value="<?= e($nextStatus) ?>">
                                            <input type="hidden" name="redirect_to" value="<?= e('transaksi/index.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '')) ?>">
                                            <button type="submit" class="lc-btn lc-btn-sm lc-btn-outline">
                                                <?= e($nextStatus) ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <a href="<?= e(app_url('transaksi/detail.php?id=' . $t['id_transaksi'])) ?>" class="lc-btn lc-btn-sm lc-btn-ghost">Detail</a>
                                    <a href="<?= e(app_url('transaksi/nota.php?id=' . $t['id_transaksi'])) ?>" class="lc-btn lc-btn-sm lc-btn-ghost">Nota</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="lc-panel-foot">
            <span class="lc-muted">Menampilkan <?= count($transactions) ?> dari <?= $totalRows ?> transaksi</span>
            <?= render_pagination($page, $totalPages, 'transaksi/index.php', $queryParams) ?>
        </div>
    <?php endif; ?>
</section>

<?php render_footer(); ?>
