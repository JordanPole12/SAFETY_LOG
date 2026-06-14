<?php
// ================================================================
// export_pdf.php — Export laporan ke PDF
// Tidak memerlukan Composer / library tambahan.
// Menghasilkan halaman HTML yang langsung trigger print dialog
// (Print → Save as PDF). Tampil rapi di kertas A4 landscape.
// URL: http://localhost/e-safetylog/export_pdf.php
// ================================================================
require_once 'auth.php';
require_once 'koneksi.php';

// ---- Ambil semua data ----
$stmt = $pdo->query("SELECT * FROM laporan_kecelakaan ORDER BY created_at DESC");
$rows = $stmt->fetchAll();

// ---- Statistik ----
$totalLaporan = count($rows);
$totalInv     = count(array_filter($rows, fn($r) => $r['status'] === 'Sedang Diinvestigasi'));
$totalSelesai = count(array_filter($rows, fn($r) => $r['status'] === 'Selesai Ditangani'));
$totalDitutup = count(array_filter($rows, fn($r) => $r['status'] === 'Ditutup'));
$totalHigh    = count(array_filter($rows, fn($r) => $r['tingkat_keparahan'] === 'High'));
$totalMedium  = count(array_filter($rows, fn($r) => $r['tingkat_keparahan'] === 'Medium'));
$totalLow     = count(array_filter($rows, fn($r) => $r['tingkat_keparahan'] === 'Low'));

$tglCetak = date('d F Y, H:i') . ' WIB';

// ---- Helper ----
function e(string $v): string {
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}
function fmtTgl(?string $tgl): string {
    if (!$tgl) return '-';
    $bulan = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $d = explode('-', $tgl);
    return (count($d) === 3)
        ? (int)$d[2] . ' ' . ($bulan[(int)$d[1]] ?? '-') . ' ' . $d[0]
        : $tgl;
}
function badgeTingkat(string $v): string {
    $map = [
        'High'   => ['bg:#fee2e2;color:#9b1c1c;border:1px solid #fca5a5', '🔴 High'],
        'Medium' => ['bg:#fef3c7;color:#92400e;border:1px solid #fde68a', '🟡 Medium'],
        'Low'    => ['bg:#dcfce7;color:#15803d;border:1px solid #86efac', '🟢 Low'],
    ];
    [$style, $label] = $map[$v] ?? ['bg:#f1f5f9;color:#475569', $v];
    $style = str_replace('bg:', 'background:', $style);
    return '<span style="' . $style . ';padding:2px 8px;border-radius:20px;font-size:.72rem;font-weight:700">'
         . $label . '</span>';
}
function badgeStatus(string $v): string {
    $map = [
        'Sedang Diinvestigasi' => 'background:#fef9c3;color:#713f12;border:1px solid #fde047',
        'Selesai Ditangani'    => 'background:#dcfce7;color:#14532d;border:1px solid #86efac',
        'Ditutup'              => 'background:#f1f5f9;color:#475569;border:1px solid #cbd5e1',
    ];
    $style = $map[$v] ?? 'background:#f1f5f9;color:#475569';
    return '<span style="' . $style . ';padding:2px 8px;border-radius:20px;font-size:.72rem;font-weight:700">'
         . e($v) . '</span>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Export PDF — Log Investigasi K3</title>
<style>
/* ========== Base ========== */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

@page {
  size: A4 landscape;
  margin: 10mm 12mm;
}

body {
  font-family: 'Segoe UI', Arial, sans-serif;
  font-size: 9pt;
  color: #1a2535;
  background: #fff;
}

/* ========== Header Laporan ========== */
.report-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  border-bottom: 3px solid #c0392b;
  padding-bottom: 8px;
  margin-bottom: 10px;
}
.report-header .logo-area {
  display: flex;
  align-items: center;
  gap: 10px;
}
.report-header .shield {
  font-size: 2rem;
  line-height: 1;
}
.report-header h1 {
  font-size: 14pt;
  font-weight: 800;
  color: #c0392b;
  letter-spacing: .3px;
}
.report-header h2 {
  font-size: 9pt;
  font-weight: 400;
  color: #6b7a99;
  margin-top: 2px;
}
.report-header .meta {
  text-align: right;
  font-size: 8pt;
  color: #6b7a99;
  line-height: 1.7;
}
.report-header .meta strong {
  color: #1a2535;
}

