<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';

/**
 * Konfigurasi Database Terpusat (Default XAMPP / Laragon)
 * Ubah nilai di bawah ini jika konfigurasi MySQL lokal Anda berbeda.
 */
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'db_laundrycrafty');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

function get_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        error_log('[LaundryCrafty DB Error] ' . $e->getMessage());
        render_db_error_page();
        exit;
    }
}

function render_db_error_page(): void
{
    http_response_code(503);
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Koneksi Database Bermasalah — <?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></title>
        <style>
            body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #F8FAFC; color: #0F172A; display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 24px; }
            .box { max-width: 480px; width: 100%; background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 10px; padding: 32px; }
            h1 { font-size: 1.25rem; margin: 0 0 12px; }
            p { color: #475569; font-size: 0.9375rem; line-height: 1.6; margin: 0 0 16px; }
            ul { color: #475569; font-size: 0.875rem; line-height: 1.7; padding-left: 20px; margin: 0 0 20px; }
            code { background: #F1F5F9; padding: 2px 6px; border-radius: 4px; font-size: 0.85em; color: #0F172A; }
            a { display: inline-block; background: #2563EB; color: #FFFFFF; text-decoration: none; padding: 9px 16px; border-radius: 6px; font-size: 0.875rem; font-weight: 500; }
        </style>
    </head>
    <body>
        <div class="box">
            <h1>Koneksi Database Tidak Tersedia</h1>
            <p>Aplikasi tidak dapat terhubung ke database MySQL. Pastikan layanan database berjalan dan konfigurasi sudah sesuai.</p>
            <ul>
                <li>Aktifkan modul <strong>MySQL</strong> pada XAMPP / Laragon.</li>
                <li>Pastikan database <code>db_laundrycrafty</code> sudah dibuat dan di-import dari <code>database/db_laundrycrafty.sql</code>.</li>
                <li>Periksa kredensial pada <code>config/database.php</code>.</li>
            </ul>
            <a href="<?= htmlspecialchars(app_url(''), ENT_QUOTES, 'UTF-8') ?>">Coba Muat Ulang</a>
        </div>
    </body>
    </html>
    <?php
}
