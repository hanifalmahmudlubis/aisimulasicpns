# Panduan Pengembangan

## Prasyarat

PHP 8.3 (`pdo_pgsql`, `redis`, `mbstring`, `gd`, `zip`), Composer 2, Node 22, PostgreSQL 14+, Redis 7. Atau hanya Docker.

## Menjalankan

```bash
createdb cpns && createdb cpns_test
```
```bash
cd backend && cp .env.example .env && composer install && php artisan key:generate && php artisan migrate --seed && php artisan storage:link
```
```bash
composer dev
```
```bash
cd frontend && npm install && npm run dev
```

`composer dev` menjalankan server API, worker antrean, dan scheduler sekaligus. Buka <http://localhost:5173>. Vite meneruskan `/api`, `/sanctum`, dan `/storage` ke port 8000, sehingga cookie bekerja tanpa CORS.

Akun contoh hanya dibuat saat `APP_ENV=local`:

| Email | Kata sandi | Peran |
|---|---|---|
| `admin@contoh.test` | `password` | Admin |
| `editor@contoh.test` | `password` | Editor |
| `peninjau@contoh.test` | `password` | Peninjau |
| `peserta@contoh.test` | `password` | Peserta |

## Pemeriksaan sebelum commit

```bash
cd backend && vendor/bin/pint && php artisan test
```
```bash
cd frontend && npm run typecheck && npm test && npm run build
```

Tes backend memakai database `cpns_test`.

## Konvensi

- Controller tipis. Aturan bisnis di Service, dengan tes.
- Kesalahan yang perlu dibedakan klien memakai `ApiException::make('kode', status)`.
- Query daftar wajib berhalaman dan memuat relasinya (`with`). `Model::shouldBeStrict()` aktif di luar produksi, sehingga N+1 langsung melempar galat.
- Data server di frontend lewat TanStack Query. Tidak ada salinan di state global.
- Commit: `feat:`, `fix:`, `docs:`, `test:`, `refactor:`.

## Menambah soal bawaan

Satu berkas PHP per submateri di `database/seeders/data/` (pola 2026) dan `database/seeders/data/<tahun>/` (pola tahun lain). `php artisan db:seed` aman diulang: soal yang sudah ada dilewati. Untuk TWK dan TIU **opsi pertama adalah kunci**; untuk TKP opsi ditulis urut bobot 5, 4, 3, 2, 1. Urutan diacak saat seeding dan sekali lagi saat ujian, jadi pembahasan tidak boleh menyebut huruf opsi.
