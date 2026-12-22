# Panduan Deployment

## Bentuk

Satu server dengan Docker Compose sudah cukup untuk awal: `web` (Nginx + SPA), `app` (PHP-FPM), `worker`, `scheduler`, `postgres`, `redis`.

> `worker` dan `scheduler` **wajib** jalan. Tanpa scheduler, ujian yang ditinggalkan tidak ditutup sampai pesertanya kembali. Tanpa worker, impor dan pembuatan soal AI tidak pernah selesai.

## Rilis pertama

1. Isi `backend/.env` sesuai [ENVIRONMENT_CONFIGURATION](ENVIRONMENT_CONFIGURATION.md).
2. Bangun dan jalankan:
```bash
docker compose up -d --build
```
3. Siapkan database:
```bash
docker compose exec app php artisan migrate --force --seed
```
4. Buat admin pertama (akun contoh tidak dibuat di produksi):
```bash
docker compose exec app php artisan user:make-admin email@anda.id
```
5. Pasang TLS di depan `web` (Caddy, Traefik, atau load balancer penyedia).

## Rilis berikutnya

```bash
git pull && docker compose build && docker compose run --rm app php artisan migrate --force && docker compose up -d
```

Migrasi harus kompatibel dengan versi kode sebelumnya: tambah kolom dulu, hapus di rilis berikutnya. Hindari rilis pada jam ramai ujian.

## Mundur

```bash
git checkout <tag-sebelumnya> && docker compose up -d --build
```

Database tidak dimundurkan otomatis. Pulihkan dari cadangan hanya bila data rusak.

## Cadangan

```bash
docker compose exec -T postgres pg_dump -U cpns -Fc cpns > cpns-$(date +%F).dump
```

Jadwalkan harian, simpan di luar server, dan **coba pulihkan sebulan sekali**. Cadangkan juga volume `storage` (gambar soal).

## Daftar periksa produksi

- [ ] `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, HTTPS aktif
- [ ] Kata sandi database dan Redis bukan bawaan; port-nya tidak terbuka ke internet
- [ ] SMTP teruji dengan alur lupa kata sandi
- [ ] Batas belanja di akun penyedia AI
- [ ] Cadangan pertama sudah dipulihkan di tempat lain
- [ ] Bank soal ditinjau manusia
- [ ] Uji beban simpan jawaban pada server yang sama
- [ ] Pemantauan `/up`, antrean gagal, dan ruang disk
