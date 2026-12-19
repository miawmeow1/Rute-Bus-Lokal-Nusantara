<?php
declare(strict_types=1);

// 1. Koneksi Database MySQL Laragon
$host = '127.0.0.1';
$dbname = 'rute_bus_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi Database Gagal: " . $e->getMessage());
}

// Ambil Data Terminal & Koordinat
$stmtTerminals = $pdo->query("SELECT * FROM terminals");
$posisi = [];
while ($row = $stmtTerminals->fetch(PDO::FETCH_ASSOC)) {
    $posisi[$row['name']] = [(float)$row['coord_x'], (float)$row['coord_y']];
}

// Ambil Sisi Jalan (Graf Berbobot)
$stmtRoads = $pdo->query("SELECT * FROM roads");
$graf = [];
while ($row = $stmtRoads->fetch(PDO::FETCH_ASSOC)) {
    $graf[$row['terminal_from']][$row['terminal_to']] = (float)$row['distance'];
}

// Heuristik Euclidean h(n)
$hEuclidean = static function (string $n, string $gl) use ($posisi): float {
    if (!isset($posisi[$n]) || !isset($posisi[$gl])) return 0.0;
    [$x1, $y1] = $posisi[$n];
    [$x2, $y2] = $posisi[$gl];
    return round(sqrt(($x2 - $x1) ** 2 + ($y2 - $y1) ** 2), 2);
};

// Fungsi Rekonstruksi Jalur
function susunJalur(array $induk, string $goal): array {
    $jalur = [$goal];
    while (isset($induk[$goal]) && $induk[$goal] !== null) {
        $goal = $induk[$goal];
        array_unshift($jalur, $goal);
    }
    return $jalur;
}

// Mesin Universal Best-First Search untuk 4 Algoritma (Sesuai Slide 16 & 22)
function jalankanAlgoritma(array $graf, array $posisi, string $start, string $goal, string $tipe): array {
    $open = [$start];
    $g = [$start => 0.0];
    $kedalaman = [$start => 0];
    $induk = [$start => null];
    $closed = [];
    $jejak = [];

    while ($open !== []) {
        // Cari simpul pemenang berdasarkan kriteria algoritma
        $pemenang = null;
        $skorMin = INF;
        $kunciPemenang = -1;

        foreach ($open as $idx => $node) {
            $n_g = $g[$node];
            $n_d = $kedalaman[$node];
            $n_h = ($posisi && isset($posisi[$node]) && isset($posisi[$goal])) 
                   ? round(sqrt(($posisi[$goal][0] - $posisi[$node][0])**2 + ($posisi[$goal][1] - $posisi[$node][1])**2), 2) 
                   : 0.0;

            // Tentukan Fungsi Penilaian Berdasarkan Tipe Algoritma (Slide 16 & 22)
            switch ($tipe) {
                case 'A*':
                    $skor = $n_g + $n_h; // f(n) = g(n) + h(n)
                    break;
                case 'Dijkstra':
                    $skor = $n_g; // f(n) = g(n)
                    break;
                case 'Greedy':
                    $skor = $n_h; // f(n) = h(n)
                    break;
                case 'BFS':
                    $skor = (float)$n_d; // Berdasarkan kedalaman / jumlah sisi
                    break;
                default:
                    $skor = $n_g + $n_h;
            }

            if ($skor < $skorMin) {
                $skorMin = $skor;
                $pemenang = $node;
                $kunciPemenang = $idx;
            }
        }

        if ($pemenang === null) break;

        array_splice($open, $kunciPemenang, 1);
        $jejak[] = $pemenang;

        if ($pemenang === $goal) {
            // Hitung total biaya riil jalur
            $jalur = susunJalur($induk, $goal);
            $totalBiaya = 0.0;
            for ($i = 0; $i < count($jalur) - 1; $i++) {
                $totalBiaya += $graf[$jalur[$i]][$jalur[$i+1]] ?? 0.0;
            }
            return [
                'jalur' => $jalur,
                'biaya' => $totalBiaya,
                'simpul_eksplorasi' => count($closed) + 1,
                'jejak' => $jejak
            ];
        }

        $closed[$pemenang] = true;

        if (isset($graf[$pemenang])) {
            foreach ($graf[$pemenang] as $tetangga => $biayaSisi) {
                if (isset($closed[$tetangga])) continue;

                $gBaru = $g[$pemenang] + $biayaSisi;

                if (!isset($g[$tetangga]) || $gBaru < $g[$tetangga]) {
                    $g[$tetangga] = $gBaru;
                    $kedalaman[$tetangga] = $kedalaman[$pemenang] + 1;
                    $induk[$tetangga] = $pemenang;

                    if (!in_array($tetangga, $open, true)) {
                        $open[] = $tetangga;
                    }
                }
            }
        }
    }

    return ['jalur' => [], 'biaya' => 0.0, 'simpul_eksplorasi' => count($closed), 'jejak' => $jejak];
}

// Jalankan Studi Kasus: Surabaya ke Jakarta
$start = 'Surabaya';
$goal = 'Jakarta';

