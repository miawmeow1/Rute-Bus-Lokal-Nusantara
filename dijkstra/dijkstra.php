<?php
/**
 * ========================================
 * ALGORITMA DIJKSTRA - Versi PHP
 * (Paling Mudah Dipahami untuk Mahasiswa)
 * ========================================
 * 
 * TUJUAN:
 * Mencari jalur terpendek (shortest path) dari satu titik awal (sumber)
 * ke semua titik lain pada graf berbobot (bernilai jarak).
 * 
 * KONSEP DASAR (Penjelasan Sederhana):
 * - Dijkstra bekerja dengan memilih node yang JARAKNYA PALING KECIL
 *   dari node awal yang belum dikunjungi.
 * - Setiap kali kita "mengunjungi" suatu node, kita mencoba MEMPERBARUI
 *   (relaksasi) jarak ke tetangganya melalui node tersebut.
 * - Algoritma ini cocok untuk graf BERBOBOT POSITIF (tidak ada bobot negatif).
 * 
 * REPRESENTASI GRAF:
 * Kita pakai ADJACENCY LIST (daftar tetangga) karena mudah dibaca & dipahami.
 * Bentuk: $graf['NamaNode'] = ['Tetangga1' => Jarak, 'Tetangga2' => Jarak, ...]
 */

echo "=== CONTOH ALGORITMA DIJKSTRA (PHP) ===\n\n";

// ========================================
// 1. MEMBUAT CONTOH GRAF
// ========================================
//
// Penjelasan graf ini:
// A terhubung ke B (jarak 1), ke C (jarak 4)
// B terhubung ke A (jarak 1), ke C (jarak 2), ke D (jarak 5)
// C terhubung ke A (jarak 4), ke B (jarak 2), ke D (jarak 1)
// D terhubung ke B (jarak 5), ke C (jarak 1)
//
// Tujuan contoh: Cari jalur terpendek dari A ke D
// Jawaban yang benar: A -> B -> C -> D = 1 + 2 + 1 = 4

$graf = [
    // Node A
    'A' => [
        'B' => 1, // A ke B jaraknya 1
        'C' => 4, // A ke C jaraknya 4
    ],
    
    // Node B
    'B' => [
        'A' => 1, // B ke A jaraknya 1
        'C' => 2, // B ke C jaraknya 2
        'D' => 5, // B ke D jaraknya 5
    ],
    
    // Node C
    'C' => [
        'A' => 4, // C ke A jaraknya 4
        'B' => 2, // C ke B jaraknya 2
        'D' => 1, // C ke D jaraknya 1
    ],
    
    // Node D
    'D' => [
        'B' => 5, // D ke B jaraknya 5
        'C' => 1, // D ke C jaraknya 1
    ],
];


// ========================================
// 2. FUNGSI DIJKSTRA
// ========================================
// 
// Parameter:
// - $nodeAwal  = Titik mulai (sumber), contoh 'A'
// - $nodeTujuan= Titik tujuan, contoh 'D'  (bisa dikosongkan '' untuk semua node)
// - $graf      = Data graf yang sudah kita buat di atas

