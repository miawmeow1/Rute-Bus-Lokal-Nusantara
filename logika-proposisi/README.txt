LOGIKA PROPOSISI - Aplikasi Web PHP (Laragon)

CARA MENJALANKAN
1. Salin folder "logika-proposisi" ke  C:\laragon\www\
2. Klik Start All di Laragon (cukup Apache/PHP, MySQL tidak dipakai).
3. Buka  http://localhost/logika-proposisi/
   (atau  http://logika-proposisi.test  bila Auto Virtual Hosts aktif)

Butuh PHP 8.0 ke atas.

STRUKTUR
index.php          kerangka halaman + menu
logika.php         mesin logika (parser, evaluasi, tabel kebenaran)
halaman/           isi tiap menu
assets/style.css   tampilan

MENU BARU: Diagram Graf Dijkstra (halaman/graf.php)
Isi sisi graf, mis. A-B:4, lalu lihat diagram SVG, jalur terpendek, dan animasi langkah demi langkah.