<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';
require_once __DIR__ . '/../includes/business.php';
require_once __DIR__ . '/../includes/layout.php';

$user = require_role(['admin', 'kasir']);
$pdo = get_db();

$customers = $pdo->query('SELECT id_pelanggan, nama, no_hp FROM pelanggan ORDER BY nama ASC')->fetchAll();
$services = $pdo->query('SELECT id_layanan, nama_layanan, harga_per_kg FROM layanan WHERE status_aktif = 1 ORDER BY nama_layanan ASC')->fetchAll();

$errors = [];
$selectedPelanggan = (int)($_GET['id_pelanggan'] ?? $_POST['id_pelanggan'] ?? 0);
$selectedLayanan = (int)($_POST['id_layanan'] ?? 0);
$beratRaw = trim((string)($_POST['berat'] ?? ''));
$tanggalMasuk = trim((string)($_POST['tanggal_masuk'] ?? date('Y-m-d')));
$tanggalSelesai = trim((string)($_POST['tanggal_selesai'] ?? date('Y-m-d', strtotime('+2 days'))));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('transaksi/create.php');

    $beratDecimal = parse_positive_decimal($beratRaw, 6);

    if ($selectedPelanggan <= 0) {
        $errors[] = 'Pilih pelanggan terlebih dahulu.';
    }
    if ($selectedLayanan <= 0) {
        $errors[] = 'Pilih jenis layanan terlebih dahulu.';
    }
    if ($beratDecimal === null) {
        $errors[] = 'Berat cucian harus berupa angka lebih besar dari 0 (contoh: 4.5).';
    }
    if (!is_valid_date($tanggalMasuk)) {
        $errors[] = 'Tanggal masuk tidak valid.';
    }
    if (!is_valid_date($tanggalSelesai)) {
        $errors[] = 'Estimasi tanggal selesai tidak valid.';
    }
    if (is_valid_date($tanggalMasuk) && is_valid_date($tanggalSelesai) && $tanggalSelesai < $tanggalMasuk) {
        $errors[] = 'Estimasi tanggal selesai tidak boleh lebih awal dari tanggal masuk.';
    }

    // Validasi pelanggan & layanan aktif langsung dari database
    $pelangganRow = null;
    $layananRow = null;

    if (empty($errors)) {
        $pStmt = $pdo->prepare('SELECT id_pelanggan FROM pelanggan WHERE id_pelanggan = :id LIMIT 1');
        $pStmt->execute([':id' => $selectedPelanggan]);
        $pelangganRow = $pStmt->fetch();
        if (!$pelangganRow) {
            $errors[] = 'Pelanggan yang dipilih tidak ditemukan.';
        }

        $lStmt = $pdo->prepare('SELECT id_layanan, harga_per_kg, status_aktif FROM layanan WHERE id_layanan = :id LIMIT 1');
        $lStmt->execute([':id' => $selectedLayanan]);
        $layananRow = $lStmt->fetch();
        if (!$layananRow) {
            $errors[] = 'Layanan yang dipilih tidak ditemukan.';
        } elseif ((int)$layananRow['status_aktif'] !== 1) {
            $errors[] = 'Layanan yang dipilih sedang nonaktif dan tidak dapat digunakan untuk transaksi baru.';
        }
    }

    if (empty($errors) && $layananRow !== null && $beratDecimal !== null) {
        // Harga diambil dari database & total dihitung ulang di server (exact decimal arithmetic)
        $hargaSnapshot = (string)$layananRow['harga_per_kg'];
        $totalHarga = calculate_transaction_total($beratDecimal, $hargaSnapshot);

        $savedId = null;
        $attempts = 0;

        while ($attempts < 3 && $savedId === null) {
            $attempts++;
            try {
                $pdo->beginTransaction();

                $kodeNota = generate_kode_nota($pdo, $tanggalMasuk);

                $ins = $pdo->prepare("
                    INSERT INTO transaksi (
                        kode_nota, id_pelanggan, id_layanan,
                        berat, harga_per_kg, total_harga,
                        tanggal_masuk, tanggal_selesai, status, id_user
                    ) VALUES (
                        :kode_nota, :id_pelanggan, :id_layanan,
                        :berat, :harga_per_kg, :total_harga,
                        :tanggal_masuk, :tanggal_selesai, 'Proses', :id_user
                    )
                ");
                $ins->execute([
                    ':kode_nota'       => $kodeNota,
                    ':id_pelanggan'    => $selectedPelanggan,
                    ':id_layanan'      => $selectedLayanan,
                    ':berat'           => $beratDecimal,
                    ':harga_per_kg'    => $hargaSnapshot,
                    ':total_harga'     => $totalHarga,
                    ':tanggal_masuk'   => $tanggalMasuk,
                    ':tanggal_selesai' => $tanggalSelesai,
                    ':id_user'         => (int)$user['id_user'],
                ]);

                $savedId = (int)$pdo->lastInsertId();
                $pdo->commit();
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                // Retry jika terjadi race condition pada kode_nota unique
                if ((int)$e->getCode() === 23000 && $attempts < 3) {
                    continue;
                }
                error_log('[LaundryCrafty Transaksi Create] ' . $e->getMessage());
                $errors[] = 'Gagal menyimpan transaksi. Silakan coba lagi.';
                break;
            }
        }

        if ($savedId !== null) {
            set_flash('success', 'Transaksi berhasil dicatat.');
            redirect('transaksi/detail.php?id=' . $savedId);
        }
    }
}

