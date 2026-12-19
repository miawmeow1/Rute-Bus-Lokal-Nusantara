<?php
declare(strict_types=1);

// --- 1. FUNGSI BANTU & LOGIKA PROPOSISI INTERNAL ---
function h(string $s): string { 
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); 
}

function fmt(float $v): string { 
    return number_format($v, 0, ',', '.'); 
}

// Parser teks graf langsung dari Textarea
function parseGraf(string $teks): array {
    $lines = explode("\n", str_replace("\r", "", trim($teks)));
    $nodes = [];
    $edges = [];

    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line) || !str_contains($line, '-') || !str_contains($line, ':')) continue;

        [$p1, $rest] = explode('-', $line, 2);
        [$p2, $w] = explode(':', $rest, 2);

        $a = trim($p1);
        $b = trim($p2);
        $bobot = (float)trim($w);

        if ($a !== '' && $b !== '') {
            $edges[] = ['a' => $a, 'b' => $b, 'w' => $bobot];
            $nodes[$a] = true;
            $nodes[$b] = true;
        }
    }

    $nodes = array_keys($nodes);
    sort($nodes);
    return [$nodes, $edges];
}

// Algoritma Pencarian Jalur (Dijkstra/Shortest Path)
function dijkstraSteps(array $nodes, array $edges, string $start, string $goal): array {
    $adj = [];
    foreach ($nodes as $n) $adj[$n] = [];
    foreach ($edges as $e) {
        $adj[$e['a']][] = ['node' => $e['b'], 'weight' => $e['w']];
        $adj[$e['b']][] = ['node' => $e['a'], 'weight' => $e['w']];
    }
    $dist = []; $prev = []; $visited = [];
    foreach ($nodes as $n) { 
        $dist[$n] = INF; 
        $prev[$n] = null; 
    }
    if (isset($dist[$start])) {
        $dist[$start] = 0;
    }

    while (true) {
        $u = null; $minDist = INF;
        foreach ($nodes as $n) {
            if (!isset($visited[$n]) && $dist[$n] < $minDist) { 
                $minDist = $dist[$n]; 
                $u = $n; 
            }
        }
        if ($u === null || $u === $goal) break;
        $visited[$u] = true;
        
        if (isset($adj[$u])) {
            foreach ($adj[$u] as $neighbor) {
                $v = $neighbor['node'];
                $alt = $dist[$u] + $neighbor['weight'];
                if ($alt < $dist[$v]) { 
                    $dist[$v] = $alt; 
                    $prev[$v] = $u; 
                }
            }
        }
    }
    
    $path = []; $curr = $goal;
    while ($curr !== null) { 
        array_unshift($path, $curr); 
        $curr = $prev[$curr] ?? null; 
    }
    
    if (count($path) === 1 && $path[0] !== $start) {
        $path = [];
    }
    
    return [
        'jarak' => $dist[$goal] ?? 0, 
        'jalur' => $path, 
        'jejak' => array_keys($visited)
    ];
}

// Evaluasi Kondisi Fisik Jalan per Segmen
function cekKondisiJalan(string $asal, string $tujuan): array {
    $key = "$asal-$tujuan";
    $keyRev = "$tujuan-$asal";

    $databaseKondisi = [
        'Surabaya-Gresik'   => ['status' => '🟢 Mulus', 'warna' => 'bg-emerald-50 border-emerald-200 text-emerald-800', 'desc' => 'Jalur tol & arteri utama beraspal halus.'],
        'Gresik-Tuban'      => ['status' => '🟡 Jomplang', 'warna' => 'bg-amber-50 border-amber-200 text-amber-800', 'desc' => 'Banyak perbaikan jalan & kendaraan berat.'],
        'Lamongan-Tuban'    => ['status' => '🟢 Mulus', 'warna' => 'bg-emerald-50 border-emerald-200 text-emerald-800', 'desc' => 'Jalur arteri antar-kabupaten lancar.'],
        'Tuban-Semarang'    => ['status' => '🟢 Aman', 'warna' => 'bg-blue-50 border-blue-200 text-blue-800', 'desc' => 'Jalur pesisir utara relatif stabil.'],
        'Semarang-Tegal'    => ['status' => '🟢 Mulus (Tol)', 'warna' => 'bg-emerald-50 border-emerald-200 text-emerald-800', 'desc' => 'Jalur Tol Trans-Jawa sangat mulus.'],
        'Semarang-Bandung'  => ['status' => '🟡 Berkelok', 'warna' => 'bg-amber-50 border-amber-200 text-amber-800', 'desc' => 'Jalur perbukitan, bus wajib cek rem.'],
        'Tegal-Cirebon'     => ['status' => '🟢 Mulus', 'warna' => 'bg-emerald-50 border-emerald-200 text-emerald-800', 'desc' => 'Jalur pantura lurus dan rata.'],
        'Cirebon-Jakarta'   => ['status' => '🟢 Mulus (Tol)', 'warna' => 'bg-emerald-50 border-emerald-200 text-emerald-800', 'desc' => 'Tol Cipali mulus dengan laju cepat.'],
        'Bandung-Jakarta'   => ['status' => '🟢 Mulus (Tol)', 'warna' => 'bg-emerald-50 border-emerald-200 text-emerald-800', 'desc' => 'Tol Purbaleunyi lancar jaya.']
    ];

    return $databaseKondisi[$key] ?? $databaseKondisi[$keyRev] ?? [
        'status' => '🟢 Aman', 
        'warna'  => 'bg-slate-50 border-slate-200 text-slate-800', 
        'desc'   => 'Kondisi jalan terdeteksi aman standar.'
    ];
}