function dijkstra($nodeAwal, $nodeTujuan, $graf) {
    
    // ========================================
    // LANGKAH 1: INISIALISASI (Persiapan Data)
    // ========================================
    //
    // Kita butuh 3 array untuk mencatat proses algoritma:
    
    // 1. $jarakTerpendek
    //    Menyimpan jarak terpendek yang diketahui dari nodeAwal ke setiap node.
    //    Awalnya: node awal = 0, node lain = TAK TERHINGGA (∞)
    $jarakTerpendek = [];
    
    // 2. $sudahDikunjungi
    //    Menandai node mana saja yang SUDAH DIPROSES (sudah dipastikan jaraknya paling pendek).
    //    Awalnya semua FALSE (belum dikunjungi)
    $sudahDikunjungi = [];
    
    // 3. $nodeSebelumnya
    //    Menyimpan "dari mana" kita sampai ke node tersebut (untuk membentuk jalur kembali).
    //    Contoh: sampai ke D bisa lewat C, sampai ke C bisa lewat B, sampai ke B bisa lewat A
    $nodeSebelumnya = [];
    
    // Ambil SEMUA node yang ada di dalam graf
    $semuaNode = array_keys($graf);
    
    // Inisialisasi untuk setiap node
    foreach ($semuaNode as $node) {
        // Jarak awal: semua di-set ke angka sangat besar (anggap sebagai TAK TERHINGGA)
        $jarakTerpendek[$node] = PHP_INT_MAX / 2; // Hindari overflow saat penjumlahan
        
        // Belum ada yang dikunjungi
        $sudahDikunjungi[$node] = false;
        
        // Belum tahu asalnya (null = tidak ada)
        $nodeSebelumnya[$node] = null;
    }
    
    // Atur jarak node AWAL menjadi 0 (berada di titik sendiri)
    $jarakTerpendek[$nodeAwal] = 0;
    
    // ========================================
    // LANGKAH 2: PROSES UTAMA - Pilih Node dengan Jarak Terkecil
    // ========================================
    //
    // Kita ulangi sampai SEMUA node sudah dikunjungi
    // Atau sampai node tujuan sudah dikunjungi (optimasi, tapi aman untuk semua)
    
    $jumlahNode = count($semuaNode);
    
    for ($i = 0; $i < $jumlahNode; $i++) {
        
        // --- SUB-LANGKAH 2a: Cari node BELUM DIKUNJUNGI yang jaraknya PALING KECIL ---
        $nodeSaatIni = null;
        $jarakTerkecilSaatIni = PHP_INT_MAX;
        
        foreach ($semuaNode as $node) {
            // Hanya periksa node yang BELUM dikunjungi
            if ($sudahDikunjungi[$node] === false) {
                // Jika jaraknya lebih kecil dari yang kita temukan sebelumnya
                if ($jarakTerpendek[$node] < $jarakTerkecilSaatIni) {
                    $jarakTerkecilSaatIni = $jarakTerpendek[$node];
                    $nodeSaatIni = $node;
                }
            }
        }
        
        // Jika tidak ada node yang bisa dipilih (semua sudah tak terhingga)
        // Berarti node tersebut tidak terhubung ke graf
        if ($nodeSaatIni === null) {
            break; // Keluar dari loop
        }
        
        // --- SUB-LANGKAH 2b: Tandai nodeSaatIni sebagai SUDAH DIKUNJUNGI ---
        // Artinya: Jarak terpendek ke node ini SUDAH DIPASTIKAN benar (prinsip Dijkstra)
        $sudahDikunjungi[$nodeSaatIni] = true;
        
        // OPTIMASI: Jika sudah sampai ke node tujuan, bisa berhenti lebih awal
        // (karena Dijkstra menjamin jarak pertama kali ke tujuan adalah terpendek)
        if ($nodeTujuan !== '' && $nodeSaatIni === $nodeTujuan) {
            break; // Langsung berhenti, tidak perlu proses node lain
        }
        
        // --- SUB-LANGKAH 2c: RELAKSASI - Perbarui jarak ke semua tetangga ---
        // Penjelasan: Coba lihat apakah lewat nodeSaatIni bisa mendapatkan jalur LEBIH PENDEK
        // ke tetangga-tetangganya.
        //
        // Rumus Relaksasi:
        // jarakBaru = jarakTerpendek[nodeSaatIni] + bobot(nodeSaatIni -> tetangga)
        // Jika jarakBaru < jarakTerpendek[tetangga]  MAKA  perbarui
        
        // Cek semua tetangga dari nodeSaatIni
        if (isset($graf[$nodeSaatIni])) {
            foreach ($graf[$nodeSaatIni] as $tetangga => $bobotJalan) {
                // Hanya proses tetangga yang BELUM dikunjungi
                // (Tidak wajib, tapi bisa mengurangi pekerjaan tidak perlu)
                if ($sudahDikunjungi[$tetangga] === false) {
                    
                    // Hitung jarak alternatif: lewat nodeSaatIni
                    $jarakAlternatif = $jarakTerpendek[$nodeSaatIni] + $bobotJalan;
                    
                    // Bandingkan: Apakah jalur lewat nodeSaatIni LEBIH PENDEK?
                    if ($jarakAlternatif < $jarakTerpendek[$tetangga]) {
                        // YA: Kita temukan jalur yang lebih pendek!
                        // Update jarak terpendek ke tetangga
                        $jarakTerpendek[$tetangga] = $jarakAlternatif;
                        
                        // Catat: jalur ke tetangga ini berasal dari nodeSaatIni
                        $nodeSebelumnya[$tetangga] = $nodeSaatIni;
                    }
                    // Jika tidak lebih pendek, abaikan (pertahankan jalur lama)
                }
            }
        }
        // Selesai memproses semua tetangga nodeSaatIni
    }
    // Selesai loop utama (semua node diproses)
    
    
    // ========================================
    // LANGKAH 3: REKONSTRUKSI JALUR (Mundur dari Tujuan ke Awal)
    // ========================================
    //
    // Kita pakai array $nodeSebelumnya untuk melacak kembali jalur terpendek.
    // Caranya: mulai dari nodeTujuan, mundur ke nodeSebelumnya, terus sampai nodeAwal
    // Lalu kita balik urutannya (reverse) agar menjadi Awal -> ... -> Tujuan
    
    $jalur = [];        // Array untuk menyimpan urutan node jalur terpendek
    $jarakTotal = 0;    // Jarak total jalur terpendek
    
    // Jika node tujuan TIDAK ditentukan, kembalikan hasil untuk SEMUA node
    if ($nodeTujuan === '') {
        return [
            'jarak'     => $jarakTerpendek,  // Jarak ke semua node
            'sebelum'   => $nodeSebelumnya,  // Rute sebelumnya ke semua node
            'jalur'     => null,             // Tidak ada jalur tunggal
            'jarakTotal'=> null
        ];
    }
    
    // Hitung jarak total ke node tujuan
    $jarakTotal = $jarakTerpendek[$nodeTujuan];
    
    // REKONSTRUKSI JALUR: Mundur dari tujuan ke awal
    $current = $nodeTujuan;
    $jalurTerbalik = []; // Akan kita isi dari tujuan ke awal
    
    // Loop mundur selama masih ada node sebelumnya DAN tidak kembali ke awal yang hilang
    while ($current !== null) {
        // Masukkan node saat ini ke depan array jalur terbalik
        array_unshift($jalurTerbalik, $current);
        
        // Jika sudah sampai ke node awal, berhenti
        if ($current === $nodeAwal) {
            break;
        }
        
        // Pindah ke node sebelumnya
        $current = $nodeSebelumnya[$current];
        
        // PENCEGAHAN LOOP TAK TERBATAS (jika graf tidak terhubung)
        // Jika kita sudah terlalu banyak langkah (lebih dari jumlah node), hentikan
        if (count($jalurTerbalik) > $jumlahNode) {
            break;
        }
    }
    
    // Cek: Apakah jalur yang terbentuk VALID (mulai dari nodeAwal)?
    // Jika tidak valid, berarti node tujuan TIDAK TERHUBUNG ke node awal
    if (empty($jalurTerbalik) || $jalurTerbalik[0] !== $nodeAwal) {
        // Tidak ada jalur yang terhubung
        return [
            'berhasil'  => false,
            'pesan'     => "Tidak ada jalur dari {$nodeAwal} ke {$nodeTujuan}",
            'jarak'     => $jarakTerpendek,
            'sebelum'   => $nodeSebelumnya,
        ];
    }
    
    // Jika valid, jalurTerbalik adalah jalur terpendek: Awal -> ... -> Tujuan
    $jalur = $jalurTerbalik;
    
    // Kembalikan hasil lengkap
    return [
        'berhasil'  => true,
        'jalur'     => $jalur,           // Urutan node: ['A','B','C','D']
        'jarakTotal'=> $jarakTotal,      // Total jarak: 4
        'jarak'     => $jarakTerpendek,  // Jarak ke semua node
        'sebelum'   => $nodeSebelumnya,  // Node sebelumnya
    ];
}


