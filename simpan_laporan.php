<?php
// ================================================================
// simpan_laporan.php — CRUD: CREATE
// Dipanggil: app.js via $.ajax POST (FormData multipart)
// ================================================================
require_once 'koneksi.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['status' => 'error', 'message' => 'Method not allowed']));
}

// 1. Ambil & sanitasi input
$nama_pelapor  = trim($_POST['nama_pelapor']      ?? '');
$nim_nip       = trim($_POST['nim_nip']           ?? '');
$nama_korban   = trim($_POST['nama_korban']        ?? '');
$lokasi        = trim($_POST['lokasi_kejadian']    ?? '');
$tgl           = trim($_POST['tanggal_kejadian']   ?? '');
$waktu         = trim($_POST['waktu_kejadian']     ?? '');
$tingkat       = trim($_POST['tingkat_keparahan']  ?? '');
$kronologi     = trim($_POST['kronologi']          ?? '');
$tindakan      = trim($_POST['tindakan_awal']      ?? '');
$ttd_base64    = $_POST['ttd_korban']              ?? '';

// 2. Validasi wajib
foreach (['nama_pelapor'=>$nama_pelapor,'nim_nip'=>$nim_nip,'nama_korban'=>$nama_korban,
          'lokasi'=>$lokasi,'tgl'=>$tgl,'waktu'=>$waktu,'tingkat'=>$tingkat,
          'kronologi'=>$kronologi,'tindakan'=>$tindakan] as $k => $v) {
    if ($v === '') exit(json_encode(['status'=>'error','message'=>"Field $k tidak boleh kosong."]));
}
if (!in_array($tingkat, ['Low','Medium','High'])) {
    exit(json_encode(['status'=>'error','message'=>'Tingkat keparahan tidak valid.']));
}

// 3. Kode laporan unik
$kode = 'INC-' . date('Ymd') . '-' . rand(100, 999);

// 4. Folder upload — buat jika belum ada
$upload_dir = __DIR__ . '/uploads/';
if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

// 5. Upload multiple foto bukti
$uploaded = [];
if (!empty($_FILES['foto_bukti']['name'][0])) {
    $allow = ['image/jpeg','image/png','image/gif','image/webp'];
    foreach ($_FILES['foto_bukti']['name'] as $i => $name) {
        if ($_FILES['foto_bukti']['error'][$i] !== UPLOAD_ERR_OK) continue;
        $tmp  = $_FILES['foto_bukti']['tmp_name'][$i];
        $mime = mime_content_type($tmp);
        if (!in_array($mime, $allow)) continue;
        if ($_FILES['foto_bukti']['size'][$i] > 5 * 1024 * 1024) continue;
        $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $fn   = 'foto_' . uniqid() . '.' . $ext;
        if (move_uploaded_file($tmp, $upload_dir . $fn)) $uploaded[] = $fn;
    }
}

// 6. Simpan TTD base64 → file PNG
$ttd_file = '';
if (!empty($ttd_base64)) {
    $parts = explode(',', $ttd_base64, 2);
    if (isset($parts[1])) {
        $bin = base64_decode($parts[1]);
        if ($bin && strlen($bin) > 100) {
            $ttd_file = 'ttd_' . uniqid() . '.png';
            file_put_contents($upload_dir . $ttd_file, $bin);
        }
    }
}

// 7. INSERT ke database
try {
    $sql = "INSERT INTO laporan_kecelakaan
              (kode_laporan,nama_pelapor,nim_nip,nama_korban,lokasi_kejadian,
               tanggal_kejadian,waktu_kejadian,tingkat_keparahan,kronologi,
               tindakan_awal,foto_bukti,ttd_korban,status)
            VALUES
              (:kode,:pelapor,:nim,:korban,:lokasi,
               :tgl,:waktu,:tingkat,:kronologi,
               :tindakan,:foto,:ttd,'Sedang Diinvestigasi')";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':kode'      => $kode,
        ':pelapor'   => $nama_pelapor,
        ':nim'       => $nim_nip,
        ':korban'    => $nama_korban,
        ':lokasi'    => $lokasi,
        ':tgl'       => $tgl,
        ':waktu'     => $waktu,
        ':tingkat'   => $tingkat,
        ':kronologi' => $kronologi,
        ':tindakan'  => $tindakan,
        ':foto'      => json_encode($uploaded),
        ':ttd'       => $ttd_file,
    ]);

    echo json_encode([
        'status'  => 'success',
        'message' => 'Laporan berhasil disimpan.',
        'data'    => [
            'id'                => (int)$pdo->lastInsertId(),
            'kode_laporan'      => $kode,
            'nama_pelapor'      => $nama_pelapor,
            'nim_nip'           => $nim_nip,
            'nama_korban'       => $nama_korban,
            'lokasi_kejadian'   => $lokasi,
            'tanggal_kejadian'  => $tgl,
            'waktu_kejadian'    => $waktu,
            'tingkat_keparahan' => $tingkat,
            'status'            => 'Sedang Diinvestigasi',
            'foto_bukti'        => $uploaded,
            'ttd_korban'        => $ttd_file,
        ]
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'DB error: ' . $e->getMessage()]);
}