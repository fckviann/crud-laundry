<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('layanan/index.php');
}

require_valid_csrf('layanan/index.php');

$id = (int)($_POST['id_layanan'] ?? 0);
$action = (string)($_POST['action'] ?? 'toggle');

if ($id <= 0) {
    set_flash('danger', 'ID layanan tidak valid.');
    redirect('layanan/index.php');
}

$pdo = get_db();
$stmt = $pdo->prepare('SELECT id_layanan, nama_layanan, status_aktif FROM layanan WHERE id_layanan = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$layanan = $stmt->fetch();

if (!$layanan) {
    set_flash('danger', 'Layanan tidak ditemukan.');
    redirect('layanan/index.php');
}

if ($action === 'delete') {
    $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM transaksi WHERE id_layanan = :id');
    $cntStmt->execute([':id' => $id]);
    $usedCount = (int)$cntStmt->fetchColumn();

    if ($usedCount > 0) {
        set_flash('warning', 'Layanan sudah digunakan pada ' . $usedCount . ' transaksi. Nonaktifkan layanan alih-alih menghapusnya.');
        redirect('layanan/index.php');
    }

    try {
        $del = $pdo->prepare('DELETE FROM layanan WHERE id_layanan = :id');
        $del->execute([':id' => $id]);
        set_flash('success', 'Layanan "' . $layanan['nama_layanan'] . '" berhasil dihapus.');
    } catch (PDOException $e) {
        error_log('[LaundryCrafty Layanan Delete] ' . $e->getMessage());
        set_flash('danger', 'Gagal menghapus layanan.');
    }
    redirect('layanan/index.php');
}

// Toggle aktif/nonaktif
$newStatus = (int)$layanan['status_aktif'] === 1 ? 0 : 1;
$upd = $pdo->prepare('UPDATE layanan SET status_aktif = :status WHERE id_layanan = :id');
$upd->execute([':status' => $newStatus, ':id' => $id]);

$label = $newStatus === 1 ? 'diaktifkan' : 'dinonaktifkan';
set_flash('success', 'Layanan "' . $layanan['nama_layanan'] . '" berhasil ' . $label . '.');
redirect('layanan/index.php');
