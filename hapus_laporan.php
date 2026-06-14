<?php
// =============================================================================
// FILE: hapus_laporan.php
// OPERASI CRUD: DELETE — Menghapus laporan berdasarkan ID
// DIPANGGIL OLEH: app.js saat tombol "Hapus" dikonfirmasi ($.ajax POST)
// MEMBUTUHKAN: koneksi.php
// =============================================================================

require_once 'koneksi.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Metode tidak diizinkan.']);
    exit;
}

$id = intval($_POST['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'ID tidak valid.']);
    exit;
}

try {
    // --- Ambil data file yang terkait sebelum dihapus ---
    $stmt = $pdo->prepare("SELECT foto_bukti, ttd_korban FROM laporan_kecelakaan WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();

    if (!$row) {
        echo json_encode(['status' => 'error', 'message' => 'Data tidak ditemukan.']);
        exit;
    }

    // --- Hapus file fisik terkait (foto bukti & TTD) ---
    $upload_dir  = __DIR__ . '/uploads/';
    $foto_files  = json_decode($row['foto_bukti'] ?? '[]', true) ?: [];
    foreach ($foto_files as $file) {
        $path = $upload_dir . $file;
        if (file_exists($path)) unlink($path);
    }
    if (!empty($row['ttd_korban'])) {
        $ttd_path = $upload_dir . $row['ttd_korban'];
        if (file_exists($ttd_path)) unlink($ttd_path);
    }

    // --- Query DELETE: Hapus baris dari database ---
    $stmt = $pdo->prepare("DELETE FROM laporan_kecelakaan WHERE id = :id");
    $stmt->execute([':id' => $id]);

    echo json_encode([
        'status'  => 'success',
        'message' => 'Laporan berhasil dihapus.',
        'id'      => $id,
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Gagal menghapus data: ' . $e->getMessage()]);
}