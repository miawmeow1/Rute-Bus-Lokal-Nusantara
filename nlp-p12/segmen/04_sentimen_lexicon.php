<?php
declare(strict_types=1);
require_once __DIR__ . '/02_preprocess.php';

// ==========================================================
// SEGMEN 11 - 15: LEXICON, KONTEKS NEGASI/PENGUAT, DAN POS UNTUK ULASAN BUS
// ==========================================================
if (!function_exists('getKamusSentimen')) {
    function getKamusSentimen(): array
    {
        return [
            'bagus'=>2, 'puas'=>3, 'cepat'=>2, 'mantap'=>3, 'keren'=>2, 'ramah'=>3,
            'senang'=>2, 'hebat'=>3, 'mudah'=>2, 'jelas'=>2, 'suka'=>2, 'aman'=>2,
            'terbantu'=>3, 'solutif'=>3, 'praktis'=>2, 'terbaik'=>4, 'responsif'=>2,
            'berkualitas'=>3, 'lancar'=>2, 'rapi'=>2, 'nyaman'=>3, 'baik'=>2,
            'tepat'=>2, 'murah'=>2, 'terjangkau'=>2, 'hemat'=>2,
            'bersih'=>2, 'sejuk'=>2, 'menyenangkan'=>3, 'gratis'=>2,
            'kecewa'=>-3, 'lambat'=>-3, 'terlambat'=>-3, 'buruk'=>-3, 'rusak'=>-3, 'parah'=>-4,
            'sulit'=>-2, 'jelek'=>-3, 'antre'=>-2, 'lama'=>-2, 'bingung'=>-2,
            'mahal'=>-2, 'gagal'=>-3, 'error'=>-3, 'payah'=>-3, 'batal'=>-2,
            'rugi'=>-3, 'macet'=>-3, 'telat'=>-2, 'kacau'=>-3, 'susah'=>-2,
            'hilang'=>-2, 'gangguan'=>-3, 'emosi'=>-2, 'penuh'=>-2, 'panas'=>-2,
            'mogok'=>-3, 'berdesakan'=>-3,
        ];
    }

    function segmenSentimenKontekstual(array $tokensNormal, array $lexicon): array
    {
        $negators = ['tidak', 'bukan', 'kurang', 'belum', 'jangan', 'tanpa'];
        $penguat  = ['sangat' => 1.5, 'banget' => 1.5, 'amat' => 1.5, 'sekali' => 1.5, 'agak' => 0.5];

        $skor = 0.0;
        $rincian = [];
        $isNeg = false;
        $mult = 1.0;

        foreach ($tokensNormal as $w) {
            if (in_array($w, $negators, true)) {
                $isNeg = true;
                continue;
            }
            if (isset($penguat[$w])) {
                $mult = $penguat[$w];
                continue;
            }
            if (isset($lexicon[$w])) {
                $val = (float)$lexicon[$w] * $mult;
                $cat = $mult !== 1.0 ? "penguat ({$mult}x) {$w}" : $w;
                if ($isNeg) {
                    $val = -$val;
                    $cat = 'negasi -> ' . $cat;
                    $isNeg = false;
                }
                $mult = 1.0;
                $skor += $val;
                $rincian[] = ['kata' => $cat, 'skor' => round($val, 2)];
            } else {
                $isNeg = false;
                $mult = 1.0;
            }
        }

        $label = $skor > 0.0 ? 'Positif' : ($skor < 0.0 ? 'Negatif' : 'Netral');
        return ['skor' => round($skor, 2), 'label' => $label, 'rincian' => $rincian];
    }

    function segmenPosTagging(array $tokensStemmed): array
    {
        $kamusPos = [
            'berangkat'=>'VERBA', 'transit'=>'VERBA', 'menunggu'=>'VERBA',
            'bus'=>'NOMINA', 'rute'=>'NOMINA', 'terminal'=>'NOMINA', 'tiket'=>'NOMINA',
            'tarif'=>'NOMINA', 'jarak'=>'NOMINA', 'perjalanan'=>'NOMINA',
            'penumpang'=>'NOMINA', 'sopir'=>'NOMINA',
            'cepat'=>'ADJEKTIVA', 'lambat'=>'ADJEKTIVA', 'terlambat'=>'ADJEKTIVA',
            'telat'=>'ADJEKTIVA', 'ramah'=>'ADJEKTIVA', 'nyaman'=>'ADJEKTIVA',
            'murah'=>'ADJEKTIVA', 'mahal'=>'ADJEKTIVA', 'lancar'=>'ADJEKTIVA',
            'macet'=>'ADJEKTIVA', 'bersih'=>'ADJEKTIVA', 'aman'=>'ADJEKTIVA',
            'kapan'=>'PRONOMINA_TANYA', 'bagaimana'=>'PRONOMINA_TANYA'
        ];
        $hasil = [];
        foreach ($tokensStemmed as $t) {
            $hasil[$t] = $kamusPos[$t] ?? 'UMUM';
        }
        return $hasil;
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $korpus = muatSemuaKorpus(__DIR__ . '/../data');
    $lexicon = getKamusSentimen();
    $teksUji = (string)($_POST['teks'] ?? 'Bus sangat nyaman, rute lancar, dan sopir ramah!');

    $pre = jalankanPreprocessing($teksUji, $korpus);
    $sentimen = segmenSentimenKontekstual($pre['slang'], $lexicon);
    $pos = segmenPosTagging($pre['stemmed']);

    // Evaluasi sampel ulasan bus sesuai label positif/negatif.
    $batchRows = [];
    $benar = 0;
    $csvPath = __DIR__ . '/../data/sentiment_rute_bus_sample.csv';
    if (is_file($csvPath) && ($h = fopen($csvPath, 'r')) !== false) {
        fgetcsv($h); // header
        while (count($batchRows) < 8 && ($r = fgetcsv($h)) !== false) {
            if (count($r) < 3) continue;
            $rawLabel = strtolower(trim($r[1])) === 'positive' ? 'Positif' : 'Negatif';
            $p = jalankanPreprocessing($r[2], $korpus);
            $s = segmenSentimenKontekstual($p['slang'], $lexicon);
            $pred = $s['label'];
            if ($pred === $rawLabel) $benar++;
            $batchRows[] = ['teks' => $r[2], 'asli' => $rawLabel, 'pred' => $s['label'], 'skor' => $s['skor']];
        }
        fclose($h);
    }

    if (PHP_SAPI === 'cli') {
        echo "=== SEGMEN 11-15: SENTIMEN LEXICON ===\n";
        echo "Skor: {$sentimen['skor']} ({$sentimen['label']})\n";
        echo "Batch Telko diuji: " . count($batchRows) . "\n";
        return;
    }
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Segmen 11-15: Sentimen Metode Lexicon & POS</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 p-4 md:p-6 text-sm">
<?php require $_SERVER['DOCUMENT_ROOT'] . '/shared/project-nav.php'; ?>
<div class="max-w-4xl mx-auto space-y-4">
  <div class="flex flex-wrap justify-between items-center bg-[#1a1a2e] text-white p-4 rounded-xl gap-2">
    <div>
      <span class="text-[10px] bg-[#e86c00] px-2 py-0.5 rounded font-bold uppercase">Segmen 11 s.d. 15</span>
      <h1 class="text-lg font-bold mt-1">Ulasan Bus: Segmen 11-12 Lexicon, 13-14 Konteks, 15 POS</h1>
    </div>
    <div class="flex gap-2 text-xs">
      <a href="03_similarity.php" class="bg-white/10 hover:bg-white/20 px-3 py-1.5 rounded-lg">&larr; Segmen 8-10</a>
      <a href="../demo.php" class="bg-emerald-600 hover:bg-emerald-700 px-3 py-1.5 rounded-lg font-bold">Gabungan Akhir (demo.php) &rarr;</a>
    </div>
  </div>

  <form method="POST" class="bg-white p-4 rounded-xl border space-y-2.5">
    <label class="block text-xs font-bold uppercase text-slate-500">Uji ulasan perjalanan (coba negasi, kata sifat, dan penguat):</label>
    <textarea name="teks" rows="2" class="w-full border rounded-lg p-2.5 text-xs"><?= htmlspecialchars($teksUji) ?></textarea>
    <button class="bg-[#1a1a2e] hover:bg-[#e86c00] text-white px-4 py-2 rounded-lg text-xs font-bold">Hitung Sentimen Lexicon &rarr;</button>
  </form>

  <div class="bg-white p-4 rounded-xl border text-xs space-y-2">
    <div><b>Polaritas:</b> <span class="font-extrabold <?= $sentimen['label']==='Positif'?'text-emerald-600':($sentimen['label']==='Negatif'?'text-rose-600':'text-slate-600') ?>"><?= $sentimen['label'] ?> (Skor: <?= $sentimen['skor'] ?>)</span></div>
    <div><b>Rincian Bobot Lexicon:</b> <?= htmlspecialchars(json_encode($sentimen['rincian'])) ?></div>
    <div><b>POS Tagging Heuristik:</b> <code><?= htmlspecialchars(json_encode($pos)) ?></code></div>
  </div>

  <div class="bg-white p-4 rounded-xl border text-xs space-y-2">
    <div class="font-bold uppercase text-slate-500">Uji batch ulasan perjalanan (data/sentiment_rute_bus_sample.csv):</div>
    <div>Akurasi sampel: <b><?= count($batchRows) > 0 ? round($benar / count($batchRows) * 100, 1) : 0 ?>%</b> (<?= $benar ?>/<?= count($batchRows) ?>)</div>
    <table class="w-full text-left border-collapse">
      <tr class="bg-slate-100 border-b"><th class="p-2">Ulasan</th><th class="p-2">Label Asli</th><th class="p-2">Prediksi Lexicon</th></tr>
      <?php foreach ($batchRows as $br): ?>
      <tr class="border-b"><td class="p-2"><?= htmlspecialchars(substr($br['teks'], 0, 90)) ?>...</td><td class="p-2 font-bold"><?= $br['asli'] ?></td><td class="p-2 font-bold"><?= $br['pred'] ?> (<?= $br['skor'] ?>)</td></tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
</body>
</html>
<?php
}