$hasilPerbandingan = [
    'A*'      => jalankanAlgoritma($graf, $posisi, $start, $goal, 'A*'),
    'Dijkstra'=> jalankanAlgoritma($graf, $posisi, $start, $goal, 'Dijkstra'),
    'Greedy'  => jalankanAlgoritma($graf, $posisi, $start, $goal, 'Greedy'),
    'BFS'     => jalankanAlgoritma($graf, $posisi, $start, $goal, 'BFS'),
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Simulasi &amp; Perbandingan Algoritma - RuteNusantara</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800 p-6">
    <?php require $_SERVER['DOCUMENT_ROOT'] . '/shared/project-nav.php'; ?>
    <div class="max-w-5xl mx-auto space-y-6">
        
        <!-- Header -->
        <header class="bg-indigo-900 text-white p-6 rounded-2xl shadow flex justify-between items-center">
            <div>
                <h1 class="text-xl font-black">📊 Simulasi &amp; Perbandingan 4 Algoritma Pencarian</h1>
                <p class="text-xs text-indigo-200 mt-1">Studi Kasus Rute Pengiriman Bus: <b><?= $start ?></b> menuju <b><?= $goal ?></b> (Sesuai Slide 22)</p>
            </div>
            <a href="index.php" class="px-4 py-2 bg-indigo-700 hover:bg-indigo-600 rounded-xl text-xs font-bold transition">&larr; Kembali ke Beranda</a>
        </header>

        <!-- Kartu Ringkasan Cepat ala Slide 22 -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <?php foreach ($hasilPerbandingan as $nama => $res): ?>
            <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 space-y-1">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 font-mono"><?= $nama ?></span>
                <div class="text-lg font-black text-indigo-900"><?= $res['simpul_eksplorasi'] ?> <span class="text-xs font-normal text-slate-500">simpul</span></div>
                <div class="text-xs font-bold text-emerald-600">Biaya: <?= $res['biaya'] ?> KM</div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Tabel Ringkas Perbandingan -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 space-y-4">
            <h2 class="font-bold text-indigo-900 text-sm border-b pb-2">📋 Tabel Ringkas Perbandingan Algoritma</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-indigo-50 text-indigo-900 border-b">
                            <th class="p-3">Algoritma</th>
                            <th class="p-3">Nilai Penilaian</th>
                            <th class="p-3">Simpul Dieksplorasi</th>
                            <th class="p-3">Jalur Optimal</th>
                            <th class="p-3">Total Biaya</th>
                            <th class="p-3">Urutan Ekspansi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php 
                        $kriteria = ['A*' => 'g + h', 'Dijkstra' => 'g', 'Greedy' => 'h', 'BFS' => 'kedalaman'];
                        foreach ($hasilPerbandingan as $nama => $res): 
                        ?>
                        <tr class="hover:bg-slate-50">
                            <td class="p-3 font-bold text-indigo-700"><?= $nama ?></td>
                            <td class="p-3 font-mono text-[11px]"><?= $kriteria[$nama] ?></td>
                            <td class="p-3 font-semibold"><?= $res['simpul_eksplorasi'] ?> simpul</td>
                            <td class="p-3 font-semibold text-slate-700"><?= !empty($res['jalur']) ? implode(' → ', $res['jalur']) : '-' ?></td>
                            <td class="p-3 font-bold text-emerald-700"><?= $res['biaya'] ?> KM</td>
                            <td class="p-3 font-mono text-[10px] text-slate-500"><?= implode(', ', $res['jejak']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="text-xs text-slate-500 bg-slate-50 p-3 rounded-xl border">
                💡 <b>Analisis Singkat:</b> $A^*$ dan Dijkstra sama-sama menjamin jalur terpendek/termurah, tetapi $A^*$ jauh lebih efisien dalam jumlah simpul yang dieksplorasi berkat fungsi heuristik pengarah $h(n)$. Di sisi lain, Greedy sangat cepat mengeksplorasi simpul, namun mengorbankan keoptimalan biaya karena mengabaikan jarak yang sudah ditempuh $g(n)$[cite: 53].
            </p>
        </div>

        <!-- Visualisasi Grafik Batang Perbandingan -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 space-y-4">
            <h2 class="font-bold text-indigo-900 text-sm border-b pb-2">📈 Grafik Perbandingan Performa</h2>
            <div class="grid md:grid-cols-2 gap-6 pt-2">
                <!-- Grafik Simpul Dieksplorasi -->
                <div class="space-y-2">
                    <span class="text-xs font-bold text-slate-600 block">Simpul Dieksplorasi (Semakin Pendek Semakin Hemat)</span>
                    <div class="space-y-2">
                        <?php 
                        $maxSimpul = max(array_column($hasilPerbandingan, 'simpul_eksplorasi')) ?: 1;
                        foreach ($hasilPerbandingan as $nama => $res):
                            $persen = ($res['simpul_eksplorasi'] / $maxSimpul) * 100;
                        ?>
                        <div>
                            <div class="flex justify-between text-xs mb-1 font-semibold">
                                <span><?= $nama ?></span>
                                <span class="text-indigo-600"><?= $res['simpul_eksplorasi'] ?> simpul</span>
                            </div>
                            <div class="w-full bg-slate-100 h-3 rounded-full overflow-hidden">
                                <div class="bg-indigo-600 h-full rounded-full transition-all duration-500" style="width: <?= max($persen, 10) ?>%;"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Grafik Total Biaya Jalur -->
                <div class="space-y-2">
                    <span class="text-xs font-bold text-slate-600 block">Total Biaya Jalur (Semakin Pendek Semakin Murah)</span>
                    <div class="space-y-2">
                        <?php 
                        $maxBiaya = max(array_column($hasilPerbandingan, 'biaya')) ?: 1;
                        foreach ($hasilPerbandingan as $nama => $res):
                            $persenBiaya = ($res['biaya'] / $maxBiaya) * 100;
                        ?>
                        <div>
                            <div class="flex justify-between text-xs mb-1 font-semibold">
                                <span><?= $nama ?></span>
                                <span class="text-emerald-600"><?= $res['biaya'] ?> KM</span>
                            </div>
                            <div class="w-full bg-slate-100 h-3 rounded-full overflow-hidden">
                                <div class="bg-emerald-500 h-full rounded-full transition-all duration-500" style="width: <?= max($persenBiaya, 10) ?>%;"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>