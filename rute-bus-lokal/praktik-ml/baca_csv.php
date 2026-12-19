<?php
declare(strict_types=1);

// Sampel mini dataset Iris (6 baris: 2 Setosa, 2 Versicolor, 2 Virginica) - Slide 15
$csv = [
    "5.1,3.5,1.4,0.2,setosa",
    "4.9,3.0,1.4,0.2,setosa",
    "7.0,3.2,4.7,1.4,versicolor",
    "6.4,3.2,4.5,1.5,versicolor",
    "6.3,3.3,6.0,2.5,virginica",
    "5.8,2.7,5.1,1.9,virginica"
];

$fitur = [];
$label = [];

foreach ($csv as $baris) {
    $kolom = str_getcsv($baris);
    $label[] = trim((string)array_pop($kolom)); // Kolom ke-5 (nama spesies)
    $fitur[] = array_map('floatval', $kolom);   // 4 kolom fitur angka
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Praktik Baca CSV & Pemisahan Fitur-Label - Slide 15</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 p-8 font-sans">
    <?php require $_SERVER['DOCUMENT_ROOT'] . '/shared/project-nav.php'; ?>
    <div class="max-w-2xl mx-auto bg-white p-6 rounded-2xl shadow-md border border-slate-200 space-y-4">
        <h2 class="text-lg font-bold text-emerald-600">📊 Pemisahan Fitur (X) & Label (Y) dari CSV (Slide 15)</h2>
        <p class="text-xs text-slate-500">Total baris diproses: <strong><?= count($fitur) ?> baris</strong></p>

        <div class="overflow-x-auto border border-slate-200 rounded-lg">
            <table class="w-full text-left text-xs">
                <thead class="bg-emerald-100 text-emerald-900 font-bold">
                    <tr>
                        <th class="p-2 border-b">Baris</th>
                        <th class="p-2 border-b">Fitur X (Sepal & Petal)</th>
                        <th class="p-2 border-b">Label Y (Target Spesies)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($fitur as $i => $rowFitur): ?>
                        <tr>
                            <td class="p-2 font-mono text-slate-500">#<?= $i + 1 ?></td>
                            <td class="p-2 font-mono text-emerald-700">[<?= implode(', ', $rowFitur) ?>]</td>
                            <td class="p-2 font-semibold text-slate-800"><?= htmlspecialchars($label[$i]) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>