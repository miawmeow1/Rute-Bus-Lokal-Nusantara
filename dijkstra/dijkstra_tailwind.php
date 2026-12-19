<?php
/**
 * =================================================================================
 * ALGORITMA DIJKSTRA - VERSI TAILWIND + INTERAKTIF + SVG VISUALISASI + CHART (LIGHT)
 * SAMA PERSIS LOGIKANYA DENGAN VERSI CLI (dijkstra.php) & HTML (dijkstra_html.php)
 * =================================================================================
 */

session_start();

// 1. GRAF DEFAULT & LAYOUT POSISI SVG
$grafDefault = [
    'A' => ['B' => 1, 'C' => 4],
    'B' => ['A' => 1, 'C' => 2, 'D' => 5],
    'C' => ['A' => 4, 'B' => 2, 'D' => 1],
    'D' => ['B' => 5, 'C' => 1],
];

$nodePositionsDefault = [
    'A' => ['x' => 90, 'y' => 150],
    'B' => ['x' => 280, 'y' => 75],
    'C' => ['x' => 280, 'y' => 225],
    'D' => ['x' => 470, 'y' => 150],
];

// Inisialisasi Session Graf jika belum ada
if (!isset($_SESSION['graf_custom'])) {
    $_SESSION['graf_custom'] = $grafDefault;
    $_SESSION['node_positions'] = $nodePositionsDefault;
}

