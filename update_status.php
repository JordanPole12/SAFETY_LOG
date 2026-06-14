<?php
// =============================================================================
// FILE: update_status.php
// OPERASI CRUD: UPDATE — Mengubah status investigasi laporan
// DIPANGGIL OLEH: app.js saat tombol "Ubah Status" diklik ($.ajax POST)
// MEMBUTUHKAN: koneksi.php
// =============================================================================

require_once 'koneksi.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Metode tidak diizinkan.']);
    exit;
}

$id         = intval($_POST['id']     ?? 0);
$new_status = trim($_POST['status']   ?? '');

// Validasi input
$allowed_statuses = ['Sedang Diinvestigasi', 'Selesai Ditangani', 'Ditutup'];
if ($id <= 0 || !in_array($new_status, $allowed_statuses)) {
    echo json_encode(['status' => 'error', 'message' => 'Data tidak valid.']);
    exit;
}

try {
    // --- Query UPDATE: Ubah kolom status berdasarkan ID ---
    $stmt = $pdo->prepare("UPDATE laporan_kecelakaan SET status = :status WHERE id = :id");
    $stmt->execute([':status' => $new_status, ':id' => $id]);

    if ($stmt->rowCount() === 0) {
        echo json_encode(['status' => 'error', 'message' => 'Data tidak ditemukan atau status tidak berubah.']);
        exit;
    }

    echo json_encode([
        'status'     => 'success',
        'message'    => 'Status laporan berhasil diperbarui.',
        'id'         => $id,
        'new_status' => $new_status,
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Gagal memperbarui data: ' . $e->getMessage()]);
}