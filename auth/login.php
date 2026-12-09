<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    $u = current_user();
    redirect(dashboard_path_for_role($u['role']));
}

$pdo = get_db();
$userCount = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Sesi formulir tidak valid. Silakan coba lagi.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        $result = attempt_login($username, $password);
        if ($result['ok']) {
            redirect(dashboard_path_for_role($result['user']['role']));
        }
        $error = $result['error'];
    }
}

$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(app_url('assets/css/app.css')) ?>">
</head>
<body class="lc-auth-body">
    <div class="lc-auth-card">
        <div class="lc-auth-brand">
            <span class="lc-brand-mark">LC</span>
            <span class="lc-auth-brand-name"><?= e(APP_NAME) ?></span>
        </div>

        <h1 class="lc-auth-title">Masuk ke Sistem</h1>

        <?php if ($userCount === 0): ?>
            <div class="lc-alert lc-alert-warning">
                <div>
                    Belum ada akun terdaftar. Jalankan <a href="<?= e(app_url('setup.php')) ?>" style="font-weight:600;color:inherit;">setup akun awal</a> terlebih dahulu.
                </div>
            </div>
        <?php endif; ?>

        <?php foreach ($flashes as $flash): ?>
            <div class="lc-alert lc-alert-<?= e($flash['type']) ?>">
                <span><?= e($flash['message']) ?></span>
            </div>
        <?php endforeach; ?>

        <?php if ($error !== ''): ?>
            <div class="lc-alert lc-alert-danger">
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="post" action="" class="lc-form" autocomplete="on" novalidate>
            <?= csrf_field() ?>
            <div class="lc-field">
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    value="<?= e($username) ?>"
                    placeholder="Masukkan username"
                    autocomplete="username"
                    autofocus
                    required
                >
            </div>

            <div class="lc-field">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Masukkan password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit" class="lc-btn lc-btn-primary lc-btn-block">Masuk</button>
        </form>
    </div>
</body>
</html>