// Handler Reset Graf ke Default
if (isset($_POST['action']) && $_POST['action'] === 'reset_graf') {
    $_SESSION['graf_custom'] = $grafDefault;
    $_SESSION['node_positions'] = $nodePositionsDefault;
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Handler Tambah Node Baru
if (isset($_POST['action']) && $_POST['action'] === 'tambah_node') {
    $namaNodeBaru = strtoupper(trim($_POST['namaNodeBaru'] ?? ''));
    if ($namaNodeBaru !== '' && !isset($_SESSION['graf_custom'][$namaNodeBaru])) {
        $_SESSION['graf_custom'][$namaNodeBaru] = [];
        $countNodes = count($_SESSION['node_positions']);
        $posX = ($countNodes % 2 === 0) ? rand(90, 240) : rand(320, 470);
        $posY = rand(70, 230);
        $_SESSION['node_positions'][$namaNodeBaru] = ['x' => $posX, 'y' => $posY];
    }
}

// Handler Generate Random Graph (Layout Melingkar Seimbang Bebas Menumpuk)
if (isset($_POST['action']) && $_POST['action'] === 'generate_random') {
    $jumlahNode = (int)($_POST['jumlahNodeRandom'] ?? 5);
    $jumlahNode = max(3, min(10, $jumlahNode));

    $grafRandom = [];
    $posRandom = [];
    $nodeNames = [];

    for ($i = 0; $i < $jumlahNode; $i++) {
        $name = chr(65 + $i);
        $nodeNames[] = $name;
        $grafRandom[$name] = [];
    }

    // Tempatkan node secara Melingkar (Circular Layout) agar jarak antar node seimbang & tidak menumpuk
    $centerX = 280;
    $centerY = 150;
    $radiusX = 190;
    $radiusY = 95;

    for ($i = 0; $i < $jumlahNode; $i++) {
        $angle = ($i / $jumlahNode) * 2 * M_PI;
        $posX = round($centerX + $radiusX * cos($angle));
        $posY = round($centerY + $radiusY * sin($angle));
        $posRandom[$nodeNames[$i]] = ['x' => (int)$posX, 'y' => (int)$posY];
    }

    // Pastikan Graf Terhubung (Spanning Tree A-B-C-D...)
    for ($i = 0; $i < $jumlahNode - 1; $i++) {
        $u = $nodeNames[$i];
        $v = $nodeNames[$i + 1];
        $w = rand(1, 9);
        $grafRandom[$u][$v] = $w;
        $grafRandom[$v][$u] = $w;
    }

    // Edge ekstra acak
    $extraEdges = rand(1, 2);
    for ($e = 0; $e < $extraEdges; $e++) {
        $u = $nodeNames[rand(0, $jumlahNode - 1)];
        $v = $nodeNames[rand(0, $jumlahNode - 1)];
        if ($u !== $v && !isset($grafRandom[$u][$v])) {
            $w = rand(1, 9);
            $grafRandom[$u][$v] = $w;
            $grafRandom[$v][$u] = $w;
        }
    }

    $_SESSION['graf_custom'] = $grafRandom;
    $_SESSION['node_positions'] = $posRandom;
}

// Handler Tambah / Update Edge (Sambungkan/Ubah Bobot tunggal)
if (isset($_POST['action']) && $_POST['action'] === 'update_edge') {
    $nodeFrom = $_POST['nodeFrom'] ?? '';
    $nodeTo = $_POST['nodeTo'] ?? '';
    $bobotBaru = (int)($_POST['bobotEdge'] ?? 1);

    if ($nodeFrom !== '' && $nodeTo !== '' && $nodeFrom !== $nodeTo && $bobotBaru > 0) {
        if (isset($_SESSION['graf_custom'][$nodeFrom]) && isset($_SESSION['graf_custom'][$nodeTo])) {
            $_SESSION['graf_custom'][$nodeFrom][$nodeTo] = $bobotBaru;
            $_SESSION['graf_custom'][$nodeTo][$nodeFrom] = $bobotBaru; // Tak Berarah (Undirected)
        }
    }
}

// Handler Bulk Update Edges (Edit Bobot Sekaligus)
if (isset($_POST['action']) && $_POST['action'] === 'bulk_update_edges') {
    $bulkEdges = $_POST['edges'] ?? [];
    foreach ($bulkEdges as $edgePair => $bobotVal) {
        $bobotInt = (int)$bobotVal;
        $parts = explode('-', $edgePair);
        if (count($parts) === 2) {
            $u = $parts[0];
            $v = $parts[1];
            if ($bobotInt > 0) {
                if (isset($_SESSION['graf_custom'][$u]) && isset($_SESSION['graf_custom'][$v])) {
                    $_SESSION['graf_custom'][$u][$v] = $bobotInt;
                    $_SESSION['graf_custom'][$v][$u] = $bobotInt;
                }
            } else {
                // Jika bobot di-set 0, hapus koneksi
                if (isset($_SESSION['graf_custom'][$u][$v])) unset($_SESSION['graf_custom'][$u][$v]);
                if (isset($_SESSION['graf_custom'][$v][$u])) unset($_SESSION['graf_custom'][$v][$u]);
            }
        }
    }
}

// Handler Hapus Connection Edge
if (isset($_POST['action']) && $_POST['action'] === 'hapus_edge') {
    $nodeFrom = $_POST['nodeFrom'] ?? '';
    $nodeTo = $_POST['nodeTo'] ?? '';
    if (isset($_SESSION['graf_custom'][$nodeFrom][$nodeTo])) {
        unset($_SESSION['graf_custom'][$nodeFrom][$nodeTo]);
    }
    if (isset($_SESSION['graf_custom'][$nodeTo][$nodeFrom])) {
        unset($_SESSION['graf_custom'][$nodeTo][$nodeFrom]);
    }
}

// Handler Hapus Node
if (isset($_POST['action']) && $_POST['action'] === 'hapus_node') {
    $nodeHapus = $_POST['nodeHapus'] ?? '';
    if (isset($_SESSION['graf_custom'][$nodeHapus])) {
        unset($_SESSION['graf_custom'][$nodeHapus]);
        unset($_SESSION['node_positions'][$nodeHapus]);
        // Hapus juga referensi dari node lain ke node yang dihapus
        foreach ($_SESSION['graf_custom'] as $n => $tetanggaList) {
            if (isset($_SESSION['graf_custom'][$n][$nodeHapus])) {
                unset($_SESSION['graf_custom'][$n][$nodeHapus]);
            }
        }
    }
}

$graf = $_SESSION['graf_custom'];
$nodePositions = $_SESSION['node_positions'];

// Tangani Selection Input Node Awal & Tujuan
$semuaNodeGraf = array_keys($graf);
sort($semuaNodeGraf);

$nodeAwalPilih = $_POST['nodeAwal'] ?? ($semuaNodeGraf[0] ?? 'A');
$nodeTujuanPilih = $_POST['nodeTujuan'] ?? ($semuaNodeGraf[count($semuaNodeGraf)-1] ?? 'D');

if (!in_array($nodeAwalPilih, $semuaNodeGraf) && !empty($semuaNodeGraf)) $nodeAwalPilih = $semuaNodeGraf[0];
if (!in_array($nodeTujuanPilih, $semuaNodeGraf) && !empty($semuaNodeGraf)) $nodeTujuanPilih = $semuaNodeGraf[count($semuaNodeGraf)-1];

// 2. FUNGSI DIJKSTRA DENGAN RECORDING STEP BY STEP
function dijkstraWithSteps($nodeAwal, $nodeTujuan, $graf) {
    $steps = [];
    $jarakTerpendek = [];
    $sudahDikunjungi = [];
    $nodeSebelumnya = [];
    $semuaNode = array_keys($graf);
    sort($semuaNode);

    foreach ($semuaNode as $node) {
        $jarakTerpendek[$node] = PHP_INT_MAX / 4;
        $sudahDikunjungi[$node] = false;
        $nodeSebelumnya[$node] = null;
    }
    $jarakTerpendek[$nodeAwal] = 0;

    $steps[] = [
        'no' => 0,
        'tipe' => 'init',
        'nodeDipilih' => null,
        'jarakTerkecil' => null,
        'jarak' => $jarakTerpendek,
        'visited' => $sudahDikunjungi,
        'sebelum' => $nodeSebelumnya,
        'relaksasi' => [],
        'keterangan' => "INISIALISASI: Jarak[{$nodeAwal}] = 0, node lain = ∞",
    ];

    $jumlahNode = count($semuaNode);
    for ($i = 0; $i < $jumlahNode; $i++) {
        $nodeSaatIni = null;
        $jarakTerkecilSaatIni = PHP_INT_MAX;
        
        foreach ($semuaNode as $node) {
            if ($sudahDikunjungi[$node] === false) {
                if ($jarakTerpendek[$node] < $jarakTerkecilSaatIni) {
                    $jarakTerkecilSaatIni = $jarakTerpendek[$node];
                    $nodeSaatIni = $node;
                }
            }
        }
        
        if ($nodeSaatIni === null) break;
        
        $sudahDikunjungi[$nodeSaatIni] = true;
        $sampaiTujuan = ($nodeTujuan !== '' && $nodeSaatIni === $nodeTujuan);
        $relaksasiList = [];

        if (isset($graf[$nodeSaatIni])) {
            foreach ($graf[$nodeSaatIni] as $tetangga => $bobotJalan) {
                if ($sudahDikunjungi[$tetangga] === false) {
                    $jarakLama = $jarakTerpendek[$tetangga];
                    $jarakAlternatif = $jarakTerpendek[$nodeSaatIni] + $bobotJalan;
                    if ($jarakAlternatif < $jarakLama) {
                        $jarakTerpendek[$tetangga] = $jarakAlternatif;
                        $nodeSebelumnya[$tetangga] = $nodeSaatIni;
                        $relaksasiList[] = [
                            'tetangga' => $tetangga, 
                            'bobot' => $bobotJalan, 
                            'jarakLama' => $jarakLama, 
                            'jarakAlternatif' => $jarakAlternatif, 
                            'status' => 'UPDATE'
                        ];
                    } else {
                        $relaksasiList[] = [
                            'tetangga' => $tetangga, 
                            'bobot' => $bobotJalan, 
                            'jarakLama' => $jarakLama, 
                            'jarakAlternatif' => $jarakAlternatif, 
                            'status' => 'TETAP'
                        ];
                    }
                }
            }
        }

        $steps[] = [
            'no' => $i + 1,
            'tipe' => $sampaiTujuan ? 'goal' : 'process',
            'nodeDipilih' => $nodeSaatIni,
            'jarakTerkecil' => $jarakTerkecilSaatIni,
            'jarak' => $jarakTerpendek,
            'visited' => $sudahDikunjungi,
            'sebelum' => $nodeSebelumnya,
            'relaksasi' => $relaksasiList,
            'keterangan' => "Pilih node '{$nodeSaatIni}' (jarak terkecil = {$jarakTerkecilSaatIni})"
        ];

        if ($sampaiTujuan) break;
    }

    $berhasil = false; 
    $jalurHasil = []; 
    $jarakTotal = $jarakTerpendek[$nodeTujuan] ?? (PHP_INT_MAX/4);
    
    $current = $nodeTujuan; 
    $jalurTerbalik = []; 
    $mundurCount = 0; 
    $maxMundur = $jumlahNode + 3;

    while ($current !== null) { 
        array_unshift($jalurTerbalik, $current); 
        if ($current === $nodeAwal) break; 
        $current = $nodeSebelumnya[$current]; 
        $mundurCount++; 
        if ($mundurCount > $maxMundur) break; 
    }

    if (!empty($jalurTerbalik) && $jalurTerbalik[0] === $nodeAwal) { 
        $berhasil = true; 
        $jalurHasil = $jalurTerbalik; 
    }

    return [
        'berhasil' => $berhasil,
        'jalur' => $jalurHasil,
        'jarakTotal' => $jarakTotal,
        'jarakAkhir' => $jarakTerpendek,
        'sebelumAkhir' => $nodeSebelumnya,
        'steps' => $steps,
        'semuaNode' => $semuaNode
    ];
}

// Jalankan kalkulasi Dijkstra
$hasilKalkulasi = dijkstraWithSteps($nodeAwalPilih, $nodeTujuanPilih, $graf);
$stepsList = $hasilKalkulasi['steps'] ?? [];
$nodesSorted = $hasilKalkulasi['semuaNode'] ?? $semuaNodeGraf; 
sort($nodesSorted);

function formatJarak($val) { 
    if ($val === null) return '—'; 
    if ($val >= PHP_INT_MAX / 4) return '∞'; 
    return (string)(int)$val; 
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Algoritma Dijkstra - Versi Visual & Interactive Dashboard</title>
    <!-- CDN Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
        }
        .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }
        /* Custom scrollbar style */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen">

    <!-- Navbar / Header Top -->
    <header class="sticky top-0 z-50 bg-white/80 backdrop-blur-md border-b border-slate-200 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="p-2.5 bg-blue-600 text-white rounded-xl shadow-md shadow-blue-500/20">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                </div>
                <div>
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight flex items-center gap-2">
                        Algoritma Dijkstra 
                        <span class="text-xs px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-700 font-semibold border border-blue-200">
                            Interactive & Visual Edition
                        </span>
                    </h1>
                    <p class="text-xs text-slate-500">Visualisasi Graf SVG • Chart Analisis • Relaksasi Step-by-Step</p>
                </div>
            </div>

            <!-- Simulation Controls / Selector Form -->
            <form method="POST" class="flex items-center gap-2 bg-slate-100 p-1.5 rounded-xl border border-slate-200">
                <div class="flex items-center gap-1.5 px-2">
                    <label class="text-xs font-semibold text-slate-600">Awal:</label>
                    <select name="nodeAwal" class="bg-white text-xs font-bold text-slate-800 rounded-lg px-2.5 py-1.5 border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <?php foreach($semuaNodeGraf as $n): ?>
                            <option value="<?= $n ?>" <?= $n === $nodeAwalPilih ? 'selected' : '' ?>>Node <?= $n ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="flex items-center gap-1.5 px-2 border-l border-slate-300">
                    <label class="text-xs font-semibold text-slate-600">Tujuan:</label>
                    <select name="nodeTujuan" class="bg-white text-xs font-bold text-slate-800 rounded-lg px-2.5 py-1.5 border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <?php foreach($semuaNodeGraf as $n): ?>
                            <option value="<?= $n ?>" <?= $n === $nodeTujuanPilih ? 'selected' : '' ?>>Node <?= $n ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-4 py-1.5 rounded-lg transition-all shadow-sm flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Hitung Jalur
                </button>
            </form>
        </div>
    </header>

    <!-- Main Container -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

        <!-- Educational Section: Konsep & Perhitungan Manual -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm space-y-4">
            <div class="flex items-center gap-3 border-b border-slate-100 pb-3">
                <div class="p-2 bg-blue-100 text-blue-700 rounded-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Mengenal Algoritma Dijkstra & Contoh Perhitungan Manual</h2>
                    <p class="text-xs text-slate-500">Panduan Teori & Simulasi Matematika Sederhana untuk Mahasiswa</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
                <!-- Deskripsi Teori -->
                <div class="space-y-3 text-slate-600 leading-relaxed">
                    <p>
                        <strong>Algoritma Dijkstra</strong> (diciptakan oleh ilmuwan komputer <em>Edsger W. Dijkstra</em> pada tahun 1956) adalah salah satu algoritma paling populer untuk menemukan jalur terpendek (<em>Shortest Path</em>) dari satu titik awal (node sumber) ke titik-titik lainnya dalam sebuah Graf berbobot positif.
                    </p>
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200 text-xs space-y-1.5">
                        <p class="font-bold text-slate-800">📌 Kata Kunci Utama:</p>
                        <ul class="list-disc list-inside space-y-1 text-slate-600">
                            <li><strong class="text-blue-600">Greedy Approach:</strong> Selalu memilih node belum dikunjungi dengan jarak paling kecil.</li>
                            <li><strong class="text-blue-600">Relaksasi (Relaxation):</strong> Meng-update jarak jika rute baru lebih pendek: <code class="bg-white px-1 py-0.5 rounded border text-[11px] font-mono text-blue-700">Jarak[V] = min(Jarak[V], Jarak[U] + Bobot(U➔V))</code></li>
                            <li><strong class="text-blue-600">Syarat Mutlak:</strong> Bobot garis/jarak TIDAK boleh bertanda negatif.</li>
                        </ul>
                    </div>
                </div>

                <!-- Ringkasan Konsep Relaksasi -->
                <div class="bg-blue-50/60 p-4 rounded-xl border border-blue-100 space-y-2 text-xs">
                    <h3 class="font-bold text-blue-900 text-sm flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        3 Langkah Utama Algoritma:
                    </h3>
                    <ol class="list-decimal list-inside space-y-2 text-slate-700 leading-relaxed">
                        <li><strong>Inisialisasi:</strong> Jarak node awal di-set ke <code class="font-bold font-mono text-blue-700">0</code>, seluruh node lain di-set ke <code class="font-bold font-mono text-blue-700">∞ (Tak Terhingga)</code>.</li>
                        <li><strong>Pencarian & Relaksasi:</strong> Ambil node belum visited dengan jarak terkecil, tandai sebagai <em>Visited</em>, lalu perbarui jarak ke tetangga-tetangganya.</li>
                        <li><strong>Rekonstruksi Jalur:</strong> Lacak balik dari node Tujuan ke node Awal menggunakan array <code class="font-mono text-blue-700 font-semibold">nodeSebelumnya</code>.</li>
                    </ol>
                </div>
            </div>

            <!-- Rumus Matematika Relaksasi Edge (Formal & Sederhana) -->
            <div class="bg-gradient-to-r from-blue-900 to-slate-900 text-white rounded-xl p-4 shadow-sm border border-slate-800 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-blue-400 flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M12 7h.01M15 7h.01M16 21H8a2 2 0 01-2-2V5a2 2 0 012-2h8a2 2 0 012 2v14a2 2 0 01-2 2z"/></svg>
                        Rumus Matematis Relaksasi Edge (Relaxation Formula)
                    </h3>
                    <span class="text-[10px] font-mono bg-blue-500/20 text-blue-300 px-2 py-0.5 rounded border border-blue-400/30">Fungsi Jarak Min</span>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-center pt-1">
                    <!-- Rumus Persamaan -->
                    <div class="bg-slate-950/70 p-3 rounded-lg border border-slate-800 font-mono text-center space-y-1">
                        <div class="text-xs text-slate-400">Persamaan Relaksasi dari Node <span class="text-blue-400 font-bold">U</span> ke Node <span class="text-emerald-400 font-bold">V</span>:</div>
                        <div class="text-sm font-extrabold text-emerald-400 tracking-wide py-1">
                            Jarak[V] = min( Jarak[V], Jarak[U] + Bobot(U ➔ V) )
                        </div>
                        <div class="text-[10px] text-slate-500">Jika (Jarak[U] + Bobot(U➔V) &lt; Jarak[V]) ➔ Update Jarak[V] & Predecessor[V] = U</div>
                    </div>

                    <!-- Keterangan Simbol Rumus -->
                    <div class="text-xs space-y-1 text-slate-300">
                        <p><strong class="text-blue-400 font-mono">Jarak[U]</strong> = Jarak terpendek dari awal menuju titik transit <code>U</code>.</p>
                        <p><strong class="text-emerald-400 font-mono">Jarak[V]</strong> = Jarak terpendek saat ini menuju titik tujuan <code>V</code>.</p>
                        <p><strong class="text-amber-400 font-mono">Bobot(U ➔ V)</strong> = Jarak langsung dari titik <code>U</code> ke titik <code>V</code>.</p>
                    </div>
                </div>

                <!-- Collapsible / Accordion Penjelasan Makna Rumus -->
                <details class="group bg-slate-950/80 rounded-lg border border-slate-800 text-xs overflow-hidden transition-all">
                    <summary class="flex items-center justify-between p-3 font-semibold text-blue-300 cursor-pointer hover:bg-slate-800/50 select-none">
                        <span class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-amber-400 group-open:rotate-90 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            🔍 Apa maksud & cara kerja dari rumus ini? (Klik untuk membuka penjelasan lengkap)
                        </span>
                        <span class="text-[10px] bg-amber-400/20 text-amber-300 px-2 py-0.5 rounded font-mono font-normal">Contoh Studi Kasus</span>
                    </summary>

                    <div class="p-4 pt-2 text-slate-300 space-y-3 border-t border-slate-800/80 leading-relaxed font-sans">
                        <p>
                            Secara sederhana, rumus ini bermakna: 
                            <em class="text-amber-300">"Apakah melintas via tempat transit <strong>U</strong> menghasilkan rute yang LEBIH PENDEK untuk menuju ke tempat <strong>V</strong>, dibanding rute lama yang kita miliki sejauh ini?"</em>
                        </p>

                        <!-- Studi Kasus 1: Rumah -> Minimarket -> Kampus -->
                        <div class="bg-slate-900 p-3 rounded-lg border border-slate-800 space-y-2 text-xs">
                            <p class="font-bold text-white flex items-center gap-1.5">
                                💡 Studi Kasus 1 (Perjalanan Harian: Rumah ➔ Minimarket ➔ Kampus):
                            </p>
                            <ul class="list-disc list-inside space-y-1 text-slate-300 text-[11.5px]">
                                <li><strong>Rute Lama (Jarak[C]):</strong> Jalan langsung dari Rumah (A) ke Kampus (C) jaraknya <strong>4 km</strong>. <code class="text-blue-300 font-mono">Jarak[C] = 4</code></li>
                                <li><strong>Rute Transit via Minimarket (B):</strong> Jarak Rumah (A) ke Minimarket (B) = <strong>1 km</strong>, dan B ke C = <strong>2 km</strong>.</li>
                            </ul>

                            <div class="bg-slate-950 p-2.5 rounded font-mono text-[11px] text-emerald-400 space-y-1">
                                <div>Jarak[C] = min( Jarak[C], Jarak[B] + Bobot(B ➔ C) )</div>
                                <div>Jarak[C] = min( 4, 1 + 2 ) ➔ min( 4, 3 ) = <strong class="text-emerald-300">3 km (UPDATE!)</strong></div>
                            </div>
                        </div>

                        <!-- Studi Kasus 2: Kurir Paket Logistics (Gudang -> Hub Sub-Distribusi -> Alamat Pembeli) -->
                        <div class="bg-slate-900 p-3 rounded-lg border border-slate-800 space-y-2 text-xs">
                            <p class="font-bold text-white flex items-center gap-1.5">
                                🚚 Studi Kasus 2 (Pengiriman Paket Kurir: Gudang Utama ➔ Hub Transit ➔ Rumah Pembeli):
                            </p>
                            <ul class="list-disc list-inside space-y-1 text-slate-300 text-[11.5px]">
                                <li><strong>Rute Lama (Jarak[Rumah]):</strong> Jalan tol utama langsung dari Gudang (G) ke Rumah Pembeli (P) macet & jaraknya <strong>15 km</strong>. <code class="text-blue-300 font-mono">Jarak[P] = 15</code></li>
                                <li><strong>Rute Transit via Hub Sub-Distribusi (H):</strong>
                                    <ul class="list-circle list-inside pl-4 text-slate-400">
                                        <li>Jarak Gudang (G) ke Hub Transit (H) = <strong>6 km</strong> (<code class="text-blue-300 font-mono">Jarak[H] = 6</code>).</li>
                                        <li>Jarak Hub Transit (H) ke Rumah Pembeli (P) = <strong>4 km</strong> (<code class="text-amber-300 font-mono">Bobot(H ➔ P) = 4</code>).</li>
                                    </ul>
                                </li>
                            </ul>

                            <div class="bg-slate-950 p-2.5 rounded font-mono text-[11px] text-emerald-400 space-y-1">
                                <div>Jarak[P] = min( Jarak[P], Jarak[H] + Bobot(H ➔ P) )</div>
                                <div>Jarak[P] = min( 15, 6 + 4 )</div>
                                <div class="font-bold text-emerald-300">Jarak[P] = min( 15, 10 ) ➔ HASIL AKHIR: 10 km (UPDATE LEBIH CEPAT 5 KM!)</div>
                            </div>
                        </div>

                        <!-- Studi Kasus 3: Penerbangan Transit Pesawat (Bandara Origin -> Bandara Transit -> Bandara Destination) -->
                        <div class="bg-slate-900 p-3 rounded-lg border border-slate-800 space-y-2 text-xs">
                            <p class="font-bold text-white flex items-center gap-1.5">
                                ✈️ Studi Kasus 3 (Navigasi Penerbangan Pesawat: Jakarta ➔ Singapore ➔ Tokyo):
                            </p>
                            <ul class="list-disc list-inside space-y-1 text-slate-300 text-[11.5px]">
                                <li><strong>Rute Lama (Jarak[Tokyo]):</strong> Penerbangan direct dari Jakarta (CGK) ke Tokyo (HND) waktu tempuhnya <strong>7.5 Jam</strong>. <code class="text-blue-300 font-mono">Jarak[Tokyo] = 7.5</code></li>
                                <li><strong>Rute Transit via Singapore (SIN):</strong>
                                    <ul class="list-circle list-inside pl-4 text-slate-400">
                                        <li>Waktu Penerbangan Jakarta (CGK) ke Singapore (SIN) = <strong>1.5 Jam</strong> (<code class="text-blue-300 font-mono">Jarak[SIN] = 1.5</code>).</li>
                                        <li>Waktu Penerbangan Singapore (SIN) ke Tokyo (HND) = <strong>5.0 Jam</strong> (<code class="text-amber-300 font-mono">Bobot(SIN ➔ HND) = 5.0</code>).</li>
                                    </ul>
                                </li>
                            </ul>

                            <div class="bg-slate-950 p-2.5 rounded font-mono text-[11px] text-emerald-400 space-y-1">
                                <div>Waktu[Tokyo] = min( Waktu[Tokyo], Waktu[SIN] + Bobot(SIN ➔ HND) )</div>
                                <div>Waktu[Tokyo] = min( 7.5, 1.5 + 5.0 )</div>
                                <div class="font-bold text-emerald-300">Waktu[Tokyo] = min( 7.5, 6.5 ) ➔ HASIL AKHIR: 6.5 Jam (UPDATE LEBIH HEMAT 1 JAM!)</div>
                            </div>
                        </div>

                        <p class="text-[11px] text-slate-400">
                            <strong>Kesimpulan Umum:</strong> Algoritma Dijkstra terus menguji setiap titik transit $U$. Jika ditemukan bahwa memotong jalur melalui $U$ menghasilkan nilai akumulasi total yang lebih kecil, maka rute ke titik tujuan $V$ diperbarui dan predecessor-nya langsung dicatat.
                        </p>
                    </div>
                </details>
            </div>

            <!-- Contoh Perhitungan Manual (Tabel Simulasi) -->
            <div class="pt-2">
                <h3 class="text-sm font-bold text-slate-800 mb-2 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    Simulasi Hitung Manual (Rute A ➔ D) pada Graf Default
                </h3>
                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-100 text-slate-700 font-bold border-b border-slate-200">
                                <th class="p-2.5 w-24">Tahap</th>
                                <th class="p-2.5">Node Terpilih</th>
                                <th class="p-2.5 font-mono">Tabel Jarak (A, B, C, D)</th>
                                <th class="p-2.5">Proses Relaksasi & Penjelasan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 font-sans">
                            <tr class="bg-white">
                                <td class="p-2.5 font-semibold text-slate-500">Awal</td>
                                <td class="p-2.5 text-slate-400 font-mono">—</td>
                                <td class="p-2.5 font-mono font-semibold text-blue-700">A=0, B=∞, C=∞, D=∞</td>
                                <td class="p-2.5 text-slate-600">Inisialisasi: Jarak[A]=0, node lain dianggap tak terhingga (∞).</td>
                            </tr>
                            <tr class="bg-slate-50/60">
                                <td class="p-2.5 font-semibold text-slate-700">Iterasi 1</td>
                                <td class="p-2.5"><span class="px-2 py-0.5 bg-blue-100 text-blue-800 font-bold font-mono rounded">Node A</span></td>
                                <td class="p-2.5 font-mono font-semibold text-slate-800">A=0, B=1, C=4, D=∞</td>
                                <td class="p-2.5 text-slate-600">Cek tetangga A ➔ B=min(∞, 0+1)=1; C=min(∞, 0+4)=4. Tandai A visited.</td>
                            </tr>
                            <tr class="bg-white">
                                <td class="p-2.5 font-semibold text-slate-700">Iterasi 2</td>
                                <td class="p-2.5"><span class="px-2 py-0.5 bg-blue-100 text-blue-800 font-bold font-mono rounded">Node B</span></td>
                                <td class="p-2.5 font-mono font-semibold text-slate-800">A=0, B=1, <strong class="text-emerald-600">C=3</strong>, D=6</td>
                                <td class="p-2.5 text-slate-600">B terpilih (jarak terkecil=1). Cek tetangga B ➔ C=min(4, 1+2)=<strong class="text-emerald-600">3 (UPDATE!)</strong>; D=min(∞, 1+5)=6.</td>
                            </tr>
                            <tr class="bg-slate-50/60">
                                <td class="p-2.5 font-semibold text-slate-700">Iterasi 3</td>
                                <td class="p-2.5"><span class="px-2 py-0.5 bg-blue-100 text-blue-800 font-bold font-mono rounded">Node C</span></td>
                                <td class="p-2.5 font-mono font-semibold text-slate-800">A=0, B=1, C=3, <strong class="text-emerald-600">D=4</strong></td>
                                <td class="p-2.5 text-slate-600">C terpilih (jarak terkecil=3). Cek tetangga C ➔ D=min(6, 3+1)=<strong class="text-emerald-600">4 (UPDATE!)</strong>. Tandai C visited.</td>
                            </tr>
                            <tr class="bg-emerald-50/40">
                                <td class="p-2.5 font-semibold text-emerald-800">Iterasi 4</td>
                                <td class="p-2.5"><span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 font-bold font-mono rounded">Node D</span></td>
                                <td class="p-2.5 font-mono font-bold text-emerald-700">A=0, B=1, C=3, D=4</td>
                                <td class="p-2.5 text-emerald-800 font-semibold">Node D (Tujuan) terpilih dengan jarak 4. Selesai! Jalur: <strong>A ➔ B ➔ C ➔ D</strong>.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            <!-- Glosarium Istilah & Arti Logo / Label Visual -->
            <div class="pt-4 border-t border-slate-100">
                <h3 class="text-sm font-bold text-slate-800 mb-3 flex items-center gap-2">
                    <svg class="w-4 h-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h10M7 11h10M7 15h10M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z"/></svg>
                    Glosarium Istilah & Panduan Arti Logo / Label Visual
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                    <!-- Glosarium Istilah Kode -->
                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 space-y-2.5">
                        <p class="font-bold text-slate-900 flex items-center gap-1.5 border-b border-slate-200 pb-1.5">
                            📖 Glosarium Istilah Algoritma & Variabel Kode
                        </p>
                        <ul class="space-y-2 text-slate-600">
                            <li>
                                <code class="font-mono bg-blue-100 text-blue-800 px-1.5 py-0.5 rounded font-bold">$nodeAwal (Source)</code>: Titik keberangkatan / posisi awal pencarian rute.
                            </li>
                            <li>
                                <code class="font-mono bg-emerald-100 text-emerald-800 px-1.5 py-0.5 rounded font-bold">$nodeTujuan (Target)</code>: Titik destinasi akhir yang ingin dicapai.
                            </li>
                            <li>
                                <code class="font-mono bg-purple-100 text-purple-800 px-1.5 py-0.5 rounded font-bold">$jarakTerpendek</code>: Array penyimpan estimasi jarak akumulasi terkecil dari node awal ke setiap node.
                            </li>
                            <li>
                                <code class="font-mono bg-amber-100 text-amber-800 px-1.5 py-0.5 rounded font-bold">$sudahDikunjungi (Visited)</code>: Menandai node yang rute terpendeknya sudah dipastikan **Final** dan tak akan diubah lagi.
                            </li>
                            <li>
                                <code class="font-mono bg-rose-100 text-rose-800 px-1.5 py-0.5 rounded font-bold">$nodeSebelumnya (Predecessor)</code>: Catatan jejak "berasal dari mana" untuk melacak rute terbalik saat algoritma selesai.
                            </li>
                            <li>
                                <code class="font-mono bg-slate-200 text-slate-800 px-1.5 py-0.5 rounded font-bold">∞ (Tak Terhingga)</code>: Nilai placeholder awal yang menandakan titik belum terjangkau atau tidak ada koneksi.
                            </li>
                        </ul>
                    </div>

                    <!-- Panduan Arti Logo & Label Visual -->
                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 space-y-2.5">
                        <p class="font-bold text-slate-900 flex items-center gap-1.5 border-b border-slate-200 pb-1.5">
                            🎨 Arti Logo, Warna, dan Label Simbol Visual
                        </p>
                        <div class="space-y-2 text-slate-600">
                            <div class="flex items-start gap-2.5">
                                <span class="w-4 h-4 rounded-full bg-blue-600 flex-shrink-0 mt-0.5 border border-blue-400"></span>
                                <div>
                                    <strong class="text-slate-800">Lingkaran Biru (Node Awal):</strong> Titik keberangkatan awal yang dipilih oleh pengguna.
                                </div>
                            </div>
                            <div class="flex items-start gap-2.5">
                                <span class="w-4 h-4 rounded-full bg-emerald-600 flex-shrink-0 mt-0.5 border border-emerald-400"></span>
                                <div>
                                    <strong class="text-slate-800">Lingkaran Hijau (Node Tujuan):</strong> Titik target destinasi yang dicari jalurnya.
                                </div>
                            </div>
                            <div class="flex items-start gap-2.5">
                                <span class="w-6 h-1 bg-emerald-500 flex-shrink-0 mt-2"></span>
                                <div>
                                    <strong class="text-slate-800">Garis Hijau Tebal (Shortest Path Edge):</strong> Jalur penghubung yang terpilih sebagai Rute Terpendek paling optimal.
                                </div>
                            </div>
                            <div class="flex items-start gap-2.5">
                                <span class="w-6 h-1 border-b-2 border-dashed border-slate-400 flex-shrink-0 mt-2"></span>
                                <div>
                                    <strong class="text-slate-800">Garis Abu Putus-putus (Edge Biasa):</strong> Jalur alternatif antar titik yang tidak terpilih atau lebih jauh.
                                </div>
                            </div>
                            <div class="flex items-start gap-2.5">
                                <span class="px-1.5 py-0.5 bg-emerald-100 text-emerald-800 font-mono text-[10px] font-bold rounded flex-shrink-0 mt-0.5">⚡ RELAKSASI</span>
                                <div>
                                    <strong class="text-slate-800">Badge Relaksasi:</strong> Menandakan terjadi **pembaruan rute** karena ditemukan jalur baru yang lebih pendek.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section Editor / Manajemen Node & Bobot Graf -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                <div class="flex items-center gap-3">
                    <div class="p-2 bg-purple-100 text-purple-700 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Manajemen Node & Ubah Nilai Jarak/Bobot Graf</h2>
                        <p class="text-xs text-slate-500">Tambah node baru, hubungkan garis/edge, ubah nilai bobot jarak, atau reset ke graf default</p>
                    </div>
                </div>

                <!-- Form Reset ke Default -->
                <form method="POST" onsubmit="return confirm('Kembalikan susunan graf ke contoh default?');">
                    <input type="hidden" name="action" value="reset_graf">
                    <button type="submit" class="bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold px-3 py-1.5 rounded-lg border border-rose-200 transition-colors flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        Reset Graf Default
                    </button>
                </form>
            </div>

            <!-- Form Control Grid -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 text-xs">
                
                <!-- 1. Generate Random Graf -->
                <div class="bg-purple-50/70 p-4 rounded-xl border border-purple-200 space-y-2">
                    <h3 class="font-bold text-purple-900 flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
                        Generate Graf Random
                    </h3>
                    <form method="POST" class="space-y-2">
                        <input type="hidden" name="action" value="generate_random">
                        <div class="flex items-center gap-1.5">
                            <span class="text-slate-600 font-semibold">Node:</span>
                            <input type="number" name="jumlahNodeRandom" value="5" min="3" max="10" required class="w-full bg-white font-mono font-bold text-slate-800 rounded-lg border border-slate-300 px-2.5 py-1.5 focus:ring-2 focus:ring-purple-500 focus:outline-none">
                            <span class="text-[10px] text-slate-400 font-mono">(3-10)</span>
                        </div>
                        <button type="submit" class="w-full bg-purple-600 hover:bg-purple-700 text-white font-bold px-3 py-1.5 rounded-lg transition-colors flex items-center justify-center gap-1 shadow-sm">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            Generate Random
                        </button>
                    </form>
                </div>

                <!-- 2. Tambah Node Baru -->
                <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 space-y-2">
                    <h3 class="font-bold text-slate-800 flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                        Tambah Node Baru
                    </h3>
                    <form method="POST" class="flex items-center gap-2">
                        <input type="hidden" name="action" value="tambah_node">
                        <input type="text" name="namaNodeBaru" placeholder="Contoh: E" maxlength="3" required class="w-full bg-white text-xs font-bold uppercase rounded-lg border border-slate-300 px-3 py-1.5 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-3 py-1.5 rounded-lg transition-colors flex-shrink-0">
                            + Tambah
                        </button>
                    </form>
                </div>

                <!-- 3. Hubungkan / Ubah Nilai Bobot Edge -->
                <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 space-y-2 md:col-span-2">
                    <h3 class="font-bold text-slate-800 flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        Hubungkan Node & Ubah Nilai Bobot Jarak
                    </h3>
                    <form method="POST" class="flex flex-wrap items-center gap-2">
                        <input type="hidden" name="action" value="update_edge">
                        <div class="flex items-center gap-1">
                            <span class="text-slate-500">Dari:</span>
                            <select name="nodeFrom" class="bg-white font-bold rounded-lg border border-slate-300 px-2 py-1.5 focus:ring-2 focus:ring-emerald-500">
                                <?php foreach($semuaNodeGraf as $n): ?>
                                    <option value="<?= $n ?>"><?= $n ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="flex items-center gap-1">
                            <span class="text-slate-500">Ke:</span>
                            <select name="nodeTo" class="bg-white font-bold rounded-lg border border-slate-300 px-2 py-1.5 focus:ring-2 focus:ring-emerald-500">
                                <?php foreach($semuaNodeGraf as $n): ?>
                                    <option value="<?= $n ?>" <?= $n === 'B' ? 'selected' : '' ?>><?= $n ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="flex items-center gap-1">
                            <span class="text-slate-500">Bobot Jarak:</span>
                            <input type="number" name="bobotEdge" value="3" min="1" max="99" required class="w-16 bg-white font-mono font-bold rounded-lg border border-slate-300 px-2 py-1.5 focus:ring-2 focus:ring-emerald-500">
                        </div>

                        <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-3 py-1.5 rounded-lg transition-colors">
                            Simpan / Update Bobot
                        </button>
                    </form>
                </div>
            </div>

            <!-- Tabel Connection Edge dengan Fitur Bulk Edit & Quick Hapus -->
            <div class="pt-4 border-t border-slate-100 space-y-3">
                <form method="POST">
                    <input type="hidden" name="action" value="bulk_update_edges">

                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                Tabel Connection Edge & Bulk Edit Bobot
                            </h3>
                            <p class="text-[11px] text-slate-500">Ubah nilai bobot secara bersamaan (bulk) lalu klik tombol Simpan Perubahan</p>
                        </div>

                        <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-3.5 py-1.5 rounded-lg shadow-sm transition-all flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            Simpan Perubahan Bulk
                        </button>
                    </div>

                    <div class="overflow-x-auto rounded-xl border border-slate-200 mt-2">
                        <table class="w-full text-xs text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-100 text-slate-700 font-bold uppercase border-b border-slate-200">
                                    <th class="p-2.5 w-12 text-center">No</th>
                                    <th class="p-2.5">Node Asal (From)</th>
                                    <th class="p-2.5">Node Tujuan (To)</th>
                                    <th class="p-2.5 w-36">Bobot Jarak (Bulk Edit)</th>
                                    <th class="p-2.5 w-24 text-center">Aksi Hapus</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 font-sans">
                                <?php 
                                $edgesShown = [];
                                $edgeCounter = 0;
                                foreach ($graf as $u => $neighbors) {
                                    foreach ($neighbors as $v => $w) {
                                        $k = $u < $v ? "{$u}-{$v}" : "{$v}-{$u}";
                                        if (in_array($k, $edgesShown)) continue;
                                        $edgesShown[] = $k;
                                        $edgeCounter++;
                                        ?>
                                        <tr class="hover:bg-slate-50 transition-colors">
                                            <td class="p-2.5 text-center font-mono text-slate-400 font-semibold"><?= $edgeCounter ?></td>
                                            <td class="p-2.5">
                                                <span class="inline-flex items-center gap-1 font-bold text-slate-800 bg-slate-100 px-2 py-0.5 rounded border border-slate-200 font-mono">
                                                    Node <?= $u ?>
                                                </span>
                                            </td>
                                            <td class="p-2.5">
                                                <span class="inline-flex items-center gap-1 font-bold text-slate-800 bg-slate-100 px-2 py-0.5 rounded border border-slate-200 font-mono">
                                                    Node <?= $v ?>
                                                </span>
                                            </td>
                                            <td class="p-2.5">
                                                <div class="flex items-center gap-1">
                                                    <input type="number" name="edges[<?= $k ?>]" value="<?= $w ?>" min="1" max="99" class="w-20 bg-white font-mono font-bold text-blue-700 border border-slate-300 rounded-lg px-2.5 py-1 text-xs focus:ring-2 focus:ring-blue-500 focus:outline-none shadow-inner">
                                                    <span class="text-[10px] text-slate-400 font-mono">satuan</span>
                                                </div>
                                            </td>
                                            <td class="p-2.5 text-center">
                                                <button type="submit" name="action" value="hapus_edge" onclick="this.form.action_edge_from.value='<?= $u ?>'; this.form.action_edge_to.value='<?= $v ?>';" class="text-rose-600 hover:bg-rose-50 border border-rose-200 px-2 py-1 rounded text-[11px] font-bold transition-colors">
                                                    Hapus
                                                </button>
                                            </td>
                                        </tr>
                                        <?php
                                    }
                                }
                                if ($edgeCounter === 0):
                                ?>
                                <tr>
                                    <td colspan="5" class="p-4 text-center text-slate-400 italic">Belum ada hubungan edge antar node. Silakan hubungkan node pada form di atas.</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Hidden inputs untuk aksi hapus tunggal via tombol tabel -->
                    <input type="hidden" name="action_edge_from" id="action_edge_from">
                    <input type="hidden" name="action_edge_to" id="action_edge_to">
                </form>
            </div>
        </div>

        <!-- Top Overview Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <!-- Card 1: Node Awal & Tujuan -->
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Rute Pencarian</p>
                    <div class="mt-1 text-xl font-extrabold text-slate-800 flex items-center gap-2">
                        <span class="px-2.5 py-0.5 bg-blue-100 text-blue-700 rounded-md"><?= $nodeAwalPilih ?></span>
                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                        <span class="px-2.5 py-0.5 bg-emerald-100 text-emerald-700 rounded-md"><?= $nodeTujuanPilih ?></span>
                    </div>
                </div>
                <div class="p-3 bg-slate-100 rounded-xl text-slate-500">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l5.447 2.724A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                </div>
            </div>

            <!-- Card 2: Status Hasil -->
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Status Path</p>
                    <div class="mt-1 text-xl font-extrabold text-slate-800 flex items-center gap-2">
                        <?php if($hasilKalkulasi['berhasil']): ?>
                            <span class="text-emerald-600 flex items-center gap-1.5">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                Terhubung
                            </span>
                        <?php else: ?>
                            <span class="text-rose-600 flex items-center gap-1.5">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                Tidak Terhubung
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="p-3 bg-slate-100 rounded-xl text-slate-500">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>

            <!-- Card 3: Total Jarak Terpendek -->
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Jarak Minimum</p>
                    <div class="mt-1 text-2xl font-black text-blue-600 font-mono">
                        <?= formatJarak($hasilKalkulasi['jarakTotal']) ?>
                    </div>
                </div>
                <div class="p-3 bg-blue-50 text-blue-600 rounded-xl">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>

            <!-- Card 4: Jalur Terpendek Rinci -->
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center justify-between">
                <div class="overflow-hidden">
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Rute Terpendek (Jalur)</p>
                    <div class="mt-1 text-sm font-bold text-slate-800 font-mono truncate">
                        <?php if($hasilKalkulasi['berhasil']): ?>
                            <?= implode(' ➔ ', $hasilKalkulasi['jalur']) ?>
                        <?php else: ?>
                            <span class="text-slate-400 text-xs italic">Tidak ada jalur</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="p-3 bg-emerald-50 text-emerald-600 rounded-xl flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l5.447 2.724A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                </div>
            </div>
        </div>

        <!-- Section Main Visuals: Interactive SVG Graph + Analytics Chart -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            
            <!-- Left Panel (7 Cols): SVG Visual Graph -->
            <div class="lg:col-span-7 bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex flex-col justify-between">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 flex items-center gap-2">
                            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/></svg>
                            Visualisasi Graf (SVG Display)
                        </h2>
                        <p class="text-xs text-slate-500">Garis hijau tebal menandakan Rute Terpendek (Shortest Path) dari <?= $nodeAwalPilih ?> ke <?= $nodeTujuanPilih ?></p>
                    </div>
                    <span class="text-xs bg-slate-100 text-slate-600 px-2.5 py-1 rounded-md font-mono">Dynamic SVG</span>
                </div>

                <!-- SVG Area -->
                <div class="relative w-full bg-slate-900 rounded-xl p-4 overflow-hidden border border-slate-800 flex items-center justify-center min-h-[340px]">
                    <svg id="svgGraph" viewBox="0 0 560 300" class="w-full h-auto max-w-[560px]">
                        <defs>
                            <!-- Arrowhead Marker Gray -->
                            <marker id="arrow" viewBox="0 0 10 10" refX="28" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
                                <path d="M 0 0 L 10 5 L 0 10 z" fill="#64748b"/>
                            </marker>
                            <!-- Arrowhead Marker Green (Shortest Path) -->
                            <marker id="arrow-active" viewBox="0 0 10 10" refX="28" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse">
                                <path d="M 0 0 L 10 5 L 0 10 z" fill="#10b981"/>
                            </marker>
                        </defs>

                        <?php
                        // Helper untuk cek apakah edge (u, v) termasuk dalam jalur terpendek
                        $jalurNodes = $hasilKalkulasi['jalur'];
                        $isEdgeInShortestPath = function($u, $v) use ($jalurNodes, $hasilKalkulasi) {
                            if (!$hasilKalkulasi['berhasil'] || empty($jalurNodes)) return false;
                            for ($idx = 0; $idx < count($jalurNodes) - 1; $idx++) {
                                if (($jalurNodes[$idx] === $u && $jalurNodes[$idx+1] === $v) ||
                                    ($jalurNodes[$idx] === $v && $jalurNodes[$idx+1] === $u)) {
                                    return true;
                                }
                            }
                            return false;
                        };

                        // Render Edges/Garis Penghubung
                        $drawnEdges = [];
                        foreach ($graf as $u => $neighbors) {
                            foreach ($neighbors as $v => $weight) {
                                // Hindari gambar garis ganda untuk graf tak berarah
                                $edgeKey = $u < $v ? "{$u}-{$v}" : "{$v}-{$u}";
                                if (in_array($edgeKey, $drawnEdges)) continue;
                                $drawnEdges[] = $edgeKey;

                                $posU = $nodePositions[$u] ?? ['x' => 100, 'y' => 100];
                                $posV = $nodePositions[$v] ?? ['x' => 200, 'y' => 200];
                                $isPath = $isEdgeInShortestPath($u, $v);

                                // Midpoint & Vektor Perpendikular (Offset) agar label bobot tidak menutupi garis
                                $midX = ($posU['x'] + $posV['x']) / 2;
                                $midY = ($posU['y'] + $posV['y']) / 2;

                                $dx = $posV['x'] - $posU['x'];
                                $dy = $posV['y'] - $posU['y'];
                                $len = sqrt($dx * $dx + $dy * $dy) ?: 1;

                                // Offset 14px tegak lurus dari garis
                                $offsetX = (-$dy / $len) * 14;
                                $offsetY = ($dx / $len) * 14;

                                $labelX = $midX + $offsetX;
                                $labelY = $midY + $offsetY;

                                $strokeColor = $isPath ? '#10b981' : '#475569';
                                $strokeWidth = $isPath ? '4' : '2';
                                $dashArray   = $isPath ? 'none' : '4 4';
                                ?>
                                <g class="edge-group">
                                    <line x1="<?= $posU['x'] ?>" y1="<?= $posU['y'] ?>" 
                                          x2="<?= $posV['x'] ?>" y2="<?= $posV['y'] ?>" 
                                          stroke="<?= $strokeColor ?>" 
                                          stroke-width="<?= $strokeWidth ?>"
                                          stroke-dasharray="<?= $dashArray ?>"
                                          marker-end="<?= $isPath ? 'url(#arrow-active)' : 'url(#arrow)' ?>"/>

                                    <!-- Label Bobot Edge (Offset terpisah dari garis) -->
                                    <rect x="<?= $labelX - 12 ?>" y="<?= $labelY - 12 ?>" width="24" height="24" rx="6" 
                                          fill="<?= $isPath ? '#064e3b' : '#1e293b' ?>" 
                                          stroke="<?= $isPath ? '#10b981' : '#334155' ?>" stroke-width="1.5"/>
                                    <text x="<?= $labelX ?>" y="<?= $labelY + 4 ?>" text-anchor="middle" fill="<?= $isPath ? '#34d399' : '#94a3b8' ?>" font-size="12" font-weight="bold" font-family="JetBrains Mono"><?= $weight ?></text>
                                </g>
                                <?php
                            }
                        }

                        // Render Nodes / Lingkaran Node
                        foreach ($nodePositions as $node => $pos) {
                            $isStart = ($node === $nodeAwalPilih);
                            $isGoal  = ($node === $nodeTujuanPilih);
                            $isInPath= in_array($node, $hasilKalkulasi['jalur']);

                            $fillColor = '#1e293b';
                            $strokeColor = '#475569';
                            $textColor = '#f8fafc';

                            if ($isStart) {
                                $fillColor = '#2563eb';
                                $strokeColor = '#60a5fa';
                            } elseif ($isGoal) {
                                $fillColor = '#059669';
                                $strokeColor = '#34d399';
                            } elseif ($isInPath) {
                                $fillColor = '#0f766e';
                                $strokeColor = '#2dd4bf';
                            }
                            ?>
                            <!-- Style transform-origin presisi X Y agar hover mulus -->
                            <g class="node-group cursor-pointer transition-transform duration-200 hover:scale-125" style="transform-origin: <?= $pos['x'] ?>px <?= $pos['y'] ?>px;">
                                <!-- Glowing outer ring for start & goal -->
                                <?php if($isStart || $isGoal): ?>
                                    <circle cx="<?= $pos['x'] ?>" cy="<?= $pos['y'] ?>" r="26" fill="none" stroke="<?= $strokeColor ?>" stroke-width="2" opacity="0.4" class="animate-ping"/>
                                <?php endif; ?>

                                <circle cx="<?= $pos['x'] ?>" cy="<?= $pos['y'] ?>" r="20" fill="<?= $fillColor ?>" stroke="<?= $strokeColor ?>" stroke-width="3"/>
                                <text x="<?= $pos['x'] ?>" y="<?= $pos['y'] + 5 ?>" text-anchor="middle" fill="<?= $textColor ?>" font-size="14" font-weight="800" font-family="Plus Jakarta Sans"><?= $node ?></text>
                                
                                <!-- Label Jarak Akhir di Bawah Node -->
                                <rect x="<?= $pos['x'] - 20 ?>" y="<?= $pos['y'] + 26 ?>" width="40" height="16" rx="4" fill="#0f172a" opacity="0.8"/>
                                <text x="<?= $pos['x'] ?>" y="<?= $pos['y'] + 38 ?>" text-anchor="middle" fill="#94a3b8" font-size="10" font-weight="600" font-family="JetBrains Mono">
                                    d=<?= formatJarak($hasilKalkulasi['jarakAkhir'][$node] ?? null) ?>
                                </text>
                            </g>
                            <?php
                        }
                        ?>
                    </svg>
                </div>

                <!-- Legend Indicator -->
                <div class="mt-3 flex flex-wrap items-center justify-center gap-4 text-xs font-medium text-slate-600">
                    <div class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-blue-600 inline-block"></span> Node Awal</div>
                    <div class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-emerald-600 inline-block"></span> Node Tujuan</div>
                    <div class="flex items-center gap-1.5"><span class="w-3.5 h-1 bg-emerald-500 inline-block"></span> Shortest Path</div>
                    <div class="flex items-center gap-1.5"><span class="w-3.5 h-1 bg-slate-500 border-dashed inline-block"></span> Edge Biasa</div>
                </div>
            </div>

            <!-- Right Panel (5 Cols): Chart Analisis Jarak -->
            <div class="lg:col-span-5 bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h2 class="text-base font-bold text-slate-900 flex items-center gap-2">
                                <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                                Grafik Perbandingan Jarak Node
                            </h2>
                            <p class="text-xs text-slate-500">Hasil akhir jarak terpendek dari <strong>Node <?= $nodeAwalPilih ?></strong></p>
                        </div>
                        <span class="text-xs bg-indigo-50 text-indigo-600 font-bold px-2 py-1 rounded-md">Chart.js</span>
                    </div>

                    <!-- Canvas Chart -->
                    <div class="relative w-full h-[260px] flex items-center justify-center">
                        <canvas id="dijkstraChart"></canvas>
                    </div>
                </div>

                <!-- Info Box Keterangan -->
                <div class="mt-4 p-3 bg-slate-50 rounded-xl border border-slate-200 text-xs text-slate-600">
                    <p class="font-semibold text-slate-800 mb-0.5">💡 Catatan Grafik:</p>
                    Bar berwarna biru/hijau menunjukkan akumulasi bobot jarak minimum yang berhasil dicapai oleh algoritma Dijkstra dari titik sumber <span class="font-mono font-bold text-blue-600"><?= $nodeAwalPilih ?></span>.
                </div>
            </div>
        </div>

        <!-- Section Step-by-Step Table Execution -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                        <svg class="w-5 h-5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        Tabel Log Iterasi & Relaksasi Step-by-Step
                    </h2>
                    <p class="text-xs text-slate-500">Merekam setiap perubahan state array <code class="font-mono bg-slate-100 px-1 py-0.5 rounded">jarakTerpendek</code>, <code class="font-mono bg-slate-100 px-1 py-0.5 rounded">sudahDikunjungi</code>, dan <code class="font-mono bg-slate-100 px-1 py-0.5 rounded">nodeSebelumnya</code></p>
                </div>
                <span class="text-xs font-mono bg-amber-50 text-amber-700 px-2.5 py-1 rounded-lg border border-amber-200 font-semibold">
                    Total: <?= count($stepsList) ?> Iterasi
                </span>
            </div>

            <!-- Table Responsive Container -->
            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="w-full text-xs text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-100 text-slate-700 font-bold uppercase tracking-wider border-b border-slate-200">
                            <th class="p-3 w-12 text-center">Iterasi</th>
                            <th class="p-3">Node Dipilih</th>
                            <th class="p-3">Keterangan & Log Relaksasi Tetangga</th>
                            <?php foreach($nodesSorted as $n): ?>
                                <th class="p-3 text-center border-l border-slate-200">Jarak [<?= $n ?>]</th>
                            <?php endforeach; ?>
                            <th class="p-3 text-center border-l border-slate-200">Visited Set</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 font-mono">
                        <?php foreach($stepsList as $idx => $st): ?>
                            <?php 
                            $isInit = ($st['tipe'] === 'init');
                            $isGoal = ($st['tipe'] === 'goal');
                            $bgRow  = $isInit ? 'bg-slate-50/70' : ($isGoal ? 'bg-emerald-50/50' : 'bg-white');
                            ?>
                            <tr class="<?= $bgRow ?> hover:bg-blue-50/40 transition-colors">
                                <!-- Iterasi Number -->
                                <td class="p-3 text-center font-bold text-slate-500 border-r border-slate-100">
                                    #<?= $st['no'] ?>
                                </td>

                                <!-- Node Dipilih -->
                                <td class="p-3 font-sans">
                                    <?php if($st['nodeDipilih']): ?>
                                        <span class="inline-flex items-center gap-1 font-extrabold text-blue-600 bg-blue-100 px-2.5 py-1 rounded-md">
                                            Node <?= $st['nodeDipilih'] ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-slate-400 italic font-mono text-[11px]">(Inisialisasi)</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Detail Relaksasi -->
                                <td class="p-3 font-sans max-w-md">
                                    <p class="font-semibold text-slate-800"><?= $st['keterangan'] ?></p>

                                    <!-- Detail List Relaksasi -->
                                    <?php if(!empty($st['relaksasi'])): ?>
                                        <div class="mt-1.5 space-y-1">
                                            <?php foreach($st['relaksasi'] as $rel): ?>
                                                <div class="text-[11px] font-mono p-1.5 rounded-md flex items-center gap-2 <?= $rel['status'] === 'UPDATE' ? 'bg-emerald-100/70 text-emerald-800 border border-emerald-200' : 'bg-slate-100 text-slate-600' ?>">
                                                    <span class="font-bold"><?= $rel['status'] === 'UPDATE' ? '⚡ RELAKSASI:' : '➔ TETAP:' ?></span>
                                                    <span>Ke [<?= $rel['tetangga'] ?>] via <?= $st['nodeDipilih'] ?>:</span>
                                                    <span><?= formatJarak($rel['jarakLama']) ?> ➔ min(<?= formatJarak($rel['jarakLama']) ?>, <?= formatJarak($st['jarakTerkecil']) ?>+<?= $rel['bobot'] ?>) = <strong><?= formatJarak($rel['jarakAlternatif']) ?></strong></span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- Kolom Jarak Per Node -->
                                <?php foreach($nodesSorted as $n): ?>
                                    <?php 
                                    $distVal = $st['jarak'][$n] ?? null;
                                    $prevNode = $st['sebelum'][$n] ?? null;
                                    $isCurrentPicked = ($st['nodeDipilih'] === $n);
                                    ?>
                                    <td class="p-3 text-center border-l border-slate-200 font-mono <?= $isCurrentPicked ? 'bg-blue-100/50 font-extrabold text-blue-700' : '' ?>">
                                        <div class="text-sm font-bold text-slate-800"><?= formatJarak($distVal) ?></div>
                                        <?php if($prevNode): ?>
                                            <div class="text-[10px] text-slate-500 font-sans">via <span class="font-bold text-slate-700"><?= $prevNode ?></span></div>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>

                                <!-- Visited Set Column -->
                                <td class="p-3 text-center border-l border-slate-200 font-sans">
                                    <div class="flex flex-wrap justify-center gap-1">
                                        <?php foreach($nodesSorted as $n): ?>
                                            <?php $visited = $st['visited'][$n] ?? false; ?>
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold font-mono <?= $visited ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-500' ?>">
                                                <?= $n ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Terminal Output Code Block (Identik dengan dijkstra.php & dijkstra_html.php) -->
        <div class="bg-slate-900 rounded-2xl p-5 border border-slate-800 shadow-sm text-slate-200 space-y-3">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <div class="flex items-center gap-2">
                    <div class="flex gap-1.5">
                        <span class="w-3 h-3 rounded-full bg-rose-500 inline-block"></span>
                        <span class="w-3 h-3 rounded-full bg-amber-500 inline-block"></span>
                        <span class="w-3 h-3 rounded-full bg-emerald-500 inline-block"></span>
                    </div>
                    <h3 class="text-xs font-mono font-bold text-slate-400 ml-2">Output Format Terminal / dijkstra.php CLI</h3>
                </div>
                <span class="text-[11px] font-mono text-slate-500">Pure CLI Format String</span>
            </div>

            <pre class="font-mono text-xs text-emerald-400 overflow-x-auto p-4 bg-slate-950/80 rounded-xl leading-relaxed whitespace-pre-wrap">
