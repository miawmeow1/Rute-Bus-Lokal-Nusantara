<?php
declare(strict_types=1);

$host = '127.0.0.1';
$dbname = 'db_rute_nusantara'; // Nama database di phpMyAdmin Laragon
$username = 'root';
$password = ''; // Default Laragon biasanya kosong

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    // Buat database otomatis jika belum ada
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$dbname`");

} catch (PDOException $e) {
    die("<div style='color:red; font-family:sans-serif;'>❌ Koneksi Database Gagal: " . htmlspecialchars($e->getMessage()) . " (Pastikan Laragon MySQL sudah Start!)</div>");
}