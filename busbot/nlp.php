<?php
declare(strict_types=1);

final class TextPreprocessor
{
    private array $slang = [
        'kpn' => 'kapan', 'bsk' => 'besok', 'sy' => 'saya', 'aku' => 'saya',
        'gw' => 'saya', 'gak' => 'tidak', 'ga' => 'tidak', 'nggak' => 'tidak',
        'blm' => 'belum', 'brp' => 'berapa', 'dmn' => 'dimana',
        'km' => 'kilometer', 'jkt' => 'jakarta', 'sby' => 'surabaya',
        'smg' => 'semarang', 'bdg' => 'bandung', 'crb' => 'cirebon',
        'tgn' => 'tegal', 'lmg' => 'lamongan', 'grs' => 'gresik',
        'tbn' => 'tuban', 'min' => 'admin', 'makasih' => 'terimakasih',
        'info' => 'informasi', 'ongkos' => 'tarif', 'biaya' => 'tarif',
    ];

    private array $stopwords = [
        'yang', 'di', 'ke', 'dari', 'pada', 'dalam', 'untuk', 'dengan',
        'dan', 'atau', 'ini', 'itu', 'juga', 'sudah', 'saya', 'anda',
        'adalah', 'akan', 'karena', 'apakah', 'bagaimana', 'mau', 'tanya',
        'tolong', 'dong', 'ya', 'nih', 'sih', 'ada',
    ];

