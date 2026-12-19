<?php
declare(strict_types=1);

function h(string $s): string { 
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); 
}

function fmt(float $v): string { 
    return number_format($v, 0, ',', '.'); 
}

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
    if (isset($dist[$start])) $dist[$start] = 0;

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
    
    if (count($path) === 1 && $path[0] !== $start) $path = [];
    
    return ['jarak' => $dist[$goal] ?? 0, 'jalur' => $path];
}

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

$awal = trim($_GET['awal'] ?? 'Surabaya');
$tujuan = trim($_GET['tujuan'] ?? 'Jakarta');
$hasil = dijkstraSteps($nodes, $edges, $awal, $tujuan);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>RuteNusantara : Navigasi &amp; Peta Graf</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { background: linear-gradient(135deg, #fdf2f8 0%, #f3e8ff 50%, #eff6ff 100%); color: #1e293b; min-height: 100vh; font-family: 'Plus Jakarta Sans', sans-serif; }
        .soft-card { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(8px); border: 1.5px solid #fbcfe8; border-radius: 1rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .brand-gradient { background: linear-gradient(135deg, #ff5ca6ff 0%, #b05cffff 100%); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent; }
        
        .graf-wrap { width: 100%; display: flex; justify-content: center; background: #1e293b; border-radius: 0.75rem; padding: 1rem; border: 2px solid #f472b6; }
        .edge-road { stroke: #475569; stroke-width: 4; stroke-linecap: round; }
        .edge-road.path-optimal { stroke: #ec4899; stroke-width: 6; stroke-dasharray: 6; animation: roadFlow 1.5s linear infinite; }
        @keyframes roadFlow { from { stroke-dashoffset: 12; } to { stroke-dashoffset: 0; } }
        
        .wlabel { fill: #ffffff; stroke: #ec4899; stroke-width: 1; }
        .wtext { fill: #db2777; font-size: 9px; font-weight: bold; font-family: monospace; }
        
        .node circle { fill: #fdf2f8; stroke: #db2777; stroke-width: 3; transition: 0.3s; }
        .node.target circle { fill: #db2777; stroke: #ffffff; filter: drop-shadow(0 0 8px rgba(219,39,119,0.9)); }
        
        /* Teks nama lokasi jelas di luar/bawah lingkaran node */
        .node-text { fill: #f1f5f9; font-size: 11px; font-weight: bold; font-family: 'Plus Jakarta Sans', sans-serif; text-shadow: 0 1px 3px rgba(0,0,0,0.8); }

        /* Animasi cahaya mengalir di jalur optimal */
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
                <span class="text-xl font-bold brand-gradient">🚌 RuteNusantara Dashboard</span>
            </div>
            <div>
                <a href="astar.php" class="text-xs font-bold px-3 py-1.5 rounded-xl bg-pink-100 text-pink-700 hover:bg-pink-200 transition">⭐ Buka Halaman A* Search</a>
            </div>
        </div>
    </header>

    <main class="mx-auto grid max-w-[1500px] grid-cols-1 gap-4 p-4 lg:grid-cols-5">
        
        <section class="min-w-0 space-y-4 lg:col-span-3">
            <div class="soft-card p-4 sm:p-5 flex items-center gap-4 border-l-4 border-pink-500">
                <div class="grid h-14 w-14 shrink-0 place-items-center rounded-xl bg-pink-600 text-2xl text-white shadow-md shadow-pink-200">
                    🚍
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-[11px] font-bold uppercase tracking-widest text-pink-600">
                        Status Perjalanan Ke: <span class="text-purple-700"><?= h($tujuan) ?></span>
                    </div>
                    <div class="mt-1 text-xl font-extrabold text-slate-900">
                        Total Jarak: <span class="text-pink-600"><?= fmt($hasil['jarak']) ?></span> KM
                    </div>
                    <div class="text-sm font-semibold text-slate-700 truncate">
                        Rute Tercepat: <span class="text-purple-700"><?= h(implode(' → ', $hasil['jalur'])) ?></span>
                    </div>
                </div>
            </div>

            <!-- PETA GRAF DENGAN TEKS NAMA LOKASI & CAHAYA MENGALIR -->
            <div class="soft-card p-4 sm:p-5 space-y-3">
                <h3 class="font-bold text-pink-700 text-sm">🗺️ Peta Graf &amp; Visualisasi Rute Optimal</h3>
                <?php
                $W = 650; $H = 360; $cx = $W / 2; $cy = $H / 2; $R = 130; $r = 18;
                $pos = []; $cntNodes = count($nodes);
                foreach ($nodes as $k => $nm) {
                    $ang = -M_PI / 2 + 2 * M_PI * $k / max(1, $cntNodes);
                    $pos[$nm] = [$cx + $R * cos($ang), $cy + $R * sin($ang)];
                }

                $jalurPath = $hasil['jalur'] ?? [];
                $jalurEdges = [];
                for ($i = 0; $i < count($jalurPath) - 1; $i++) {
                    $jalurEdges["{$jalurPath[$i]}-{$jalurPath[$i+1]}"] = true;
                    $jalurEdges["{$jalurPath[$i+1]}-{$jalurPath[$i]}"] = true;
                }

                // Buat string path SVG gabungan untuk cahaya menyusuri seluruh jalur optimal
                $svgPathString = "";
                if (count($jalurPath) >= 2) {
                    $svgPathString = "M " . $pos[$jalurPath[0]][0] . " " . $pos[$jalurPath[0]][1];
                    for ($i = 1; $i < count($jalurPath); $i++) {
                        $svgPathString .= " L " . $pos[$jalurPath[$i]][0] . " " . $pos[$jalurPath[$i]][1];
                    }
                }
                ?>
                <div class="graf-wrap">
                    <svg viewBox="0 0 <?= $W ?> <?= $H ?>">
                        <!-- 1. Garis Sisi / Jalan -->
                        <?php foreach ($edges as $e):
                            if (!isset($pos[$e['a']]) || !isset($pos[$e['b']])) continue;
                            [$x1, $y1] = $pos[$e['a']]; [$x2, $y2] = $pos[$e['b']];
                            $mx = ($x1 + $x2) / 2; $my = ($y1 + $y2) / 2;
                            $isOptimal = isset($jalurEdges["{$e['a']}-{$e['b']}"]);
                        ?>
                            <line class="edge-road <?= $isOptimal ? 'path-optimal' : '' ?>" x1="<?= $x1 ?>" y1="<?= $y1 ?>" x2="<?= $x2 ?>" y2="<?= $y2 ?>"/>
                            <rect class="wlabel" x="<?= $mx - 14 ?>" y="<?= $my - 8 ?>" width="28" height="16" rx="3"/>
                            <text class="wtext" x="<?= $mx ?>" y="<?= $my + 3 ?>" text-anchor="middle"><?= fmt($e['w']) ?>k</text>
                        <?php endforeach; ?>

                        <!-- 2. Lapisan Cahaya Mengalir Melewati Seluruh Jalur Optimal -->
                        <?php if (!empty($svgPathString)): ?>
                            <g id="lapisan-cahaya">
                                <circle r="7" class="cahaya" style="offset-path: path('<?= $svgPathString ?>');" />
                            </g>
                        <?php endif; ?>

                        <!-- 3. Simpul Node & Teks Nama Lokasi yang Jelas -->
                        <?php foreach ($nodes as $nm): 
                            if (!isset($pos[$nm])) continue;
                            [$x, $y] = $pos[$nm];
                            $isTarget = (strtolower($nm) === strtolower($tujuan));
                            $isAsal = (strtolower($nm) === strtolower($awal));

                            // Posisi teks disesuaikan agar tidak menumpuk dengan lingkaran node
                            $textAnchor = "middle";
                            $dx = 0; $dy = 28;
                            if ($x < $cx - 40) { $textAnchor = "end"; $dx = -10; $dy = 4; }
                            elseif ($x > $cx + 40) { $textAnchor = "start"; $dx = 10; $dy = 4; }
                        ?>
                            <g class="node <?= $isTarget || $isAsal ? 'target' : '' ?>">
                                <circle cx="<?= $x ?>" cy="<?= $y ?>" r="<?= $r ?>"/>
                                <text x="<?= $x + $dx ?>" y="<?= $y + $dy ?>" text-anchor="<?= $textAnchor ?>" class="node-text"><?= h($nm) ?></text>
                            </g>
                        <?php endforeach; ?>
                    </svg>
                </div>
            </div>
        </section>

        <aside class="min-w-0 space-y-4 lg:col-span-2">
            <div class="soft-card p-5 space-y-4 sticky top-20">
                <h3 class="font-bold text-pink-700 text-sm border-b border-pink-100 pb-3">⚙️ Konfigurasi Rute</h3>
                
                <form method="get" class="space-y-4 text-xs">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Daftar Sisi &amp; Bobot:</label>
                        <textarea name="graf" data-ot-document="nusantara-main" rows="5" class="w-full bg-white border border-pink-200 rounded-xl p-3 font-mono text-xs text-pink-800 focus:outline-none focus:border-pink-500"><?= h($teks) ?></textarea>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Terminal Asal</label>
                        <select name="awal" class="w-full bg-white border border-pink-200 rounded-xl p-3 font-semibold text-slate-700 focus:outline-none focus:border-pink-500">
                            <?php foreach ($nodes as $n): ?>
                                <option value="<?= h($n) ?>" <?= $awal === $n ? 'selected' : '' ?>><?= h($n) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Terminal Tujuan</label>
                        <select name="tujuan" class="w-full bg-white border border-pink-200 rounded-xl p-3 font-semibold text-slate-700 focus:outline-none focus:border-pink-500">
                            <?php foreach ($nodes as $n): ?>
                                <option value="<?= h($n) ?>" <?= $tujuan === $n ? 'selected' : '' ?>><?= h($n) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-pink-600 to-purple-600 text-white font-bold shadow-md shadow-pink-200 hover:opacity-95 transition">
                        ✨ Hitung &amp; Jalankan Cahaya Rute
                    </button>
                </form>
            </div>
        </aside>
    </main>

    <footer class="max-w-[1500px] mx-auto px-4 pb-6 pt-2 text-center text-xs text-slate-500">
        RuteNusantara &copy; 2026 · An Nisaa Nurrahman (241002)
    </footer>
    <script src="assets/ot-editor.js"></script>
</body>
</html>