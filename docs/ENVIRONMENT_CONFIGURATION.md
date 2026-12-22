# Konfigurasi Lingkungan

Berkas: `backend/.env` untuk pengembangan, `.env` di akar repositori untuk Docker Compose. Contoh keduanya: `backend/.env.example`. Tidak pernah di-commit.

| Variabel | Contoh | Keterangan |
|---|---|---|
| `APP_NAME` | `Kisi` | Nama di email |
| `APP_ENV` | `production` | |
| `APP_KEY` | | `php artisan key:generate` |
| `APP_DEBUG` | `false` | Wajib `false` di produksi |
| `APP_URL` | `https://contoh.id` | |
| `FRONTEND_URL` | `https://contoh.id` | Tautan reset kata sandi |
| `SANCTUM_STATEFUL_DOMAINS` | `contoh.id` | Domain SPA. Salah isi = selalu 401 |
| `SESSION_DOMAIN` | `contoh.id` | Kosongkan di lokal |
| `SESSION_SECURE_COOKIE` | `true` | Wajib di produksi |
| `APP_TIMEZONE` | `Asia/Jakarta` | Batas hari untuk jatah AI, jadwal belajar, dan laporan |
| `TRUSTED_PROXIES` | `172.16.0.0/12` | Alamat proxy TLS di depan `web`. Kosong di balik proxy = semua peserta terbaca satu IP dan ikut kena batas percobaan masuk |
| `WEB_PORT` | `8000` | Hanya Docker Compose. Tidak diisi = 8080 |
| `DB_*` | | PostgreSQL 14+. Docker Compose mengisi `DB_HOST` dan `REDIS_HOST` sendiri dan memakai nilai lainnya untuk membuat database; ekstensi `pg_trgm` dibuat oleh migrasi |
| `REDIS_HOST` | `redis` | |
| `CACHE_STORE`, `QUEUE_CONNECTION`, `SESSION_DRIVER` | `redis` | |
| `MAIL_*` | | Dibutuhkan untuk lupa kata sandi. Lokal: `log` |
| `GROQ_API_KEY` | | Dibuat di <https://console.groq.com/keys>. Kosong = fitur AI mati dengan pesan jelas, sisanya tetap jalan |
| `AI_MODEL` | `openai/gpt-oss-120b` | Model Groq lain harus mendukung `json_schema` dengan `strict` dan `reasoning_effort` `low`/`medium`, misalnya `openai/gpt-oss-20b` |

Pengaturan yang bisa diubah tanpa deploy ada di panel admin, bukan di `.env`: batas harian AI, bobot skor kesiapan.

## Batas akun Groq

Akun yang dipakai saat pengujian dibatasi **100 permintaan per hari dan 8.000 token per menit** untuk seluruh peserta, bukan per orang. Satu diskusi memakai sekitar 1.000 token, 10 soal baru sekitar 5.000. Batas akun Anda ada di <https://console.groq.com/settings/limits>. Bila batas per menit habis, permintaan dicoba sekali lagi setelah jeda yang diminta Groq (paling lama 15 detik); setelah itu peserta melihat "Layanan AI sedang tidak tersedia". Naikkan paket Groq sebelum dibuka untuk umum.

## Rahasia

- Simpan di pengelola rahasia penyedia hosting, bukan di repositori atau gambar Docker.
- Bila kunci API pernah masuk Git, anggap bocor: cabut dan buat baru.
