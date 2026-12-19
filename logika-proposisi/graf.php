<?php
declare(strict_types=1);

/** 
 * Parsing teks graf: tiap baris "D-E:4" (atau "D E 4", "D,E,4", "D->E:4").
 * Mendukung node dari huruf/nama apa saja (A-Z, D-Z, dll).
 */
function parseGraf(string $teks): array
{
    $edges = []; 
    $nodes = [];
    
    foreach (preg_split('/\R/', $teks) as $no => $baris) {
        $baris = trim($baris);
        if ($baris === '' || $baris[0] === '#') continue;
        
        // Regex mendukung node alfanumerik (huruf/angka panjang hingga 8 karakter, misal D, E, Z)
        if (!preg_match('/^([A-Za-z0-9_]{1,8})\s*(?:->|-|,|\s)\s*([A-Za-z0-9_]{1,8})\s*[:,\s]\s*(\d+(?:\.\d+)?)$/', $baris, $m)) {
            throw new InvalidArgumentException('Baris ' . ($no + 1) . " tidak valid: \"$baris\". Format contoh: D-E:4");
        }
        
        [, $a, $b, $w] = $m;
        if ($a === $b) throw new InvalidArgumentException('Baris ' . ($no + 1) . ': node tidak boleh terhubung ke dirinya sendiri.');
        if ((float)$w <= 0) throw new InvalidArgumentException('Baris ' . ($no + 1) . ': bobot harus lebih dari 0.');
        
        $edges[] = ['a' => $a, 'b' => $b, 'w' => (float)$w];
        $nodes[$a] = true; 
        $nodes[$b] = true;
    }
    
    if (!$edges) throw new InvalidArgumentException('Graf kosong. Isi minimal satu sisi, misalnya D-E:4.');
    
    $nodes = array_keys($nodes);
    sort($nodes); // Mengurutkan node secara otomatis
    
    // Ubah dari 25 jadi 50 biar leluasa nampung node banyak (A-Z)
    if (count($nodes) > 50) {
        throw new InvalidArgumentException('Maksimal 50 node agar diagram tetap terbaca.');
    }
    return [$nodes, $edges];
}

/** 
 * Fungsi fmt: Memformat angka desimal agar rapi (menghapus nol berlebih) 
 */
function fmt(float $x): string 
{
    return rtrim(rtrim(number_format($x, 2, '.', ''), '0'), '.');
}

/** 
 * Mesin Algoritma Dijkstra Dinamis 
 * Bisa dimulai dari node mana saja (misal dari D, E, F, sampai Z) tanpa harus berpatokan pada 'A'.
 */
function hitungDijkstraDinamis(array $nodes, array $edges, string $start, string $goal): array 
{
    // 1. Bangun adjacency list dari array edges
    $graf = [];
    foreach ($nodes as $n) {
        $graf[$n] = [];
    }
    foreach ($edges as $e) {
        $graf[$e['a']][$e['b']] = $e['w'];
        $graf[$e['b']][$e['a']] = $e['w']; // Asumsi graf tidak berarah (undirected)
    }

    // 2. Validasi apakah node awal & tujuan ada di dalam graf
    if (!in_array($start, $nodes, true)) {
        throw new InvalidArgumentException("Node awal '$start' tidak terdaftar dalam graf!");
    }
    if (!in_array($goal, $nodes, true)) {
        throw new InvalidArgumentException("Node tujuan '$goal' tidak terdaftar dalam graf!");
    }

    $dist = [];
    $induk = [];
    $open = [];

    foreach ($nodes as $n) {
        $dist[$n] = INF;
        $open[$n] = true;
    }

    $dist[$start] = 0.0;
    $induk[$start] = null;
    $jejak = [];

    // 3. Proses looping pencarian Dijkstra
    while (!empty($open)) {
        $pemenang = null;
        $minDist = INF;

        foreach ($open as $node => $val) {
            if ($dist[$node] < $minDist) {
                $minDist = $dist[$node];
                $pemenang = $node;
            }
        }

        if ($pemenang === null || $minDist === INF) break;

        unset($open[$pemenang]);
        $jejak[] = $pemenang;

        if ($pemenang === $goal) break;

        if (isset($graf[$pemenang])) {
            foreach ($graf[$pemenang] as $tetangga => $bobot) {
                if (!isset($open[$tetangga])) continue;
                $alt = $dist[$pemenang] + $bobot;
                if ($alt < $dist[$tetangga]) {
                    $dist[$tetangga] = $alt;
                    $induk[$tetangga] = $pemenang;
                }
            }
        }
    }

    // 4. Rekonstruksi jalur dari goal ke start
    $jalur = [];
    $curr = $goal;
    while ($curr !== null && isset($induk[$curr])) {
        array_unshift($jalur, $curr);
        $curr = $induk[$curr];
    }

    // Jika node awal tidak terhubung ke tujuan
    if (empty($jalur) || $jalur[0] !== $start) {
        $jalur = [];
    }

    return [
        'jalur' => $jalur,
        'biaya' => ($dist[$goal] === INF) ? 0.0 : $dist[$goal],
        'jejak' => $jejak
    ];
}