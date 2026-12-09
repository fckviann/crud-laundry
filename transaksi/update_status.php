<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/business.php';

require_role(['admin', 'kasir']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('transaksi/index.php');
}

$redirectTo = trim((string)($_POST['redirect_to'] ?? 'transaksi/index.php'));
// Cegah open redirect: hanya izinkan path internal relatif
if ($redirectTo === '' || str_starts_with($redirectTo, 'http://') || str_starts_with($redirectTo, 'https://') || str_starts_with($redirectTo, '//')) {
    $redirectTo = 'transaksi/index.php';
}

require_valid_csrf($redirectTo);

$id = (int)($_POST['id_transaksi'] ?? 0);
$nextStatus = trim((string)($_POST['next_status'] ?? ''));

if ($id <= 0) {
    set_flash('danger', 'ID transaksi tidak valid.');
    redirect($redirectTo);
}

$pdo = get_db();

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT id_transaksi, kode_nota, status FROM transaksi WHERE id_transaksi = :id LIMIT 1 FOR UPDATE');
    $stmt->execute([':id' => $id]);
    $trx = $stmt->fetch();

    if (!$trx) {
        $pdo->rollBack();
        set_flash('danger', 'Transaksi tidak ditemukan.');
        redirect($redirectTo);
    }

    $currentStatus = (string)$trx['status'];

    if ($currentStatus === 'Sudah Diambil') {
        $pdo->rollBack();
        set_flash('warning', 'Transaksi ' . $trx['kode_nota'] . ' sudah berstatus Sudah Diambil dan tidak dapat diubah lagi.');
        redirect($redirectTo);
    }

    if (!can_transition_status($currentStatus, $nextStatus)) {
        $pdo->rollBack();
        $expected = allowed_next_status($currentStatus) ?? '-';
        set_flash(
            'danger',
            'Perubahan status tidak valid. Alur yang diizinkan dari ' . $currentStatus . ' adalah ' . $expected . '.'
        );
        redirect($redirectTo);
    }

    $upd = $pdo->prepare('UPDATE transaksi SET status = :status WHERE id_transaksi = :id');
    $upd->execute([
        ':status' => $nextStatus,
        ':id'     => $id,
    ]);

    $pdo->commit();
    set_flash('success', 'Status nota ' . $trx['kode_nota'] . ' berhasil diperbarui menjadi ' . $nextStatus . '.');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[LaundryCrafty Update Status] ' . $e->getMessage());
    set_flash('danger', 'Gagal memperbarui status cucian.');
}

redirect($redirectTo);
