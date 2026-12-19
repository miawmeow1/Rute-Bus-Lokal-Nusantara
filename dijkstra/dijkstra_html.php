<?php

/**
 * =================================================================================
 * ALGORITMA DIJKSTRA - VERSI HTML (WEB) - TEMA TERANG (LIGHT)
 * SAMA PERSIS DENGAN VERSI CLI (dijkstra.php)
 * =================================================================================
 *
 * TUJUAN:
 * - Versi ini bisa dijalankan lewat browser (PHP + HTML)
 * - ISINYA DISAMAKAN PERSIS dengan versi terminal (dijkstra.php)
 *   agar proses belajar mahasiswa lebih mudah (bisa bandingkan CLI vs Web)
 * - Menggunakan TEMA TERANG (Light Theme) agar lebih nyaman dibaca
 */

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Algoritma Dijkstra - Versi HTML (Sama Persis dengan CLI)</title>

    <!-- CSS Tema Terang (Light) -->
    <style>
        body {
            font-family: "Courier New", Courier, monospace;
            background-color: #f5f7fa;
            color: #212529;
            margin: 0;
            padding: 20px 16px;
            line-height: 1.8;
        }

        .container {
            max-width: 960px;
            margin: 0 auto;
        }

        header {
            background-color: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 20px 28px;
            margin-bottom: 20px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
        }

        header h1 {
            margin: 0 0 6px 0;
            font-size: clamp(18px, 4vw, 24px);
            color: #0f7bff;
        }

        header p {
            margin: 0;
            color: #4b5563;
            font-size: clamp(12px, 2.2vw, 14px);
        }

        .card {
            background-color: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 20px 24px;
            margin-bottom: 20px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
        }

        .card h2 {
            margin: 0 0 16px 0;
            color: #0f7bff;
            font-size: clamp(15px, 2.5vw, 18px);
        }

        .terminal-box {
            background-color: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 20px 24px;
            overflow-x: auto;
            white-space: pre-wrap;
            word-break: break-word;
            font-size: clamp(11px, 2vw, 13.5px);
            line-height: 1.9;
            color: #111827;
        }

        .info-box {
            background-color: #f1f5f9;
            border-left: 4px solid #0f7bff;
            border-radius: 4px;
            padding: 14px 18px;
            margin-top: 16px;
            color: #1f2937;
            font-size: clamp(12px, 2vw, 14px);
        }

        .info-box strong {
            color: #0f7bff;
        }

        footer {
            text-align: center;
            color: #6b7280;
            font-size: clamp(11px, 2vw, 12px);
            margin-top: 30px;
            padding: 10px 4px;
        }
    </style>
</head>

