<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';
require_once __DIR__ . '/../includes/layout.php';

require_role(['admin', 'kasir']);
$pdo = get_db();

$errors = [];
$nama = '';
$noHp = '';
$alamat = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('pelanggan/create.php');

    $nama = trim((string)($_POST['nama'] ?? ''));
    $noHpRaw = trim((string)($_POST['no_hp'] ?? ''));
    $noHp = normalize_phone($noHpRaw);
    $alamat = trim((string)($_POST['alamat'] ?? ''));

    if ($nama === '') {
        $errors[] = 'Nama pelanggan wajib diisi.';
    } elseif (mb_strlen($nama) > 100) {
        $errors[] = 'Nama pelanggan maksimal 100 karakter.';
    }

    if ($noHpRaw === '') {
        $errors[] = 'Nomor HP wajib diisi.';
    } elseif (!is_valid_phone($noHpRaw)) {
        $errors[] = 'Format nomor HP tidak valid (contoh: 081234567890).';
    }

    if (empty($errors)) {
        $dupStmt = $pdo->prepare('SELECT id_pelanggan, nama FROM pelanggan WHERE no_hp = :no_hp LIMIT 1');
        $dupStmt->execute([':no_hp' => $noHp]);
        $existing = $dupStmt->fetch();

        if ($existing) {
            $errors[] = 'Nomor HP tersebut sudah terdaftar atas nama ' . $existing['nama'] . '.';
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO pelanggan (nama, alamat, no_hp) VALUES (:nama, :alamat, :no_hp)'
            );
            $stmt->execute([
                ':nama'   => $nama,
                ':alamat' => $alamat !== '' ? $alamat : null,
                ':no_hp'  => $noHp,
            ]);
            set_flash('success', 'Pelanggan berhasil ditambahkan.');
            redirect('pelanggan/index.php');
        } catch (PDOException $e) {
            error_log('[LaundryCrafty Pelanggan Create] ' . $e->getMessage());
            $errors[] = 'Gagal menyimpan data pelanggan. Silakan coba lagi.';
        }
    }
}

render_header('Tambah Pelanggan', 'pelanggan');
?>

<div class="lc-form-container">
    <div class="lc-panel">
        <div class="lc-panel-head">
            <h2 class="lc-panel-title">Informasi Pelanggan</h2>
            <a href="<?= e(app_url('pelanggan/index.php')) ?>" class="lc-link">Kembali</a>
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
                    <label for="nama">Nama Lengkap <span class="lc-req">*</span></label>
                    <input type="text" id="nama" name="nama" value="<?= e($nama) ?>" maxlength="100" required autofocus>
                </div>

                <div class="lc-field">
                    <label for="no_hp">Nomor HP <span class="lc-req">*</span></label>
                    <input type="tel" id="no_hp" name="no_hp" value="<?= e($noHp) ?>" placeholder="081234567890" maxlength="20" required>
                    <small class="lc-hint">Gunakan nomor aktif yang dapat dihubungi (9–15 digit).</small>
                </div>

                <div class="lc-field">
                    <label for="alamat">Alamat</label>
                    <textarea id="alamat" name="alamat" rows="3" placeholder="Alamat lengkap (opsional)"><?= e($alamat) ?></textarea>
                </div>

                <div class="lc-form-actions">
                    <button type="submit" class="lc-btn lc-btn-primary">Simpan Pelanggan</button>
                    <a href="<?= e(app_url('pelanggan/index.php')) ?>" class="lc-btn lc-btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php render_footer(); ?>
