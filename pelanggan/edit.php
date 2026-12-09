<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';
require_once __DIR__ . '/../includes/layout.php';

require_role(['admin']);
$pdo = get_db();

$id = (int)($_GET['id'] ?? $_POST['id_pelanggan'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'Data pelanggan tidak ditemukan.');
    redirect('pelanggan/index.php');
}

$stmt = $pdo->prepare('SELECT * FROM pelanggan WHERE id_pelanggan = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$pelanggan = $stmt->fetch();

if (!$pelanggan) {
    set_flash('danger', 'Data pelanggan tidak ditemukan.');
    redirect('pelanggan/index.php');
}

$errors = [];
$nama = (string)$pelanggan['nama'];
$noHp = (string)$pelanggan['no_hp'];
$alamat = (string)($pelanggan['alamat'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('pelanggan/edit.php?id=' . $id);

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
        $errors[] = 'Format nomor HP tidak valid.';
    }

    if (empty($errors)) {
        $dupStmt = $pdo->prepare(
            'SELECT id_pelanggan, nama FROM pelanggan WHERE no_hp = :no_hp AND id_pelanggan <> :id LIMIT 1'
        );
        $dupStmt->execute([':no_hp' => $noHp, ':id' => $id]);
        $existing = $dupStmt->fetch();
        if ($existing) {
            $errors[] = 'Nomor HP tersebut sudah digunakan oleh pelanggan lain (' . $existing['nama'] . ').';
        }
    }

    if (empty($errors)) {
        try {
            $upd = $pdo->prepare(
                'UPDATE pelanggan SET nama = :nama, alamat = :alamat, no_hp = :no_hp WHERE id_pelanggan = :id'
            );
            $upd->execute([
                ':nama'   => $nama,
                ':alamat' => $alamat !== '' ? $alamat : null,
                ':no_hp'  => $noHp,
                ':id'     => $id,
            ]);
            set_flash('success', 'Data pelanggan berhasil diperbarui.');
            redirect('pelanggan/detail.php?id=' . $id);
        } catch (PDOException $e) {
            error_log('[LaundryCrafty Pelanggan Edit] ' . $e->getMessage());
            $errors[] = 'Gagal memperbarui data pelanggan.';
        }
    }
}

render_header('Edit Pelanggan', 'pelanggan');
?>

<div class="lc-form-container">
    <div class="lc-panel">
        <div class="lc-panel-head">
            <h2 class="lc-panel-title">Edit Data Pelanggan</h2>
            <a href="<?= e(app_url('pelanggan/detail.php?id=' . $id)) ?>" class="lc-link">Kembali</a>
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
                <input type="hidden" name="id_pelanggan" value="<?= $id ?>">

                <div class="lc-field">
                    <label for="nama">Nama Lengkap <span class="lc-req">*</span></label>
                    <input type="text" id="nama" name="nama" value="<?= e($nama) ?>" maxlength="100" required>
                </div>

                <div class="lc-field">
                    <label for="no_hp">Nomor HP <span class="lc-req">*</span></label>
                    <input type="tel" id="no_hp" name="no_hp" value="<?= e($noHp) ?>" maxlength="20" required>
                </div>

                <div class="lc-field">
                    <label for="alamat">Alamat</label>
                    <textarea id="alamat" name="alamat" rows="3"><?= e($alamat) ?></textarea>
                </div>

                <div class="lc-form-actions">
                    <button type="submit" class="lc-btn lc-btn-primary">Simpan Perubahan</button>
                    <a href="<?= e(app_url('pelanggan/detail.php?id=' . $id)) ?>" class="lc-btn lc-btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php render_footer(); ?>