<body>
    <div class="container">
        <header>
            <h1>Algoritma Dijkstra - Versi HTML (Tema Terang)</h1>
            <p>
                Versi ini <strong>SAMA PERSIS</strong> dengan <code>dijkstra.php</code> (versi CLI/Terminal).
                Semua langkah, urutan, dan penjelasan dipertahankan persis agar proses belajar lebih mudah.
            </p>
        </header>

        <div class="card">
            <h2>Mengenal Algoritma Dijkstra & Perhitungan Manual</h2>
            <p style="margin-bottom: 16px; color: #374151;">
                <strong>Algoritma Dijkstra</strong> (ditemukan oleh Edsger W. Dijkstra pada tahun 1956) adalah algoritma <em>Greedy</em> yang digunakan untuk mencari jalur terpendek (<em>Shortest Path</em>) dari satu titik awal (sumber) ke titik-titik lain dalam sebuah graf berbobot positif (tidak boleh bertanda negatif).
            </p>

            <div class="info-box" style="margin-top: 0; margin-bottom: 20px;">
                <strong>Istilah Penting Dijkstra:</strong>
                <ul style="margin: 8px 0 0 20px; padding: 0;">
                    <li><strong>Node / Vertex:</strong> Titik lokasi (misal: A, B, C, D).</li>
                    <li><strong>Edge / Bobot:</strong> Jarak atau biaya antar titik (misal: A &rarr; B berbobot 1).</li>
                    <li><strong>Relaksasi Edge (Core Logic):</strong> Memperbarui jarak terpendek jika ditemukan rute transit yang lebih kecil: <br>
                        <code>Jarak[V] = min(Jarak[V], Jarak[U] + Bobot(U &rarr; V))</code>
                    </li>
                    <li><strong>Visited Set:</strong> Menandai node yang rute terpendeknya sudah dipastikan final.</li>
                </ul>
            </div>

            <!-- Collapsible Penjelasan Maksud & Cara Kerja Rumus (Tema Terang) -->
            <details style="background-color: #f8fafc; color: #1e293b; border: 1px solid #cbd5e1; border-radius: 6px; padding: 12px 16px; margin-bottom: 20px; font-size: 13px;">
                <summary style="cursor: pointer; font-weight: bold; color: #0f7bff;">
                    🔍 Apa maksud & cara kerja rumus <code>Jarak[V] = min(Jarak[V], Jarak[U] + Bobot(U &rarr; V))</code>?
                </summary>
                
                <div style="margin-top: 10px; line-height: 1.7; border-top: 1px solid #e2e8f0; padding-top: 10px; color: #334155;">
                    <p style="margin: 0 0 8px 0;">
                        Secara sederhana, rumus ini bermakna: 
                        <em style="color: #d97706; font-weight: 600;">"Apakah melintas via tempat transit <strong>U</strong> menghasilkan rute yang LEBIH PENDEK untuk menuju ke tempat <strong>V</strong>, dibanding rute lama yang kita miliki sejauh ini?"</em>
                    </p>

                    <div style="background-color: #ffffff; border-left: 4px solid #0f7bff; border: 1px solid #e2e8f0; border-left-width: 4px; padding: 10px 14px; border-radius: 4px; margin: 8px 0;">
                        <strong style="color: #0f7bff;">💡 Contoh Studi Kasus Nyata (Rumah &rarr; Minimarket &rarr; Kampus):</strong>
                        <ul style="margin: 6px 0 0 16px; padding: 0;">
                            <li><strong>Rute Lama (Jarak[C]):</strong> Jalan langsung dari Rumah (A) ke Kampus (C) jaraknya <strong>4 km</strong>.</li>
                            <li><strong>Rute Transit via Minimarket (B):</strong>
                                <br>- Jarak Rumah (A) ke Minimarket (B) = <strong>1 km</strong> (<code>Jarak[B] = 1</code>).
                                <br>- Jarak Minimarket (B) ke Kampus (C) = <strong>2 km</strong> (<code>Bobot(B &rarr; C) = 2</code>).
                            </li>
                        </ul>
                        <div style="margin-top: 8px; font-family: monospace; color: #047857; background: #f0fdf4; border: 1px solid #bbf7d0; padding: 8px; border-radius: 4px; font-weight: bold;">
                            Jarak[C] = min( Jarak[C], Jarak[B] + Bobot(B &rarr; C) )<br>
                            Jarak[C] = min( 4, 1 + 2 )<br>
                            Jarak[C] = min( 4, 3 ) &rarr; HASIL AKHIR: 3 km (UPDATE!)
                        </div>
                    </div>

                    <p style="margin: 6px 0 0 0; font-size: 12px; color: #4b5563;">
                        <strong>Kesimpulan:</strong> Karena lewat Minimarket (B) jaraknya hanya <strong>3 km</strong> (lebih kecil dari rute lama 4 km), maka algoritma Dijkstra memperbarui rute ke Kampus (C) menjadi <strong>3 km</strong> dan mencatat bahwa rute terbaik ke C adalah via node <strong>B</strong>.
                    </p>
                </div>
            </details>

            <h3 style="color: #0f7bff; font-size: 16px; margin: 16px 0 8px 0;">Contoh Perhitungan Manual (Rute A &rarr; D)</h3>
            <p style="margin-bottom: 12px;">Diberikan Graf: <code>A-B=1, A-C=4, B-C=2, B-D=5, C-D=1</code></p>
            
            <table style="width: 100%; border-collapse: collapse; margin-bottom: 16px; font-size: 13px;">
                <thead>
                    <tr style="background-color: #f1f5f9; border-bottom: 2px solid #cbd5e1; text-align: left;">
                        <th style="padding: 8px;">Langkah</th>
                        <th style="padding: 8px;">Node Dipilih</th>
                        <th style="padding: 8px;">Jarak Saat Ini (A, B, C, D)</th>
                        <th style="padding: 8px;">Proses Relaksasi & Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    <tr style="border-bottom: 1px solid #e2e8f0;">
                        <td style="padding: 8px;"><strong>Inisialisasi</strong></td>
                        <td style="padding: 8px;">—</td>
                        <td style="padding: 8px;">A=0, B=&infin;, C=&infin;, D=&infin;</td>
                        <td style="padding: 8px;">Set awal: Jarak[A] = 0, node lain = Tak Terhingga (&infin;).</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #e2e8f0;">
                        <td style="padding: 8px;"><strong>Iterasi 1</strong></td>
                        <td style="padding: 8px;"><strong>Node A</strong> (jarak 0)</td>
                        <td style="padding: 8px;">A=0, B=1, C=4, D=&infin;</td>
                        <td style="padding: 8px;">Cek tetangga A: B = min(&infin;, 0+1) = 1. C = min(&infin;, 0+4) = 4. Tandai A visited.</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #e2e8f0;">
                        <td style="padding: 8px;"><strong>Iterasi 2</strong></td>
                        <td style="padding: 8px;"><strong>Node B</strong> (jarak 1)</td>
                        <td style="padding: 8px;">A=0, B=1, <strong>C=3</strong>, D=6</td>
                        <td style="padding: 8px;">Cek tetangga B: C = min(4, 1+2) = 3 (di-update!). D = min(&infin;, 1+5) = 6. Tandai B visited.</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #e2e8f0;">
                        <td style="padding: 8px;"><strong>Iterasi 3</strong></td>
                        <td style="padding: 8px;"><strong>Node C</strong> (jarak 3)</td>
                        <td style="padding: 8px;">A=0, B=1, C=3, <strong>D=4</strong></td>
                        <td style="padding: 8px;">Cek tetangga C: D = min(6, 3+1) = 4 (di-update!). Tandai C visited.</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #e2e8f0;">
                        <td style="padding: 8px;"><strong>Iterasi 4</strong></td>
                        <td style="padding: 8px;"><strong>Node D</strong> (jarak 4)</td>
                        <td style="padding: 8px;">A=0, B=1, C=3, D=4</td>
                        <td style="padding: 8px;">Node D diproses. Sampai di node tujuan. SELESAI.</td>
                    </tr>
                </tbody>
            </table>
            <p style="margin: 0 0 16px 0; font-size: 13px; color: #059669;"><strong>Kesimpulan Jalur Terpendek:</strong> A &rarr; B &rarr; C &rarr; D dengan Total Jarak = <strong>4</strong>.</p>

            <h3 style="color: #0f7bff; font-size: 15px; margin: 16px 0 8px 0; border-top: 1px solid #e5e7eb; padding-top: 12px;">Glosarium Istilah & Variabel Kode</h3>
            <ul style="margin: 0; padding-left: 20px; font-size: 13px; color: #4b5563; line-height: 1.8;">
                <li><code>$nodeAwal</code>: Node titik keberangkatan utama.</li>
                <li><code>$nodeTujuan</code>: Node titik tujuan akhir yang ingin dicari jarak minimumnya.</li>
                <li><code>$jarakTerpendek</code>: Array penyimpan bobot akumulasi jarak terkecil ke setiap node.</li>
                <li><code>$sudahDikunjungi</code> (Visited): Status penanda bahwa node sudah selesai diproses (rute final).</li>
                <li><code>$nodeSebelumnya</code>: Catatan node pendahulu untuk merekonstruksi rute terbalik (backtracking).</li>
                <li><code>&infin; (Tak Terhingga)</code>: Nilai asumsi awal jarak untuk node yang belum terjangkau.</li>
            </ul>
        </div>

        <div class="card">
            <h2>Hasil Eksekusi Algoritma Dijkstra (Persis Seperti Versi CLI)</h2>
            <div class="terminal-box">
