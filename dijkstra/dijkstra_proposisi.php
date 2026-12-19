<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Simulasi Logika Dijkstra & Navigasi GPS</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            margin: 20px;
        }

        .container {
            border: 1px solid #ccc;
            padding: 20px;
            max-width: 600px;
            border-radius: 8px;
        }

        .keputusan-true {
            color: green;
            font-weight: bold;
        }

        .keputusan-false {
            color: red;
            font-weight: bold;
        }

        .logika {
            background: #f4f4f4;
            padding: 10px;
            border-left: 4px solid #333;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Simulasi Keputusan Rute GPS</h2>

    <?php
    // ==========================================
    // RUMUS ALGORITMA DIJKSTRA
    // ==========================================

    // 1. SYARAT PERTAMA (Pengecekan Kunjungan Node)
    // Dijkstra mensyaratkan node (persimpangan) tetangga belum dikunjungi/dievaluasi permanen.
    // --> $proposisi_P1 = !$sudahDievaluasi1;

    // 2. SYARAT KEDUA (Rumus Jarak Terpendek / Relaxation)
    // INILAH RUMUS UTAMA DIJKSTRA: dist[u] + weight(u, v) < dist[v]
    // Apakah total jarak/waktu dari rute baru lebih kecil dari jarak rute lama yang tersimpan?
    // --> $proposisi_Q1 = ($waktuRuteBaru1 < $waktuRuteLama1); // <--- INI RUMUS MATEMATISNYA

    // 3. KEPUTUSAN EKSEKUSI (Logika Proposisi AND)
    // Jarak hanya akan diperbarui jika KEDUA syarat di atas terpenuhi (True)
    // --> $keputusan1 = $proposisi_P1 && $proposisi_Q1; // <--- KONDISI IF PADA DIJKSTRA

    /*
    Catatan Lanjutan:
    Jika $keputusan1 bernilai True, maka dalam skrip Dijkstra aslinya, baris
    berikutnya yang dieksekusi adalah memperbarui data rute:
    $waktuRuteLama1 = $waktuRuteBaru1;

    Variabel $proposisi_Q1: Ini mewakili rumus inti pembanding jarak dalam Dijkstra.
    Komputer membandingkan bobot rute alternatif ($waktuRuteBaru1) dengan bobot lintasan terpendek
    yang sudah tercatat sebelumnya ($waktuRuteLama1).

    Variabel $keputusan1: Ini mewakili gerbang logika if di dalam algoritma.
    Pembaruan data rute terpendek (update shortest path) hanya boleh dilakukan oleh komputer
    jika hasil akhir logika penggabungan ini bernilai True.
    */


    // ==========================================
    // SKENARIO 1: Rute Baru Lebih Cepat
    // ==========================================

    // Deklarasi variabel keadaan persimpangan
    $namaJalan1 = "Jalan Sudirman";
    $sudahDievaluasi1 = false; // P: Persimpangan belum dievaluasi
    $waktuRuteLama1 = 45;      // Waktu tempuh yang sudah diketahui sebelumnya (menit)
    $waktuRuteBaru1 = 30;      // Waktu tempuh jika lewat rute persimpangan ini (menit)

    // Mengevaluasi Logika Proposisi
    // Proposisi P: Apakah persimpangan BELUM dievaluasi? (Negasi dari status sudah dievaluasi)
    $proposisi_P1 = !$sudahDievaluasi1;

    // Proposisi Q: Apakah waktu baru LEBIH CEPAT dari waktu lama?
    $proposisi_Q1 = ($waktuRuteBaru1 < $waktuRuteLama1);

    // Keputusan Akhir menggunakan Konjungsi (AND / &&)
    $keputusan1 = $proposisi_P1 && $proposisi_Q1;
    ?>

    <h3>Skenario 1: Evaluasi <?php echo $namaJalan1; ?></h3>
    <div class="logika">
        <p><b>Proposisi P (Belum Dievaluasi):</b> <?php echo $proposisi_P1 ? 'True' : 'False'; ?></p>
        <p><b>Proposisi Q (Lebih Cepat, 30m vs 45m):</b> <?php echo $proposisi_Q1 ? 'True' : 'False'; ?></p>
    </div>

    <p><b>Hasil Keputusan (P AND Q):</b>
        <?php if ($keputusan1): ?>
            <span class="keputusan-true">TRUE - GPS Memperbarui Rute melewati persimpangan ini.</span>
        <?php else: ?>
            <span class="keputusan-false">FALSE - GPS Mengabaikan rute ini.</span>
        <?php endif; ?>
    </p>

    <hr>

    <?php
    // ==========================================
    // SKENARIO 2: Rute Baru Memutar (Lebih Lama)
    // ==========================================

    // Deklarasi variabel keadaan persimpangan alternatif
    $namaJalan2 = "Jalan Thamrin";
    $sudahDievaluasi2 = false; // P: Persimpangan belum dievaluasi (True)
    $waktuRuteLama2 = 45;      // Waktu tempuh yang sudah diketahui sebelumnya (menit)
    $waktuRuteBaru2 = 60;      // Waktu tempuh ternyata memutar / macet (menit)

    // Mengevaluasi Logika Proposisi
    $proposisi_P2 = !$sudahDievaluasi2;
    $proposisi_Q2 = ($waktuRuteBaru2 < $waktuRuteLama2);

    // Keputusan Akhir menggunakan Konjungsi (AND / &&)
    $keputusan2 = $proposisi_P2 && $proposisi_Q2;
    ?>

    <h3>Skenario 2: Evaluasi <?php echo $namaJalan2; ?></h3>
    <div class="logika">
        <p><b>Proposisi P (Belum Dievaluasi):</b> <?php echo $proposisi_P2 ? 'True' : 'False'; ?></p>
        <p><b>Proposisi Q (Lebih Cepat, 60m vs 45m):</b> <?php echo $proposisi_Q2 ? 'True' : 'False'; ?></p>
    </div>

    <p><b>Hasil Keputusan (P AND Q):</b>
        <?php if ($keputusan2): ?>
            <span class="keputusan-true">TRUE - GPS Memperbarui Rute melewati persimpangan ini.</span>
        <?php else: ?>
            <span class="keputusan-false">FALSE - GPS Mengabaikan jalan ini karena syarat Q bernilai salah.</span>
        <?php endif; ?>
    </p>

</div>

</body>
</html>