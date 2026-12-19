<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/nlp.php';
require_once __DIR__ . '/../nlp-p12/chatbot.php';

try {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        echo json_encode([
            'ok' => false,
            'intent' => 'error',
            'score' => 0,
            'reply' => 'Endpoint ini hanya menerima permintaan POST.',
            'answer' => 'Endpoint ini hanya menerima permintaan POST.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $raw = file_get_contents('php://input');
    $body = null;
    $message = '';

    if ($raw !== '' && $raw !== false) {
        $body = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            http_response_code(400);
            echo json_encode([
                'ok' => false,
                'intent' => 'error',
                'score' => 0,
                'reply' => 'Format JSON tidak valid.',
                'answer' => 'Format JSON tidak valid.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (!is_array($body) || (array_key_exists('message', $body) && !is_string($body['message']))) {
            http_response_code(400);
            echo json_encode([
                'ok' => false,
                'intent' => 'error',
                'score' => 0,
                'reply' => 'Field message harus berupa teks.',
                'answer' => 'Field message harus berupa teks.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $message = isset($body['message']) ? (string)$body['message'] : '';
    } else {
        $message = (string)($_POST['message'] ?? '');
    }

    $message = trim(substr($message, 0, 500));

    $result = processMessage($pdo, $message);
    $nlpP12 = analyzeNlpP12Message($message, $result['pattern'] ?? null);
    $sentiment = $nlpP12['sentiment'] ?? [];
    $sentimentLabel = (string)($sentiment['label'] ?? 'Netral');
    if (
        count($result['entities'] ?? []) < 2
        && in_array($result['intent'], ['fare', 'fallback'], true)
        && $sentimentLabel !== 'Netral'
    ) {
        $sentimentScore = (int)($sentiment['skor'] ?? 0);
        $reply = 'Analisis P12 menangkap ulasan bernada '
            . htmlspecialchars(mb_strtolower($sentimentLabel, 'UTF-8'), ENT_QUOTES, 'UTF-8')
            . ' (skor ' . $sentimentScore . '). ';
        $reply .= $result['intent'] === 'fare'
            ? 'Untuk menghitung estimasi tarif, sebutkan kota asal dan tujuan.'
            : 'Silakan ceritakan rute atau pengalaman perjalanan yang ingin diperiksa.';
        $result['reply'] = $reply;
        $result['answer'] = $reply;
    }
    $result['nlp_p12'] = $nlpP12;
    unset($result['pattern']);

    $insert = $pdo->prepare(
        "INSERT INTO chat_logs
         (pesan_pengguna, clean_tokens, intent, skor, is_fallback, sentiment, jawaban)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $insert->execute([
        $message,
        (string)($result['clean_tokens'] ?? implode(' ', $result['tokens'] ?? [])),
        $result['intent'],
        $result['score'],
        (int)($result['is_fallback'] ?? ($result['intent'] === 'fallback' ? 1 : 0)),
        $sentimentLabel,
        $result['answer'],
    ]);

    $result['ok'] = true;
    echo json_encode($result, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('BusBot request failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'intent' => 'error',
        'score' => 0,
        'reply' => 'Terjadi kesalahan pada chatbot. Periksa koneksi database dan log PHP.',
        'answer' => 'Terjadi kesalahan pada chatbot. Periksa koneksi database dan log PHP.',
    ], JSON_UNESCAPED_UNICODE);
}