<?php
$graf = [
    'A' => ['B' => 1, 'C' => 4],
    'B' => ['A' => 1, 'C' => 2, 'D' => 5],
    'C' => ['A' => 4, 'B' => 2, 'D' => 1],
    'D' => ['B' => 5, 'C' => 1],
];

function dijkstra($nodeAwal, $nodeTujuan, $graf)
{
    $jarakTerpendek = [];
    $sudahDikunjungi = [];
    $nodeSebelumnya = [];
    $semuaNode = array_keys($graf);

    foreach ($semuaNode as $node) {
        $jarakTerpendek[$node] = PHP_INT_MAX / 2;
        $sudahDikunjungi[$node] = false;
        $nodeSebelumnya[$node] = null;
    }
    $jarakTerpendek[$nodeAwal] = 0;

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
        if ($nodeSaatIni === null) {
            break;
        }
        $sudahDikunjungi[$nodeSaatIni] = true;
        if ($nodeTujuan !== '' && $nodeSaatIni === $nodeTujuan) {
            break;
        }
        if (isset($graf[$nodeSaatIni])) {
            foreach ($graf[$nodeSaatIni] as $tetangga => $bobotJalan) {
                if ($sudahDikunjungi[$tetangga] === false) {
                    $jarakAlternatif = $jarakTerpendek[$nodeSaatIni] + $bobotJalan;
                    if ($jarakAlternatif < $jarakTerpendek[$tetangga]) {
                        $jarakTerpendek[$tetangga] = $jarakAlternatif;
                        $nodeSebelumnya[$tetangga] = $nodeSaatIni;
                    }
                }
            }
        }
    }

    if ($nodeTujuan === '') {
        return ['jarak' => $jarakTerpendek, 'sebelum' => $nodeSebelumnya, 'jalur' => null, 'jarakTotal' => null];
    }

    $jarakTotal = $jarakTerpendek[$nodeTujuan];
    $current = $nodeTujuan;
    $jalurTerbalik = [];
    while ($current !== null) {
        array_unshift($jalurTerbalik, $current);
        if ($current === $nodeAwal) {
            break;
        }
        $current = $nodeSebelumnya[$current];
        if (count($jalurTerbalik) > $jumlahNode) {
            break;
        }
    }

    if (empty($jalurTerbalik) || $jalurTerbalik[0] !== $nodeAwal) {
        return ['berhasil' => false, 'pesan' => "Tidak ada jalur dari {$nodeAwal} ke {$nodeTujuan}", 'jarak' => $jarakTerpendek, 'sebelum' => $nodeSebelumnya];
    }

    return ['berhasil' => true, 'jalur' => $jalurTerbalik, 'jarakTotal' => $jarakTotal, 'jarak' => $jarakTerpendek, 'sebelum' => $nodeSebelumnya];
}

