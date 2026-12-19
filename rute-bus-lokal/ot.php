<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__ . '/pdomysql/ot_core.php';

function otRespond(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function otRequireLocalClient(): void
{
    $remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!in_array($remoteAddress, ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true)) {
        otRespond(403, ['ok' => false, 'error' => 'Kolaborasi OT dibatasi untuk komputer Laragon ini.']);
    }
}

otRequireLocalClient();
$documentId = 'nusantara-main';
$defaultText = implode("\n", [
    'Surabaya-Gresik:35',
    'Surabaya-Lamongan:50',
    'Surabaya-Semarang:250',
    'Gresik-Tuban:90',
    'Lamongan-Tuban:60',
    'Tuban-Semarang:160',
    'Semarang-Tegal:130',
    'Semarang-Bandung:340',
    'Tegal-Cirebon:70',
    'Cirebon-Jakarta:220',
    'Bandung-Jakarta:150',
]);

try {
    $pdo = new PDO(
        'mysql:host=127.0.0.1;dbname=db_rute_nusantara;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS shared_graph_documents (
            document_id VARCHAR(64) PRIMARY KEY,
            initial_text MEDIUMTEXT NOT NULL,
            current_text MEDIUMTEXT NOT NULL,
            revision BIGINT UNSIGNED NOT NULL DEFAULT 0,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS shared_graph_operations (
            document_id VARCHAR(64) NOT NULL,
            revision BIGINT UNSIGNED NOT NULL,
            client_id CHAR(36) NOT NULL,
            operation_id CHAR(36) NOT NULL,
            operation_json MEDIUMTEXT NOT NULL,
            text_after MEDIUMTEXT NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (document_id, revision),
            UNIQUE KEY operation_once (document_id, client_id, operation_id),
            CONSTRAINT shared_graph_operations_document
                FOREIGN KEY (document_id) REFERENCES shared_graph_documents (document_id)
                ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $seed = $pdo->prepare(
        "INSERT IGNORE INTO shared_graph_documents
         (document_id, initial_text, current_text, revision) VALUES (?, ?, ?, 0)"
    );
    $seed->execute([$documentId, $defaultText, $defaultText]);

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'GET') {
        $action = $_GET['action'] ?? 'snapshot';
        $stmt = $pdo->prepare(
            "SELECT initial_text, current_text, revision
             FROM shared_graph_documents WHERE document_id = ?"
        );
        $stmt->execute([$documentId]);
        $document = $stmt->fetch();
        if (!$document) {
            otRespond(500, ['ok' => false, 'error' => 'Dokumen graf belum tersedia.']);
        }

        if ($action === 'snapshot') {
            otRespond(200, [
                'ok' => true,
                'text' => $document['current_text'],
                'revision' => (int)$document['revision'],
            ]);
        }
        if ($action !== 'poll') {
            otRespond(400, ['ok' => false, 'error' => 'Aksi OT tidak dikenal.']);
        }
        $after = filter_var($_GET['after'] ?? null, FILTER_VALIDATE_INT);
        if ($after === false || $after < 0 || $after > (int)$document['revision']) {
            otRespond(400, ['ok' => false, 'error' => 'Nomor revisi OT tidak valid.']);
        }

        $ops = $pdo->prepare(
            "SELECT revision, client_id, operation_json
             FROM shared_graph_operations
             WHERE document_id = ? AND revision > ?
             ORDER BY revision ASC"
        );
        $ops->execute([$documentId, $after]);
        $changes = [];
        foreach ($ops->fetchAll() as $row) {
            $changes[] = [
                'revision' => (int)$row['revision'],
                'clientId' => $row['client_id'],
                'operation' => json_decode($row['operation_json'], true, 512, JSON_THROW_ON_ERROR),
            ];
        }
        otRespond(200, [
            'ok' => true,
            'revision' => (int)$document['revision'],
            'operations' => $changes,
        ]);
    }

    if ($method !== 'POST') {
        header('Allow: GET, POST');
        otRespond(405, ['ok' => false, 'error' => 'Gunakan GET atau POST.']);
    }
    $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($contentType !== 'application/json') {
        otRespond(415, ['ok' => false, 'error' => 'Kirim operasi OT sebagai JSON.']);
    }
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 500000) {
        otRespond(413, ['ok' => false, 'error' => 'Request OT terlalu besar.']);
    }

    $body = json_decode((string)file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($body)) {
        otRespond(400, ['ok' => false, 'error' => 'Isi request OT tidak valid.']);
    }
    $clientId = (string)($body['clientId'] ?? '');
    $operationId = (string)($body['operationId'] ?? '');
    $baseRevision = filter_var($body['baseRevision'] ?? null, FILTER_VALIDATE_INT);
    if (!preg_match('/^[0-9a-f-]{36}$/i', $clientId)
        || !preg_match('/^[0-9a-f-]{36}$/i', $operationId)
        || $baseRevision === false || $baseRevision < 0) {
        otRespond(400, ['ok' => false, 'error' => 'Metadata operasi OT tidak valid.']);
    }

    $pdo->beginTransaction();
    $lock = $pdo->prepare(
        "SELECT initial_text, current_text, revision
         FROM shared_graph_documents WHERE document_id = ? FOR UPDATE"
    );
    $lock->execute([$documentId]);
    $document = $lock->fetch();
    if (!$document) {
        throw new RuntimeException('Dokumen graf tidak ditemukan.');
    }

    $duplicate = $pdo->prepare(
        "SELECT revision, text_after FROM shared_graph_operations
         WHERE document_id = ? AND client_id = ? AND operation_id = ?"
    );
    $duplicate->execute([$documentId, $clientId, $operationId]);
    $previousResult = $duplicate->fetch();
    if ($previousResult) {
        $pdo->commit();
        otRespond(200, [
            'ok' => true,
            'revision' => (int)$previousResult['revision'],
            'text' => $previousResult['text_after'],
            'duplicate' => true,
        ]);
    }

    $currentRevision = (int)$document['revision'];
    if ($baseRevision > $currentRevision) {
        throw new InvalidArgumentException('Revisi basis melebihi revisi dokumen.');
    }
    if ($baseRevision === 0) {
        $baseText = (string)$document['initial_text'];
    } else {
        $baseQuery = $pdo->prepare(
            "SELECT text_after FROM shared_graph_operations
             WHERE document_id = ? AND revision = ?"
        );
        $baseQuery->execute([$documentId, $baseRevision]);
        $baseText = $baseQuery->fetchColumn();
        if (!is_string($baseText)) {
            throw new InvalidArgumentException('Riwayat revisi basis tidak ditemukan.');
        }
    }

    $operation = otValidateOperation(
        $body['operation'] ?? null,
        otCharLength($baseText)
    );
    $concurrentQuery = $pdo->prepare(
        "SELECT client_id, operation_json FROM shared_graph_operations
         WHERE document_id = ? AND revision > ?
         ORDER BY revision ASC"
    );
    $concurrentQuery->execute([$documentId, $baseRevision]);
    foreach ($concurrentQuery->fetchAll() as $concurrent) {
        $against = json_decode(
            $concurrent['operation_json'],
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        $operation = otTransformOperation(
            $operation,
            $against,
            strcmp($clientId, $concurrent['client_id']) < 0
        );
    }

    $currentText = (string)$document['current_text'];
    if (otInputLength($operation) !== otCharLength($currentText)) {
        throw new RuntimeException('Transformasi OT menghasilkan operasi yang tidak konsisten.');
    }
    $nextText = otApplyOperation($currentText, $operation);
    if (otCharLength($nextText) > 200000) {
        throw new InvalidArgumentException('Teks graf terlalu panjang (maksimal 200.000 karakter).');
    }

    $nextRevision = $currentRevision + 1;
    $encodedOperation = json_encode($operation, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $update = $pdo->prepare(
        "UPDATE shared_graph_documents SET current_text = ?, revision = ? WHERE document_id = ?"
    );
    $update->execute([$nextText, $nextRevision, $documentId]);
    $insert = $pdo->prepare(
        "INSERT INTO shared_graph_operations
         (document_id, revision, client_id, operation_id, operation_json, text_after)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    $insert->execute([
        $documentId,
        $nextRevision,
        $clientId,
        $operationId,
        $encodedOperation,
        $nextText,
    ]);
    $pdo->commit();

    otRespond(200, [
        'ok' => true,
        'revision' => $nextRevision,
        'text' => $nextText,
    ]);
} catch (JsonException) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    otRespond(400, ['ok' => false, 'error' => 'JSON operasi OT tidak valid.']);
} catch (InvalidArgumentException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    otRespond(400, ['ok' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Shared graph OT error: ' . $e->getMessage());
    otRespond(500, ['ok' => false, 'error' => 'Server OT gagal memproses perubahan.']);
}
