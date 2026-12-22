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
| `WEB_PORT` | `8080` | Hanya Docker Compose |
| `DB_*` | | PostgreSQL 14+. Docker Compose mengisi `DB_HOST` dan `REDIS_HOST` sendiri dan memakai nilai lainnya untuk membuat database; ekstensi `pg_trgm` dibuat oleh migrasi |
| `REDIS_HOST` | `redis` | |
| `CACHE_STORE`, `QUEUE_CONNECTION`, `SESSION_DRIVER` | `redis` | |
| `MAIL_*` | | Dibutuhkan untuk lupa kata sandi. Lokal: `log` |
| `ANTHROPIC_API_KEY` | | Kosong = fitur AI mati dengan pesan jelas, sisanya tetap jalan |
| `AI_MODEL` | `claude-opus-5-6` | Model lebih murah bisa dipakai, misalnya `claude-sonnet-5-6` |

Pengaturan yang bisa diubah tanpa deploy ada di panel admin, bukan di `.env`: batas harian AI, bobot skor kesiapan.

## Rahasia

- Simpan di pengelola rahasia penyedia hosting, bukan di repositori atau gambar Docker.
- Bila kunci API pernah masuk Git, anggap bocor: cabut dan buat baru.