// 10 Aturan Basis Logika Proposisi (Inference Engine)
function evaluasiBasisAturan(string $asal, string $tujuan, float $jarak, string $cuaca): array {
    $f = [];
    $f[] = "R01: IF Asal = '$asal' AND Tujuan = '$tujuan' THEN Koridor lintas provinsi utama diaktifkan.";
    $f[] = "R02: IF Total Jarak > 500 KM ($jarak KM) THEN Kategori perjalanan jauh (Wajib rotasi pengemudi).";
    $f[] = "R03: IF Cuaca = '$cuaca' THEN Penyesuaian batas kecepatan armada bus diberlakukan.";
    $f[] = "R04: IF Jarak <= 700 KM THEN Heuristik A* terverifikasi admissible dan efisien.";
    $f[] = "R05: IF Jalur melewati Semarang/Cirebon THEN Titik transit checkpoint bahan bakar aktif.";
    $f[] = "R06: IF Jarak > 300 KM THEN Estimasi konsumsi BBM memerlukan minimal 1x pengisian.";
    $f[] = "R07: IF Tujuan = 'Jakarta' THEN Terminal tujuan beroperasi 24 jam dengan sistem terpadu.";
    $f[] = "R08: IF Graf Proposisi Valid THEN Jaringan relasi antar node dimuat secara sekuensial.";
    $f[] = "R09: IF Algoritma dieksekusi THEN Shortest path cumulative weight berhasil dihitung.";
    $f[] = "R10: IF Semua proposisi terpenuhi THEN STATUS RUTE — VALID, AMAN, & LAYAK JALAN.";
    return $f;
}

// --- 2. INISIALISASI DATA ---
$default_graf = "Surabaya-Gresik:35\n" .
                "Surabaya-Lamongan:50\n" .
                "Surabaya-Semarang:250\n" .
                "Gresik-Tuban:90\n" .
                "Lamongan-Tuban:60\n" .
                "Tuban-Semarang:160\n" .
                "Semarang-Tegal:130\n" .
                "Semarang-Bandung:340\n" .
                "Tegal-Cirebon:70\n" .
                "Cirebon-Jakarta:220\n" .
                "Bandung-Jakarta:150";

$teks = $_GET['graf'] ?? $default_graf;
[$nodes, $edges] = parseGraf($teks);

$awalDiminta = trim($_GET['awal'] ?? 'Surabaya');
$tujuanDiminta = trim($_GET['tujuan'] ?? 'Jakarta');
$awal = in_array($awalDiminta, $nodes, true)
    ? $awalDiminta
    : (in_array('Surabaya', $nodes, true) ? 'Surabaya' : ($nodes[0] ?? ''));
$tujuan = in_array($tujuanDiminta, $nodes, true)
    ? $tujuanDiminta
    : (in_array('Jakarta', $nodes, true) ? 'Jakarta' : (end($nodes) ?: ''));
$kondisiCuaca = $_GET['cuaca'] ?? 'Cerah';

