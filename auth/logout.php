<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    start_secure_session();
    require_valid_csrf('index.php');
    logout_user();
    start_secure_session();
    session_regenerate_id(true);
    set_flash('success', 'Anda telah berhasil keluar dari sistem.');
    redirect('auth/login.php');
}

redirect('index.php');
