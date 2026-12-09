<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

    $cookiePath = BASE_URL !== '' ? BASE_URL . '/' : '/';

    session_name('LAUNDRYCRAFTY_SESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => $cookiePath,
        'httponly' => true,
        'secure'   => $isHttps,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function current_user(): ?array
{
    start_secure_session();
    if (empty($_SESSION['user']) || !is_array($_SESSION['user'])) {
        return null;
    }
    $user = $_SESSION['user'];
    if (
        empty($user['id_user'])
        || empty($user['username'])
        || !in_array($user['role'] ?? '', ['admin', 'kasir'], true)
    ) {
        return null;
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && ($user['role'] ?? '') === 'admin';
}

function is_kasir(): bool
{
    $user = current_user();
    return $user !== null && ($user['role'] ?? '') === 'kasir';
}

function dashboard_path_for_role(string $role): string
{
    return $role === 'admin' ? 'admin/dashboard.php' : 'kasir/dashboard.php';
}

function attempt_login(string $username, string $password): array
{
    $username = trim($username);
    if ($username === '' || $password === '') {
        return ['ok' => false, 'error' => 'Username dan password wajib diisi.'];
    }

    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT id_user, username, password, role FROM users WHERE username = :username LIMIT 1');
    $stmt->execute([':username' => $username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string)$user['password'])) {
        return ['ok' => false, 'error' => 'Username atau password tidak sesuai.'];
    }

    start_secure_session();
    session_regenerate_id(true);

    $_SESSION['user'] = [
        'id_user'  => (int)$user['id_user'],
        'username' => (string)$user['username'],
        'role'     => (string)$user['role'],
    ];
    $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));

    return ['ok' => true, 'user' => $_SESSION['user']];
}

function logout_user(): void
{
    start_secure_session();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'] ?? '',
            (bool)$params['secure'],
            (bool)$params['httponly']
        );
    }
    session_destroy();
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        set_flash('warning', 'Silakan login terlebih dahulu untuk melanjutkan.');
        redirect('auth/login.php');
    }
    return $user;
}

function require_role(array $allowedRoles): array
{
    $user = require_login();
    if (!in_array($user['role'], $allowedRoles, true)) {
        http_response_code(403);
        render_forbidden_page($user);
        exit;
    }
    return $user;
}

function render_forbidden_page(array $user): void
{
    $homeUrl = app_url(dashboard_path_for_role($user['role']));
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Akses Ditolak — <?= e(APP_NAME) ?></title>
        <link rel="stylesheet" href="<?= e(app_url('assets/css/app.css')) ?>">
    </head>
    <body class="lc-auth-body">
        <div class="lc-auth-card" style="text-align:left;">
            <p class="lc-kicker">Error 403</p>
            <h1 class="lc-auth-title">Akses Tidak Diizinkan</h1>
            <p class="lc-muted" style="margin-bottom:24px;">
                Akun Anda (<strong><?= e($user['username']) ?></strong> — <?= e(ucfirst($user['role'])) ?>) tidak memiliki izin untuk mengakses halaman atau tindakan ini.
            </p>
            <a href="<?= e($homeUrl) ?>" class="lc-btn lc-btn-primary">Kembali ke Dashboard</a>
        </div>
    </body>
    </html>
    <?php
}
