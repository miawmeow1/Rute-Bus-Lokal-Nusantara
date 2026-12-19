<?php
declare(strict_types=1);
$dataFiles = [
    'stopwords.txt',
    'kata-dasar.txt',
    'new_kamusalay.csv',
    'abusive.csv',
    'sentiment_rute_bus_sample.csv',
    'sentiment_telko_sample.csv',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Praktikum NLP P12 - Rute Bus Nusantara</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-900 p-4 md:p-8 text-sm">
<?php require $_SERVER['DOCUMENT_ROOT'] . '/shared/project-nav.php'; ?>
<div class="max-w-4xl mx-auto space-y-5">
  <header class="bg-[#1a1a2e] text-white p-6 rounded-2xl shadow">
    <span class="text-[11px] bg-[#e86c00] px-2.5 py-0.5 rounded-full font-bold uppercase">P12 · Studi Kasus Rute Bus Lokal</span>
    <h1 class="text-2xl font-extrabold mt-2">Pipeline NLP untuk Asisten Rute Bus Nusantara</h1>
    <p class="text-xs text-slate-300 mt-1">Uji pemrosesan pertanyaan rute, kemiripan intent, moderasi, dan sentimen ulasan penumpang sebelum integrasi ke BusBot.</p>
  </header>

  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <a href="segmen/01_loader.php" class="bg-white p-4 rounded-xl border hover:border-[#e86c00] transition shadow-sm block">
      <span class="text-[10px] font-bold uppercase text-[#e86c00]">Segmen 1</span>
      <h2 class="font-bold text-base mt-0.5">01_loader.php</h2>
      <p class="text-xs text-slate-500 mt-1">Memuat korpus bahasa, normalisasi singkatan kota seperti sby/smg, serta daftar moderasi ke Hash Map O(1).</p>
    </a>
    <a href="segmen/02_preprocess.php" class="bg-white p-4 rounded-xl border hover:border-[#e86c00] transition shadow-sm block">
      <span class="text-[10px] font-bold uppercase text-[#e86c00]">Segmen 2 - 7</span>
      <h2 class="font-bold text-base mt-0.5">02_preprocess.php</h2>
      <p class="text-xs text-slate-500 mt-1">Segmen 2-4: case folding, sanitasi, tokenisasi. Segmen 5-7: normalisasi slang rute, stopwords, dan stemming ringan.</p>
    </a>
    <a href="segmen/03_similarity.php" class="bg-white p-4 rounded-xl border hover:border-[#e86c00] transition shadow-sm block">
      <span class="text-[10px] font-bold uppercase text-[#e86c00]">Segmen 8 - 10</span>
      <h2 class="font-bold text-base mt-0.5">03_similarity.php</h2>
      <p class="text-xs text-slate-500 mt-1">Moderasi pesan, fitur Bag of Words/TF, dan kemiripan Jaccard/Cosine untuk membandingkan pertanyaan rute.</p>
    </a>
    <a href="segmen/04_sentimen_lexicon.php" class="bg-white p-4 rounded-xl border hover:border-[#e86c00] transition shadow-sm block">
      <span class="text-[10px] font-bold uppercase text-[#e86c00]">Segmen 11 - 15</span>
      <h2 class="font-bold text-base mt-0.5">04_sentimen_lexicon.php</h2>
      <p class="text-xs text-slate-500 mt-1">Segmen 11-12: lexicon ulasan. Segmen 13-14: negasi/penguat. Segmen 15: POS untuk konteks layanan bus.</p>
    </a>
  </div>

  <a href="demo.php" class="block bg-[#e86c00] hover:bg-[#d46000] text-white p-5 rounded-2xl shadow text-center transition">
    <div class="text-xs uppercase font-bold tracking-wider opacity-90">Integrasi Akhir · Siap Dipakai BusBot</div>
    <div class="text-xl font-extrabold mt-1">Buka Analyzer Rute &amp; Ulasan Penumpang &rarr;</div>
  </a>

  <div class="bg-white p-4 rounded-xl border text-xs">
    <div class="font-bold text-slate-600 mb-2">Status korpus dan sampel uji di folder <code>data/</code>:</div>
    <div class="flex flex-wrap gap-2">
      <?php foreach ($dataFiles as $f): $ok = is_file(__DIR__ . '/data/' . $f); ?>
        <span class="px-2.5 py-1 rounded border font-mono <?= $ok ? 'bg-emerald-50 border-emerald-300 text-emerald-800' : 'bg-rose-50 border-rose-300 text-rose-800' ?>">
          <?= $ok ? '[OK]' : '[MISSING]' ?> <?= htmlspecialchars($f) ?>
        </span>
      <?php endforeach; ?>
    </div>
    <p class="mt-3 text-slate-500">Demo memakai <code>sentiment_rute_bus_sample.csv</code>; korpus Telko asli tetap tersedia sebagai data P12 sumber.</p>
  </div>
</div>
</body>
</html>
