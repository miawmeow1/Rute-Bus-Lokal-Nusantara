# Black Box Testing — BusBot

## Lingkup

Pengujian dilakukan melalui HTTP tanpa memanggil fungsi internal. Endpoint yang diuji:

```text
POST http://localhost/busbot/api_chat.php
Content-Type: application/json
Body: {"message":"..."}
```

Prasyarat: Apache dan MySQL Laragon aktif, serta database `db_rute_nusantara` dapat diakses.
Setiap permintaan API juga menambahkan satu catatan ke tabel `chat_logs`.

## Skenario dan hasil

| ID | Input | Hasil yang diharapkan | Hasil aktual |
|---|---|---|---|
| BB-01 | `{"message":""}` | `intent=fallback`, skor 0, bot meminta pertanyaan rute bus, payload tetap berisi `nlp_p12` | **Lulus** — fallback dan pipeline P12 sama-sama terbentuk |
| BB-02 | `{"message":"rute Surabaya Jakarta"}` | `entity_route_lookup`; rute terpendek Surabaya–Semarang–Tegal–Cirebon–Jakarta, 670 km | **Lulus** — skor 1, rute dan jarak sesuai |
| BB-03 | `{"message":"brp jarak sby ke smg"}` | Alias gaul dikenali sebagai Surabaya–Semarang; jarak 250 km | **Lulus** — entitas dan jarak sesuai |
| BB-04 | `{"message":"tarif Bandung Jakarta"}` | Rute 150 km dan estimasi tarif Rp 97.500 (Rp 650/km) | **Lulus** — tarif dan asumsi ditampilkan |
| BB-05 | `{"message":"daftar kota rute bus"}` | Intent `list_terminal` dan daftar kota dari data rute | **Lulus** — 9 kota ditampilkan |
| BB-06 | `{"message":"jelaskan logika proposisi dijkstra"}` | Intent `proposition`; penjelasan kondisi P ∧ Q | **Lulus** — sesuai |
| BB-07 | `{"message":"xyzzy qwerty 987"}` | Intent `fallback` dan contoh pertanyaan yang didukung | **Lulus** — sesuai |
| BB-08 | Body JSON tidak valid: `{bad json` | Endpoint mengembalikan JSON kesalahan yang konsisten, bukan halaman HTML atau fatal error | **Diperbarui** — HTTP 400 dan pesan "Format JSON tidak valid" |
| BB-09 | `{"message":"brp jarak sby ke smg"}` | Respons rute tetap tersedia dan memuat `nlp_p12.preprocessing`, `similarity`, `sentiment`, dan `pos_tags` | **Lulus** — jarak 250 km, token P12 mengenali Surabaya/Semarang |
| BB-10 | `{"message":"Bus telat, kursi tidak nyaman, dan tarif mahal"}` | P12 memberi sentimen negatif dalam payload; bot mengakui ulasan dan tetap meminta kota hanya untuk estimasi tarif | **Lulus** — sentimen Negatif, skor -7, balasan selaras dengan ulasan |

Respons kini menyertakan properti `nlp_p12` di samping properti BusBot yang sudah ada:

```json
{
  "intent": "entity_route_lookup",
  "entities": ["Surabaya", "Semarang"],
  "nlp_p12": {
    "preprocessing": {
      "stemmed": ["berapa", "jarak", "surabaya", "semarang"]
    },
    "similarity": {
      "pattern": "jarak surabaya semarang",
      "jaccard": 0.75,
      "intersection": ["jarak", "surabaya", "semarang"]
    },
    "sentiment": {
      "skor": 0,
      "label": "Netral",
      "rincian": []
    },
    "pos_tags": {
      "berapa": "UMUM",
      "jarak": "NOMINA",
      "surabaya": "UMUM",
      "semarang": "UMUM"
    }
  }
}
```

## Catatan

- Kasus tarif menguji estimasi, bukan harga resmi operator.
- BB-08 mendokumentasikan perilaku saat ini: JSON yang tidak valid dikembalikan sebagai HTTP 400.
- Pengujian ini tidak mematikan database; jalur kegagalan koneksi MySQL belum diuji.
- Inferensi intent memakai threshold Jaccard 0.30. Di bawah nilai tersebut, respons menjadi fallback.
- Log chat menyimpan `clean_tokens`, `is_fallback`, dan `sentiment` sebagai metadata audit.
