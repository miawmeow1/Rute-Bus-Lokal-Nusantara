<?php
declare(strict_types=1);
require_once __DIR__ . '/02_preprocess.php';

// ==========================================================
// SEGMEN 8 - 10: MODERASI ABUSIVE, BOW/TF, JACCARD & COSINE
// ==========================================================
if (!function_exists('segmenCekAbusive')) {
    // Segmen 8: Filter Moderasi Kata Kasar
    function segmenCekAbusive(array $tokens, array $abusiveMap): array
    {
        $temuan = [];
        foreach ($tokens as $t) {
            if (isset($abusiveMap[$t])) {
                $temuan[] = $t;
            }
        }
        return [
            'is_abusive' => !empty($temuan),
            'daftar'     => array_values(array_unique($temuan)),
        ];
    }

    // Segmen 9: Bag of Words & Term Frequency
    function segmenHitungTF(array $tokens): array
    {
        $total = count($tokens);
        if ($total === 0) {
            return ['bow' => [], 'tf' => []];
        }
        $bow = array_count_values($tokens);
        $tf = [];
        foreach ($bow as $k => $v) {
            $tf[$k] = round($v / $total, 4);
        }
        return ['bow' => $bow, 'tf' => $tf];
    }

    // Segmen 10a: Jaccard Similarity
    function segmenJaccard(array $tokensA, array $tokensB): float
    {
        $setA = array_unique($tokensA);
        $setB = array_unique($tokensB);
        if (empty($setA) || empty($setB)) {
            return 0.0;
        }
        $irisan = count(array_intersect($setA, $setB));
        $gabungan = count(array_unique(array_merge($setA, $setB)));
        return $gabungan > 0 ? round($irisan / $gabungan, 4) : 0.0;
    }

    // Segmen 10b: Cosine Similarity
    function segmenCosine(array $tokensA, array $tokensB): float
    {
        $vecA = array_count_values($tokensA);
        $vecB = array_count_values($tokensB);
        if (empty($vecA) || empty($vecB)) {
            return 0.0;
        }
        $dot = 0.0;
        foreach ($vecA as $term => $valA) {
            if (isset($vecB[$term])) {
                $dot += $valA * $vecB[$term];
            }
        }
        $magA = sqrt(array_sum(array_map(static fn($x) => $x * $x, $vecA)));
        $magB = sqrt(array_sum(array_map(static fn($x) => $x * $x, $vecB)));
        return ($magA * $magB) > 0 ? round($dot / ($magA * $magB), 4) : 0.0;
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $korpus = muatSemuaKorpus(__DIR__ . '/../data');
    $kalimatA = (string)($_POST['a'] ?? 'Min brp jarak sby ke smg?');
    $kalimatB = (string)($_POST['b'] ?? 'jarak rute Surabaya Semarang bus');

    $preA = jalankanPreprocessing($kalimatA, $korpus);
    $preB = jalankanPreprocessing($kalimatB, $korpus);

    $abusive = segmenCekAbusive($preA['slang'], $korpus['abusive']);
    $tfA = segmenHitungTF($preA['stemmed']);
    $jaccard = segmenJaccard($preA['stemmed'], $preB['stemmed']);
    $cosine  = segmenCosine($preA['stemmed'], $preB['stemmed']);

    if (PHP_SAPI === 'cli') {
        echo "=== SEGMEN 8-10: SIMILARITY ===\n";
        echo "Jaccard: $jaccard | Cosine: $cosine\n";
        return;
    }
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Segmen 8-10: Abusive, BoW TF, Jaccard & Cosine</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 p-4 md:p-6 text-sm">
<?php require $_SERVER['DOCUMENT_ROOT'] . '/shared/project-nav.php'; ?>
<div class="max-w-4xl mx-auto space-y-4">
  <div class="flex flex-wrap justify-between items-center bg-[#1a1a2e] text-white p-4 rounded-xl gap-2">
    <div>
      <span class="text-[10px] bg-[#e86c00] px-2 py-0.5 rounded font-bold uppercase">Segmen 8 s.d. 10</span>
      <h1 class="text-lg font-bold mt-1">Moderasi Pesan Bus, Bag of Words, Jaccard &amp; Cosine</h1>
    </div>
    <div class="flex gap-2 text-xs">
      <a href="02_preprocess.php" class="bg-white/10 hover:bg-white/20 px-3 py-1.5 rounded-lg">&larr; Segmen 2-7</a>
      <a href="04_sentimen_lexicon.php" class="bg-[#e86c00] hover:bg-[#d46000] px-3 py-1.5 rounded-lg font-bold">Segmen 11-15 &rarr;</a>
    </div>
  </div>

  <form method="POST" class="bg-white p-4 rounded-xl border space-y-3">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
      <div><label class="font-bold text-slate-500 uppercase">Kalimat A (Pesan User)</label><input type="text" name="a" value="<?= htmlspecialchars($kalimatA) ?>" class="w-full border rounded-lg p-2 mt-1"></div>
      <div><label class="font-bold text-slate-500 uppercase">Kalimat B (Pola Database)</label><input type="text" name="b" value="<?= htmlspecialchars($kalimatB) ?>" class="w-full border rounded-lg p-2 mt-1"></div>
    </div>
    <button class="bg-[#1a1a2e] hover:bg-[#e86c00] text-white px-4 py-2 rounded-lg text-xs font-bold">Hitung Kemiripan &rarr;</button>
  </form>

  <div class="grid grid-cols-3 gap-3 text-center">
    <div class="bg-white p-3 rounded-xl border"><div class="text-[11px] text-slate-400">Moderasi Abusive</div><div class="text-base font-extrabold <?= $abusive['is_abusive'] ? 'text-rose-600' : 'text-emerald-600' ?>"><?= $abusive['is_abusive'] ? implode(', ', $abusive['daftar']) : 'Aman' ?></div></div>
    <div class="bg-white p-3 rounded-xl border"><div class="text-[11px] text-slate-400">Jaccard Similarity</div><div class="text-lg font-extrabold text-[#e86c00]"><?= $jaccard ?> (<?= round($jaccard * 100, 1) ?>%)</div></div>
    <div class="bg-white p-3 rounded-xl border"><div class="text-[11px] text-slate-400">Cosine Similarity</div><div class="text-lg font-extrabold text-indigo-700"><?= $cosine ?> (<?= round($cosine * 100, 1) ?>%)</div></div>
  </div>

  <div class="bg-white p-4 rounded-xl border text-xs space-y-2">
    <div><b>Token A Bersih:</b> <?= htmlspecialchars(json_encode($preA['stemmed'])) ?></div>
    <div><b>Token B Bersih:</b> <?= htmlspecialchars(json_encode($preB['stemmed'])) ?></div>
    <div><b>Term Frequency (TF) A:</b> <code><?= htmlspecialchars(json_encode($tfA['tf'])) ?></code></div>
  </div>
</div>
</body>
</html>
<?php
}
