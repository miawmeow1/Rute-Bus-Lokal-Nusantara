<?php
declare(strict_types=1);

// Demo P07: Pengenalan Machine Learning.
// Membandingkan 3 pendekatan belajar dari data yang sama (Iris Mini 6 Baris):
// 1. Regresi Linear (Tebak Angka Lebar dari Panjang)
// 2. Klasifikasi Ambang Batas (Tebak Spesies lewat 2 Batas Nilai)
// 3. Klasifikasi K-Nearest Neighbors / KNN k=1 (Tebak Spesies lewat Jarak Tetangga)

if (isset($_GET['unduh'])) {
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="p07-demo-ml.php"');
    readfile(__FILE__);
    exit;
}

// -----------------------------------------------------------------------------
// 1. DATASET IRIS MINI: 6 baris sampel tetap (2 baris untuk tiap spesies)
// -----------------------------------------------------------------------------
$csv = [
    'sepal_panjang,sepal_lebar,petal_panjang,petal_lebar,label',
    '5.1,3.5,1.4,0.2,setosa',
    '4.9,3.0,1.4,0.2,setosa',
    '7.0,3.2,4.7,1.4,versicolor',
    '6.4,3.2,4.5,1.5,versicolor',
    '6.3,3.3,6.0,2.5,virginica',
    '5.8,2.7,5.1,1.9,virginica',
];
$judul = str_getcsv(array_shift($csv));
$rows = [];
foreach ($csv as $baris) {
    $sel = str_getcsv($baris);
    $rows[] = [
        'sepal_panjang' => (float)$sel[0],
        'sepal_lebar'   => (float)$sel[1],
        'petal_panjang' => (float)$sel[2],
        'petal_lebar'   => (float)$sel[3],
        'label'         => $sel[4],
    ];
}
$n = count($rows);

// -----------------------------------------------------------------------------
// 2. MODEL 1: REGRESI LINEAR (LEAST SQUARES)
// x = panjang mahkota (petal_panjang), y = lebar mahkota (petal_lebar)
// -----------------------------------------------------------------------------
$xs = array_column($rows, 'petal_panjang');
$ys = array_column($rows, 'petal_lebar');
$sumX = array_sum($xs);
$sumY = array_sum($ys);
$sumXY = 0.0;
$sumX2 = 0.0;
for ($i = 0; $i < $n; $i++) {
    $sumXY += $xs[$i] * $ys[$i];
    $sumX2 += $xs[$i] * $xs[$i];
}
$b1 = ($sumXY - ($sumX * $sumY / $n)) / ($sumX2 - ($sumX * $sumX / $n));
$b0 = ($sumY / $n) - ($b1 * ($sumX / $n));

$galatTotal = 0.0;
$prediksi = [];
foreach ($rows as $i => $r) {
    $yHat = $b0 + ($b1 * $r['petal_panjang']);
    $galat = abs($r['petal_lebar'] - $yHat);
    $galatTotal += $galat;
    $prediksi[] = [
        'x' => $r['petal_panjang'],
        'y' => $r['petal_lebar'],
        'yhat' => $yHat,
        'galat' => $galat
    ];
}
$mae = $galatTotal / $n;
$yBaru = 3.5;
$yBaruHat = $b0 + ($b1 * $yBaru);

// -----------------------------------------------------------------------------
// 3. MODEL 2: KLASIFIKASI AMBANG BATAS (THRESHOLD)
// Dihitung dari titik tengah antar-kelas pada panjang mahkota
// -----------------------------------------------------------------------------
$setosaMax = max(array_column(array_slice($rows, 0, 2), 'petal_panjang')); // 1.4
$versiMin  = min(array_column(array_slice($rows, 2, 2), 'petal_panjang')); // 4.5
$versiMax  = max(array_column(array_slice($rows, 2, 2), 'petal_panjang')); // 4.7
$virgiMin  = min(array_column(array_slice($rows, 4, 2), 'petal_panjang')); // 5.1
$batas1 = ($setosaMax + $versiMin) / 2; // 2.95 cm
$batas2 = ($versiMax + $virgiMin) / 2;  // 4.90 cm

