<?php
// ================================================================
// ambil_laporan.php — CRUD: READ
// GET ?id=N  → satu laporan
// GET        → semua laporan (terbaru dulu)
// ================================================================
require_once 'koneksi.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    exit(json_encode(['status' => 'error', 'message' => 'Method not allowed']));
}

try {
    if (!empty($_GET['id'])) {
        $stmt = $pdo->prepare("SELECT * FROM laporan_kecelakaan WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => (int)$_GET['id']]);
    } else {
        $stmt = $pdo->query("SELECT * FROM laporan_kecelakaan ORDER BY created_at DESC");
    }
    $rows = $stmt->fetchAll();

    // Decode JSON foto_bukti menjadi array
    foreach ($rows as &$r) {
        $r['foto_bukti'] = json_decode($r['foto_bukti'] ?? '[]', true) ?: [];
    }
    unset($r);

    echo json_encode(['status' => 'success', 'total' => count($rows), 'data' => $rows]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'DB error: ' . $e->getMessage()]);
}