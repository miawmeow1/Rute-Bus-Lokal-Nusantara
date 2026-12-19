<?php
declare(strict_types=1);

require_once __DIR__ . '/segmen/03_similarity.php';
require_once __DIR__ . '/segmen/04_sentimen_lexicon.php';

function analyzeNlpP12Message(string $message, ?string $matchedPattern): array
{
    $startTime = microtime(true);
    $corpus = muatSemuaKorpus(__DIR__ . '/data');
    $pipeline = jalankanPreprocessing($message, $corpus);
    $pattern = $matchedPattern !== null && $matchedPattern !== ''
        ? jalankanPreprocessing($matchedPattern, $corpus)
        : null;
    $intersection = $pattern === null
        ? []
        : array_values(array_intersect(
            array_unique($pipeline['stemmed']),
            array_unique($pattern['stemmed'])
        ));
    $similarity = $pattern === null
        ? 0.0
        : segmenJaccard($pipeline['stemmed'], $pattern['stemmed']);

    return [
        'preprocessing' => [
            'casefold' => $pipeline['casefold'],
            'sanitasi' => $pipeline['sanitasi'],
            'tokens' => $pipeline['token'],
            'slang_normalized' => $pipeline['slang'],
            'stopwords_removed' => $pipeline['stopwords'],
            'stemmed' => $pipeline['stemmed'],
        ],
        'moderation' => segmenCekAbusive($pipeline['slang'], $corpus['abusive']),
        'bag_of_words' => segmenHitungTF($pipeline['stemmed']),
        'similarity' => [
            'pattern' => $matchedPattern,
            'jaccard' => $similarity,
            'intersection' => $intersection,
        ],
        'sentiment' => segmenSentimenKontekstual($pipeline['slang'], getKamusSentimen()),
        'pos_tags' => segmenPosTagging($pipeline['stemmed']),
        'latency_ms' => round((microtime(true) - $startTime) * 1000, 2),
    ];
}
