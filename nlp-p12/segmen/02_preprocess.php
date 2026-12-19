<?php
declare(strict_types=1);
require_once __DIR__ . '/01_loader.php';

// ==========================================================
// SEGMEN 2 - 7: PREPROCESSING TEKS MODULAR
// ==========================================================
if (!function_exists('segmenCaseFold')) {
    // Segmen 2: Case Folding UTF-8
    function segmenCaseFold(string $teks): string
    {
        return mb_strtolower(trim($teks), 'UTF-8');
    }

    // Segmen 3: Sanitasi Derau PCRE Regex (/u)
    function segmenHapusDerau(string $teksKecil): string
    {
        $tanpaSimbol = preg_replace('/[^a-z0-9\s]/u', ' ', $teksKecil) ?? '';
        return trim(preg_replace('/\s+/', ' ', $tanpaSimbol) ?? '');
    }

    // Segmen 4: Tokenisasi Menjadi Larik Kata
    function segmenTokenisasi(string $teksBersih): array
    {
        if ($teksBersih === '') {
            return [];
        }
        return array_values(array_filter(explode(' ', $teksBersih), static fn(string $t): bool => $t !== ''));
    }

    // Segmen 5: Normalisasi Slang Multi-Kata
    function segmenNormalisasiSlang(array $tokens, array $kamusAlay): array
    {
        $hasil = [];
        foreach ($tokens as $kata) {
            $baku = $kamusAlay[$kata] ?? $kata;
            foreach (explode(' ', $baku) as $sub) {
                if ($sub !== '') {
                    $hasil[] = $sub;
                }
            }
        }
        return $hasil;
    }

    // Segmen 6: Saring Stopwords O(1)
    function segmenSaringStopwords(array $tokens, array $stopwordsMap): array
    {
        return array_values(array_filter($tokens, static fn(string $t): bool => !isset($stopwordsMap[$t])));
    }

    // Segmen 7: Stemming Ringan Terverifikasi Kata Dasar Sastrawi
    function segmenStemKata(string $kata, array $kataDasarMap): string
    {
        if (strlen($kata) <= 3 || isset($kataDasarMap[$kata])) {
            return $kata;
        }
        $t = preg_replace('/(lah|kah|tah|pun|ku|mu|nya)$/', '', $kata) ?? $kata;
        if (isset($kataDasarMap[$t])) return $t;

        $t2 = preg_replace('/(kan|an|i)$/', '', $t) ?? $t;
        if (isset($kataDasarMap[$t2])) return $t2;

        if (preg_match('/^(di|ke|se|ber|ter|per)([a-z0-9]+)$/', $t, $m) && isset($kataDasarMap[$m[2]])) {
            return $m[2];
        }
        if (preg_match('/^meng([a-z0-9]+)$/', $t, $m)) {
            if (isset($kataDasarMap[$m[1]])) return $m[1];
            if (isset($kataDasarMap['k' . $m[1]])) return 'k' . $m[1];
        }
        if (preg_match('/^meny([a-z0-9]+)$/', $t, $m) && isset($kataDasarMap['s' . $m[1]])) {
            return 's' . $m[1];
        }
        if (preg_match('/^mem([a-z0-9]+)$/', $t, $m)) {
            if (isset($kataDasarMap[$m[1]])) return $m[1];
            if (isset($kataDasarMap['p' . $m[1]])) return 'p' . $m[1];
        }
        if (preg_match('/^men([a-z0-9]+)$/', $t, $m)) {
            if (isset($kataDasarMap[$m[1]])) return $m[1];
            if (isset($kataDasarMap['t' . $m[1]])) return 't' . $m[1];
        }
        if (preg_match('/^pem([a-z0-9]+)(an)?$/', $kata, $m)) {
            if (isset($kataDasarMap[$m[1]])) return $m[1];
            if (isset($kataDasarMap['p' . $m[1]])) return 'p' . $m[1];
        }
        return $kata;
    }

    function jalankanPreprocessing(string $teksMentah, array $korpus): array
    {
        $s2 = segmenCaseFold($teksMentah);
        $s3 = segmenHapusDerau($s2);
        $s4 = segmenTokenisasi($s3);
        $s5 = segmenNormalisasiSlang($s4, $korpus['kamusAlay']);
        $s6 = segmenSaringStopwords($s5, $korpus['stopwords']);
        $s7 = array_map(static fn(string $t): string => segmenStemKata($t, $korpus['kataDasar']), $s6);
        return [
            'casefold'  => $s2,
            'sanitasi'  => $s3,
            'token'     => $s4,
            'slang'     => $s5,
            'stopwords' => $s6,
            'stemmed'   => $s7,
        ];
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $korpus = muatSemuaKorpus(__DIR__ . '/../data');
    $teks = (string)($_POST['teks'] ?? 'Min, brp jarak sby ke smg? ongkos bus bgt mahal!');
    $out = jalankanPreprocessing($teks, $korpus);

    if (PHP_SAPI === 'cli') {
        echo "=== SEGMEN 2-7: PREPROCESSING ===\n";
        print_r($out);
        return;
    }
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Segmen 2-7: Preprocessing Teks PHP</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 p-4 md:p-6 text-sm">
<?php require $_SERVER['DOCUMENT_ROOT'] . '/shared/project-nav.php'; ?>
<div class="max-w-4xl mx-auto space-y-4">
  <div class="flex flex-wrap justify-between items-center bg-[#1a1a2e] text-white p-4 rounded-xl gap-2">
    <div>
      <span class="text-[10px] bg-[#e86c00] px-2 py-0.5 rounded font-bold uppercase">Segmen 2 s.d. 7</span>
      <h1 class="text-lg font-bold mt-1">Pipa Preprocessing Pertanyaan Rute Bus (Casefold ke Stemming)</h1>
    </div>
    <div class="flex gap-2 text-xs">
      <a href="01_loader.php" class="bg-white/10 hover:bg-white/20 px-3 py-1.5 rounded-lg">&larr; Segmen 1</a>
      <a href="03_similarity.php" class="bg-[#e86c00] hover:bg-[#d46000] px-3 py-1.5 rounded-lg font-bold">Segmen 8-10 &rarr;</a>
    </div>
  </div>

  <form method="POST" class="bg-white p-4 rounded-xl border space-y-2.5">
    <label class="block text-xs font-bold uppercase text-slate-500">Masukkan Teks Mentah:</label>
    <textarea name="teks" rows="2" class="w-full border rounded-lg p-2.5 text-xs"><?= htmlspecialchars($teks) ?></textarea>
    <button class="bg-[#1a1a2e] hover:bg-[#e86c00] text-white px-4 py-2 rounded-lg text-xs font-bold">Jalankan Segmen 2-7 &rarr;</button>
  </form>

  <div class="bg-white p-4 rounded-xl border space-y-2 text-xs">
    <div class="p-2.5 bg-slate-50 rounded border"><b>Segmen 2 (Case Folding):</b> <code><?= htmlspecialchars($out['casefold']) ?></code></div>
    <div class="p-2.5 bg-slate-50 rounded border"><b>Segmen 3 (Sanitasi Derau):</b> <code><?= htmlspecialchars($out['sanitasi']) ?></code></div>
    <div class="p-2.5 bg-slate-50 rounded border"><b>Segmen 4 (Tokenisasi):</b> <?= htmlspecialchars(json_encode($out['token'])) ?></div>
    <div class="p-2.5 bg-amber-50 rounded border border-amber-200"><b>Segmen 5 (Normalisasi Slang):</b> <?= htmlspecialchars(json_encode($out['slang'])) ?></div>
    <div class="p-2.5 bg-blue-50 rounded border border-blue-200"><b>Segmen 6 (Filter Stopwords):</b> <?= htmlspecialchars(json_encode($out['stopwords'])) ?></div>
    <div class="p-2.5 bg-orange-50 rounded border border-orange-300"><b>Segmen 7 (Stemming Ringan):</b> <?= htmlspecialchars(json_encode($out['stemmed'])) ?></div>
  </div>
</div>
</body>
</html>
<?php
}