// ========================================
// 3. FUNGSI UNTUK MENAMPILKAN HASIL SECARA RAPI (PEMBELAJARAN)
// ========================================
//
function tampilkanHasil($hasil, $nodeAwal, $nodeTujuan) {
    
    echo "NODE AWAL   : {$nodeAwal}\n";
    echo "NODE TUJUAN : {$nodeTujuan}\n";
    echo "----------------------------------------\n";
    
    // Jika tidak berhasil menemukan jalur
    if (isset($hasil['berhasil']) && $hasil['berhasil'] === false) {
        echo "HASIL       : GAGAL\n";
        echo $hasil['pesan'] . "\n\n";
        return;
    }
    
    // Jika berhasil
    echo "BERHASIL    : YA\n";
    
    // Tampilkan jalur terpendek
    if (isset($hasil['jalur']) && is_array($hasil['jalur'])) {
        $jalurString = implode(' -> ', $hasil['jalur']);
        echo "JALUR       : {$jalurString}\n";
    }
    
    // Tampilkan jarak total
    if (isset($hasil['jarakTotal'])) {
        // Cek apakah jarak masih tak terhingga
        if ($hasil['jarakTotal'] >= PHP_INT_MAX / 2) {
            echo "JARAK TOTAL : TIDAK TERHUBUNG (∞)\n";
        } else {
            echo "JARAK TOTAL : " . $hasil['jarakTotal'] . "\n";
        }
    }
    
    echo "\n";
    
    // TAMPILAN TAMBAHAN UNTUK PEMAHAMAN (Jarak ke Semua Node)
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
    
    // TAMPILAN TAMBAHAN UNTUK PEMAHAMAN (Node Sebelumnya / Jalur Balik)
    echo "NODE SEBELUMNYA (Untuk Melacak Jalur Mundur):\n";
    if (isset($hasil['sebelum']) && is_array($hasil['sebelum'])) {
        foreach ($hasil['sebelum'] as $node => $sebelum) {
            if ($sebelum === null) {
                // Node awal atau tidak punya predecessor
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


// ========================================
// 4. CONTOH PENGGUNAAN (DEMO PEMBELAJARAN)
// ========================================
//

// CONTOH 1: Cari jalur terpendek dari A ke D (sesuai contoh graf)
echo "CONTOH 1:\n";
$hasil1 = dijkstra('A', 'D', $graf);
tampilkanHasil($hasil1, 'A', 'D');

// CONTOH 2: Cari jalur terpendek dari D ke A (berlawanan arah)
echo "CONTOH 2:\n";
$hasil2 = dijkstra('D', 'A', $graf);
tampilkanHasil($hasil2, 'D', 'A');

// CONTOH 3: Cari jalur terpendek dari B ke D
echo "CONTOH 3:\n";
$hasil3 = dijkstra('B', 'D', $graf);
tampilkanHasil($hasil3, 'B', 'D');

// CONTOH 4: Cari jalur terpendek dari A ke A (titik sama)
echo "CONTOH 4:\n";
$hasil4 = dijkstra('A', 'A', $graf);
tampilkanHasil($hasil4, 'A', 'A');


// ========================================
// 5. PENJELASAN SINGKAT LANGKAH DEMI LANGKAH (CONTOH A -> D)
// ========================================
//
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


// ========================================
// 6. CARA MENCOBA SENDIRI (LATIHAN)
// ========================================
//
/*
 * LATIHAN UNTUK MAHASISWA:
 * 
 * 1. Ubah node awal dan tujuan di contoh di atas
 *    Contoh: dijkstra('C', 'A', $graf);
 * 
 * 2. Buat graf sendiri (tambahkan node baru)
 *    Contoh tambahkan node E:
 *    $graf['D']['E'] = 2;
 *    $graf['E'] = ['D' => 2];
 * 
 * 3. Cobalah graf dengan jalur berbeda, lihat mana yang terpilih
 * 
 * 4. Pahami mengapa Dijkstra TIDAK cocok untuk bobot NEGATIF
 * 
 * TIPS BELAJAR:
 * - Baca komentar per LANGKAH secara berurutan
 * - Jalankan script ini di browser/terminal: php dijkstra.php
 * - Perhatikan perbedaan "jarakAlternatif" vs "jarakTerpendek"
 * - Fokus ke proses RELAKSASI (langkah 2c) — itu inti algoritmanya
 */
?>