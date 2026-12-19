<?php
declare(strict_types=1);

// Simulasi Hitungan Nyata Evaluasi 30 Data Uji (Slide 21)
$evaluasi = [
    [
        'spesies' => 'Iris Setosa',
        'analogi' => 'Jeruk Nipis (Mini: 1-2 cm)',
        'total'   => 10,
        'benar'   => 10,
        'salah'   => 0,
        'akurasi' => '100%'
    ],
    [
        'spesies' => 'Iris Versicolor',
        'analogi' => 'Jeruk Medan (Sedang: 3-5 cm)',
        'total'   => 10,
        'benar'   => 9,
        'salah'   => 1,
        'akurasi' => '90%'
    ],
    [
        'spesies' => 'Iris Virginica',
        'analogi' => 'Jeruk Bali (Bongsor: 5-7 cm)',
        'total'   => 10,
        'benar'   => 8,
        'salah'   => 2,
        'akurasi' => '80%'
    ]
];

$totalSoal  = 30;
$totalBenar = 27;
$totalSalah = 3;
$totalAkurasi = round(($totalBenar / $totalSoal) * 100, 2);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Simulasi Hitungan Nyata & Graf Ambang Batas - Slide 21 & 23</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 p-8 font-sans">
    <?php require $_SERVER['DOCUMENT_ROOT'] . '/shared/project-nav.php'; ?>
    <div class="max-w-4xl mx-auto space-y-6">
        
        <!-- Tabel Evaluasi 30 Data Uji -->
        <div class="bg-white p-6 rounded-2xl shadow-md border border-slate-200 space-y-4">
            <h2 class="text-lg font-bold text-purple-700">🎯 Hasil Evaluasi 30 Baris Data Uji (Slide 21)</h2>
            
            <div class="overflow-x-auto border border-purple-100 rounded-xl">
                <table class="w-full text-left text-xs">
                    <thead class="bg-purple-100 text-purple-900 font-bold">
                        <tr>
                            <th class="p-3">Spesies (Label Target)</th>
                            <th class="p-3">Ciri Fisik & Analogi</th>
                            <th class="p-3">Data Uji</th>
                            <th class="p-3 text-green-700">Tebakan Benar</th>
                            <th class="p-3 text-red-600">Tebakan Salah</th>
                            <th class="p-3">Akurasi Kelas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-purple-50">
                        <?php foreach ($evaluasi as $row): ?>
                            <tr>
                                <td class="p-3 font-bold text-slate-800"><?= $row['spesies'] ?></td>
                                <td class="p-3 text-slate-600"><?= $row['analogi'] ?></td>
                                <td class="p-3 font-mono"><?= $row['total'] ?></td>
                                <td class="p-3 font-bold text-green-600"><?= $row['benar'] ?></td>
                                <td class="p-3 font-bold text-red-500"><?= $row['salah'] ?></td>
                                <td class="p-3 font-bold text-purple-700"><?= $row['akurasi'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="bg-purple-50 font-bold text-purple-900">
                        <tr>
                            <td colspan="2" class="p-3">TOTAL EVALUASI LEMBAR UJIAN</td>
                            <td class="p-3"><?= $totalSoal ?></td>
                            <td class="p-3 text-green-700"><?= $totalBenar ?></td>
                            <td class="p-3 text-red-600"><?= $totalSalah ?></td>
                            <td class="p-3 text-purple-700"><?= $totalAkurasi ?>% (27/30)</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Visualisasi Graf Ambang Batas Klasifikasi (Slide 23) -->
        <div class="bg-white p-6 rounded-2xl shadow-md border border-slate-200 space-y-4">
            <h3 class="text-sm font-bold text-slate-700">🗺️ Visualisasi Ambang Batas (Threshold) Panjang Mahkota (Slide 23)</h3>
            <div class="bg-slate-900 p-4 rounded-xl border border-slate-800 flex justify-center">
                <svg viewBox="0 0 600 120" class="w-full max-w-lg">
                    <!-- Garis Utama -->
                    <line x1="40" y1="60" x2="560" y2="60" stroke="#64748b" stroke-width="4" stroke-linecap="round"/>
                    
                    <!-- Ambang Batas 1 (2.95 cm) -->
                    <line x1="200" y1="20" x2="200" y2="100" stroke="#f43f5e" stroke-width="3" stroke-dasharray="4"/>
                    <text x="200" y="15" text-anchor="middle" fill="#f43f5e" font-size="10" font-weight="bold">Batas 1: 2.95 cm</text>
                    
                    <!-- Ambang Batas 2 (4.90 cm) -->
                    <line x1="400" y1="20" x2="400" y2="100" stroke="#f43f5e" stroke-width="3" stroke-dasharray="4"/>
                    <text x="400" y="15" text-anchor="middle" fill="#f43f5e" font-size="10" font-weight="bold">Batas 2: 4.90 cm</text>
                    
                    <!-- Area Setosa -->
                    <circle cx="120" cy="60" r="14" fill="#3b82f6"/>
                    <text x="120" y="95" text-anchor="middle" fill="#93c5fd" font-size="10" font-weight="bold">Setosa (Mini)</text>
                    
                    <!-- Area Versicolor -->
                    <circle cx="300" cy="60" r="14" fill="#10b981"/>
                    <text x="300" y="95" text-anchor="middle" fill="#6ee7b7" font-size="10" font-weight="bold">Versicolor (Sedang)</text>
                    
                    <!-- Area Virginica -->
                    <circle cx="480" cy="60" r="14" fill="#a855f7"/>
                    <text x="480" y="95" text-anchor="middle" fill="#d8b4fe" font-size="10" font-weight="bold">Virginica (Bongsor)</text>
                </svg>
            </div>
        </div>

    </div>
</body>
</html>