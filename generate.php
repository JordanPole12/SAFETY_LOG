<?php
// ================================================================
// generate_hash.php — Buat akun default E-SafetyLog
// JALANKAN SEKALI di browser, lalu HAPUS file ini!
// URL: http://localhost/e-safetylog/generate_hash.php
// ================================================================
require_once 'koneksi.php';

$users = [
    ['admin',   'Admin@123',   'Administrator K3', 'admin'],
    ['officer', 'Officer@123', 'Safety Officer',   'officer'],
];

$inserted = 0;
$skipped  = 0;

foreach ($users as [$username, $password, $nama, $role]) {
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $stmt = $pdo->prepare(
        "INSERT IGNORE INTO users (username, password, nama, role) VALUES (:u, :p, :n, :r)"
    );
    $stmt->execute([':u'=>$username, ':p'=>$hash, ':n'=>$nama, ':r'=>$role]);
    if ($stmt->rowCount()) $inserted++;
    else $skipped++;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Generate Akun — E-SafetyLog</title>
<style>
body{font-family:Segoe UI,sans-serif;background:#eef2f7;display:flex;align-items:center;
     justify-content:center;min-height:100vh;margin:0}
.box{background:#fff;border-radius:12px;padding:32px 40px;box-shadow:0 4px 20px rgba(0,0,0,.1);max-width:500px;width:100%}
h2{color:#1a2535;margin-top:0}
.ok{background:#dcfce7;color:#14532d;border:1px solid #86efac;padding:10px 16px;border-radius:8px;margin:8px 0}
.skip{background:#fef9c3;color:#713f12;border:1px solid #fde047;padding:10px 16px;border-radius:8px;margin:8px 0}
table{width:100%;border-collapse:collapse;margin-top:16px}
th,td{padding:8px 12px;text-align:left;border-bottom:1px solid #dce3ed;font-size:.88rem}
th{background:#f8fafc;font-weight:700;color:#6b7a99}
.warn{background:#fff1f2;border:1px solid #fecdd3;color:#9f1239;padding:12px 16px;
      border-radius:8px;margin-top:20px;font-size:.85rem}
a.btn{display:inline-block;margin-top:16px;padding:10px 22px;background:#1a2535;color:#fff;
      border-radius:8px;text-decoration:none;font-weight:700;font-size:.88rem}
</style>
</head>
<body>
<div class="box">
  <h2>🔐 Setup Akun E-SafetyLog</h2>
  <?php if ($inserted > 0): ?>
  <div class="ok">✅ <?= $inserted ?> akun berhasil dibuat.</div>
  <?php endif; ?>
  <?php if ($skipped > 0): ?>
  <div class="skip">⚠️ <?= $skipped ?> akun sudah ada (dilewati).</div>
  <?php endif; ?>

  <table>
    <tr><th>Username</th><th>Password</th><th>Role</th></tr>
    <tr><td><strong>admin</strong></td><td>Admin@123</td><td>Admin</td></tr>
    <tr><td><strong>officer</strong></td><td>Officer@123</td><td>Officer</td></tr>
  </table>

  <div class="warn">
    ⚠️ <strong>Keamanan:</strong> Segera hapus file <code>generate_hash.php</code> ini
    setelah akun berhasil dibuat!
  </div>

  <a class="btn" href="login.php">→ Ke Halaman Login</a>
</div>
</body>
</html>