render_header('Buat Transaksi Baru', 'transaksi');
?>

<div class="lc-trx-layout">
    <div class="lc-panel">
        <div class="lc-panel-head">
            <h2 class="lc-panel-title">Input Transaksi Laundry</h2>
            <a href="<?= e(app_url('transaksi/index.php')) ?>" class="lc-link">Kembali</a>
        </div>

        <div class="lc-panel-body">
            <?php if (empty($customers)): ?>
                <div class="lc-alert lc-alert-warning">
                    <span>Belum ada data pelanggan. <a href="<?= e(app_url('pelanggan/create.php')) ?>" style="font-weight:600;color:inherit;">Tambahkan pelanggan</a> terlebih dahulu.</span>
                </div>
            <?php endif; ?>

            <?php if (empty($services)): ?>
                <div class="lc-alert lc-alert-warning">
                    <span>Tidak ada layanan aktif yang tersedia. Hubungi Admin untuk mengaktifkan layanan.</span>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="lc-alert lc-alert-danger">
                    <div>
                        <?php foreach ($errors as $err): ?>
                            <div><?= e($err) ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <form method="post" action="" class="lc-form" id="trxForm" data-validate="true" novalidate>
                <?= csrf_field() ?>

                <div class="lc-field">
                    <div class="lc-label-row">
                        <label for="id_pelanggan">Pelanggan <span class="lc-req">*</span></label>
                        <a href="<?= e(app_url('pelanggan/create.php')) ?>" class="lc-link-sm">+ Pelanggan Baru</a>
                    </div>
                    <select id="id_pelanggan" name="id_pelanggan" required>
                        <option value="">-- Pilih Pelanggan --</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int)$c['id_pelanggan'] ?>"<?= $selectedPelanggan === (int)$c['id_pelanggan'] ? ' selected' : '' ?>>
                                <?= e($c['nama']) ?> (<?= e($c['no_hp']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="lc-form-row">
                    <div class="lc-field">
                        <label for="id_layanan">Jenis Layanan <span class="lc-req">*</span></label>
                        <select id="id_layanan" name="id_layanan" required>
                            <option value="" data-price="0">-- Pilih Layanan --</option>
                            <?php foreach ($services as $s): ?>
                                <option
                                    value="<?= (int)$s['id_layanan'] ?>"
                                    data-price="<?= e((string)$s['harga_per_kg']) ?>"
                                    data-name="<?= e($s['nama_layanan']) ?>"
                                    <?= $selectedLayanan === (int)$s['id_layanan'] ? ' selected' : '' ?>
                                >
                                    <?= e($s['nama_layanan']) ?> — <?= e(format_rupiah($s['harga_per_kg'])) ?>/kg
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="lc-field">
                        <label for="berat">Berat Cucian (kg) <span class="lc-req">*</span></label>
                        <input
                            type="number"
                            id="berat"
                            name="berat"
                            value="<?= e($beratRaw) ?>"
                            min="0.1"
                            step="0.01"
                            placeholder="Contoh: 4.5"
                            required
                        >
                    </div>
                </div>

                <div class="lc-form-row">
                    <div class="lc-field">
                        <label for="tanggal_masuk">Tanggal Masuk <span class="lc-req">*</span></label>
                        <input type="date" id="tanggal_masuk" name="tanggal_masuk" value="<?= e($tanggalMasuk) ?>" required>
                    </div>

                    <div class="lc-field">
                        <label for="tanggal_selesai">Estimasi Tanggal Selesai <span class="lc-req">*</span></label>
                        <input type="date" id="tanggal_selesai" name="tanggal_selesai" value="<?= e($tanggalSelesai) ?>" required>
                    </div>
                </div>

                <div class="lc-form-actions">
                    <button type="submit" class="lc-btn lc-btn-primary"<?= (empty($customers) || empty($services)) ? ' disabled' : '' ?>>
                        Simpan Transaksi
                    </button>
                    <a href="<?= e(app_url('transaksi/index.php')) ?>" class="lc-btn lc-btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <aside class="lc-panel lc-summary-box" aria-label="Ringkasan perhitungan">
        <div class="lc-panel-head">
            <h2 class="lc-panel-title">Ringkasan Biaya</h2>
        </div>
        <div class="lc-panel-body">
            <div class="lc-summary-row">
                <span>Layanan</span>
                <strong id="calcServiceName">-</strong>
            </div>
            <div class="lc-summary-row">
                <span>Harga / kg</span>
                <span class="lc-num" id="calcPricePerKg">Rp0</span>
            </div>
            <div class="lc-summary-row">
                <span>Berat Cucian</span>
                <span class="lc-num" id="calcWeight">0 kg</span>
            </div>
            <div class="lc-summary-total">
                <span>Total Estimasi</span>
                <strong class="lc-num" id="calcTotal">Rp0</strong>
            </div>
            <p class="lc-hint" style="margin-top:12px;">
                Total akhir dihitung dan divalidasi kembali di server. Status awal otomatis <strong>Proses</strong>.
            </p>
        </div>
    </aside>
</div>

<?php render_footer(); ?>