/* ========== Statistik ========== */
.stat-row {
  display: flex;
  gap: 8px;
  margin-bottom: 12px;
}
.stat-box {
  flex: 1;
  border: 1px solid #dce3ed;
  border-radius: 6px;
  padding: 6px 10px;
  text-align: center;
}
.stat-box .angka {
  font-size: 15pt;
  font-weight: 800;
  line-height: 1.1;
  color: #e74c3c;
}
.stat-box.inv   .angka { color: #d97706; }
.stat-box.sel   .angka { color: #27ae60; }
.stat-box.tut   .angka { color: #475569; }
.stat-box.high  .angka { color: #9b1c1c; }
.stat-box.med   .angka { color: #92400e; }
.stat-box.low   .angka { color: #15803d; }
.stat-box .lbl {
  font-size: 7pt;
  color: #6b7a99;
  text-transform: uppercase;
  letter-spacing: .3px;
  margin-top: 2px;
}

/* ========== Tabel ========== */
table.main-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 8pt;
  table-layout: fixed;
}
table.main-table thead th {
  background: #1a2535;
  color: #fff;
  padding: 6px 5px;
  text-align: center;
  font-size: 7.5pt;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: .3px;
  border: 1px solid #243044;
}
table.main-table tbody tr:nth-child(even) {
  background: #f8fafc;
}
table.main-table tbody tr:nth-child(odd) {
  background: #ffffff;
}
table.main-table td {
  padding: 5px 5px;
  vertical-align: top;
  border: 1px solid #e2e8f0;
  line-height: 1.4;
}
table.main-table td.center { text-align: center; }
table.main-table td.no {
  text-align: center;
  font-weight: 700;
  color: #6b7a99;
  width: 22px;
}
td.kode {
  font-family: 'Courier New', monospace;
  font-weight: 700;
  color: #e74c3c;
  font-size: 7.5pt;
}

/* Lebar kolom */
.col-no      { width: 22px;  }
.col-kode    { width: 82px;  }
.col-pelapor { width: 80px;  }
.col-nim     { width: 62px;  }
.col-korban  { width: 80px;  }
.col-lokasi  { width: 90px;  }
.col-tgl     { width: 60px;  }
.col-waktu   { width: 42px;  }
.col-level   { width: 54px;  }
.col-status  { width: 80px;  }

/* ========== Footer ========== */
.report-footer {
  margin-top: 10px;
  border-top: 1px solid #dce3ed;
  padding-top: 6px;
  display: flex;
  justify-content: space-between;
  font-size: 7.5pt;
  color: #6b7a99;
}
.report-footer .brand {
  font-weight: 700;
  color: #c0392b;
}

/* ========== Tombol Print (tidak ikut tercetak) ========== */
.print-toolbar {
  position: fixed;
  top: 0; left: 0; right: 0;
  background: #1a2535;
  padding: 10px 20px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  z-index: 999;
  gap: 12px;
}
.print-toolbar span {
  color: #fff;
  font-size: .9rem;
  font-weight: 700;
}
.toolbar-right { display: flex; gap: 8px; }
.btn-print {
  background: linear-gradient(135deg, #e74c3c, #c0392b);
  color: #fff;
  border: none;
  border-radius: 7px;
  padding: 8px 20px;
  font-size: .85rem;
  font-weight: 700;
  cursor: pointer;
}
.btn-back {
  background: rgba(255,255,255,.12);
  color: #fff;
  border: 1px solid rgba(255,255,255,.25);
  border-radius: 7px;
  padding: 8px 16px;
  font-size: .85rem;
  font-weight: 600;
  cursor: pointer;
  text-decoration: none;
}
.btn-print:hover { filter: brightness(1.1); }
.btn-back:hover  { background: rgba(255,255,255,.22); }

/* Offset konten saat toolbar tampil */
.page-body { margin-top: 52px; }

@media print {
  .print-toolbar { display: none; }
  .page-body     { margin-top: 0; }
}
</style>
</head>
<body>

<!-- Toolbar (tidak ikut cetak) -->
<div class="print-toolbar">
  <span>🛡️ E-SafetyLog K3 — Preview Laporan PDF</span>
  <div class="toolbar-right">
    <a class="btn-back" href="index.php">← Kembali</a>
    <button class="btn-print" onclick="window.print()">🖨️ Cetak / Simpan PDF</button>
  </div>
</div>

<div class="page-body">

<!-- ============================================================
     HEADER LAPORAN
     ============================================================ -->
<div class="report-header">
  <div class="logo-area">
    <span class="shield">🛡️</span>
    <div>
      <h1>E-SAFETYLOG K3</h1>
      <h2>Log Data Investigasi Insiden Keselamatan &amp; Kesehatan Kerja</h2>
    </div>
  </div>
  <div class="meta">
    <strong>Tanggal Cetak:</strong> <?= e($tglCetak) ?><br>
    <strong>Total Laporan:</strong> <?= $totalLaporan ?> laporan<br>
    <strong>Dicetak oleh:</strong> <?= e($_SESSION['user_nama'] ?? '-') ?> (<?= e($_SESSION['user_role'] ?? '-') ?>)
  </div>
</div>

<!-- ============================================================
     STATISTIK
     ============================================================ -->
<div class="stat-row">
  <div class="stat-box">
    <div class="angka"><?= $totalLaporan ?></div>
    <div class="lbl">Total Laporan</div>
  </div>
  <div class="stat-box inv">
    <div class="angka"><?= $totalInv ?></div>
    <div class="lbl">Diinvestigasi</div>
  </div>
  <div class="stat-box sel">
    <div class="angka"><?= $totalSelesai ?></div>
    <div class="lbl">Selesai Ditangani</div>
  </div>
  <div class="stat-box tut">
    <div class="angka"><?= $totalDitutup ?></div>
    <div class="lbl">Ditutup</div>
  </div>
  <div class="stat-box high">
    <div class="angka"><?= $totalHigh ?></div>
    <div class="lbl">Kategori High</div>
  </div>
  <div class="stat-box med">
    <div class="angka"><?= $totalMedium ?></div>
    <div class="lbl">Kategori Medium</div>
  </div>
  <div class="stat-box low">
    <div class="angka"><?= $totalLow ?></div>
    <div class="lbl">Kategori Low</div>
  </div>
</div>

<!-- ============================================================
     TABEL DATA
     ============================================================ -->
<table class="main-table">
  <colgroup>
    <col class="col-no">
    <col class="col-kode">
    <col class="col-pelapor">
    <col class="col-nim">
    <col class="col-korban">
    <col class="col-lokasi">
    <col class="col-tgl">
    <col class="col-waktu">
    <col class="col-level">
    <col class="col-status">
  </colgroup>
  <thead>
    <tr>
      <th>No</th>
      <th>Kode Laporan</th>
      <th>Nama Pelapor</th>
      <th>NIM / NIP</th>
      <th>Nama Korban</th>
      <th>Lokasi TKP</th>
      <th>Tgl Kejadian</th>
      <th>Waktu</th>
      <th>Kategori</th>
      <th>Status</th>
    </tr>
  </thead>
  <tbody>
  <?php if (empty($rows)): ?>
    <tr>
      <td colspan="10" class="center" style="padding:20px;color:#6b7a99;font-style:italic">
        📭 Belum ada laporan yang tersimpan.
      </td>
    </tr>
  <?php else: ?>
    <?php foreach ($rows as $i => $r): ?>
    <tr>
      <td class="no"><?= $i + 1 ?></td>
      <td class="kode"><?= e($r['kode_laporan']) ?></td>
      <td><?= e($r['nama_pelapor']) ?></td>
      <td><?= e($r['nim_nip']) ?></td>
      <td><?= e($r['nama_korban']) ?></td>
      <td><?= e($r['lokasi_kejadian']) ?></td>
      <td class="center"><?= fmtTgl($r['tanggal_kejadian']) ?></td>
      <td class="center"><?= e(substr($r['waktu_kejadian'] ?? '', 0, 5)) ?></td>
      <td class="center"><?= badgeTingkat($r['tingkat_keparahan']) ?></td>
      <td class="center"><?= badgeStatus($r['status']) ?></td>
    </tr>
    <?php endforeach; ?>
  <?php endif; ?>
  </tbody>
</table>

<!-- ============================================================
     FOOTER
     ============================================================ -->
<div class="report-footer">
  <div>
    <span class="brand">E-SafetyLog K3</span> — Sistem Pelaporan Insiden Keselamatan &amp; Kesehatan Kerja
  </div>
  <div>
    Dicetak: <?= e($tglCetak) ?> | Laragon + MySQL
  </div>
</div>

</div><!-- /page-body -->

<script>
  // Auto-trigger print dialog setelah halaman siap
  window.addEventListener('load', function () {
    // Delay singkat agar browser render badge warna dulu
    setTimeout(function () { window.print(); }, 800);
  });
</script>
</body>
</html>