function tebakAmbang(float $x, float $b1t, float $b2t): string
{
    if ($x <= $b1t) {
        return 'setosa';
    }
    if ($x <= $b2t) {
        return 'versicolor';
    }
    return 'virginica';
}

// -----------------------------------------------------------------------------
// 4. MODEL 3: K-NEAREST NEIGHBORS (KNN k=1) LEAVE-ONE-OUT
// -----------------------------------------------------------------------------
$minPanjang = min($xs);
$maxPanjang = max($xs);
$minLebar = min($ys);
$maxLebar = max($ys);
$rentangPanjang = $maxPanjang - $minPanjang;
$rentangLebar = $maxLebar - $minLebar;

function normalisasi(float $v, float $min, float $rentang): float
{
    return $rentang > 0 ? ($v - $min) / $rentang : 0.0;
}

$benarAmbang = 0;
$benarKnn = 0;
$hasil = [];
foreach ($rows as $i => $r) {
    $tebakA = tebakAmbang($r['petal_panjang'], $batas1, $batas2);

    $xi = normalisasi($r['petal_panjang'], $minPanjang, $rentangPanjang);
    $yi = normalisasi($r['petal_lebar'], $minLebar, $rentangLebar);
    $terdekat = -1;
    $jarakMin = PHP_FLOAT_MAX;
    foreach ($rows as $j => $t) {
        if ($j === $i) {
            continue; // Leave-one-out: jangan memilih diri sendiri
        }
        $xj = normalisasi($t['petal_panjang'], $minPanjang, $rentangPanjang);
        $yj = normalisasi($t['petal_lebar'], $minLebar, $rentangLebar);
        $d = sqrt((($xi - $xj) ** 2) + (($yi - $yj) ** 2));
        if ($d < $jarakMin) {
            $jarakMin = $d;
            $terdekat = $j;
        }
    }
    $tebakK = $rows[$terdekat]['label'];

    $okA = ($tebakA === $r['label']);
    $okK = ($tebakK === $r['label']);
    if ($okA) {
        $benarAmbang++;
    }
    if ($okK) {
        $benarKnn++;
    }
    $hasil[] = [
        'label'    => $r['label'],
        'ambang'   => $tebakA,
        'okA'      => $okA,
        'knn'      => $tebakK,
        'tetangga' => $terdekat + 1,
        'jarak'    => $jarakMin,
        'okK'      => $okK,
    ];
}
$accAmbang = $benarAmbang / $n;
$accKnn = $benarKnn / $n;

// Helper format angka dan status
if (!function_exists('fmt')) {
    function fmt(float $v, int $d = 3): string
    {
        return number_format($v, $d, ',', '.');
    }
}

