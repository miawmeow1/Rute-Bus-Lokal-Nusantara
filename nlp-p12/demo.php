<?php
declare(strict_types=1);

if (isset($_GET['unduh']) && $_GET['unduh'] === '1') {
    header('Content-Type: application/x-php');
    header('Content-Disposition: attachment; filename="p12-praktik-nlp-lexicon.php"');
    readfile(__FILE__);
    exit;
}

$t0 = microtime(true);

// ==========================================================
// SEGMEN 1: LOADER KORPUS O(1) HASH MAP
// ==========================================================
final class NlpCorpusLoader
{
    public static function loadStopwords(string $dir): array
    {
        $path = $dir . '/stopwords.txt';
        if (is_file($path)) {
            $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            return array_flip(array_map('trim', $lines));
        }
        $fallback = [
            'yang','di','ke','dari','pada','dalam','untuk','dengan','dan','atau',
            'ini','itu','juga','sudah','saya','aku','anda','kamu','bisa','ada',
            'adalah','akan','karena','apakah','bagaimana','yg','dgn','utk','ya',
            'min','kak','admin','halo','hai','pagi','siang','tolong','mau','nanya'
        ];
        return array_flip($fallback);
    }

    public static function loadKataDasar(string $dir): array
    {
        $path = $dir . '/kata-dasar.txt';
        if (is_file($path)) {
            $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            return array_flip(array_map('trim', $lines));
        }
        $fallback = [
            'rute','bus','terminal','tiket','jarak','jadwal','perjalanan','sopir',
            'penumpang','berangkat','tarif','kota','cepat','lambat','nyaman','ramah',
            'lancar','macet','telat','mahal','murah','bersih','aman','kecewa'
        ];
        return array_flip($fallback);
    }

