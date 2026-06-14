<?php
// ================================================================
// export_excel.php — Export laporan ke Excel (.xlsx)
// Tidak memerlukan Composer / library tambahan.
// Menggunakan format SpreadsheetML (XML) yang dibaca Excel & LibreOffice.
// URL: http://localhost/e-safetylog/export_excel.php
// ================================================================
require_once 'auth.php';
require_once 'koneksi.php';

// ---- Ambil semua data ----
$stmt = $pdo->query("SELECT * FROM laporan_kecelakaan ORDER BY created_at DESC");
$rows = $stmt->fetchAll();

// ---- Helper: escape XML ----
function xe(string $v): string {
    return htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

// ---- Header kolom ----
$headers = [
    'No', 'Kode Laporan', 'Nama Pelapor', 'NIM/NIP', 'Nama Korban',
    'Lokasi Kejadian', 'Tanggal Kejadian', 'Waktu Kejadian',
    'Tingkat Keparahan', 'Kronologi', 'Tindakan Awal', 'Status', 'Dibuat'
];

// ---- Warna per tingkat keparahan ----
$levelColor = [
    'High'   => 'FFCCCC',   // merah muda
    'Medium' => 'FFF3CD',   // kuning muda
    'Low'    => 'D4EDDA',   // hijau muda
];

// ---- Warna per status ----
$statusColor = [
    'Sedang Diinvestigasi' => 'FFF9C4',
    'Selesai Ditangani'    => 'C8E6C9',
    'Ditutup'              => 'ECEFF1',
];

// ================================================================
// Bangun XML SpreadsheetML
// ================================================================
$xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
$xml .= '<?mso-application progid="Excel.Sheet"?>' . "\n";
$xml .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
  xmlns:o="urn:schemas-microsoft-com:office:office"
  xmlns:x="urn:schemas-microsoft-com:office:excel"
  xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"
  xmlns:html="http://www.w3.org/TR/REC-html40">' . "\n";

// ---- Styles ----
$xml .= '<Styles>
  <Style ss:ID="Default" ss:Name="Normal">
    <Alignment ss:Vertical="Top" ss:WrapText="1"/>
    <Font ss:FontName="Segoe UI" ss:Size="10"/>
  </Style>
  <Style ss:ID="Header">
    <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
    <Font ss:FontName="Segoe UI" ss:Size="10" ss:Bold="1" ss:Color="#FFFFFF"/>
    <Interior ss:Color="#1A2535" ss:Pattern="Solid"/>
    <Borders>
      <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#FFFFFF"/>
      <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#FFFFFF"/>
    </Borders>
  </Style>
  <Style ss:ID="Title">
    <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
    <Font ss:FontName="Segoe UI" ss:Size="14" ss:Bold="1" ss:Color="#C0392B"/>
  </Style>
  <Style ss:ID="SubTitle">
    <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
    <Font ss:FontName="Segoe UI" ss:Size="9" ss:Color="#6B7A99"/>
  </Style>
  <Style ss:ID="RowOdd">
    <Alignment ss:Vertical="Top" ss:WrapText="1"/>
    <Font ss:FontName="Segoe UI" ss:Size="10"/>
    <Interior ss:Color="#F8FAFC" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="RowEven">
    <Alignment ss:Vertical="Top" ss:WrapText="1"/>
    <Font ss:FontName="Segoe UI" ss:Size="10"/>
    <Interior ss:Color="#FFFFFF" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="KodeStyle">
    <Alignment ss:Vertical="Top"/>
    <Font ss:FontName="Courier New" ss:Size="10" ss:Bold="1" ss:Color="#E74C3C"/>
  </Style>
  <Style ss:ID="LevelHigh">
    <Alignment ss:Horizontal="Center" ss:Vertical="Top"/>
    <Font ss:FontName="Segoe UI" ss:Size="10" ss:Bold="1" ss:Color="#9B1C1C"/>
    <Interior ss:Color="#FFCCCC" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="LevelMedium">
    <Alignment ss:Horizontal="Center" ss:Vertical="Top"/>
    <Font ss:FontName="Segoe UI" ss:Size="10" ss:Bold="1" ss:Color="#92400E"/>
    <Interior ss:Color="#FFF3CD" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="LevelLow">
    <Alignment ss:Horizontal="Center" ss:Vertical="Top"/>
    <Font ss:FontName="Segoe UI" ss:Size="10" ss:Bold="1" ss:Color="#155724"/>
    <Interior ss:Color="#D4EDDA" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="StatusInv">
    <Alignment ss:Horizontal="Center" ss:Vertical="Top"/>
    <Font ss:FontName="Segoe UI" ss:Size="10" ss:Color="#713F12"/>
    <Interior ss:Color="#FFF9C4" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="StatusSelesai">
    <Alignment ss:Horizontal="Center" ss:Vertical="Top"/>
    <Font ss:FontName="Segoe UI" ss:Size="10" ss:Color="#14532D"/>
    <Interior ss:Color="#C8E6C9" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="StatusDitutup">
    <Alignment ss:Horizontal="Center" ss:Vertical="Top"/>
    <Font ss:FontName="Segoe UI" ss:Size="10" ss:Color="#475569"/>
    <Interior ss:Color="#ECEFF1" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="DateStyle">
    <Alignment ss:Horizontal="Center" ss:Vertical="Top"/>
    <Font ss:FontName="Segoe UI" ss:Size="10"/>
  </Style>
  <Style ss:ID="NumberStyle">
    <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
    <Font ss:FontName="Segoe UI" ss:Size="10"/>
  </Style>
</Styles>' . "\n";

// ---- Worksheet ----
$xml .= '<Worksheet ss:Name="Log Investigasi K3">' . "\n";
$xml .= '<Table ss:DefaultRowHeight="18">' . "\n";

// Lebar kolom
$colWidths = [30, 100, 110, 80, 110, 130, 90, 70, 90, 200, 160, 120, 100];
foreach ($colWidths as $w) {
    $xml .= '<Column ss:Width="' . $w . '"/>' . "\n";
}

// ---- Baris Judul ----
$jumlahKol = count($headers);
$xml .= '<Row ss:Height="30">
  <Cell ss:MergeAcross="' . ($jumlahKol - 1) . '" ss:StyleID="Title">
    <Data ss:Type="String">🛡️ E-SafetyLog K3 — Log Data Investigasi Insiden</Data>
  </Cell>
</Row>' . "\n";

// ---- Baris Sub-judul ----
$tglCetak = date('d F Y, H:i') . ' WIB';
$xml .= '<Row ss:Height="18">
  <Cell ss:MergeAcross="' . ($jumlahKol - 1) . '" ss:StyleID="SubTitle">
    <Data ss:Type="String">Diekspor pada: ' . xe($tglCetak) . ' | Total: ' . count($rows) . ' laporan</Data>
  </Cell>
</Row>' . "\n";

// Baris kosong pemisah
$xml .= '<Row ss:Height="8"><Cell ss:MergeAcross="' . ($jumlahKol - 1) . '"><Data ss:Type="String"></Data></Cell></Row>' . "\n";

// ---- Baris Header Kolom ----
$xml .= '<Row ss:Height="26">' . "\n";
foreach ($headers as $h) {
    $xml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">' . xe($h) . '</Data></Cell>' . "\n";
}
$xml .= '</Row>' . "\n";

// ---- Baris Data ----
$no = 1;
foreach ($rows as $i => $r) {
    $styleRow = ($i % 2 === 0) ? 'RowOdd' : 'RowEven';

    // Style tingkat keparahan
    $levelStyle = match($r['tingkat_keparahan']) {
        'High'   => 'LevelHigh',
        'Medium' => 'LevelMedium',
        default  => 'LevelLow',
    };

    // Style status
    $statusStyle = match($r['status']) {
        'Sedang Diinvestigasi' => 'StatusInv',
        'Selesai Ditangani'    => 'StatusSelesai',
        default                => 'StatusDitutup',
    };

    // Format tanggal & waktu
    $tgl   = $r['tanggal_kejadian']
           ? date('d/m/Y', strtotime($r['tanggal_kejadian']))
           : '-';
    $waktu = substr($r['waktu_kejadian'] ?? '', 0, 5);
    $tglDB = $r['created_at']
           ? date('d/m/Y H:i', strtotime($r['created_at']))
           : '-';

    $xml .= '<Row>' . "\n";
    $xml .= '<Cell ss:StyleID="NumberStyle"><Data ss:Type="Number">' . $no . '</Data></Cell>' . "\n";
    $xml .= '<Cell ss:StyleID="KodeStyle"><Data ss:Type="String">' . xe($r['kode_laporan']) . '</Data></Cell>' . "\n";
    $xml .= '<Cell ss:StyleID="' . $styleRow . '"><Data ss:Type="String">' . xe($r['nama_pelapor']) . '</Data></Cell>' . "\n";
    $xml .= '<Cell ss:StyleID="' . $styleRow . '"><Data ss:Type="String">' . xe($r['nim_nip']) . '</Data></Cell>' . "\n";
    $xml .= '<Cell ss:StyleID="' . $styleRow . '"><Data ss:Type="String">' . xe($r['nama_korban']) . '</Data></Cell>' . "\n";
    $xml .= '<Cell ss:StyleID="' . $styleRow . '"><Data ss:Type="String">' . xe($r['lokasi_kejadian']) . '</Data></Cell>' . "\n";
    $xml .= '<Cell ss:StyleID="DateStyle"><Data ss:Type="String">' . xe($tgl) . '</Data></Cell>' . "\n";
    $xml .= '<Cell ss:StyleID="DateStyle"><Data ss:Type="String">' . xe($waktu) . '</Data></Cell>' . "\n";
    $xml .= '<Cell ss:StyleID="' . $levelStyle . '"><Data ss:Type="String">' . xe($r['tingkat_keparahan']) . '</Data></Cell>' . "\n";
    $xml .= '<Cell ss:StyleID="' . $styleRow . '"><Data ss:Type="String">' . xe($r['kronologi']) . '</Data></Cell>' . "\n";
    $xml .= '<Cell ss:StyleID="' . $styleRow . '"><Data ss:Type="String">' . xe($r['tindakan_awal']) . '</Data></Cell>' . "\n";
    $xml .= '<Cell ss:StyleID="' . $statusStyle . '"><Data ss:Type="String">' . xe($r['status']) . '</Data></Cell>' . "\n";
    $xml .= '<Cell ss:StyleID="DateStyle"><Data ss:Type="String">' . xe($tglDB) . '</Data></Cell>' . "\n";
    $xml .= '</Row>' . "\n";

    $no++;
}

// ---- Baris Ringkasan Statistik ----
$totalLaporan  = count($rows);
$totalInv      = count(array_filter($rows, fn($r) => $r['status'] === 'Sedang Diinvestigasi'));
$totalSelesai  = count(array_filter($rows, fn($r) => $r['status'] === 'Selesai Ditangani'));
$totalDitutup  = count(array_filter($rows, fn($r) => $r['status'] === 'Ditutup'));
$totalHigh     = count(array_filter($rows, fn($r) => $r['tingkat_keparahan'] === 'High'));
$totalMedium   = count(array_filter($rows, fn($r) => $r['tingkat_keparahan'] === 'Medium'));
$totalLow      = count(array_filter($rows, fn($r) => $r['tingkat_keparahan'] === 'Low'));

// Baris kosong pemisah
$xml .= '<Row ss:Height="10"><Cell ss:MergeAcross="' . ($jumlahKol - 1) . '"><Data ss:Type="String"></Data></Cell></Row>' . "\n";

// Header ringkasan
$xml .= '<Row ss:Height="22">
  <Cell ss:MergeAcross="' . ($jumlahKol - 1) . '" ss:StyleID="Header">
    <Data ss:Type="String">📊 RINGKASAN STATISTIK</Data>
  </Cell>
</Row>' . "\n";

// Isi ringkasan
$stats = [
    ['Total Laporan',         $totalLaporan],
    ['Sedang Diinvestigasi',  $totalInv],
    ['Selesai Ditangani',     $totalSelesai],
    ['Ditutup',               $totalDitutup],
    ['Kategori High',         $totalHigh],
    ['Kategori Medium',       $totalMedium],
    ['Kategori Low',          $totalLow],
];
foreach ($stats as [$label, $val]) {
    $xml .= '<Row ss:Height="18">
      <Cell ss:MergeAcross="1" ss:StyleID="RowOdd"><Data ss:Type="String">' . xe($label) . '</Data></Cell>
      <Cell ss:StyleID="NumberStyle"><Data ss:Type="Number">' . $val . '</Data></Cell>
      <Cell ss:MergeAcross="' . ($jumlahKol - 4) . '"><Data ss:Type="String"></Data></Cell>
    </Row>' . "\n";
}

$xml .= '</Table>' . "\n";
$xml .= '<WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel">
  <Selected/>
  <FreezePanes/>
  <FrozenNoSplit/>
  <SplitHorizontal>4</SplitHorizontal>
  <TopRowBottomPane>4</TopRowBottomPane>
  <ActivePane>2</ActivePane>
</WorksheetOptions>' . "\n";
$xml .= '</Worksheet>' . "\n";
$xml .= '</Workbook>';

// ---- Output sebagai file download ----
$filename = 'laporan-k3_' . date('Ymd_His') . '.xls';

header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');
header('Pragma: public');

echo "\xEF\xBB\xBF"; // BOM UTF-8
echo $xml;
exit;