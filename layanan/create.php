<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';
require_once __DIR__ . '/../includes/layout.php';

require_role(['admin']);
$pdo = get_db();

$errors = [];
$namaLayanan = '';
$hargaRaw = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('layanan/create.php');

    $namaLayanan = trim((string)($_POST['nama_layanan'] ?? ''));
    $hargaRaw = trim((string)($_POST['harga_per_kg'] ?? ''));
    $hargaDecimal = parse_positive_decimal($hargaRaw, 10);

    if ($namaLayanan === '') {
        $errors[] = 'Nama layanan wajib diisi.';
    } elseif (mb_strlen($namaLayanan) > 100) {
        $errors[] = 'Nama layanan maksimal 100 karakter.';
    }

    if ($hargaDecimal === null) {
        $errors[] = 'Harga per kilogram harus berupa angka lebih besar dari 0.';
    }

    if (empty($errors)) {
        $dup = $pdo->prepare('SELECT id_layanan FROM layanan WHERE LOWER(nama_layanan) = LOWER(:nama) LIMIT 1');
        $dup->execute([':nama' => $namaLayanan]);
        if ($dup->fetch()) {
            $errors[] = 'Nama layanan tersebut sudah tersedia.';
        }
    }

    if (empty($errors)) {
        try {
            $ins = $pdo->prepare(
                'INSERT INTO layanan (nama_layanan, harga_per_kg, status_aktif) VALUES (:nama, :harga, 1)'
            );
            $ins->execute([
                ':nama'  => $namaLayanan,
                ':harga' => $hargaDecimal,
            ]);
            set_flash('success', 'Layanan baru berhasil ditambahkan.');
            redirect('layanan/index.php');
        } catch (PDOException $e) {
            error_log('[LaundryCrafty Layanan Create] ' . $e->getMessage());
            $errors[] = 'Gagal menyimpan layanan.';
        }
    }
}

render_header('Tambah Layanan', 'layanan');
?>

<div class="lc-form-container">
    <div class="lc-panel">
        <div class="lc-panel-head">
            <h2 class="lc-panel-title">Detail Layanan Baru</h2>
            <a href="<?= e(app_url('layanan/index.php')) ?>" class="lc-link">Kembali</a>
        </div>

        <div class="lc-panel-body">
            <?php if (!empty($errors)): ?>
                <div class="lc-alert lc-alert-danger">
                    <div>
                        <?php foreach ($errors as $err): ?>
                            <div><?= e($err) ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <form method="post" action="" class="lc-form" data-validate="true" novalidate>
                <?= csrf_field() ?>

                <div class="lc-field">
                    <label for="nama_layanan">Nama Layanan <span class="lc-req">*</span></label>
                    <input type="text" id="nama_layanan" name="nama_layanan" value="<?= e($namaLayanan) ?>" placeholder="Contoh: Cuci Setrika" maxlength="100" required autofocus>
                </div>

                <div class="lc-field">
                    <label for="harga_per_kg">Harga per Kilogram (Rp) <span class="lc-req">*</span></label>
                    <input type="number" id="harga_per_kg" name="harga_per_kg" value="<?= e($hargaRaw) ?>" min="1" step="0.01" placeholder="7000" required>
                </div>

                <div class="lc-form-actions">
                    <button type="submit" class="lc-btn lc-btn-primary">Simpan Layanan</button>
                    <a href="<?= e(app_url('layanan/index.php')) ?>" class="lc-btn lc-btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php render_footer(); ?>