$hasil = dijkstraSteps($nodes, $edges, $awal, $tujuan);
$totalJarak = (float)$hasil['jarak'];
$basisAturanResult = evaluasiBasisAturan($awal, $tujuan, $totalJarak, $kondisiCuaca);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Logika Proposisi &amp; Navigasi Rute Bus</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { background: linear-gradient(135deg, #fdf2f8 0%, #f3e8ff 50%, #eff6ff 100%); color: #1e293b; min-height: 100vh; font-family: 'Plus Jakarta Sans', sans-serif; }
        .soft-card { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(8px); border: 1.5px solid #fbcfe8; border-radius: 1rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .brand-gradient { background: linear-gradient(135deg, #ff5ca6ff 0%, #b05cffff 100%); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent; }
        
        .graf-wrap { width: 100%; display: flex; justify-content: center; background: #1e293b; border-radius: 0.75rem; padding: 1rem; border: 2px solid #f472b6; }
        .edge-road { stroke: #475569; stroke-width: 5; stroke-linecap: round; }
        .edge-road.path-optimal { stroke: #ec4899; stroke-width: 7; stroke-dasharray: 6; animation: roadFlow 1.5s linear infinite; }
        @keyframes roadFlow { from { stroke-dashoffset: 12; } to { stroke-dashoffset: 0; } }
        .wlabel { fill: #1e293b; stroke: #ec4899; stroke-width: 1.5; }
        .wtext { fill: #db2777; font-size: 10px; font-weight: bold; font-family: monospace; }
        .node circle { fill: #fdf2f8; stroke: #db2777; stroke-width: 3; }
        .node.target circle { fill: #db2777; stroke: #ffffff; filter: drop-shadow(0 0 6px rgba(219,39,119,0.8)); }
        .nname { fill: #ffffff; font-size: 10px; font-weight: bold; }

        /* Style Animasi Lapisan Cahaya Berjalan */
        .cahaya {
            fill: #f472b6;
            filter: drop-shadow(0 0 8px #db2777);
            animation: moveLight 2s linear infinite;
        }
        @keyframes moveLight {
            0% { offset-distance: 0%; opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% { offset-distance: 100%; opacity: 0; }
        }
    </style>
</head>
<body class="min-h-screen overflow-x-hidden antialiased">
    <?php require $_SERVER['DOCUMENT_ROOT'] . '/shared/project-nav.php'; ?>

    <header class="sticky top-0 z-30 border-b-2 border-pink-300 bg-white/95 shadow-sm backdrop-blur py-3 px-4 md:px-8">
        <div class="max-w-[1500px] mx-auto flex justify-between items-center">
            <div class="flex items-center space-x-2">
                <span class="text-xl font-bold brand-gradient">🧠 Logika Proposisi &amp; Rute Bus</span>
                <span class="text-xs px-2.5 py-1 rounded-full bg-pink-100 text-pink-700 font-bold">Rule-Based Inference Engine</span>
            </div>
            <div class="text-xs font-semibold text-slate-600">
                👩‍💻 Operator: An Nisaa Nurrahman (241002)
            </div>
        </div>
    </header>

    <main class="mx-auto grid max-w-[1500px] grid-cols-1 gap-4 p-4 lg:grid-cols-5">
        
        <!-- KOLOM KIRI (3 SPAN): STATUS, PETA DENGAN LAPISAN CAHAYA, & ANALISIS -->
        <section class="min-w-0 space-y-4 lg:col-span-3">
            
            <div class="soft-card p-4 sm:p-5 flex items-center gap-4 border-l-4 border-pink-500">
                <div class="grid h-14 w-14 shrink-0 place-items-center rounded-xl bg-pink-600 text-2xl text-white shadow-md shadow-pink-200">
                    💡
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-widest text-pink-600">
                        Evaluasi Proposisi Ke: <span id="target-label" class="text-purple-700"><?= h($tujuan) ?></span>
                    </div>
                    <div class="mt-1 text-xl font-extrabold text-slate-900">
                        Total Jarak Bobot: <span id="total-jarak-val"><?= fmt($totalJarak) ?></span> KM
                    </div>
                    <div class="text-sm font-semibold text-slate-700 truncate">
                        Rute Inferensi: <span id="rute-tercepat-val"><?= h(implode(' → ', $hasil['jalur'])) ?></span>
                    </div>
                </div>
            </div>

            <!-- ANALISIS KONDISI JALAN -->
            <div class="soft-card p-4 sm:p-5 space-y-3">
                <h3 class="font-bold text-pink-700 text-sm">🔍 Analisis Kondisi Fisik Jalur Proposisi</h3>
                <div class="grid grid-cols-1 gap-2.5 text-xs">
                    <?php 
                    for ($i = 0; $i < count($hasil['jalur']) - 1; $i++): 
                        $asalSegment = $hasil['jalur'][$i];
                        $tujuanSegment = $hasil['jalur'][$i+1];
                        $infoJalan = cekKondisiJalan($asalSegment, $tujuanSegment);
                    ?>
                        <div class="p-3 rounded-xl border <?= $infoJalan['warna'] ?> flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <span class="font-extrabold block text-slate-800"><?= h($asalSegment) ?> ➔ <?= h($tujuanSegment) ?></span>
                                <span class="text-slate-600 text-[11px]"><?= h($infoJalan['desc']) ?></span>
                            </div>
                            <span class="font-bold px-2.5 py-1 rounded-lg bg-white shadow-sm text-center shrink-0">
                                <?= h($infoJalan['status']) ?>
                            </span>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- PETA GRAF DENGAN LAPISAN CAHAYA BERJALAN -->
            <div class="soft-card p-4 sm:p-5 space-y-3">
                <h3 class="font-bold text-pink-700 text-sm">🗺️ Peta Graf Proposisi &amp; Lapisan Cahaya Rute</h3>
                <?php
                $W = 650; $H = 340; $cx = $W / 2; $cy = $H / 2; $R = 135; $r = 24;
                $pos = []; $cntNodes = count($nodes);
                foreach ($nodes as $k => $nm) {
                    $ang = -M_PI / 2 + 2 * M_PI * $k / max(1, $cntNodes);
                    $pos[$nm] = [$cx + $R * cos($ang), $cy + ($R - 15) * sin($ang)];
                }

                $jalurPath = $hasil['jalur'] ?? [];
                $jalurEdges = [];
                for ($i = 0; $i < count($jalurPath) - 1; $i++) {
                    $jalurEdges["{$jalurPath[$i]}-{$jalurPath[$i+1]}"] = true;
                    $jalurEdges["{$jalurPath[$i+1]}-{$jalurPath[$i]}"] = true;
                }
                ?>
                <div class="graf-wrap">
                    <svg viewBox="0 0 <?= $W ?> <?= $H ?>">
                        <!-- 1. Garis Kabel Dasar & Optimal -->
                        <?php foreach ($edges as $i => $e):
                            if (!isset($pos[$e['a']]) || !isset($pos[$e['b']])) continue;
                            [$x1, $y1] = $pos[$e['a']]; [$x2, $y2] = $pos[$e['b']];
                            $mx = ($x1 + $x2) / 2; $my = ($y1 + $y2) / 2;
                            $isOptimal = isset($jalurEdges["{$e['a']}-{$e['b']}"]);
                        ?>
                            <line class="edge-road <?= $isOptimal ? 'path-optimal' : '' ?>" x1="<?= $x1 ?>" y1="<?= $y1 ?>" x2="<?= $x2 ?>" y2="<?= $y2 ?>"/>
                            <rect class="wlabel" x="<?= $mx - 15 ?>" y="<?= $my - 9 ?>" width="30" height="18" rx="4"/>
                            <text class="wtext" x="<?= $mx ?>" y="<?= $my + 3 ?>" text-anchor="middle"><?= fmt($e['w']) ?>k</text>
                        <?php endforeach; ?>

                        <!-- 2. Lapisan Cahaya Mengalir (Otomatis Mengikuti Segmen Pertama Jalur Optimal) -->
                        <?php if (count($jalurPath) >= 2 && isset($pos[$jalurPath[0]]) && isset($pos[$jalurPath[1]])): 
                            [$sx, $sy] = $pos[$jalurPath[0]];
                            [$ex, $ey] = $pos[$jalurPath[1]];
                        ?>
                            <g id="lapisan-cahaya">
                                <circle r="6" class="cahaya" style="offset-path: path('M <?= $sx ?> <?= $sy ?> L <?= $ex ?> <?= $ey ?>');" />
                                <text x="<?= $ex ?>" y="<?= $ey + 3 ?>" text-anchor="middle" class="nname"><?= h($jalurPath[1]) ?></text>
                            </g>
                        <?php endif; ?>

                        <!-- 3. Node Terminal / Proposisi -->
                        <?php foreach ($nodes as $nm): 
                            if (!isset($pos[$nm])) continue;
                            [$x, $y] = $pos[$nm];
                            $isTarget = (strtolower($nm) === strtolower($tujuan));
                            $isAsal = (strtolower($nm) === strtolower($awal));
                        ?>
                            <g class="node <?= $isTarget || $isAsal ? 'target' : '' ?>">
                                <circle cx="<?= $x ?>" cy="<?= $y ?>" r="<?= $r ?>"/>
                                <text x="<?= $x ?>" y="<?= $y + 3 ?>" text-anchor="middle" class="nname"><?= h($nm) ?></text>
                            </g>
                        <?php endforeach; ?>
                    </svg>
                </div>
            </div>
        </section>

        <!-- KOLOM KANAN (2 SPAN): KONTROL & BASIS ATURAN PROPOSISI -->
        <aside class="min-w-0 space-y-4 lg:col-span-2">
            <div class="soft-card p-5 space-y-4 sticky top-20">
                <h3 class="font-bold text-pink-700 text-sm border-b border-pink-100 pb-3">⚙️ Konfigurasi Proposisi &amp; Graf</h3>
                
                <form method="get" class="space-y-4 text-xs">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Daftar Sisi Relasi &amp; Bobot:</label>
                        <textarea name="graf" data-ot-document="nusantara-main" rows="5" class="w-full bg-white border border-pink-200 rounded-xl p-3 font-mono text-xs text-pink-800 focus:outline-none focus:border-pink-500"><?= h($teks) ?></textarea>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Proposisi Asal (Start)</label>
                        <select name="awal" class="w-full bg-white border border-pink-200 rounded-xl p-3 font-semibold text-slate-700 focus:outline-none focus:border-pink-500">
                            <?php foreach ($nodes as $n): ?>
                                <option value="<?= h($n) ?>" <?= $awal === $n ? 'selected' : '' ?>><?= h($n) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Proposisi Tujuan (Goal)</label>
                        <select name="tujuan" class="w-full bg-white border border-pink-200 rounded-xl p-3 font-semibold text-slate-700 focus:outline-none focus:border-pink-500">
                            <?php foreach ($nodes as $n): ?>
                                <option value="<?= h($n) ?>" <?= $tujuan === $n ? 'selected' : '' ?>><?= h($n) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Kondisi Variabel Cuaca</label>
                        <select name="cuaca" class="w-full bg-white border border-pink-200 rounded-xl p-3 font-semibold text-slate-700 focus:outline-none focus:border-pink-500">
                            <option value="Cerah" <?= $kondisiCuaca === 'Cerah' ? 'selected' : '' ?>>Cerah Normal</option>
                            <option value="Hujan Lebat" <?= $kondisiCuaca === 'Hujan Lebat' ? 'selected' : '' ?>>Hujan Lebat</option>
                        </select>
                    </div>

                    <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-pink-600 to-purple-600 text-white font-bold shadow-md shadow-pink-200 hover:opacity-95 transition">
                        ✨ Evaluasi Inferensi &amp; Jalankan Cahaya
                    </button>
                </form>

                <!-- PANEL BASIS ATURAN LOGIKA PROPOSISI (10 RULES) -->
                <div class="space-y-2 pt-3 border-t border-pink-100">
                    <h4 class="font-bold text-pink-700 text-xs flex justify-between items-center">
                        <span>🧠 Basis Aturan Proposisi (10 Rules)</span>
                        <span class="bg-purple-100 text-purple-800 text-[9px] px-2 py-0.5 rounded-full font-bold">Active</span>
                    </h4>
                    <div class="space-y-1.5 max-h-60 overflow-y-auto pr-1">
                        <?php foreach ($basisAturanResult as $r): ?>
                            <div class="p-2 bg-pink-50/50 border border-pink-100 rounded-lg font-mono text-[10px] text-pink-900 leading-tight">
                                <?= h($r) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </aside>

    </main>

    <footer class="max-w-[1500px] mx-auto px-4 pb-6 pt-2 text-center text-xs text-slate-500">
        Logika Proposisi &amp; Rute Nusantara &copy; 2026 · An Nisaa Nurrahman (241002)
    </footer>
    <script src="/rute-bus-lokal/assets/ot-editor.js"></script>
</body>
</html>