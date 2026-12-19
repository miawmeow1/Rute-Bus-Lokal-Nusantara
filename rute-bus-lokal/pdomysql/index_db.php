<?php
declare(strict_types=1);

// Menghubungkan Backend Database dan Logika
require_once 'db_astar.php';
require_once 'bus_logic.php';

// --- BAGIAN BACKEND: PROSES DATA & QUERY MYSQL ---
$error = null;
$nodes = [];
$edges = [];
$hasilRute = null;
$basisAturanResult = [];

try {
    // 1. Ambil data graf secara dinamis dari tabel MySQL Laragon (`rute_bus`)
    [$nodes, $edges] = ambilGrafDariDB($pdo);
    
    // 2. Ambil input dari Frontend (Form POST / GET)
    $startNode = $_REQUEST['start_node'] ?? ($nodes[0] ?? 'Surabaya');
    $goalNode = $_REQUEST['goal_node'] ?? (end($nodes) ?: 'Jakarta');
    $kondisiCuaca = $_REQUEST['cuaca'] ?? 'Cerah';
    
    // 3. Eksekusi Algoritma Pathfinding (Backend Processing)
    $hasilRute = dijkstraSteps($nodes, $edges, $startNode, $goalNode);
    
    // 4. Eksekusi Mesin Basis Aturan / Rule-Based System (10 Aturan IF-THEN)
    $totalJarak = (float)($hasilRute['jarak'] ?? 0);
    $basisAturanResult = evaluasiBasisAturan($startNode, $goalNode, $totalJarak, $kondisiCuaca);

} catch (Throwable $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🚌 Rute Nusantara - Fullstack Dashboard (MySQL &amp; PHP)</title>
    <!-- Frontend Styling: Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800 p-4 sm:p-8 font-sans">
    <?php require $_SERVER['DOCUMENT_ROOT'] . '/shared/project-nav.php'; ?>
    <div class="max-w-6xl mx-auto space-y-6">
        
        <!-- Header Full-Stack Identity -->
        <div class="bg-gradient-to-r from-indigo-900 via-purple-900 to-slate-900 text-white p-6 rounded-3xl shadow-lg flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <span class="px-3 py-1 bg-white/20 rounded-full text-[10px] font-bold uppercase tracking-wider">Full-Stack Architecture (MySQL + PHP + Tailwind)</span>
                <h1 class="text-2xl font-black mt-1">🚌 Rute Nusantara : Database-Driven Dashboard</h1>
                <p class="text-xs text-indigo-200 mt-1">Menghubungkan Backend MySQL Laragon dengan Frontend Visualisasi Graf Dinamis.</p>
            </div>
            <div class="text-right text-xs bg-white/10 px-4 py-2 rounded-2xl">
                <p class="font-bold">Operator: An Nisaa Nurrahman</p>
                <p class="text-indigo-200">NIM: 241002</p>
            </div>
        </div>

        <?php if ($error): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-700 p-4 rounded-2xl text-xs font-bold">
            ⚠️ <b>Database Error:</b> <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <!-- FRONTEND: FORM KONTROL INTERAKTIF (TRIGGER BACKEND) -->
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4 text-xs items-end">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Terminal Asal (DB Source):</label>
                    <select name="start_node" class="w-full border rounded-xl p-2.5 font-semibold bg-slate-50 focus:bg-white focus:ring-2 focus:ring-indigo-500">
                        <?php foreach ($nodes as $n): ?>
                            <option value="<?= htmlspecialchars($n) ?>" <?= $startNode === $n ? 'selected' : '' ?>><?= htmlspecialchars($n) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Terminal Tujuan (DB Source):</label>
                    <select name="goal_node" class="w-full border rounded-xl p-2.5 font-semibold bg-slate-50 focus:bg-white focus:ring-2 focus:ring-indigo-500">
                        <?php foreach ($nodes as $n): ?>
                            <option value="<?= htmlspecialchars($n) ?>" <?= $goalNode === $n ? 'selected' : '' ?>><?= htmlspecialchars($n) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kondisi Cuaca (Rule Parameter):</label>
                    <select name="cuaca" class="w-full border rounded-xl p-2.5 font-semibold bg-slate-50 focus:bg-white focus:ring-2 focus:ring-indigo-500">
                        <option value="Cerah" <?= $kondisiCuaca === 'Cerah' ? 'selected' : '' ?>>Cerah Normal</option>
                        <option value="Hujan Lebat" <?= $kondisiCuaca === 'Hujan Lebat' ? 'selected' : '' ?>>Hujan Lebat</option>
                    </select>
                </div>
                <button type="submit" class="py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow transition">
                    🔄 Kirim Request &amp; Hitung (Fullstack)
                </button>
            </form>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            
            <!-- KOLOM UTAMA: HASIL BACKEND & VISUALISASI SVG -->
            <div class="md:col-span-2 space-y-6">
                
                <?php if ($hasilRute): ?>
                <!-- CARD HASIL PEMROSESAN BACKEND -->
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 space-y-4 text-xs">
                    <h2 class="font-bold text-indigo-900 text-base border-b pb-2 flex items-center justify-between">
                        <span>📊 Hasil Kalkulasi Backend (Algoritma A* / Dijkstra)</span>
                        <span class="text-[10px] bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded-full font-bold">Connected to MySQL</span>
                    </h2>
                    
                    <div class="space-y-2 text-slate-700">
                        <p><b>Terminal Asal:</b> <?= htmlspecialchars($startNode) ?></p>
                        <p><b>Terminal Tujuan:</b> <?= htmlspecialchars($goalNode) ?></p>
                        
                        <div class="p-3 bg-indigo-50 rounded-xl border border-indigo-100">
                            <span class="block text-[11px] font-bold text-indigo-500 uppercase">Jalur Optimal (Rendered from DB Edges):</span>
                            <span class="text-sm font-black text-indigo-900 font-mono">
                                <?= !empty($hasilRute['jalur']) ? implode(' &rarr; ', $hasilRute['jalur']) : 'Tidak Terhubung' ?>
                            </span>
                        </div>

                        <div class="flex justify-between items-center pt-1">
                            <span class="font-bold">Total Akumulasi Jarak:</span>
                            <span class="text-lg font-black text-emerald-600"><?= fmt((float)$hasilRute['jarak']) ?> KM</span>
                        </div>

                        <p><b>Simpul Dieksplorasi (Closed List):</b> <?= count($hasilRute['jejak']) ?> simpul</p>
                        
                        <div>
                            <span class="font-bold block mb-1">Jejak Eksplorasi Algoritma:</span>
                            <div class="p-2.5 bg-slate-50 border rounded-xl font-mono text-[11px] text-slate-600">
                                <?= implode(', ', $hasilRute['jejak']) ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- FRONTEND RENDER: VISUALISASI PETA SVG ZIG-ZAG -->
                <?php if (!empty($nodes)): ?>
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200 space-y-3">
                    <h2 class="font-bold text-indigo-900 text-sm border-b pb-2">🗺️ Frontend Rendering — Peta Jaringan Rute Dinamis</h2>
                    
                    <div class="w-full bg-slate-900 rounded-xl overflow-hidden flex justify-center items-center p-2 shadow-inner" style="height: 350px;">
                        <svg class="w-full h-full" viewBox="0 0 580 380">
                            <?php
                            $coords = []; $cols = 4; $startX = 70; $startY = 60; $spacingX = 130; $spacingY = 85;
                            foreach ($nodes as $i => $n) {
                                $row = floor($i / $cols); $col = $i % $cols;
                                $xPos = $startX + ($col * $spacingX) + (($row % 2 === 1) ? 50 : 0);
                                $coords[$n] = ['x' => $xPos, 'y' => $startY + ($row * $spacingY)];
                            }
                            $jalurPath = $hasilRute['jalur'] ?? []; $jalurEdges = [];
                            for ($i = 0; $i < count($jalurPath) - 1; $i++) {
                                $jalurEdges["{$jalurPath[$i]}-{$jalurPath[$i+1]}"] = true;
                                $jalurEdges["{$jalurPath[$i+1]}-{$jalurPath[$i]}"] = true;
                            }
                            // Render Garis Sisi dari Database
                            foreach ($edges as $e) {
                                if (!isset($coords[$e['a']]) || !isset($coords[$e['b']])) continue;
                                $x1 = $coords[$e['a']]['x']; $y1 = $coords[$e['a']]['y'];
                                $x2 = $coords[$e['b']]['x']; $y2 = $coords[$e['b']]['y'];
                                $mx = ($x1 + $x2) / 2; $my = ($y1 + $y2) / 2;
                                $isOpt = isset($jalurEdges["{$e['a']}-{$e['b']}"]);
                                echo "<line x1=\"$x1\" y1=\"$y1\" x2=\"$x2\" y2=\"$y2\" stroke=\"" . ($isOpt ? '#34d399' : '#475569') . "\" stroke-width=\"" . ($isOpt ? '3.5' : '1.2') . "\" />\n";
                                echo "<text x=\"$mx\" y=\"$my\" fill=\"#cbd5e1\" font-size=\"8\" text-anchor=\"middle\" dy=\"-3\">" . fmt($e['w']) . " KM</text>\n";
                            }
                            // Render Simpul Node Kota
                            foreach ($nodes as $n) {
                                $x = $coords[$n]['x']; $y = $coords[$n]['y'];
                                $isS = ($n === $startNode); $isG = ($n === $goalNode); $inP = in_array($n, $jalurPath, true);
                                $fill = $isS ? '#a855f7' : ($isG ? '#34d399' : ($inP ? '#6366f1' : '#334155'));
                                echo "<circle cx=\"$x\" cy=\"$y\" r=\"16\" fill=\"$fill\" stroke=\"#fff\" stroke-width=\"2\" />\n";
                                echo "<text x=\"$x\" y=\"$y\" fill=\"#fff\" font-size=\"8\" font-weight=\"bold\" text-anchor=\"middle\" dominant-baseline=\"central\">" . substr($n, 0, 4) . "</text>\n";
                            }
                            ?>
                        </svg>
                    </div>
                </div>
                <?php endif; ?>

            </div>

            <!-- KOLOM KANAN: BASIS ATURAN & INFORMASI DATABASE -->
            <div class="space-y-6">
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200 space-y-4">
                    <h2 class="font-bold text-slate-900 text-sm border-b pb-2 flex justify-between items-center">
                        <span>🧠 Rule-Based Engine</span>
                        <span class="bg-indigo-100 text-indigo-800 text-[10px] px-2 py-0.5 rounded-full font-black">10 Rules</span>
                    </h2>
                    
                    <p class="text-[11px] text-slate-500">Hasil inferensi logika backend berdasarkan data dinamis:</p>

                    <div class="space-y-2 text-xs max-h-[400px] overflow-y-auto pr-1">
                        <?php foreach ($basisAturanResult as $rule): ?>
                            <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-700 font-mono text-[11px] leading-relaxed">
                                <?= htmlspecialchars($rule) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

        </div>

    </div>
</body>
</html>