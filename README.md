# Rute-Bus-Lokal-Nusantara

Aplikasi berbasis web menggunakan **PHP** dan **SQL** untuk sistem pencarian rute bus lokal di Nusantara, dilengkapi dengan beberapa modul kecerdasan buatan dan pemrosesan bahasa alami seperti algoritma Dijkstra, logika proposisi, NLP, chatbot (*BusBot*), serta demo *machine learning*.

---

## Fitur & Modul

- **Rute Bus Lokal (`rute-bus-lokal/`)** — Modul utama pengelolaan dan pencarian rute bus lokal.
- **Algoritma Dijkstra (`dijkstra/`)** — Implementasi pencarian jalur terpendek antar titik/halte.
- **BusBot (`busbot/`)** — Modul chatbot/asisten informasi rute bus.
- **Logika Proposisi (`logika-proposisi/`)** — Implementasi aturan berbasis logika proposisi.
- **NLP (`nlp-p12/`)** — Modul *Natural Language Processing* (Pertemuan 12).
- **ID NLP Resources (`id-nlp-resources/`)** — Kumpulan sumber daya pendukung NLP bahasa Indonesia.
- **Demo Machine Learning (`p07-demo-ml.php`)** — Halaman demo penerapan *machine learning* (Pertemuan 7).
- **Shared (`shared/`)** — File atau utilitas bersama yang digunakan oleh berbagai modul.

---

## Struktur Direktori

```text
Rute-Bus-Lokal-Nusantara/
├── busbot/               # Modul chatbot bus
├── dijkstra/             # Implementasi algoritma Dijkstra
├── id-nlp-resources/     # Resource NLP bahasa Indonesia
├── logika-proposisi/     # Modul logika proposisi
├── nlp-p12/              # Modul NLP (Pertemuan 12)
├── rute-bus-lokal/       # Modul utama rute bus lokal
├── shared/               # Aset/utilitas bersama
├── index.php             # Halaman utama aplikasi
├── library.sql           # Skrip basis data SQL
├── p07-demo-ml.php       # Demo Machine Learning (Pertemuan 7)
└── README.md             # Dokumentasi repositori
