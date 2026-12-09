<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';
require_once __DIR__ . '/../includes/layout.php';

require_role(['admin']);
$pdo = get_db();

$id = (int)($_GET['id'] ?? $_POST['id_layanan'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'Layanan tidak ditemukan.');
    redirect('layanan/index.php');
}

$stmt = $pdo->prepare('SELECT * FROM layanan WHERE id_layanan = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$layanan = $stmt->fetch();

if (!$layanan) {
    set_flash('danger', 'Layanan tidak ditemukan.');
    redirect('layanan/index.php');
}

$errors = [];
$namaLayanan = (string)$layanan['nama_layanan'];
$hargaRaw = (string)((float)$layanan['harga_per_kg']);
$statusAktif = (int)$layanan['status_aktif'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('layanan/edit.php?id=' . $id);

    $namaLayanan = trim((string)($_POST['nama_layanan'] ?? ''));
    $hargaRaw = trim((string)($_POST['harga_per_kg'] ?? ''));
    $statusAktif = isset($_POST['status_aktif']) && $_POST['status_aktif'] === '1' ? 1 : 0;
    $hargaDecimal = parse_positive_decimal($hargaRaw, 10);

    if ($namaLayanan === '') {
        $errors[] = 'Nama layanan wajib diisi.';
    } elseif (mb_strlen($namaLayanan) > 100) {
        $errors[] = 'Nama layanan maksimal 100 karakter.';
    }

    if ($hargaDecimal === null) {
        $errors[] = 'Harga per kilogram harus lebih besar dari 0.';
    }

    if (empty($errors)) {
        $dup = $pdo->prepare(
            'SELECT id_layanan FROM layanan WHERE LOWER(nama_layanan) = LOWER(:nama) AND id_layanan <> :id LIMIT 1'
        );
        $dup->execute([':nama' => $namaLayanan, ':id' => $id]);
        if ($dup->fetch()) {
            $errors[] = 'Nama layanan tersebut sudah digunakan.';
        }
    }

    if (empty($errors)) {
        try {
            $upd = $pdo->prepare(
                'UPDATE layanan SET nama_layanan = :nama, harga_per_kg = :harga, status_aktif = :aktif WHERE id_layanan = :id'
            );
            $upd->execute([
                ':nama'  => $namaLayanan,
                ':harga' => $hargaDecimal,
                ':aktif' => $statusAktif,
                ':id'    => $id,
            ]);
            set_flash('success', 'Data layanan diperbarui. Perubahan harga hanya berlaku untuk transaksi baru.');
            redirect('layanan/index.php');
        } catch (PDOException $e) {
            error_log('[LaundryCrafty Layanan Edit] ' . $e->getMessage());
            $errors[] = 'Gagal memperbarui layanan.';
        }
    }
}

render_header('Edit Layanan', 'layanan');
?>

<div class="lc-form-container">
    <div class="lc-panel">
        <div class="lc-panel-head">
            <h2 class="lc-panel-title">Edit Layanan</h2>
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
                <input type="hidden" name="id_layanan" value="<?= $id ?>">

                <div class="lc-field">
                    <label for="nama_layanan">Nama Layanan <span class="lc-req">*</span></label>
                    <input type="text" id="nama_layanan" name="nama_layanan" value="<?= e($namaLayanan) ?>" maxlength="100" required>
                </div>

                <div class="lc-field">
                    <label for="harga_per_kg">Harga per Kilogram (Rp) <span class="lc-req">*</span></label>
                    <input type="number" id="harga_per_kg" name="harga_per_kg" value="<?= e($hargaRaw) ?>" min="1" step="0.01" required>
                    <small class="lc-hint">Perubahan harga tidak akan mengubah total transaksi yang sudah tercatat sebelumnya.</small>
                </div>

                <div class="lc-field">
                    <label for="status_aktif">Status Layanan</label>
                    <select id="status_aktif" name="status_aktif">
                        <option value="1"<?= $statusAktif === 1 ? ' selected' : '' ?>>Aktif (dapat dipilih pada transaksi baru)</option>
                        <option value="0"<?= $statusAktif === 0 ? ' selected' : '' ?>>Nonaktif (disembunyikan dari transaksi baru)</option>
                    </select>
                </div>

                <div class="lc-form-actions">
                    <button type="submit" class="lc-btn lc-btn-primary">Simpan Perubahan</button>
                    <a href="<?= e(app_url('layanan/index.php')) ?>" class="lc-btn lc-btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php render_footer(); ?>
