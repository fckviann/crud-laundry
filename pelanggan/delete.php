<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pelanggan/index.php');
}

require_valid_csrf('pelanggan/index.php');

$id = (int)($_POST['id_pelanggan'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'ID pelanggan tidak valid.');
    redirect('pelanggan/index.php');
}

$pdo = get_db();

$checkStmt = $pdo->prepare('SELECT COUNT(*) FROM transaksi WHERE id_pelanggan = :id');
$checkStmt->execute([':id' => $id]);
$trxCount = (int)$checkStmt->fetchColumn();

if ($trxCount > 0) {
    set_flash(
        'warning',
        'Pelanggan tidak dapat dihapus karena memiliki ' . $trxCount . ' riwayat transaksi. Histori transaksi harus tetap terjaga.'
    );
    redirect('pelanggan/index.php');
}

try {
    $del = $pdo->prepare('DELETE FROM pelanggan WHERE id_pelanggan = :id');
    $del->execute([':id' => $id]);
    if ($del->rowCount() > 0) {
        set_flash('success', 'Data pelanggan berhasil dihapus.');
    } else {
        set_flash('warning', 'Data pelanggan tidak ditemukan.');
    }
} catch (PDOException $e) {
    error_log('[LaundryCrafty Pelanggan Delete] ' . $e->getMessage());
    set_flash('danger', 'Pelanggan tidak dapat dihapus karena masih terkait dengan histori transaksi.');
}

redirect('pelanggan/index.php');
