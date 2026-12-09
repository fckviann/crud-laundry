<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

start_secure_session();
$pdo = get_db();

$stmt = $pdo->query("SELECT role, COUNT(*) AS total FROM users GROUP BY role");
$roleCounts = ['admin' => 0, 'kasir' => 0];
foreach ($stmt->fetchAll() as $row) {
    $roleCounts[$row['role']] = (int)$row['total'];
}

$isSetupComplete = $roleCounts['admin'] > 0 && $roleCounts['kasir'] > 0;
$errors = [];
$successMessage = '';

$adminUsername = trim((string)($_POST['admin_username'] ?? 'admin'));
$kasirUsername = trim((string)($_POST['kasir_username'] ?? 'kasir'));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isSetupComplete) {
    if (!verify_csrf()) {
        $errors[] = 'Token keamanan tidak valid. Muat ulang halaman dan coba lagi.';
    } else {
        $mode = (string)($_POST['mode'] ?? 'custom');
        if ($mode === 'default') {
            $adminUsername = 'admin';
            $adminPassword = 'admin123';
            $kasirUsername = 'kasir';
            $kasirPassword = 'kasir123';
        } else {
            $adminPassword = (string)($_POST['admin_password'] ?? '');
            $kasirPassword = (string)($_POST['kasir_password'] ?? '');
        }

        if ($roleCounts['admin'] === 0) {
            if ($adminUsername === '' || !preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $adminUsername)) {
                $errors[] = 'Username Admin harus 3–50 karakter (huruf, angka, titik, garis bawah, atau strip).';
            }
            if (strlen($adminPassword) < 6) {
                $errors[] = 'Password Admin minimal 6 karakter.';
            }
        }

        if ($roleCounts['kasir'] === 0) {
            if ($kasirUsername === '' || !preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $kasirUsername)) {
                $errors[] = 'Username Kasir harus 3–50 karakter (huruf, angka, titik, garis bawah, atau strip).';
            }
            if (strlen($kasirPassword) < 6) {
                $errors[] = 'Password Kasir minimal 6 karakter.';
            }
        }

        if ($roleCounts['admin'] === 0 && $roleCounts['kasir'] === 0 && strtolower($adminUsername) === strtolower($kasirUsername)) {
            $errors[] = 'Username Admin dan Kasir tidak boleh sama.';
        }

        if (empty($errors)) {
            try {
                $pdo->beginTransaction();
                $insert = $pdo->prepare(
                    'INSERT INTO users (username, password, role) VALUES (:username, :password, :role)'
                );

                if ($roleCounts['admin'] === 0) {
                    $insert->execute([
                        ':username' => $adminUsername,
                        ':password' => password_hash($adminPassword, PASSWORD_DEFAULT),
                        ':role'     => 'admin',
                    ]);
                }

                if ($roleCounts['kasir'] === 0) {
                    $insert->execute([
                        ':username' => $kasirUsername,
                        ':password' => password_hash($kasirPassword, PASSWORD_DEFAULT),
                        ':role'     => 'kasir',
                    ]);
                }

                $pdo->commit();
                $isSetupComplete = true;
                $successMessage = 'Akun awal Admin dan Kasir berhasil dibuat dengan password terenkripsi (password_hash).';
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('[LaundryCrafty Setup Error] ' . $e->getMessage());
                if ((int)$e->getCode() === 23000) {
                    $errors[] = 'Username sudah terdaftar. Gunakan username lain.';
                } else {
                    $errors[] = 'Gagal menyimpan akun awal. Periksa struktur database Anda.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Akun Awal — <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(app_url('assets/css/app.css')) ?>">
</head>
<body class="lc-auth-body">
    <div class="lc-auth-card" style="max-width:500px;">
        <div class="lc-auth-brand">
            <span class="lc-brand-mark">LC</span>
            <span class="lc-auth-brand-name"><?= e(APP_NAME) ?></span>
        </div>

        <h1 class="lc-auth-title">Setup Akun Awal</h1>

        <?php if ($successMessage !== ''): ?>
            <div class="lc-alert lc-alert-success">
                <span><?= e($successMessage) ?></span>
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

        <?php if ($isSetupComplete): ?>
            <p class="lc-muted" style="margin-bottom:20px;">
                Akun <strong>Admin</strong> dan <strong>Kasir</strong> sudah tersedia di database. Halaman setup dikunci secara otomatis untuk menjaga keamanan.
            </p>
            <a href="<?= e(app_url('auth/login.php')) ?>" class="lc-btn lc-btn-primary lc-btn-block">Lanjut ke Halaman Login</a>
        <?php else: ?>
            <p class="lc-muted" style="margin-bottom:20px;">
                Buat akun awal Admin dan Kasir. Password akan disimpan secara aman menggunakan <code>password_hash()</code>.
            </p>

            <form method="post" action="" class="lc-form" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="mode" value="custom">

                <?php if ($roleCounts['admin'] === 0): ?>
                    <div class="lc-form-section-label">Akun Admin</div>
                    <div class="lc-form-row">
                        <div class="lc-field">
                            <label for="admin_username">Username Admin</label>
                            <input type="text" id="admin_username" name="admin_username" value="<?= e($adminUsername) ?>" required>
                        </div>
                        <div class="lc-field">
                            <label for="admin_password">Password Admin</label>
                            <input type="password" id="admin_password" name="admin_password" minlength="6" placeholder="Min. 6 karakter" required>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($roleCounts['kasir'] === 0): ?>
                    <div class="lc-form-section-label">Akun Kasir</div>
                    <div class="lc-form-row">
                        <div class="lc-field">
                            <label for="kasir_username">Username Kasir</label>
                            <input type="text" id="kasir_username" name="kasir_username" value="<?= e($kasirUsername) ?>" required>
                        </div>
                        <div class="lc-field">
                            <label for="kasir_password">Password Kasir</label>
                            <input type="password" id="kasir_password" name="kasir_password" minlength="6" placeholder="Min. 6 karakter" required>
                        </div>
                    </div>
                <?php endif; ?>

                <button type="submit" class="lc-btn lc-btn-primary lc-btn-block">Simpan Akun Awal</button>
            </form>

            <div class="lc-divider"><span>atau</span></div>

            <form method="post" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="mode" value="default">
                <button type="submit" class="lc-btn lc-btn-secondary lc-btn-block">
                    Gunakan Kredensial Default (admin/admin123 &amp; kasir/kasir123)
                </button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