    public function __construct()
    {
        $dataDir = __DIR__ . '/data';
        $slangPath = $dataDir . '/new_kamusalay.csv';
        if (is_file($slangPath) && ($handle = fopen($slangPath, 'r')) !== false) {
            while (($row = fgetcsv($handle, 0, ',')) !== false) {
                if (isset($row[0], $row[1]) && trim($row[0]) !== '') {
                    $key = mb_strtolower(trim($row[0]), 'UTF-8');
                    $this->slang[$key] = mb_strtolower(trim($row[1]), 'UTF-8');
                }
            }
            fclose($handle);
        }

        $stopwordsPath = $dataDir . '/stopwords.txt';
        if (is_file($stopwordsPath)) {
            $lines = file($stopwordsPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            foreach ($lines as $word) {
                $word = mb_strtolower(trim($word), 'UTF-8');
                if ($word !== '') {
                    $this->stopwords[] = $word;
                }
            }
        }

        $this->slang = array_replace($this->slang, [
            'sby' => 'surabaya', 'grs' => 'gresik', 'lmg' => 'lamongan',
            'tbn' => 'tuban', 'smg' => 'semarang', 'tgn' => 'tegal',
            'crb' => 'cirebon', 'bdg' => 'bandung', 'jkt' => 'jakarta',
        ]);
    }

    public function process(string $text): array
    {
        $lower = mb_strtolower($text, 'UTF-8');
        $clean = preg_replace('/[^a-z0-9\s]/u', ' ', $lower) ?? '';
        $clean = trim(preg_replace('/\s+/', ' ', $clean) ?? '');
        if ($clean === '') {
            return ['clean_text' => '', 'tokens' => []];
        }

        $normalized = [];
        foreach (explode(' ', $clean) as $token) {
            $mapped = $this->slang[$token] ?? $token;
            foreach (explode(' ', $mapped) as $part) {
                $normalized[] = $part;
            }
        }

        $stopMap = array_fill_keys($this->stopwords, true);
        $tokens = array_values(array_unique(array_filter(
            $normalized,
            static fn(string $token): bool => $token !== '' && !isset($stopMap[$token])
        )));

        return ['clean_text' => $clean, 'tokens' => $tokens];
    }
}

function hitungJaccard(array $setA, array $setB): float
{
    if ($setA === [] || $setB === []) {
        return 0.0;
    }
    $intersection = count(array_intersect($setA, $setB));
    $union = count(array_unique(array_merge($setA, $setB)));
    return $union > 0 ? round($intersection / $union, 4) : 0.0;
}

function extractCities(string $message, array $databaseCities): array
{
    $text = mb_strtolower($message, 'UTF-8');
    $aliases = [
        'Surabaya' => ['surabaya', 'sby', 'purabaya'],
        'Gresik' => ['gresik', 'grs', 'bunder'],
        'Lamongan' => ['lamongan', 'lmg'],
        'Tuban' => ['tuban', 'tbn'],
        'Semarang' => ['semarang', 'smg', 'mangkang'],
        'Tegal' => ['tegal', 'tgn'],
        'Cirebon' => ['cirebon', 'crb', 'harjamukti'],
        'Bandung' => ['bandung', 'bdg', 'cicaheum'],
        'Jakarta' => ['jakarta', 'jkt', 'kampung rambutan', 'rambutan'],
    ];

    $matches = [];
    foreach ($databaseCities as $city) {
        $city = (string)$city;
        $canonical = mb_strtolower($city, 'UTF-8');
        $cityAliases = $aliases[$city] ?? [$canonical];
        foreach ($cityAliases as $alias) {
            if (preg_match('/(?<![\p{L}\p{N}])' . preg_quote($alias, '/') . '(?![\p{L}\p{N}])/u', $text, $match, PREG_OFFSET_CAPTURE)) {
                $matches[] = [
                    'city' => $city,
                    'position' => $match[0][1],
                ];
                break;
            }
        }
    }

    usort($matches, static fn(array $a, array $b): int => $a['position'] <=> $b['position']);
    return array_values(array_map(
        static fn(array $match): string => $match['city'],
        $matches
    ));
}

function loadGraph(PDO $pdo): array
{
    $rows = $pdo->query(
        "SELECT LEAST(asal, tujuan) AS asal, GREATEST(asal, tujuan) AS tujuan, MIN(jarak) AS jarak
         FROM rute_bus
         GROUP BY LEAST(asal, tujuan), GREATEST(asal, tujuan)"
    )->fetchAll();
    $graph = [];
    $cities = [];
    foreach ($rows as $row) {
        $from = (string)$row['asal'];
        $to = (string)$row['tujuan'];
        $distance = (float)$row['jarak'];
        $cities[$from] = true;
        $cities[$to] = true;
        $graph[$from][$to] = $distance;
        $graph[$to][$from] = $distance;
    }
    foreach (array_keys($cities) as $city) {
        $graph[$city] ??= [];
    }
    return [$graph, array_keys($cities)];
}

function dijkstra(array $graph, string $start, string $goal): array
{
    $distance = [];
    $previous = [];
    $unvisited = array_keys($graph);
    foreach ($unvisited as $node) {
        $distance[$node] = INF;
        $previous[$node] = null;
    }
    if (!isset($graph[$start], $graph[$goal])) {
        return ['jarak' => INF, 'jalur' => []];
    }

    $distance[$start] = 0.0;
    while ($unvisited !== []) {
        $current = null;
        foreach ($unvisited as $node) {
            if ($current === null || $distance[$node] < $distance[$current]) {
                $current = $node;
            }
        }
        if ($current === null || $distance[$current] === INF) {
            break;
        }
        if ($current === $goal) {
            break;
        }

        foreach ($graph[$current] as $neighbor => $weight) {
            if (!in_array($neighbor, $unvisited, true)) {
                continue;
            }
            $alternative = $distance[$current] + $weight;
            if ($alternative < $distance[$neighbor]) {
                $distance[$neighbor] = $alternative;
                $previous[$neighbor] = $current;
            }
        }
        $unvisited = array_values(array_filter(
            $unvisited,
            static fn(string $node): bool => $node !== $current
        ));
    }

    $path = [];
    if ($distance[$goal] !== INF) {
        for ($node = $goal; $node !== null; $node = $previous[$node]) {
            array_unshift($path, $node);
        }
    }
    return ['jarak' => $distance[$goal], 'jalur' => $path];
}

function classifyIntent(PDO $pdo, TextPreprocessor $preprocessor, array $userTokens): array
{
    $threshold = 0.30;
    $stmt = $pdo->prepare("SELECT id, intent, contoh, jawaban FROM bus_intents");
    $stmt->execute();
    $best = ['intent' => 'fallback', 'intent_id' => null, 'score' => 0.0, 'answer' => null, 'pattern' => null];
    foreach ($stmt->fetchAll() as $row) {
        $patternTokens = $preprocessor->process((string)$row['contoh'])['tokens'];
        $score = hitungJaccard($userTokens, $patternTokens);
        if ($score > $best['score']) {
            $best = [
                'intent' => (string)$row['intent'],
                'intent_id' => (int)$row['id'],
                'score' => $score,
                'answer' => (string)$row['jawaban'],
                'pattern' => (string)$row['contoh'],
            ];
        }
    }
    if ($best['score'] < $threshold) {
        return ['intent' => 'fallback', 'intent_id' => null, 'score' => $best['score'], 'answer' => null, 'pattern' => null];
    }
    return $best;
}

function processMessage(PDO $pdo, string $message): array
{
    $startTime = microtime(true);
    $preprocessor = new TextPreprocessor();
    $processed = $preprocessor->process($message);
    $tokens = $processed['tokens'];

    if ($tokens === []) {
        return [
            'reply' => 'Silakan ketik pertanyaan seputar rute bus terlebih dahulu.',
            'answer' => 'Silakan ketik pertanyaan seputar rute bus terlebih dahulu.',
            'tokens' => [],
            'clean_tokens' => '',
            'intent' => 'fallback',
            'score' => 0.0,
            'pattern' => null,
            'entities' => [],
            'is_fallback' => 1,
            'latency_ms' => round((microtime(true) - $startTime) * 1000, 2),
        ];
    }

    [$graph, $cities] = loadGraph($pdo);
    $entities = extractCities($message, $cities);
    $classification = classifyIntent($pdo, $preprocessor, $tokens);
    $intent = $classification['intent'];
    $score = (float)$classification['score'];
    $lowerText = mb_strtolower($message, 'UTF-8');
    $reply = '';

    if (count($entities) >= 2) {
        $start = $entities[0];
        $goal = $entities[1];
        $result = dijkstra($graph, $start, $goal);
        if ($result['jalur'] === [] || $result['jarak'] === INF) {
            $intent = 'entity_transit_info';
            $reply = "Belum ditemukan jalur yang menghubungkan {$start} dan {$goal} pada data rute.";
        } else {
            $km = (float)$result['jarak'];
            $reply = 'Rute terpendek: <b>' . htmlspecialchars(implode(' → ', $result['jalur']), ENT_QUOTES, 'UTF-8')
                . '</b><br>Jarak: <b>' . number_format($km, 0, ',', '.') . ' km</b>.';
            $reply .= '<br>Logika Dijkstra: P (simpul belum dievaluasi) ∧ Q (jarak baru lebih pendek); '
                . 'jarak diperbarui jika P ∧ Q bernilai TRUE.';
            if (preg_match('/\b(tarif|biaya|ongkos|harga)\b/u', $lowerText)) {
                $fare = number_format($km * 650, 0, ',', '.');
                $reply .= '<br>Estimasi tarif eksekutif: <b>Rp ' . $fare
                    . '</b> (asumsi Rp 650/km; bukan harga resmi operator).';
            }
            $intent = 'entity_route_lookup';
        }
    } elseif (preg_match('/\b(tarif|biaya|ongkos|harga)\b/u', $lowerText)) {
        $intent = 'fare';
        $reply = 'Sebutkan kota asal dan tujuan untuk menghitung estimasi tarif, '
            . 'contoh: “tarif bus Bandung ke Jakarta”. Estimasi memakai asumsi Rp 650/km '
            . 'dan bukan harga resmi operator.';
    } elseif ($intent === 'list_terminal') {
        sort($cities);
        $reply = 'Kota/terminal tersedia: <b>'
            . htmlspecialchars(implode(', ', $cities), ENT_QUOTES, 'UTF-8') . '</b>.';
    } elseif ($intent === 'proposition') {
        $reply = 'Pada Dijkstra, P berarti simpul belum dievaluasi dan Q berarti jarak baru lebih pendek '
            . 'daripada jarak yang tercatat. Jarak diperbarui hanya jika P ∧ Q bernilai TRUE.';
    } elseif ($intent !== 'fallback' && $classification['answer'] !== null) {
        $reply = htmlspecialchars((string)$classification['answer'], ENT_QUOTES, 'UTF-8');
    } else {
        $intent = 'fallback';
        $reply = 'Maaf, saya belum memahami pertanyaan Anda. Coba tanyakan '
            . '<i>“rute Surabaya ke Jakarta”</i>, <i>“daftar terminal”</i>, '
            . 'atau <i>“tarif bus Bandung ke Jakarta”</i>.';
    }

    return [
        'reply' => $reply,
        'answer' => $reply,
        'tokens' => $tokens,
        'clean_tokens' => implode(' ', $tokens),
        'intent' => $intent,
        'score' => $score,
        'pattern' => $classification['pattern'] ?? null,
        'entities' => $entities,
        'is_fallback' => $intent === 'fallback' ? 1 : 0,
        'latency_ms' => round((microtime(true) - $startTime) * 1000, 2),
    ];
}
