CREATE DATABASE IF NOT EXISTS db_rute_nusantara
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE db_rute_nusantara;

CREATE TABLE IF NOT EXISTS rute_bus (
  id INT AUTO_INCREMENT PRIMARY KEY,
  asal VARCHAR(80) NOT NULL,
  tujuan VARCHAR(80) NOT NULL,
  jarak FLOAT NOT NULL,
  UNIQUE KEY rute_unik (asal, tujuan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO rute_bus (asal, tujuan, jarak) VALUES
  ('Surabaya', 'Gresik', 35),
  ('Surabaya', 'Lamongan', 50),
  ('Surabaya', 'Semarang', 250),
  ('Gresik', 'Tuban', 90),
  ('Lamongan', 'Tuban', 60),
  ('Tuban', 'Semarang', 160),
  ('Semarang', 'Tegal', 130),
  ('Semarang', 'Bandung', 340),
  ('Tegal', 'Cirebon', 70),
  ('Cirebon', 'Jakarta', 220),
  ('Bandung', 'Jakarta', 150);

CREATE TABLE IF NOT EXISTS bus_intents (
  id INT AUTO_INCREMENT PRIMARY KEY,
  intent VARCHAR(50) NOT NULL,
  contoh TEXT NOT NULL,
  jawaban TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO bus_intents (intent, contoh, jawaban) VALUES
  ('greeting', 'halo hai selamat pagi', 'Halo! Saya BusBot, asisten rute bus Nusantara.'),
  ('route', 'rute surabaya jakarta', 'Saya dapat menghitung jalur terpendek antar terminal.'),
  ('route', 'cari jalur bus kota', 'Saya dapat menghitung jalur terpendek antar terminal.'),
  ('list_terminal', 'daftar terminal kota tersedia', 'Berikut terminal yang tersedia pada jaringan bus.'),
  ('list_terminal', 'kota apa saja', 'Berikut terminal yang tersedia pada jaringan bus.'),
  ('list_terminal', 'daftar kota rute bus', 'Berikut terminal yang tersedia pada jaringan bus.'),
  ('distance', 'berapa jarak rute perjalanan', 'Jarak dihitung dari akumulasi bobot sisi antar terminal.'),
  ('distance', 'jarak surabaya semarang', 'Jarak dihitung dari akumulasi bobot rute terpendek.'),
  ('proposition', 'logika proposisi dijkstra', 'Keputusan Dijkstra menggunakan P AND Q pada tahap relaxation.'),
  ('proposition', 'jelaskan p q relaxation', 'Keputusan Dijkstra menggunakan P AND Q pada tahap relaxation.'),
  ('thanks', 'terima kasih', 'Sama-sama. Semoga perjalanan Anda aman dan lancar.');

CREATE TABLE IF NOT EXISTS chat_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pesan_pengguna TEXT NOT NULL,
  clean_tokens TEXT NOT NULL,
  intent VARCHAR(50) NOT NULL,
  skor FLOAT NOT NULL,
  is_fallback TINYINT(1) NOT NULL DEFAULT 0,
  sentiment VARCHAR(20) NOT NULL DEFAULT 'Netral',
  jawaban TEXT NOT NULL,
  dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
