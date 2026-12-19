<?php
declare(strict_types=1);

// Rumus Regresi Linear Sederhana (Slide 8 & 23)
// x = panjang mahkota (cm), y = lebar mahkota (cm)
$b0 = -0.4958; // Intercept (titik potong awal)
$b1 = 0.4621;  // Slope (kemiringan garis)

$xBaru = isset($_GET['x']) ? (float)$_GET['x'] : 3.5; 
$yPrediksi = $b0 + ($b1 * $xBaru);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Praktik Regresi Linear - Slide 8 & 23</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 p-8 font-sans">
    <?php require $_SERVER['DOCUMENT_ROOT'] . '/shared/project-nav.php'; ?>
    <div class="max-w-md mx-auto bg-white p-6 rounded-2xl shadow-md border border-slate-200">
        <h2 class="text-lg font-bold text-indigo-600 mb-4">📈 Simulasi Regresi Linear (Slide 8)</h2>
        
        <form method="get" class="space-y-4 text-sm mb-6">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Panjang Mahkota (x) dalam cm:</label>
                <input type="number" step="0.1" name="x" value="<?= htmlspecialchars((string)$xBaru) ?>" class="w-full border border-slate-300 rounded-lg p-2 focus:ring-2 focus:ring-indigo-500 outline-none">
            </div>
            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 rounded-lg transition">Hitung Estimasi</button>
        </form>

        <div class="bg-indigo-50 p-4 rounded-xl border border-indigo-100 space-y-2 text-sm text-slate-700">
            <p><strong>Panjang Mahkota Masukan (x):</strong> <?= number_format($xBaru, 2) ?> cm</p>
            <p><strong>Rumus:</strong> <code>y = <?= $b0 ?> + (<?= $b1 ?> * x)</code></p>
            <p class="text-base font-bold text-indigo-900 pt-2 border-t border-indigo-200">
                Estimasi Lebar Mahkota (y): <span class="text-indigo-600"><?= number_format($yPrediksi, 3) ?> cm</span>
            </p>
        </div>
    </div>
</body>
</html>