<?php
echo "=== HASIL EKSKUSI DIJKSTRA (RUTE INTERAKTIF: {$nodeAwalPilih} -> {$nodeTujuanPilih}) ===\n\n";

if ($hasilKalkulasi['berhasil']) {
    echo "NODE AWAL   : {$nodeAwalPilih}\n";
    echo "NODE TUJUAN : {$nodeTujuanPilih}\n";
    echo "----------------------------------------\n";
    echo "BERHASIL    : YA\n";
    echo "JALUR       : " . implode(' -> ', $hasilKalkulasi['jalur']) . "\n";
    echo "JARAK TOTAL : " . $hasilKalkulasi['jarakTotal'] . "\n\n";
    echo "JARAK TERPENDEK DARI '{$nodeAwalPilih}' KE SETIAP NODE:\n";
    foreach ($hasilKalkulasi['jarakAkhir'] as $nd => $jk) {
        echo "  {$nd} = " . formatJarak($jk) . "\n";
    }
} else {
    echo "Tidak ada jalur terhubung dari {$nodeAwalPilih} ke {$nodeTujuanPilih}\n";
}
?>
            </pre>
        </div>

    </main>

    <!-- Script Init Chart.js -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const ctx = document.getElementById('dijkstraChart').getContext('2d');
            
            // Data dari PHP
            const labels = <?= json_encode($nodesSorted) ?>;
            const rawDistances = <?= json_encode(array_values(array_intersect_key($hasilKalkulasi['jarakAkhir'], array_flip($nodesSorted)))) ?>;
            
            // Konversi tak terhingga ke 0 atau null untuk chart
            const distances = rawDistances.map(val => (val >= 2147483647 / 4) ? 0 : val);

            const startNode = <?= json_encode($nodeAwalPilih) ?>;
            const goalNode = <?= json_encode($nodeTujuanPilih) ?>;
            const pathNodes = <?= json_encode($hasilKalkulasi['jalur']) ?>;

            // Dynamic colors
            const backgroundColors = labels.map(node => {
                if (node === startNode) return 'rgba(37, 99, 235, 0.85)'; // Blue
                if (node === goalNode) return 'rgba(16, 185, 129, 0.85)'; // Green
                if (pathNodes && pathNodes.includes(node)) return 'rgba(20, 184, 166, 0.85)'; // Teal
                return 'rgba(148, 163, 184, 0.6)'; // Slate
            });

            const borderColors = labels.map(node => {
                if (node === startNode) return '#1d4ed8';
                if (node === goalNode) return '#047857';
                if (pathNodes && pathNodes.includes(node)) return '#0f766e';
                return '#64748b';
            });

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels.map(l => 'Node ' + l),
                    datasets: [{
                        label: 'Jarak Terpendek dari Node ' + startNode,
                        data: distances,
                        backgroundColor: backgroundColors,
                        borderColor: borderColors,
                        borderWidth: 2,
                        borderRadius: 8,
                        barThickness: 36
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            labels: {
                                font: { family: 'Plus Jakarta Sans', size: 12, weight: '600' }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return ' Jarak Terpendek: ' + context.raw;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { stepSize: 1, font: { family: 'JetBrains Mono' } },
                            grid: { color: '#f1f5f9' },
                            title: { display: true, text: 'Jarak Kumulatif', font: { family: 'Plus Jakarta Sans', size: 11, weight: '600' } }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { font: { family: 'Plus Jakarta Sans', weight: '700' } }
                        }
                    }
                }
            });
        });
    </script>

</body>
</html>