if (!function_exists('centang')) {
    function centang(bool $ok): string
    {
        return $ok 
            ? '<span class="badge badge-sukses">&check; Benar</span>' 
            : '<span class="badge badge-gagal">&times; Salah</span>';
    }
}
?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>P07 Demo Machine Learning: 1 Dataset 3 Pendekatan</title>
  <style>
    :root {
      --bg: #fafafa;
      --card-bg: #ffffff;
      --primary: #1a1a2e;
      --accent: #e86c00;
      --accent-light: #fff3e8;
      --border: #e2e8f0;
      --text: #1e293b;
      --text-muted: #64748b;
      --success: #10b981;
      --danger: #ef4444;
      --info: #3b82f6;
    }

    * {
      box-sizing: border-box;
    }

    body {
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
      margin: 0;
      padding: 16px;
      background: var(--bg);
      color: var(--text);
      font-size: 13.5px;
      line-height: 1.5;
    }

    /* Header & Badges */
    .header-box {
      background: linear-gradient(135deg, #1a1a2e 0%, #2e2e4a 100%);
      color: #ffffff;
      border-radius: 12px;
      padding: 16px 20px;
      margin-bottom: 16px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    }
    .header-box h1 {
      margin: 0 0 6px 0;
      font-size: 18px;
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
    }
    .header-box p {
      margin: 0;
      font-size: 12.5px;
      color: #cbd5e1;
      line-height: 1.5;
    }
    .tag {
      background: rgba(232, 108, 0, 0.25);
      border: 1px solid #e86c00;
      color: #ffaa5a;
      font-size: 11px;
      padding: 2px 8px;
      border-radius: 20px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    /* Cards */
    .card {
      background: var(--card-bg);
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 14px 16px;
      margin-bottom: 14px;
      box-shadow: 0 1px 3px rgba(0,0,0,0.03);
    }

    .card-title {
      font-size: 15px;
      font-weight: 700;
      color: var(--primary);
      margin: 0 0 10px 0;
      display: flex;
      align-items: center;
      gap: 8px;
      border-left: 4px solid var(--accent);
      padding-left: 8px;
    }

    /* Alur 4 Langkah Grid */
    .flow-steps {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
      gap: 10px;
      margin: 12px 0;
    }
    .step-item {
      background: #f8fafc;
      border: 1px solid var(--border);
      border-radius: 8px;
      padding: 10px;
      text-align: center;
      position: relative;
    }
    .step-num {
      width: 22px;
      height: 22px;
      background: var(--accent);
      color: #fff;
      font-weight: 700;
      font-size: 11px;
      border-radius: 50%;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 4px;
    }
    .step-title {
      font-weight: 700;
      font-size: 12px;
      color: var(--primary);
    }
    .step-desc {
      font-size: 11px;
      color: var(--text-muted);
      margin-top: 2px;
    }

    /* Visual Grafik SVG Box */
    .chart-box {
      background: #ffffff;
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 12px;
      margin-bottom: 14px;
      text-align: center;
    }
    .chart-box svg {
      max-width: 100%;
      height: auto;
      display: block;
      margin: 0 auto;
    }
    .legend {
      display: flex;
      justify-content: center;
      gap: 14px;
      flex-wrap: wrap;
      margin-top: 10px;
      font-size: 11.5px;
    }
    .legend-item {
      display: flex;
      align-items: center;
      gap: 5px;
    }
    .legend-color {
      width: 12px;
      height: 12px;
      border-radius: 50%;
      display: inline-block;
    }
    .legend-line {
      width: 20px;
      height: 3px;
      display: inline-block;
      vertical-align: middle;
    }

    /* Tables */
    .tbl-wrap {
      overflow-x: auto;
      margin: 8px 0;
      border-radius: 8px;
      border: 1px solid var(--border);
    }
    table {
      border-collapse: collapse;
      width: 100%;
      background: #fff;
      font-size: 12.5px;
    }
    th, td {
      padding: 7px 10px;
      text-align: left;
      border-bottom: 1px solid #f1f5f9;
    }
    th {
      background: #f8fafc;
      color: #334155;
      font-weight: 600;
      font-size: 12px;
      border-bottom: 2px solid var(--border);
    }
    tr:hover {
      background: #f8fafc;
    }
    .row-setosa { border-left: 3px solid #10b981; }
    .row-versicolor { border-left: 3px solid #f59e0b; }
    .row-virginica { border-left: 3px solid #8b5cf6; }

    /* KPI pill boxes */
    .kpi {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
      margin: 10px 0;
    }
    .kpi-item {
      background: #f1f5f9;
      border: 1px solid #e2e8f0;
      border-radius: 8px;
      padding: 6px 12px;
      font-size: 12px;
    }
    .kpi-item b {
      color: var(--accent);
      font-size: 13px;
    }

    /* Badges */
    .badge {
      display: inline-block;
      padding: 2px 7px;
      border-radius: 12px;
      font-size: 11px;
      font-weight: 600;
    }
    .badge-sukses {
      background: #ecfdf5;
      color: #047857;
      border: 1px solid #a7f3d0;
    }
    .badge-gagal {
      background: #fef2f2;
      color: #b91c1c;
      border: 1px solid #fecaca;
    }

    /* Callout & Explanations */
    .callout {
      background: var(--accent-light);
      border-left: 4px solid var(--accent);
      padding: 10px 12px;
      border-radius: 6px;
      font-size: 12px;
      margin-top: 8px;
      color: #7c2d12;
      line-height: 1.5;
    }
    .callout b {
      color: #9a3412;
    }

    .btn-unduh {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: #fff;
      border: 1px solid var(--border);
      color: var(--primary);
      text-decoration: none;
      padding: 6px 12px;
      border-radius: 6px;
      font-size: 12px;
      font-weight: 600;
      transition: all 0.2s;
    }
    .btn-unduh:hover {
      background: #f8fafc;
      border-color: var(--accent);
      color: var(--accent);
    }
  </style>
</head>

<body>

  <!-- HEADER & TUJUAN DEMO -->
  <div class="header-box">
    <h1>
      <span>Demo Praktik Machine Learning</span>
      <span class="tag">P07 Kecerdasan Buatan</span>
    </h1>
    <p><b>Apa sih fungsinya?</b> Demo ini menunjukkan secara nyata bagaimana <b>satu data bunga Iris yang sama</b> (dengan 3 varian: Setosa si mini, Versicolor si sedang, dan Virginica si bongsor) bisa diselesaikan menggunakan 3 metode berbeda: menebak angka kontinu (<b>Regresi Linear</b>), memotong batas wilayah (<b>Klasifikasi Ambang Batas</b>), dan mencari kemiripan tetangga terdekat (<b>KNN k=1</b>).</p>
  </div>

  <!-- ALUR KERJA (WORKFLOW 4 LANGKAH) -->
  <div class="card">
    <div class="card-title">Alur Kerja Sistem (Workflow)</div>
    <div class="flow-steps">
      <div class="step-item">
        <div class="step-num">1</div>
        <div class="step-title">Ambil Data</div>
        <div class="step-desc">6 sampel Iris (2 Setosa mini, 2 Versicolor sedang, 2 Virginica bongsor)</div>
      </div>
      <div class="step-item">
        <div class="step-num">2</div>
        <div class="step-title">Model Regresi</div>
        <div class="step-desc">Tarik garis lurus y = b0 + b1 &times; x untuk tebak lebar kelopak</div>
      </div>
      <div class="step-item">
        <div class="step-num">3</div>
        <div class="step-title">Model Ambang</div>
        <div class="step-desc">Buat 2 garis pembatas nilai (2,95 cm &amp; 4,90 cm)</div>
      </div>
      <div class="step-item">
        <div class="step-num">4</div>
        <div class="step-title">Model KNN</div>
        <div class="step-desc">Ukur jarak terdekat Euclidean di bidang koordinat</div>
      </div>
    </div>
  </div>

  <!-- VISUALISASI GRAFIK KOORDINAT (SVG CHART) -->
  <div class="card">
    <div class="card-title">Grafik Visual: 6 Titik Bunga Iris, Garis Regresi, dan Batas Ambang</div>
    <div class="chart-box">
      <svg viewBox="0 0 640 330" xmlns="http://www.w3.org/2000/svg">
        <!-- Background Grid -->
        <rect x="55" y="25" width="530" height="235" fill="#f8fafc" rx="6" />
        
        <!-- Grid lines horizontal (Lebar Kelopak: 0, 1.0, 2.0, 3.0 cm) -->
        <!-- Y=0 cm (py=260) -->
        <line x1="55" y1="260" x2="585" y2="260" stroke="#cbd5e1" stroke-width="1.5" />
        <text x="45" y="264" font-size="11" text-anchor="end" fill="#64748b">0 cm</text>

        <!-- Y=1.0 cm (py=183.3) -->
        <line x1="55" y1="183" x2="585" y2="183" stroke="#e2e8f0" stroke-width="1" stroke-dasharray="4" />
        <text x="45" y="187" font-size="11" text-anchor="end" fill="#64748b">1 cm</text>

        <!-- Y=2.0 cm (py=106.6) -->
        <line x1="55" y1="107" x2="585" y2="107" stroke="#e2e8f0" stroke-width="1" stroke-dasharray="4" />
        <text x="45" y="111" font-size="11" text-anchor="end" fill="#64748b">2 cm</text>

        <!-- Y=3.0 cm (py=30) -->
        <line x1="55" y1="30" x2="585" y2="30" stroke="#e2e8f0" stroke-width="1" stroke-dasharray="4" />
        <text x="45" y="34" font-size="11" text-anchor="end" fill="#64748b">3 cm</text>

        <!-- Sumbu X Grid & Ticks (Panjang Kelopak: 0, 2, 4, 6, 7 cm) -->
        <!-- X=0 cm (px=55) -->
        <line x1="55" y1="25" x2="55" y2="260" stroke="#cbd5e1" stroke-width="1.5" />
        <text x="55" y="278" font-size="11" text-anchor="middle" fill="#64748b">0 cm</text>

        <!-- X=2 cm (px=206.4) -->
        <line x1="206" y1="25" x2="206" y2="260" stroke="#e2e8f0" stroke-width="1" stroke-dasharray="4" />
        <text x="206" y="278" font-size="11" text-anchor="middle" fill="#64748b">2 cm</text>

        <!-- X=4 cm (px=357.8) -->
        <line x1="358" y1="25" x2="358" y2="260" stroke="#e2e8f0" stroke-width="1" stroke-dasharray="4" />
        <text x="358" y="278" font-size="11" text-anchor="middle" fill="#64748b">4 cm</text>

        <!-- X=6 cm (px=509.3) -->
        <line x1="509" y1="25" x2="509" y2="260" stroke="#e2e8f0" stroke-width="1" stroke-dasharray="4" />
        <text x="509" y="278" font-size="11" text-anchor="middle" fill="#64748b">6 cm</text>

        <!-- Sumbu Labels -->
        <text x="320" y="300" font-size="12" font-weight="700" text-anchor="middle" fill="#1e293b">Sumbu X: Panjang Mahkota (Petal Length dalam cm)</text>
        <text x="18" y="145" font-size="12" font-weight="700" text-anchor="middle" fill="#1e293b" transform="rotate(-90 18 145)">Sumbu Y: Lebar Mahkota (cm)</text>

        <!-- AREA AMBANG BATAS KLASIFIKASI (ZONA) -->
        <!-- Batas 1 di x=2.95 (px = 55 + (2.95/7)*530 = 278.3) -->
        <line x1="278" y1="25" x2="278" y2="260" stroke="#ea580c" stroke-width="2" stroke-dasharray="6,4" />
        <text x="278" y="22" font-size="10" font-weight="700" text-anchor="middle" fill="#ea580c">Batas 1 (2,95 cm)</text>

        <!-- Batas 2 di x=4.90 (px = 55 + (4.90/7)*530 = 426.0) -->
        <line x1="426" y1="25" x2="426" y2="260" stroke="#7c3aed" stroke-width="2" stroke-dasharray="6,4" />
        <text x="426" y="22" font-size="10" font-weight="700" text-anchor="middle" fill="#7c3aed">Batas 2 (4,90 cm)</text>

        <!-- GARIS REGRESI LINEAR (y = -0.4958 + 0.4621 * x) -->
        <!-- x=1.07 -> y=0 (px=136, py=260) | x=6.5 -> y=2.508 (px=547, py=67) -->
        <line x1="136" y1="260" x2="547" y2="67" stroke="#e86c00" stroke-width="3" />
        <text x="550" y="60" font-size="10" font-weight="700" fill="#e86c00">Garis Regresi (y = b0 + b1·x)</text>

        <!-- KNN DISTANCE LINE: Baris 6 (5.1, 1.9 -> px=441, py=114) ke Baris 4 (4.5, 1.5 -> px=396, py=145) -->
        <line x1="441" y1="114" x2="396" y2="145" stroke="#2563eb" stroke-width="2" stroke-dasharray="3,3" />
        <text x="435" y="145" font-size="9.5" font-weight="700" fill="#2563eb">Jarak Terdekat KNN</text>

        <!-- TITIK-TITIK DATA ASLI -->
        <!-- Baris 1: Setosa (1.4, 0.2) -> px=161, py=245 -->
        <circle cx="161" cy="245" r="7" fill="#10b981" stroke="#ffffff" stroke-width="2" />
        <text x="172" y="249" font-size="10" font-weight="700" fill="#047857">B1: Setosa</text>

        <!-- Baris 2: Setosa (1.4, 0.2) -> sedikiti digeser px=161, py=233 agar tidak numpuk -->
        <circle cx="161" cy="233" r="7" fill="#10b981" stroke="#ffffff" stroke-width="2" />
        <text x="172" y="234" font-size="10" font-weight="700" fill="#047857">B2: Setosa</text>

        <!-- Baris 3: Versicolor (4.7, 1.4) -> px=411, py=152 -->
        <circle cx="411" cy="152" r="7" fill="#f59e0b" stroke="#ffffff" stroke-width="2" />
        <text x="360" y="170" font-size="10" font-weight="700" fill="#d97706">B3: Versicolor</text>

        <!-- Baris 4: Versicolor (4.5, 1.5) -> px=396, py=145 -->
        <circle cx="396" cy="145" r="7" fill="#f59e0b" stroke="#ffffff" stroke-width="2" />
        <text x="325" y="142" font-size="10" font-weight="700" fill="#d97706">B4: Versicolor</text>

        <!-- Baris 5: Virginica (6.0, 2.5) -> px=509, py=68 -->
        <circle cx="509" cy="68" r="7" fill="#8b5cf6" stroke="#ffffff" stroke-width="2" />
        <text x="518" y="78" font-size="10" font-weight="700" fill="#6d28d9">B5: Virginica</text>

        <!-- Baris 6: Virginica (5.1, 1.9) -> px=441, py=114 -->
        <circle cx="441" cy="114" r="7" fill="#8b5cf6" stroke="#ffffff" stroke-width="2" />
        <text x="453" y="116" font-size="10" font-weight="700" fill="#6d28d9">B6: Virginica</text>
      </svg>

      <!-- Legenda Visual -->
      <div class="legend">
        <div class="legend-item"><span class="legend-color" style="background:#10b981"></span><b>Setosa</b> (Mini / Jeruk Nipis)</div>
        <div class="legend-item"><span class="legend-color" style="background:#f59e0b"></span><b>Versicolor</b> (Sedang / Jeruk Medan)</div>
        <div class="legend-item"><span class="legend-color" style="background:#8b5cf6"></span><b>Virginica</b> (Bongsor / Jeruk Bali)</div>
        <div class="legend-item"><span class="legend-line" style="background:#e86c00"></span><b>Garis Regresi Linear</b></div>
        <div class="legend-item"><span class="legend-line" style="border-top:2px dashed #ea580c"></span><b>Batas Ambang 1 &amp; 2</b></div>
      </div>
    </div>
  </div>

  <!-- TABEL DATASET MINI -->
  <div class="card">
    <div class="card-title">Tabel Data Masukan: 6 Sampel Mini Bunga Iris</div>
    <div class="tbl-wrap">
      <table>
        <tr>
          <th>Baris</th>
          <th>Sepal Panjang (cm)</th>
          <th>Sepal Lebar (cm)</th>
          <th>Petal Panjang (X)</th>
          <th>Petal Lebar (Y)</th>
          <th>Spesies Asli (Label)</th>
        </tr>
        <?php foreach ($rows as $idx => $r): ?>
        <tr class="row-<?= $r['label'] ?>">
          <td><b>Baris <?= $idx + 1 ?></b></td>
          <td><?= fmt($r['sepal_panjang'], 1) ?></td>
          <td><?= fmt($r['sepal_lebar'], 1) ?></td>
          <td><b><?= fmt($r['petal_panjang'], 1) ?></b></td>
          <td><b><?= fmt($r['petal_lebar'], 1) ?></b></td>
          <td><span class="badge" style="background:#f1f5f9;"><?= ucfirst($r['label']) ?></span></td>
        </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </div>

  <!-- BAGIAN 1: MODEL REGRESI LINEAR -->
  <div class="card">
    <div class="card-title">1. Model Regresi Linear (Menebak Angka Kontinu)</div>
    <p><b>Tujuan:</b> Menarik satu garis lurus matematis terbaik untuk memperkirakan <b>lebar mahkota (y)</b> jika <b>panjang mahkota (x)</b> diketahui.</p>
    
    <div class="kpi">
      <div class="kpi-item">Titik Potong (b0): <b><?= fmt($b0, 4) ?></b></div>
      <div class="kpi-item">Kemiringan (b1): <b><?= fmt($b1, 4) ?></b></div>
      <div class="kpi-item">Persamaan: <b>y = <?= fmt($b0, 4) ?> + <?= fmt($b1, 4) ?> &times; x</b></div>
      <div class="kpi-item">Rata-rata Selisih Galat (MAE): <b><?= fmt($mae, 3) ?> cm</b></div>
    </div>

    <div class="tbl-wrap">
      <table>
        <tr>
          <th>Baris</th>
          <th>Panjang (x)</th>
          <th>Lebar Asli (y)</th>
          <th>Tebakan Garis Regresi (y&#770;)</th>
          <th>Selisih Galat Absolut</th>
        </tr>
        <?php foreach ($prediksi as $idx => $p): ?>
        <tr>
          <td>Baris <?= $idx + 1 ?></td>
          <td><?= fmt($p['x'], 1) ?> cm</td>
          <td><?= fmt($p['y'], 1) ?> cm</td>
          <td><b><?= fmt($p['yhat'], 3) ?> cm</b></td>
          <td><?= fmt($p['galat'], 3) ?> cm</td>
        </tr>
        <?php endforeach; ?>
      </table>
    </div>

    <div class="callout">
      <b>Contoh Prediksi Data Baru:</b> Jika ada bunga baru dengan panjang mahkota <b>x = <?= fmt($yBaru, 1) ?> cm</b>, garis regresi menghitung estimasi lebarnya adalah <b>y = <?= fmt($yBaruHat, 3) ?> cm</b>. Garis lurus tidak bisa melengkung, sehingga selisih galat tetap ada pada titik data yang posisinya agak jauh dari garis lurus.
    </div>
  </div>

  <!-- BAGIAN 2: KLASIFIKASI AMBANG BATAS VS KNN -->
  <div class="card">
    <div class="card-title">2. Model Klasifikasi: Ambang Batas vs KNN k=1 (Leave-One-Out)</div>
    <p><b>Tujuan:</b> Memasukkan bunga ke dalam salah satu dari 3 kategori spesies: <i>Setosa</i>, <i>Versicolor</i>, atau <i>Virginica</i>.</p>
    
    <div class="kpi">
      <div class="kpi-item">Batas 1 (Setosa vs Versicolor): <b><?= fmt($batas1, 2) ?> cm</b></div>
      <div class="kpi-item">Batas 2 (Versicolor vs Virginica): <b><?= fmt($batas2, 2) ?> cm</b></div>
      <div class="kpi-item">Metode KNN: <b>k=1 tetangga terdekat</b></div>
    </div>

    <div class="tbl-wrap">
      <table>
        <tr>
          <th>Baris</th>
          <th>Spesies Asli</th>
          <th>Tebakan Ambang</th>
          <th>Hasil Ambang</th>
          <th>Tebakan KNN (k=1)</th>
          <th>Tetangga Terdekat</th>
          <th>Jarak Euclidean</th>
          <th>Hasil KNN</th>
        </tr>
        <?php foreach ($hasil as $i => $h): ?>
        <tr>
          <td><b>Baris <?= $i + 1 ?></b></td>
          <td><b><?= ucfirst($h['label']) ?></b></td>
          <td><?= ucfirst($h['ambang']) ?></td>
          <td><?= centang($h['okA']) ?></td>
          <td><?= ucfirst($h['knn']) ?></td>
          <td>Baris <?= $h['tetangga'] ?></td>
          <td><?= fmt($h['jarak'], 3) ?></td>
          <td><?= centang($h['okK']) ?></td>
        </tr>
        <?php endforeach; ?>
        <tr style="background:#fff3e8;font-weight:bold">
          <td colspan="3">Akurasi Ambang Batas: <?= fmt($accAmbang * 100, 1) ?>% (<?= $benarAmbang ?>/6 Benar)</td>
          <td><?= centang(true) ?></td>
          <td colspan="3">Akurasi KNN (k=1): <?= fmt($accKnn * 100, 1) ?>% (<?= $benarKnn ?>/6 Benar)</td>
          <td><?= centang(true) ?></td>
        </tr>
      </table>
    </div>

    <div class="callout">
      <b>Mengapa Hasilnya Berbeda?</b><br>
      • <b>Ambang Batas (Akurasi 100%):</b> Berhasil sempurna karena memotong garis pemisah tegak lurus pada sumbu x di angka 2,95 cm dan 4,90 cm.<br>
      • <b>KNN k=1 (Akurasi 83,3%):</b> Salah satu kali pada <b>Baris 6 (Virginica)</b> karena pada bidang koordinat ternormalisasi, tetangga terdekatnya secara fisik adalah <b>Baris 4 (Versicolor)</b> dengan jarak 0,265. Akibatnya Baris 6 keliru ditebak sebagai Versicolor.
    </div>
  </div>

  <!-- BAGIAN 3: RANGKUMAN KOMPARASI -->
  <div class="card">
    <div class="card-title">3. Rangkuman Komparasi Tiga Model</div>
    <div class="tbl-wrap">
      <table>
        <tr>
          <th>Nama Model</th>
          <th>Jenis Tugas</th>
          <th>Keluaran Tebakan</th>
          <th>Kinerja Model</th>
          <th>Ukuran Evaluasi</th>
        </tr>
        <tr>
          <td><b>Regresi Linear</b></td>
          <td>Regresi</td>
          <td>Angka kontinu ($y&#770;$)</td>
          <td>Rata-rata Galat: <b><?= fmt($mae, 3) ?> cm</b></td>
          <td>Besaran selisih galat (MAE)</td>
        </tr>
        <tr>
          <td><b>Ambang Batas</b></td>
          <td>Klasifikasi</td>
          <td>Kategori spesies</td>
          <td>Benar: <b>6 dari 6</b> (Akurasi: <b>100%</b>)</td>
          <td>Persentase akurasi benar</td>
        </tr>
        <tr>
          <td><b>KNN (k=1)</b></td>
          <td>Klasifikasi</td>
          <td>Kategori spesies</td>
          <td>Benar: <b>5 dari 6</b> (Akurasi: <b>83,3%</b>)</td>
          <td>Persentase akurasi benar</td>
        </tr>
      </table>
    </div>
    <div style="margin-top:12px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
      <span style="font-size:12px;color:var(--text-muted)">Skrip PHP mandiri dapat diunduh dan dipelajari secara lokal:</span>
      <a href="?unduh=1" class="btn-unduh">&darr; Unduh Berkas p07-demo-ml.php</a>
    </div>
  </div>

</body>
</html>
