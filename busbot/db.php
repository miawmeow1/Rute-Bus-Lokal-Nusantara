<?php
declare(strict_types=1);

$host = '127.0.0.1';
$dbname = 'db_rute_nusantara';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$dbname`");

    $pdo->exec("CREATE TABLE IF NOT EXISTS rute_bus (
        id INT AUTO_INCREMENT PRIMARY KEY,
        asal VARCHAR(80) NOT NULL,
        tujuan VARCHAR(80) NOT NULL,
        jarak FLOAT NOT NULL,
        UNIQUE KEY rute_unik (asal, tujuan)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS bus_intents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        intent VARCHAR(50) NOT NULL,
        contoh TEXT NOT NULL,
        jawaban TEXT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS chat_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        pesan_pengguna TEXT NOT NULL,
        clean_tokens TEXT NOT NULL,
        intent VARCHAR(50) NOT NULL,
        skor FLOAT NOT NULL,
        is_fallback TINYINT(1) NOT NULL DEFAULT 0,
        sentiment VARCHAR(20) NOT NULL DEFAULT 'Netral',
        jawaban TEXT NOT NULL,
        dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $existingLogColumns = $pdo->query(
        "SELECT COLUMN_NAME FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = '$dbname' AND TABLE_NAME = 'chat_logs'"
    )->fetchAll(PDO::FETCH_COLUMN);
    $existingLogColumns = array_fill_keys($existingLogColumns, true);
    if (!isset($existingLogColumns['clean_tokens'])) {
        $pdo->exec("ALTER TABLE chat_logs ADD COLUMN clean_tokens TEXT NOT NULL AFTER pesan_pengguna");
    }
    if (!isset($existingLogColumns['is_fallback'])) {
        $pdo->exec("ALTER TABLE chat_logs ADD COLUMN is_fallback TINYINT(1) NOT NULL DEFAULT 0 AFTER skor");
    }
    if (!isset($existingLogColumns['sentiment'])) {
        $pdo->exec("ALTER TABLE chat_logs ADD COLUMN sentiment VARCHAR(20) NOT NULL DEFAULT 'Netral' AFTER is_fallback");
    }

    $ruteDefault = [
        ['Surabaya', 'Gresik', 35],
        ['Surabaya', 'Lamongan', 50],
        ['Surabaya', 'Semarang', 250],
        ['Gresik', 'Tuban', 90],
        ['Lamongan', 'Tuban', 60],
        ['Tuban', 'Semarang', 160],
        ['Semarang', 'Tegal', 130],
        ['Semarang', 'Bandung', 340],
        ['Tegal', 'Cirebon', 70],
        ['Cirebon', 'Jakarta', 220],
        ['Bandung', 'Jakarta', 150],
    ];
    $insertRoute = $pdo->prepare(
        "INSERT INTO rute_bus (asal, tujuan, jarak)
         SELECT ?, ?, ? WHERE NOT EXISTS (
             SELECT 1 FROM rute_bus WHERE asal = ? AND tujuan = ?
         )"
    );
    foreach ($ruteDefault as $route) {
        $insertRoute->execute([$route[0], $route[1], $route[2], $route[0], $route[1]]);
    }

    $seedIntents = [
        ['greeting', 'halo hai selamat pagi', 'Halo! Saya BusBot, asisten rute bus Nusantara.'],
        ['route', 'rute surabaya jakarta', 'Saya dapat menghitung jalur terpendek antar terminal.'],
        ['route', 'cari jalur bus kota', 'Saya dapat menghitung jalur terpendek antar terminal.'],
        ['list_terminal', 'daftar terminal kota tersedia', 'Berikut terminal yang tersedia pada jaringan bus.'],
        ['list_terminal', 'kota apa saja', 'Berikut terminal yang tersedia pada jaringan bus.'],
        ['list_terminal', 'daftar kota rute bus', 'Berikut terminal yang tersedia pada jaringan bus.'],
        ['distance', 'berapa jarak rute perjalanan', 'Jarak dihitung dari akumulasi bobot sisi antar terminal.'],
        ['distance', 'jarak surabaya semarang', 'Jarak dihitung dari akumulasi bobot rute terpendek.'],
        ['proposition', 'logika proposisi dijkstra', 'Keputusan Dijkstra menggunakan P AND Q pada tahap relaxation.'],
        ['proposition', 'jelaskan p q relaxation', 'Keputusan Dijkstra menggunakan P AND Q pada tahap relaxation.'],
        ['thanks', 'terima kasih', 'Sama-sama. Semoga perjalanan Anda aman dan lancar.'],
    ];
    $insertIntent = $pdo->prepare(
        "INSERT INTO bus_intents (intent, contoh, jawaban)
         SELECT ?, ?, ? WHERE NOT EXISTS (
             SELECT 1 FROM bus_intents WHERE intent = ? AND contoh = ?
         )"
    );
    foreach ($seedIntents as [$intent, $example, $answer]) {
        $insertIntent->execute([$intent, $example, $answer, $intent, $example]);
    }
} catch (PDOException $e) {
    error_log('BusBot database initialization failed: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json');
    die(json_encode([
        'ok' => false,
        'answer' => 'Database gagal terhubung. Pastikan MySQL Laragon sudah dijalankan.',
    ], JSON_UNESCAPED_UNICODE));
}
