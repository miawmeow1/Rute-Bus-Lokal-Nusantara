<?php
declare(strict_types=1);

function h(string $s): string { 
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); 
}

function fmt(float $v): string { 
    return number_format($v, 0, ',', '.'); 
}

// 1. Koneksi ke Database MySQL di Laragon
$host = 'localhost';
$dbname = 'db_rute_nusantara'; // Disesuaikan dengan database kamu di HeidiSQL
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Ambil data dari tabel rute_bus (kolom: asal, tujuan, jarak)
    $stmt = $pdo->query("SELECT asal, tujuan, jarak FROM rute_bus"); 
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $grafDefault = [];
    $nodesSet = [];
    foreach ($rows as $row) {
        $u = trim($row['asal']);
        $v = trim($row['tujuan']);
        $w = (float)$row['jarak'];
        
        // Karena data di database satu arah, kita buat otomatis dua arah (undirected graph)
        $grafDefault[$u][$v] = $w;
        $grafDefault[$v][$u] = $w;

        $nodesSet[$u] = true;
        $nodesSet[$v] = true;
    }

    $nodes = array_keys($nodesSet);
    sort($nodes);

} catch (PDOException $e) {
    die("<div style='padding:20px; background:#fee2e2; color:#991b1b; font-family:sans-serif;'>
        <b>Koneksi Database Gagal:</b> " . h($e->getMessage()) . "
    </div>");
}

// Koordinat untuk perhitungan heuristik Euclidean
$posisi = [
    'Surabaya'   => [0, 0],   'Gresik'     => [12, 6],  'Lamongan'   => [24, 12],
    'Tuban'      => [36, 18], 'Semarang'   => [18, 24], 'Tegal'      => [30, 30],
    'Cirebon'    => [44, 30], 'Bandung'    => [48, 6],  'Jakarta'    => [60, 20]
];

$start = trim($_GET['awal'] ?? 'Surabaya');
$goal  = trim($_GET['tujuan'] ?? 'Jakarta');

if (!isset($grafDefault[$start])) $start = $nodes[0] ?? 'Surabaya';
if (!isset($grafDefault[$goal])) $goal = end($nodes) ?: 'Jakarta';

// Heuristik Jarak Euclidean
function hEuclidean(array $posisi, string $node, string $goal): float {
    if (!isset($posisi[$node]) || !isset($posisi[$goal])) return 0.0;
    [$x1, $y1] = $posisi[$node];
    [$x2, $y2] = $posisi[$goal];
    return round(sqrt(($x2 - $x1) ** 2 + ($y2 - $y1) ** 2), 2);
}

// Rekonstruksi Jalur
function susunJalur(array $induk, string $goal): array {
    $jalur = [$goal];
    while (isset($induk[$goal]) && $induk[$goal] !== null) {
        $goal = $induk[$goal];
        array_unshift($jalur, $goal);
    }
    return $jalur;
}

// Algoritma A* Search
$hAwal = hEuclidean($posisi, $start, $goal);
$open   = [$start => ['g' => 0, 'h' => $hAwal, 'f' => $hAwal, 'induk' => null]];
$closed = [];
$induk  = [$start => null];
$jejak  = [];
$iterasi = 0;

while ($open !== []) {
    $iterasi++;
    $pemenang = null;
    $fMin = INF;
    foreach ($open as $node => $data) {
        if ($data['f'] < $fMin) {
            $fMin = $data['f'];
            $pemenang = $node;
        }
    }

    if ($pemenang === null) break;

    $dipilih  = $open[$pemenang];
    $gDipilih = $dipilih['g'];
    $hDipilih = $dipilih['h'];
    unset($open[$pemenang]);
    $closed[$pemenang] = true;

    if ($pemenang === $goal) {
        $jejak[] = ['iter' => $iterasi, 'node' => $pemenang, 'g' => $gDipilih, 'h' => $hDipilih, 'f' => $gDipilih+$hDipilih, 'tetangga' => 'GOAL REACHED'];
        break;
    }

    $tetanggaBaru = [];
    if (isset($grafDefault[$pemenang])) {
        foreach ($grafDefault[$pemenang] as $tetangga => $biaya) {
            if (isset($closed[$tetangga])) continue;
            $gBaru = $gDipilih + $biaya;
            if (!isset($open[$tetangga]) || $gBaru < $open[$tetangga]['g']) {
                $hBaru = hEuclidean($posisi, $tetangga, $goal);
                $open[$tetangga] = [
                    'g'     => $gBaru,
                    'h'     => $hBaru,
                    'f'     => $gBaru + $hBaru,
                    'induk' => $pemenang,
                ];
                $induk[$tetangga] = $pemenang;
                $tetanggaBaru[]   = $tetangga;
            }
        }
    }

    $jejak[] = [
        'iter' => $iterasi,
        'node' => $pemenang,
        'g' => $gDipilih,
        'h' => $hDipilih,
        'f' => $gDipilih + $hDipilih,
        'tetangga' => $tetanggaBaru === [] ? '-' : implode(', ', $tetanggaBaru)
    ];
}

$jalur = susunJalur($induk, $goal);
$totalBiaya = 0;
for ($i = 0; $i < count($jalur) - 1; $i++) {
    $totalBiaya += $grafDefault[$jalur[$i]][$jalur[$i + 1]] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Implementasi Algoritma A* - RuteNusantara</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { background: linear-gradient(135deg, #fdf2f8 0%, #f3e8ff 50%, #eff6ff 100%); color: #1e293b; min-height: 100vh; font-family: 'Plus Jakarta Sans', sans-serif; }
        .soft-card { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(8px); border: 1.5px solid #fbcfe8; border-radius: 1rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .brand-gradient { background: linear-gradient(135deg, #ff5ca6ff 0%, #b05cffff 100%); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent; }
        
        .graf-wrap { width: 100%; display: flex; justify-content: center; background: #1e293b; border-radius: 0.75rem; padding: 1rem; border: 2px solid #f472b6; }
        .edge-road { stroke: #475569; stroke-width: 3.5; stroke-linecap: round; }
        .edge-road.path-optimal { stroke: #ec4899; stroke-width: 5.5; stroke-dasharray: 6; animation: roadFlow 1.5s linear infinite; }
        @keyframes roadFlow { from { stroke-dashoffset: 12; } to { stroke-dashoffset: 0; } }
        
        .wlabel { fill: #ffffff; stroke: #ec4899; stroke-width: 1; }
        .wtext { fill: #db2777; font-size: 8px; font-weight: bold; font-family: monospace; }
        
        .node circle { fill: #fdf2f8; stroke: #db2777; stroke-width: 2.5; }
        .node.target circle { fill: #db2777; stroke: #ffffff; filter: drop-shadow(0 0 8px rgba(219,39,119,0.9)); }
        
        .node-text { fill: #f1f5f9; font-size: 10px; font-weight: bold; font-family: 'Plus Jakarta Sans', sans-serif; text-shadow: 0 1px 3px rgba(0,0,0,0.8); }

        .cahaya {
            fill: #f472b6;
            filter: drop-shadow(0 0 8px #db2777);
            animation: moveLight 2.5s linear infinite;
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
                <span class="text-xl font-bold brand-gradient">⭐ Implementasi Algoritma A* (Database Laragon)</span>
            </div>
            <div>
                <a href="index.php" class="text-xs font-bold px-3 py-1.5 rounded-xl bg-pink-100 text-pink-700 hover:bg-pink-200 transition">&larr; Kembali ke Beranda Utama</a>
            </div>
        </div>
    </header>

    <main class="mx-auto grid max-w-[1500px] grid-cols-1 gap-4 p-4 lg:grid-cols-5">
        
        <section class="min-w-0 space-y-4 lg:col-span-3">
            <div class="soft-card p-4 sm:p-5 flex items-center gap-4 border-l-4 border-pink-500">
                <div class="grid h-14 w-14 shrink-0 place-items-center rounded-xl bg-pink-600 text-2xl text-white shadow-md shadow-pink-200">
                    ⭐
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-[11px] font-bold uppercase tracking-widest text-pink-600">
                        Hasil Eksekusi A* Menuju: <span class="text-purple-700"><?= h($goal) ?></span> (Mulai dari: <?= h($start) ?>)
                    </div>
                    <div class="mt-1 text-xl font-extrabold text-slate-900">
                        Total Biaya Jarak: <span class="text-pink-600"><?= fmt((float)$totalBiaya) ?></span> KM
                    </div>
                    <div class="text-sm font-semibold text-slate-700 truncate">
                        Jalur Optimal: <span class="text-purple-700"><?= h(implode(' → ', $jalur)) ?></span>
                    </div>
                </div>
            </div>

            <div class="soft-card p-4 sm:p-5 space-y-3">
                <h3 class="font-bold text-pink-700 text-sm">🗺️ Peta Graf &amp; Visualisasi Jalur A* (Database)</h3>
                <?php
                $W = 680; $H = 400;
                $posSVG = [
                    'Surabaya'   => [60, 60],   'Gresik'     => [160, 100], 'Lamongan'   => [260, 140],
                    'Tuban'      => [380, 180], 'Semarang'   => [200, 260], 'Tegal'      => [320, 320],
                    'Cirebon'    => [460, 320], 'Bandung'    => [500, 100], 'Jakarta'    => [620, 220]
                ];

                $edgesUnik = [];
                foreach ($grafDefault as $u => $tetanggaList) {
                    foreach ($tetanggaList as $v => $w) {
                        $key1 = "$u-$v";
                        $key2 = "$v-$u";
                        if (!isset($edgesUnik[$key2])) {
                            $edgesUnik[$key1] = ['a' => $u, 'b' => $v, 'w' => $w];
                        }
                    }
                }

                $jalurEdges = [];
                for ($i = 0; $i < count($jalur) - 1; $i++) {
                    $jalurEdges["{$jalur[$i]}-{$jalur[$i+1]}"] = true;
                    $jalurEdges["{$jalur[$i+1]}-{$jalur[$i]}"] = true;
                }

                $svgPathString = "";
                if (count($jalur) >= 2 && isset($posSVG[$jalur[0]])) {
                    $svgPathString = "M " . $posSVG[$jalur[0]][0] . " " . $posSVG[$jalur[0]][1];
                    for ($i = 1; $i < count($jalur); $i++) {
                        if (isset($posSVG[$jalur[$i]])) {
                            $svgPathString .= " L " . $posSVG[$jalur[$i]][0] . " " . $posSVG[$jalur[$i]][1];
                        }
                    }
                }
                ?>
                <div class="graf-wrap">
                    <svg viewBox="0 0 <?= $W ?> <?= $H ?>">
                        <?php foreach ($edgesUnik as $e):
                            if (!isset($posSVG[$e['a']]) || !isset($posSVG[$e['b']])) continue;
                            [$x1, $y1] = $posSVG[$e['a']]; [$x2, $y2] = $posSVG[$e['b']];
                            $mx = ($x1 + $x2) / 2; $my = ($y1 + $y2) / 2;
                            $isOptimal = isset($jalurEdges["{$e['a']}-{$e['b']}"]);
                        ?>
                            <line class="edge-road <?= $isOptimal ? 'path-optimal' : '' ?>" x1="<?= $x1 ?>" y1="<?= $y1 ?>" x2="<?= $x2 ?>" y2="<?= $y2 ?>"/>
                            <rect class="wlabel" x="<?= $mx - 12 ?>" y="<?= $my - 7 ?>" width="24" height="14" rx="3"/>
                            <text class="wtext" x="<?= $mx ?>" y="<?= $my + 3 ?>" text-anchor="middle"><?= fmt((float)$e['w']) ?></text>
                        <?php endforeach; ?>

                        <?php if (!empty($svgPathString)): ?>
                            <g id="lapisan-cahaya">
                                <circle r="7" class="cahaya" style="offset-path: path('<?= $svgPathString ?>');" />
                            </g>
                        <?php endif; ?>

                        <?php foreach ($nodes as $nm): 
                            if (!isset($posSVG[$nm])) continue;
                            [$x, $y] = $posSVG[$nm];
                            $isTarget = ($nm === $goal);
                            $isAsal = ($nm === $start);
                        ?>
                            <g class="node <?= $isTarget || $isAsal ? 'target' : '' ?>">
                                <circle cx="<?= $x ?>" cy="<?= $y ?>" r="16"/>
                                <text x="<?= $x ?>" y="<?= $y + 4 ?>" text-anchor="middle" fill="#db2777" font-size="9" font-weight="bold"><?= h($nm) ?></text>
                            </g>
                        <?php endforeach; ?>
                    </svg>
                </div>
            </div>
        </section>

        <aside class="min-w-0 space-y-4 lg:col-span-2">
            <div class="soft-card p-5 space-y-4 sticky top-20">
                <h3 class="font-bold text-pink-700 text-sm border-b border-pink-100 pb-3">⚙️ Konfigurasi A* (Database)</h3>
                
                <form method="get" class="space-y-3 text-xs">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Simpul Asal (Start)</label>
                        <select name="awal" class="w-full bg-white border border-pink-200 rounded-xl p-2.5 font-semibold text-slate-700 focus:outline-none focus:border-pink-500">
                            <?php foreach ($nodes as $n): ?>
                                <option value="<?= h($n) ?>" <?= $start === $n ? 'selected' : '' ?>><?= h($n) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Simpul Tujuan (Goal)</label>
                        <select name="tujuan" class="w-full bg-white border border-pink-200 rounded-xl p-2.5 font-semibold text-slate-700 focus:outline-none focus:border-pink-500">
                            <?php foreach ($nodes as $n): ?>
                                <option value="<?= h($n) ?>" <?= $goal === $n ? 'selected' : '' ?>><?= h($n) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="w-full py-2.5 rounded-xl bg-gradient-to-r from-pink-600 to-purple-600 text-white font-bold shadow-md shadow-pink-200 hover:opacity-95 transition">
                        ✨ Hitung Algoritma A*
                    </button>
                </form>

                <div class="space-y-2 pt-3 border-t border-pink-100 text-xs">
                    <h4 class="font-bold text-pink-700">📊 Tabel Jejak Iterasi A*</h4>
                    <div class="max-h-56 overflow-y-auto border border-pink-100 rounded-lg">
                        <table class="w-full text-left font-mono text-[10px]">
                            <thead class="bg-pink-100 text-pink-900 sticky top-0">
                                <tr>
                                    <th class="p-1.5">No</th>
                                    <th class="p-1.5">Node</th>
                                    <th class="p-1.5">g</th>
                                    <th class="p-1.5">h</th>
                                    <th class="p-1.5">f</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-pink-50">
                                <?php foreach ($jejak as $row): ?>
                                    <tr>
                                        <td class="p-1.5"><?= $row['iter'] ?></td>
                                        <td class="p-1.5 font-bold text-pink-600"><?= h($row['node']) ?></td>
                                        <td class="p-1.5"><?= $row['g'] ?></td>
                                        <td class="p-1.5"><?= $row['h'] ?></td>
                                        <td class="p-1.5 font-bold"><?= $row['f'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-[11px] text-slate-600 pt-1 font-semibold">
                        Simpul dieksplorasi (Closed): <?= count($closed) ?> dari <?= count($grafDefault) ?> simpul.
                    </div>
                </div>
            </div>
        </aside>
    </main>

    <footer class="max-w-[1500px] mx-auto px-4 pb-6 pt-2 text-center text-xs text-slate-500">
        RuteNusantara A* Search &copy; 2026 · An Nisaa Nurrahman (241002)
    </footer>
</body>
</html>