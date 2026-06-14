<?php
// ================================================================
// koneksi.php — Koneksi PDO MySQL untuk Laragon
// Digunakan oleh semua file PHP backend
// ================================================================

// Laragon default: host=localhost, port=3306, user=root, pass=''
$host   = 'localhost';
$port   = '3306';
$dbname = 'p3k_db';
$user   = 'root';
$pass   = '';   // Laragon default: kosong. Ganti jika Anda set password MySQL.

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    header('Content-Type: application/json');
    http_response_code(500);
    die(json_encode([
        'status'  => 'error',
        'message' => 'Koneksi DB gagal: ' . $e->getMessage() .
                     ' | Pastikan Laragon aktif dan database "laporan_db" sudah dibuat.'
    ]));
}