    public static function loadKamusAlay(string $dir): array
    {
        $map = [
            'kpn' => 'kapan', 'bsk' => 'besok', 'brp' => 'berapa', 'km' => 'kilometer',
            'sby' => 'surabaya', 'smg' => 'semarang', 'bdg' => 'bandung',
            'jkt' => 'jakarta', 'crb' => 'cirebon', 'tgn' => 'tegal',
            'lmg' => 'lamongan', 'grs' => 'gresik', 'tbn' => 'tuban',
            'ongkos' => 'tarif', 'biaya' => 'tarif', 'tiketnya' => 'tiket',
            'gak' => 'tidak', 'ga' => 'tidak', 'nggak' => 'tidak',
            'blm' => 'belum', 'udh' => 'sudah', 'bgt' => 'banget',
            'yg' => 'yang', 'dgn' => 'dengan', 'utk' => 'untuk',
            'lemot' => 'lambat', 'ngelag' => 'lambat', 'mantul' => 'mantap'
        ];
        $path = $dir . '/new_kamusalay.csv';
        if (is_file($path) && ($h = fopen($path, 'r')) !== false) {
            while (($row = fgetcsv($h, 1000, ',')) !== false) {
                if (isset($row[0], $row[1]) && $row[0] !== '') {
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

    public static function loadAbusive(string $dir): array
    {
        $path = $dir . '/abusive.csv';
        if (is_file($path)) {
            $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            return array_flip(array_map('trim', $lines));
        }
        return array_flip(['bodoh', 'goblok', 'anjing', 'bangsat', 'kampret', 'tolol', 'jelek']);
    }
}

// ==========================================================
// SEGMEN 2 - 7: PREPROCESSING MODULAR PER SEGMEN
// ==========================================================
final class TextPreprocessor
{
    private array $kamusSlang;
    private array $stopwordsMap;
    private array $kataDasarMap;

    public function __construct(array $kamusSlang, array $stopwordsMap, array $kataDasarMap)
    {
        $this->kamusSlang = $kamusSlang;
        $this->stopwordsMap = $stopwordsMap;
        $this->kataDasarMap = $kataDasarMap;
    }

    // Segmen 2: Case Folding
    public function caseFold(string $teks): string
    {
        return mb_strtolower(trim($teks), 'UTF-8');
    }

    // Segmen 3: Pembersihan Derau (Simbol, Emoji, Spasi Berlebih)
    public function hapusDerau(string $teks): string
    {
        $noSymbol = preg_replace('/[^a-z0-9\s]/u', ' ', $teks) ?? $teks;
        return trim(preg_replace('/\s+/', ' ', $noSymbol) ?? $noSymbol);
    }

    // Segmen 4: Tokenisasi String ke Larik
    public function tokenisasi(string $teksBersih): array
    {
        if ($teksBersih === '') {
            return [];
        }
        return array_values(array_filter(explode(' ', $teksBersih), static fn(string $t): bool => $t !== ''));
    }

    // Segmen 5: Normalisasi Kata Gaul & Singkatan
    public function normalisasiSlang(array $tokens): array
    {
        $hasil = [];
        foreach ($tokens as $t) {
            $padanan = $this->kamusSlang[$t] ?? $t;
            foreach (explode(' ', $padanan) as $sub) {
                if ($sub !== '') {
                    $hasil[] = $sub;
                }
            }
        }
        return $hasil;
    }

    // Segmen 6: Penyaringan Stopwords O(1)
    public function saringStopwords(array $tokens): array
    {
        return array_values(array_filter($tokens, fn(string $t): bool => !isset($this->stopwordsMap[$t])));
    }

    // Segmen 7: Stemming Ringan Terverifikasi Kata Dasar
    public function stemKata(string $kata): string
    {
        if (strlen($kata) <= 3 || isset($this->kataDasarMap[$kata])) {
            return $kata;
        }
        $t = preg_replace('/(lah|kah|tah|pun|ku|mu|nya)$/', '', $kata) ?? $kata;
        if (isset($this->kataDasarMap[$t])) {
            return $t;
        }
        $t2 = preg_replace('/(kan|an|i)$/', '', $t) ?? $t;
        if (isset($this->kataDasarMap[$t2])) {
            return $t2;
        }
        if (preg_match('/^(di|ke|se|ber|ter|per)([a-z0-9]+)$/', $t, $m) && isset($this->kataDasarMap[$m[2]])) {
            return $m[2];
        }
        if (preg_match('/^meng([a-z0-9]+)$/', $t, $m)) {
            if (isset($this->kataDasarMap[$m[1]])) return $m[1];
            if (isset($this->kataDasarMap['k' . $m[1]])) return 'k' . $m[1];
        }
        if (preg_match('/^meny([a-z0-9]+)$/', $t, $m) && isset($this->kataDasarMap['s' . $m[1]])) {
            return 's' . $m[1];
        }
        if (preg_match('/^mem([a-z0-9]+)$/', $t, $m)) {
            if (isset($this->kataDasarMap[$m[1]])) return $m[1];
            if (isset($this->kataDasarMap['p' . $m[1]])) return 'p' . $m[1];
        }
        if (preg_match('/^men([a-z0-9]+)$/', $t, $m)) {
            if (isset($this->kataDasarMap[$m[1]])) return $m[1];
            if (isset($this->kataDasarMap['t' . $m[1]])) return 't' . $m[1];
        }
        if (preg_match('/^pem([a-z0-9]+)(an)?$/', $kata, $m)) {
            if (isset($this->kataDasarMap[$m[1]])) return $m[1];
            if (isset($this->kataDasarMap['p' . $m[1]])) return 'p' . $m[1];
        }
        return $kata;
    }

    public function stemSemua(array $tokens): array
    {
        return array_map(fn(string $t): string => $this->stemKata($t), $tokens);
    }

    // Gabungan Seluruh Segmen Preprocessing
    public function bersihkanLengkap(string $teksMentah): array
    {
        $s1 = $this->caseFold($teksMentah);
        $s2 = $this->hapusDerau($s1);
        $s3 = $this->tokenisasi($s2);
        $s4 = $this->normalisasiSlang($s3);
        $s5 = $this->saringStopwords($s4);
        $s6 = $this->stemSemua($s5);

        return [
            'casefold'  => $s1,
            'sanitasi'  => $s2,
            'token'     => $s3,
            'slang'     => $s4,
            'stopwords' => $s5,
            'stemmed'   => $s6,
        ];
    }
}

// ==========================================================
// SEGMEN 11 - 12: LEXICON; SEGMEN 13 - 14: KONTEKS NEGASI/PENGUAT; SEGMEN 15: POS
// ==========================================================
final class LexiconSentimentAnalyzer
{
    private array $lexicon = [
        // Kata Positif (+1 s.d. +4)
        'bagus' => 2, 'puas' => 3, 'cepat' => 2, 'mantap' => 3, 'keren' => 2,
        'ramah' => 3, 'senang' => 2, 'hebat' => 3, 'mudah' => 2, 'jelas' => 2,
        'suka' => 2, 'aman' => 2, 'terbantu' => 3, 'solutif' => 3, 'praktis' => 2,
        'terbaik' => 4, 'responsif' => 2, 'berkualitas' => 3, 'lancar' => 2,
        'rapi' => 2, 'nyaman' => 3, 'baik' => 2,
        'tepat' => 2, 'murah' => 2, 'terjangkau' => 2, 'hemat' => 2, 'bersih' => 2,
        'sejuk' => 2, 'menyenangkan' => 3,
        // Kata Negatif (-1 s.d. -4)
        'kecewa' => -3, 'lambat' => -3, 'buruk' => -3, 'rusak' => -3, 'parah' => -4,
        'sulit' => -2, 'jelek' => -3, 'antre' => -2, 'lama' => -2, 'bingung' => -2,
        'mahal' => -2, 'gagal' => -3, 'error' => -3, 'payah' => -3, 'batal' => -2,
        'rugi' => -3, 'macet' => -3, 'telat' => -3, 'terlambat' => -3,
        'kacau' => -3, 'susah' => -2, 'penuh' => -2, 'panas' => -2,
        'mogok' => -3, 'berdesakan' => -3,
    ];

    private array $negators = ['tidak', 'bukan', 'kurang', 'jangan', 'belum', 'tanpa'];
    private array $intensifiers = ['sangat' => 1.5, 'banget' => 1.5, 'sekali' => 1.5, 'amat' => 1.5, 'agak' => 0.5];

    public function analyze(array $tokensNormal): array
    {
        $totalSkor = 0.0;
        $rincian = [];
        $negated = false;
        $pengali = 1.0;

        foreach ($tokensNormal as $kata) {
            if (in_array($kata, $this->negators, true)) {
                $negated = true;
                continue;
            }
            if (isset($this->intensifiers[$kata])) {
                $pengali = $this->intensifiers[$kata];
                continue;
            }
            if (isset($this->lexicon[$kata])) {
                $dasar = (float)$this->lexicon[$kata];
                $efektif = $dasar * $pengali;
                $labelCatatan = $pengali !== 1.0 ? "penguat ({$pengali}x) {$kata}" : $kata;
                if ($negated) {
                    $efektif = -$efektif;
                    $labelCatatan = 'negasi -> ' . $labelCatatan;
                    $negated = false;
                }
                $pengali = 1.0;
                $totalSkor += $efektif;
                $rincian[] = [
                    'kata' => $labelCatatan,
                    'dasar' => $dasar,
                    'skor' => round($efektif, 2),
                ];
            } else {
                $negated = false;
                $pengali = 1.0;
            }
        }

        $polaritas = 'Netral';
        if ($totalSkor > 0.0) {
            $polaritas = 'Positif';
        } elseif ($totalSkor < 0.0) {
            $polaritas = 'Negatif';
        }

        return [
            'skor' => round($totalSkor, 2),
            'polaritas' => $polaritas,
            'rincian' => $rincian,
        ];
    }
}

// ==========================================================
// INTEGRASI AKHIR: PENGGABUNGAN SEMUA SEGMEN (NlpAnalyzer)
// ==========================================================
final class NlpAnalyzer
{
    private TextPreprocessor $pre;
    private LexiconSentimentAnalyzer $sentiment;
    private array $abusiveMap;
    private array $posDict = [
        'berangkat'=>'VERBA', 'transit'=>'VERBA', 'menunggu'=>'VERBA',
        'bus'=>'NOMINA', 'rute'=>'NOMINA', 'terminal'=>'NOMINA', 'tiket'=>'NOMINA',
        'tarif'=>'NOMINA', 'jarak'=>'NOMINA', 'perjalanan'=>'NOMINA',
        'penumpang'=>'NOMINA', 'sopir'=>'NOMINA', 'surabaya'=>'NOMINA_KHUSUS',
        'semarang'=>'NOMINA_KHUSUS', 'bandung'=>'NOMINA_KHUSUS',
        'jakarta'=>'NOMINA_KHUSUS', 'cepat'=>'ADJEKTIVA', 'lambat'=>'ADJEKTIVA',
        'telat'=>'ADJEKTIVA', 'nyaman'=>'ADJEKTIVA', 'ramah'=>'ADJEKTIVA',
        'murah'=>'ADJEKTIVA', 'mahal'=>'ADJEKTIVA', 'lancar'=>'ADJEKTIVA',
        'macet'=>'ADJEKTIVA', 'aman'=>'ADJEKTIVA', 'bersih'=>'ADJEKTIVA'
    ];

    public function __construct(TextPreprocessor $pre, LexiconSentimentAnalyzer $sentiment, array $abusiveMap)
    {
        $this->pre = $pre;
        $this->sentiment = $sentiment;
        $this->abusiveMap = $abusiveMap;
    }

    public function analyze(string $teksMentah, string $polaAcuan = 'jarak rute surabaya semarang bus'): array
    {
        $tahapan = $this->pre->bersihkanLengkap($teksMentah);
        $tahapAcuan = $this->pre->bersihkanLengkap($polaAcuan);

        // Segmen 8: Moderasi Abusive Words
        $kataKasar = array_values(array_filter($tahapan['slang'], fn(string $t): bool => isset($this->abusiveMap[$t])));

        // Segmen 9: Bag of Words & Term Frequency
        $bow = array_count_values($tahapan['stemmed']);
        $totalToken = count($tahapan['stemmed']);
        $tf = [];
        foreach ($bow as $k => $v) {
            $tf[$k] = $totalToken > 0 ? round($v / $totalToken, 4) : 0.0;
        }

        // Segmen 10: Jaccard Similarity terhadap pola acuan
        $setA = array_unique($tahapan['stemmed']);
        $setB = array_unique($tahapAcuan['stemmed']);
        $irisan = array_intersect($setA, $setB);
        $gabungan = array_unique(array_merge($setA, $setB));
        $jaccard = count($gabungan) > 0 ? round(count($irisan) / count($gabungan), 4) : 0.0;

        // Segmen 11-12: lexicon; segmen 13-14: konteks negasi dan penguat.
        $sentimen = $this->sentiment->analyze($tahapan['slang']);

        // Segmen 15: POS Tagging Heuristik
        $pos = [];
        foreach ($tahapan['stemmed'] as $tok) {
            $pos[$tok] = $this->posDict[$tok] ?? 'UMUM';
        }

        return [
            'tahapan'   => $tahapan,
            'abusive'   => $kataKasar,
            'bow_tf'    => $tf,
            'jaccard'   => $jaccard,
            'irisan'    => array_values($irisan),
            'sentimen'  => $sentimen,
            'pos_tags'  => $pos,
        ];
    }
}

$dirData = __DIR__ . '/data';
$loaderPre = new TextPreprocessor(
    NlpCorpusLoader::loadKamusAlay($dirData),
    NlpCorpusLoader::loadStopwords($dirData),
    NlpCorpusLoader::loadKataDasar($dirData)
);
$analyzer = new NlpAnalyzer($loaderPre, new LexiconSentimentAnalyzer(), NlpCorpusLoader::loadAbusive($dirData));

$sampelUji = [
    ['label' => 'Pertanyaan Jarak Gaul', 'teks' => 'Min, brp jarak sby ke smg?'],
    ['label' => 'Ulasan Positif + Penguat', 'teks' => 'Bus Nusantara sangat nyaman, cepat, dan sopir ramah sekali!'],
    ['label' => 'Ulasan Negatif + Negasi', 'teks' => 'Bus telat, kursi tidak nyaman, dan tarif mahal.'],
    ['label' => 'Negasi pada Keterlambatan', 'teks' => 'Bus tidak lambat, rute lancar, dan layanan nyaman.'],
];

$inputTeks = (string)($_POST['teks'] ?? $sampelUji[0]['teks']);
$polaAcuan = (string)($_POST['pola'] ?? 'jarak rute surabaya semarang bus');
$hasil = $analyzer->analyze($inputTeks, $polaAcuan);
$durasiMs = round((microtime(true) - $t0) * 1000, 2);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>P12 NLP Rute Bus Nusantara &amp; Analisis Ulasan</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: "Plus Jakarta Sans", system-ui, sans-serif; background: #f8fafc; color: #1a1a2e; }
    </style>
</head>
<body class="p-3 md:p-5 text-xs md:text-sm">
<?php require $_SERVER['DOCUMENT_ROOT'] . '/shared/project-nav.php'; ?>
<div class="max-w-5xl mx-auto space-y-4">
    <header class="bg-[#1a1a2e] text-white p-4 rounded-xl flex flex-wrap justify-between items-center gap-3">
        <div>
            <span class="text-[10px] bg-[#e86c00] text-white px-2 py-0.5 rounded font-bold uppercase tracking-wider">P12 · Studi Kasus Rute Bus Lokal</span>
            <h1 class="text-base md:text-lg font-extrabold mt-1">NLP Analyzer untuk Pertanyaan Rute &amp; Ulasan Penumpang</h1>
        </div>
        <div class="flex gap-2 text-xs">
            <a href="../busbot/index.html" class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 rounded-lg font-bold">Uji di BusBot &rarr;</a>
            <a href="?unduh=1" class="bg-[#e86c00] hover:bg-[#d46000] text-white px-3 py-1.5 rounded-lg font-bold">&darr; Unduh Kode PHP</a>
        </div>
    </header>

    <form method="POST" class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm space-y-3">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div class="md:col-span-2">
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">1. Pertanyaan rute atau ulasan penumpang:</label>
                <textarea name="teks" id="teksInput" rows="2" class="w-full border border-slate-300 rounded-lg p-2.5 text-xs outline-none focus:ring-2 focus:ring-[#e86c00]"><?= htmlspecialchars($inputTeks) ?></textarea>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">2. Pola intent rute untuk pembanding Jaccard:</label>
                <input type="text" name="pola" value="<?= htmlspecialchars($polaAcuan) ?>" class="w-full border border-slate-300 rounded-lg p-2.5 text-xs outline-none focus:ring-2 focus:ring-[#e86c00]">
                <p class="text-[10px] text-slate-400 mt-1">Dipakai untuk membandingkan pertanyaan dengan pola intent rute.</p>
            </div>
        </div>
        <div class="flex flex-wrap justify-between items-center gap-2">
            <div class="flex flex-wrap gap-1.5 items-center">
                <span class="text-[11px] text-slate-400 font-semibold">Skenario Rute Bus:</span>
                <?php foreach ($sampelUji as $s): ?>
                    <button type="button" onclick="pilihSampel(<?= htmlspecialchars(json_encode($s['teks'])) ?>)" class="bg-slate-100 hover:bg-orange-100 text-slate-700 border border-slate-200 px-2.5 py-1 rounded text-[11px] font-medium">
                        <?= htmlspecialchars($s['label']) ?>
                    </button>
                <?php endforeach; ?>
            </div>
            <button type="submit" class="bg-[#1a1a2e] hover:bg-[#e86c00] text-white px-4 py-2 rounded-lg font-bold text-xs transition">
                Eksekusi Semua Segmen &rarr;
            </button>
        </div>
    </form>

    <!-- KPI Ringkasan -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <div class="bg-white p-3 rounded-xl border border-slate-200">
            <div class="text-[10px] text-slate-400 uppercase font-bold">Sentimen Lexicon</div>
            <div class="text-base font-extrabold mt-0.5 <?= $hasil['sentimen']['polaritas'] === 'Positif' ? 'text-emerald-600' : ($hasil['sentimen']['polaritas'] === 'Negatif' ? 'text-rose-600' : 'text-slate-600') ?>">
                <?= $hasil['sentimen']['polaritas'] ?> (<?= $hasil['sentimen']['skor'] > 0 ? '+' . $hasil['sentimen']['skor'] : $hasil['sentimen']['skor'] ?>)
            </div>
        </div>
        <div class="bg-white p-3 rounded-xl border border-slate-200">
            <div class="text-[10px] text-slate-400 uppercase font-bold">Skor Jaccard (Segmen 10)</div>
            <div class="text-base font-extrabold text-[#e86c00] mt-0.5"><?= number_format($hasil['jaccard'] * 100, 1) ?>% (<?= $hasil['jaccard'] ?>)</div>
        </div>
        <div class="bg-white p-3 rounded-xl border border-slate-200">
            <div class="text-[10px] text-slate-400 uppercase font-bold">Moderasi Abusive</div>
            <div class="text-base font-extrabold mt-0.5 <?= empty($hasil['abusive']) ? 'text-emerald-600' : 'text-rose-600' ?>">
                <?= empty($hasil['abusive']) ? 'Aman (0 Kata)' : count($hasil['abusive']) . ' Terdeteksi' ?>
            </div>
        </div>
        <div class="bg-white p-3 rounded-xl border border-slate-200">
            <div class="text-[10px] text-slate-400 uppercase font-bold">Waktu Proses PHP</div>
            <div class="text-base font-extrabold text-[#1a1a2e] mt-0.5"><?= $durasiMs ?> ms</div>
        </div>
    </div>

    <!-- Bedah Per Segmen -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm space-y-2">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-[#1a1a2e] border-l-4 border-[#e86c00] pl-2">
                A. Hasil Eksekusi Per Segmen Preprocessing
            </h2>
            <div class="space-y-1.5 text-[11px]">
                <div class="p-2 bg-slate-50 rounded"><b>Segmen 2 · Case Folding:</b> <code class="text-sky-700"><?= htmlspecialchars($hasil['tahapan']['casefold']) ?></code></div>
                <div class="p-2 bg-slate-50 rounded"><b>Segmen 3 · Sanitasi derau:</b> <code class="text-sky-700"><?= htmlspecialchars($hasil['tahapan']['sanitasi']) ?></code></div>
                <div class="p-2 bg-slate-50 rounded"><b>Segmen 4 · Tokenisasi:</b> <?= htmlspecialchars(json_encode($hasil['tahapan']['token'])) ?></div>
                <div class="p-2 bg-amber-50 rounded border border-amber-200"><b>Segmen 5 · Normalisasi slang kota:</b> <?= htmlspecialchars(json_encode($hasil['tahapan']['slang'])) ?></div>
                <div class="p-2 bg-blue-50 rounded border border-blue-200"><b>Segmen 6 · Stopwords:</b> <?= htmlspecialchars(json_encode($hasil['tahapan']['stopwords'])) ?></div>
                <div class="p-2 bg-orange-50 rounded border border-orange-200"><b>Segmen 7 · Stemming + Segmen 15 · POS:</b>
                    <div class="flex flex-wrap gap-1 mt-1">
                        <?php foreach ($hasil['pos_tags'] as $tok => $tag): ?>
                            <span class="bg-[#1a1a2e] text-white px-2 py-0.5 rounded font-mono"><?= htmlspecialchars($tok) ?> <span class="text-orange-300 text-[9px]"><?= $tag ?></span></span>
                        <?php endforeach; ?>
                    </div>
                </div>
                <p class="text-[10px] text-slate-500">Jaccard mengukur kemiripan teks; rute dan jarak sebenarnya tetap dihitung oleh mesin graf di BusBot.</p>
            </div>
        </div>

        <div class="space-y-4">
            <!-- Bagian B: Sentimen Lexicon -->
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm space-y-2">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-[#1a1a2e] border-l-4 border-emerald-600 pl-2">
                B. Segmen 11-12 · Lexicon + Segmen 13-14 · Konteks
                </h2>
                <p class="text-[11px] text-slate-500">Lexicon memberi bobot pada ulasan bus; negator (<i>tidak, bukan, kurang, belum</i>) dan penguat menyesuaikan skor.</p>
                <?php if (!empty($hasil['sentimen']['rincian'])): ?>
                    <div class="flex flex-wrap gap-1.5 pt-1">
                        <?php foreach ($hasil['sentimen']['rincian'] as $r): ?>
                            <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold border <?= $r['skor'] > 0 ? 'bg-emerald-50 text-emerald-800 border-emerald-300' : 'bg-rose-50 text-rose-800 border-rose-300' ?>">
                                <?= htmlspecialchars($r['kata']) ?> (<?= $r['skor'] > 0 ? '+' . $r['skor'] : $r['skor'] ?>)
                            </span>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-[11px] italic text-slate-400">Tidak ada kata polaritas leksikon yang cocok (Skor = 0, Netral).</div>
                <?php endif; ?>
            </div>

            <!-- Bagian C: Bag of Words TF & Integrasi -->
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm space-y-2">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-[#1a1a2e] border-l-4 border-sky-600 pl-2">
                    C. Integrasi Segmen 8-15 (BoW, sentimen, POS &amp; output JSON)
                </h2>
                <pre class="bg-[#1a1a2e] text-slate-200 p-2.5 rounded-lg text-[10px] overflow-x-auto"><?= htmlspecialchars(json_encode([
                    'tokens_bersih' => $hasil['tahapan']['stemmed'],
                    'term_frequency' => $hasil['bow_tf'],
                    'jaccard_irisan' => $hasil['irisan'],
                    'jaccard_score' => $hasil['jaccard'],
                    'sentimen' => $hasil['sentimen'],
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
            </div>
            <div class="rounded-xl border border-orange-200 bg-orange-50 p-3 text-[11px] text-slate-700">
                <b>Target integrasi P13:</b> pipeline ini menyiapkan token, intent, dan sentimen untuk dashboard BusBot.
                Lookup kota serta perhitungan jarak tetap memakai graf rute lokal.
            </div>
        </div>
    </div>
</div>
<script>
function pilihSampel(t) {
    document.getElementById('teksInput').value = t;
    document.querySelector('form').submit();
}
</script>
</body>
</html>