function tampilkanHasil($hasil, $nodeAwal, $nodeTujuan)
{
    echo "NODE AWAL   : {$nodeAwal}\n";
    echo "NODE TUJUAN : {$nodeTujuan}\n";
    echo "----------------------------------------\n";
    if (isset($hasil['berhasil']) && $hasil['berhasil'] === false) {
        echo "HASIL       : GAGAL\n";
        echo $hasil['pesan'] . "\n\n";
        return;
    }
    echo "BERHASIL    : YA\n";
    if (isset($hasil['jalur']) && is_array($hasil['jalur'])) {
        echo 'JALUR       : ' . implode(' -> ', $hasil['jalur']) . "\n";
    }
    if (isset($hasil['jarakTotal'])) {
        if ($hasil['jarakTotal'] >= PHP_INT_MAX / 2) {
            echo "JARAK TOTAL : TIDAK TERHUBUNG (∞)\n";
        } else {
            echo 'JARAK TOTAL : ' . $hasil['jarakTotal'] . "\n";
        }
    }
    echo "\n";
    echo "JARAK TERPENDEK DARI '{$nodeAwal}' KE SETIAP NODE:\n";
    if (isset($hasil['jarak']) && is_array($hasil['jarak'])) {
        foreach ($hasil['jarak'] as $node => $jarak) {
            if ($jarak >= PHP_INT_MAX / 2) {
                echo "  {$node} = ∞ (Tidak Terhubung)\n";
            } else {
                echo "  {$node} = {$jarak}\n";
            }
        }
    }
    echo "\n";
    echo "NODE SEBELUMNYA (Untuk Melacak Jalur Mundur):\n";
    if (isset($hasil['sebelum']) && is_array($hasil['sebelum'])) {
        foreach ($hasil['sebelum'] as $node => $sebelum) {
            if ($sebelum === null) {
                if ($node === $nodeAwal) {
                    echo "  {$node} = (Node Awal)\n";
                } else {
                    echo "  {$node} = (Tidak Ada)\n";
                }
            } else {
                echo "  {$node} = berasal dari {$sebelum}\n";
            }
        }
    }
    echo "\n========================================\n\n";
}

