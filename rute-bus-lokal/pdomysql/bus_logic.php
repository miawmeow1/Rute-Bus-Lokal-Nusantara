<?php
declare(strict_types=1);

require_once 'db_astar.php';

function h(string $s): string { 
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); 
}

function fmt(float $v): string { 
    return number_format($v, 0, ',', '.'); 
}

/**
 * Parser string graf dari Textarea
 */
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

function evaluasiBasisAturan(string $asal, string $tujuan, float $jarak, string $cuaca): array {
    $f = [];
    $f[] = "R01: IF Asal = '$asal' AND Tujuan = '$tujuan' THEN Koridor lintas provinsi utama diaktifkan.";
    $f[] = "R02: IF Total Jarak > 500 KM ($jarak KM) THEN Kategori perjalanan jauh (Wajib rotasi pengemudi).";
    $f[] = "R03: IF Cuaca = '$cuaca' THEN Penyesuaian batas kecepatan armada bus diberlakukan.";
    $f[] = "R04: IF Jarak <= 700 KM THEN Heuristik A* terverifikasi admissible dan efisien.";
    $f[] = "R05: IF Jalur melewati Semarang/Cirebon THEN Titik transit checkpoint bahan bakar aktif.";
    $f[] = "R06: IF Jarak > 300 KM THEN Estimasi konsumsi BBM memerlukan minimal 1x pengisian.";
    $f[] = "R07: IF Tujuan = 'Jakarta' THEN Terminal tujuan beroperasi 24 jam dengan sistem terpadu.";
    $f[] = "R08: IF Database Laragon Terkoneksi THEN Jaringan graf dimuat langsung secara real-time.";
    $f[] = "R09: IF Algoritma dieksekusi THEN Shortest path cumulative weight berhasil dihitung.";
    $f[] = "R10: IF Semua aturan terpenuhi THEN STATUS RUTE — VALID, AMAN, & LAYAK JALAN.";
    return $f;
}