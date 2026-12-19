<?php
declare(strict_types=1);

// ==========================================================
// SEGMEN 1: LOADER KORPUS HASH MAP BERKECEPATAN KONSTAN O(1)
// ==========================================================
if (!function_exists('muatHashSet')) {
    function muatHashSet(string $path): array
    {
        if (!is_file($path)) {
            return [];
        }
        $baris = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        return array_flip(array_map('trim', $baris));
    }

    function muatKamusAlay(string $path): array
    {
        $map = [
            'kpn' => 'kapan', 'bsk' => 'besok', 'byr' => 'bayar', 'klh' => 'kuliah',
            'min' => 'admin', 'smst' => 'semester', 'smstr' => 'semester',
            'sy' => 'saya', 'aku' => 'saya', 'gak' => 'tidak', 'nggak' => 'tidak',
            'ga' => 'tidak', 'tdk' => 'tidak', 'blm' => 'belum', 'sdh' => 'sudah',
            'udh' => 'sudah', 'bgt' => 'banget', 'msh' => 'masih', 'yg' => 'yang',
            'dgn' => 'dengan', 'utk' => 'untuk', 'jdwl' => 'jadwal', 'tlg' => 'tolong',
            'makasih' => 'terima kasih', 'lemot' => 'lambat', 'ngelag' => 'lambat',
            'ribet' => 'sulit', 'mantul' => 'mantap'
        ];
        if (is_file($path) && ($h = fopen($path, 'r')) !== false) {
            while (($row = fgetcsv($h, 1000, ',')) !== false) {
                if (isset($row[0], $row[1]) && trim($row[0]) !== '') {
                    $map[trim($row[0])] = trim($row[1]);
                }
            }
            fclose($h);
        }
        return array_replace($map, [
            'sby' => 'surabaya', 'grs' => 'gresik', 'lmg' => 'lamongan',
            'tbn' => 'tuban', 'smg' => 'semarang', 'tgn' => 'tegal',
            'crb' => 'cirebon', 'bdg' => 'bandung', 'jkt' => 'jakarta',
        ]);
    }

    function muatSemuaKorpus(string $dirData): array
    {
        $tStart = microtime(true);
        $stopwords = muatHashSet($dirData . '/stopwords.txt');
        $kataDasar = muatHashSet($dirData . '/kata-dasar.txt');
        $kamusAlay = muatKamusAlay($dirData . '/new_kamusalay.csv');
        $abusive   = muatHashSet($dirData . '/abusive.csv');
        unset($abusive['ABUSIVE']);
        return [
            'stopwords' => $stopwords,
            'kataDasar' => $kataDasar,
            'kamusAlay' => $kamusAlay,
            'abusive'   => $abusive,
            'waktu_ms'  => round((microtime(true) - $tStart) * 1000, 2),
        ];
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $korpus = muatSemuaKorpus(__DIR__ . '/../data');
    $kataUji = trim((string)($_GET['kata'] ?? 'sby'));
    $kLower = mb_strtolower($kataUji, 'UTF-8');

    $hasil = [
        'kata_dasar' => isset($korpus['kataDasar'][$kLower]),
        'stopword'   => isset($korpus['stopwords'][$kLower]),
        'slang'      => $korpus['kamusAlay'][$kLower] ?? null,
        'abusive'    => isset($korpus['abusive'][$kLower]),
    ];

    if (PHP_SAPI === 'cli') {
        echo "=== SEGMEN 1: LOADER KORPUS O(1) ===\n";
        echo "Stopwords : " . count($korpus['stopwords']) . "\n";
        echo "Kata Dasar: " . count($korpus['kataDasar']) . "\n";
        echo "Kamus Alay: " . count($korpus['kamusAlay']) . "\n";
        echo "Abusive   : " . count($korpus['abusive']) . "\n";
        echo "Waktu Load: " . $korpus['waktu_ms'] . " ms\n";
        return;
    }
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Segmen 1: Loader Korpus Hash Map O(1)</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 p-4 md:p-6 text-sm">
<?php require $_SERVER['DOCUMENT_ROOT'] . '/shared/project-nav.php'; ?>
<div class="max-w-4xl mx-auto space-y-4">
  <div class="flex flex-wrap justify-between items-center bg-[#1a1a2e] text-white p-4 rounded-xl gap-2">
    <div>
      <span class="text-[10px] bg-[#e86c00] px-2 py-0.5 rounded font-bold uppercase">Segmen 1</span>
      <h1 class="text-lg font-bold mt-1">Loader Korpus NLP untuk Pertanyaan Rute Bus (Hash Map O(1))</h1>
    </div>
    <div class="flex gap-2 text-xs">
      <a href="../index.php" class="bg-white/10 hover:bg-white/20 px-3 py-1.5 rounded-lg">&larr; Menu</a>
      <a href="02_preprocess.php" class="bg-[#e86c00] hover:bg-[#d46000] px-3 py-1.5 rounded-lg font-bold">Segmen 2 &rarr;</a>
    </div>
  </div>

  <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
    <div class="bg-white p-3 rounded-xl border"><div class="text-[11px] text-slate-400">Stopwords</div><div class="text-lg font-extrabold"><?= count($korpus['stopwords']) ?></div></div>
    <div class="bg-white p-3 rounded-xl border"><div class="text-[11px] text-slate-400">Kata Dasar</div><div class="text-lg font-extrabold"><?= number_format(count($korpus['kataDasar'])) ?></div></div>
    <div class="bg-white p-3 rounded-xl border"><div class="text-[11px] text-slate-400">Kamus Alay</div><div class="text-lg font-extrabold"><?= number_format(count($korpus['kamusAlay'])) ?></div></div>
    <div class="bg-white p-3 rounded-xl border"><div class="text-[11px] text-slate-400">Abusive</div><div class="text-lg font-extrabold"><?= count($korpus['abusive']) ?></div></div>
    <div class="bg-white p-3 rounded-xl border"><div class="text-[11px] text-slate-400">Waktu Muat</div><div class="text-lg font-extrabold text-[#e86c00]"><?= $korpus['waktu_ms'] ?> ms</div></div>
  </div>

  <form method="GET" class="bg-white p-4 rounded-xl border flex flex-wrap gap-2 items-center">
    <label class="font-bold text-xs uppercase text-slate-500">Uji kata/alias kota O(1):</label>
    <input type="text" name="kata" value="<?= htmlspecialchars($kataUji) ?>" class="border rounded-lg px-3 py-1.5 flex-1 min-w-[180px]">
    <button class="bg-[#1a1a2e] text-white px-4 py-1.5 rounded-lg font-bold text-xs">Cek Hash Map</button>
  </form>

  <div class="bg-white p-4 rounded-xl border space-y-2">
    <h2 class="font-bold text-xs uppercase text-slate-500">Hasil Lookup Kata "<?= htmlspecialchars($kLower) ?>":</h2>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-2 text-xs">
      <div class="p-2.5 rounded bg-slate-50 border">Kata Dasar: <b><?= $hasil['kata_dasar'] ? 'YA' : 'TIDAK' ?></b></div>
      <div class="p-2.5 rounded bg-slate-50 border">Stopword: <b><?= $hasil['stopword'] ? 'YA' : 'TIDAK' ?></b></div>
      <div class="p-2.5 rounded bg-slate-50 border">Kamus Alay: <b><?= htmlspecialchars($hasil['slang'] ?? '-') ?></b></div>
      <div class="p-2.5 rounded bg-slate-50 border">Abusive: <b><?= $hasil['abusive'] ? 'YA' : 'TIDAK' ?></b></div>
    </div>
  </div>
</div>
</body>
</html>
<?php
}