echo "=== CONTOH ALGORITMA DIJKSTRA (PHP) ===\n\n";
tampilkanHasil(dijkstra('A', 'D', $graf), 'A', 'D');
tampilkanHasil(dijkstra('D', 'A', $graf), 'D', 'A');
tampilkanHasil(dijkstra('B', 'D', $graf), 'B', 'D');
tampilkanHasil(dijkstra('A', 'A', $graf), 'A', 'A');

echo "PENJELASAN LANGKAH (CONTOH A -> D):\n";
echo "----------------------------------------\n";
echo "Langkah 1. Jarak: A=0, B=∞, C=∞, D=∞ | Kunjungi: []\n";
echo "Langkah 2. Pilih node dengan jarak terkecil = A (0). Tandai A dikunjungi.\n";
echo "           Relaksasi tetangga A: B = min(∞, 0+1)=1, C = min(∞,0+4)=4\n";
echo "           Jarak sekarang: A=0, B=1, C=4, D=∞\n";
echo "Langkah 3. Pilih node belum dikunjungi jarak terkecil = B (1). Tandai B dikunjungi.\n";
echo "           Relaksasi tetangga B: C = min(4, 1+2)=2 (LEBIH PENDEK!), D = min(∞,1+5)=6\n";
echo "           Jarak sekarang: A=0, B=1, C=2, D=6\n";
echo "Langkah 4. Pilih node belum dikunjungi jarak terkecil = C (2). Tandai C dikunjungi.\n";
echo "           Relaksasi tetangga C: D = min(6, 2+1)=3? Tunggu, lewat C: 2 (ke C) + 1 (C-D)=3\n";
echo "           (Bandingkan dengan 6, jadi D menjadi 3)\n";
echo "           Jarak sekarang: A=0, B=1, C=2, D=3? Atau cek graf: B-C=2, C-D=1 → total 4\n";
echo "           Catatan: Jalur A-B-C-D = 1+2+1 = 4\n";
echo "Langkah 5. Pilih D (jarak 4). Tandai dikunjungi → SELESAI.\n";
echo "HASIL     : Jalur A -> B -> C -> D, Jarak Total = 4\n";
echo "----------------------------------------\n";
echo "\n=== SELESAI ===\n";
?>
            </div>
            <div class="info-box">
                <strong>Catatan Pembelajaran:</strong>
                File ini menggunakan logika dan penjelasan <strong>SAMA PERSIS</strong> dengan <code>dijkstra.php</code> (versi CLI).
            </div>
        </div>

        <footer>
            Dibuat untuk pembelajaran Algoritma Dijkstra | Versi HTML disamakan persis dengan Versi CLI
        </footer>
    </div>
</body>

</html>