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
        asal VARCHAR(50) NOT NULL,
        tujuan VARCHAR(50) NOT NULL,
        jarak FLOAT NOT NULL
    )");

    $stmt = $pdo->query("SELECT COUNT(*) FROM rute_bus");
    if ((int)$stmt->fetchColumn() === 0) {
        $dataDefault = [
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
            ['Bandung', 'Jakarta', 150]
        ];
        $ins = $pdo->prepare("INSERT INTO rute_bus (asal, tujuan, jarak) VALUES (?, ?, ?)");
        foreach ($dataDefault as $row) { $ins->execute($row); }
    }
} catch (PDOException $e) {
    die("❌ Error DB Laragon: " . htmlspecialchars($e->getMessage()));
}

function ambilGrafDariDB(PDO $pdo): array {
    $stmt = $pdo->query("SELECT asal, tujuan, jarak FROM rute_bus");
    $edges = []; $nodes = [];
    while ($row = $stmt->fetch()) {
        $edges[] = ['a' => $row['asal'], 'b' => $row['tujuan'], 'w' => (float)$row['jarak']];
        $nodes[$row['asal']] = true; $nodes[$row['tujuan']] = true;
    }
    $nodes = array_keys($nodes); sort($nodes);
    return [$nodes, $edges];
}