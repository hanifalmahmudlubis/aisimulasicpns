# Struktur Proyek

```
.
├── backend/                     API Laravel 13
│   ├── app/
│   │   ├── Console/Commands/    Penutup ujian kedaluwarsa
│   │   ├── Enums/               Status, mode, metode penilaian
│   │   ├── Exceptions/          ApiException: kode kesalahan yang dibaca klien
│   │   ├── Http/
│   │   │   ├── Controllers/Api/        Endpoint peserta
│   │   │   ├── Controllers/Api/Admin/  Endpoint pengelola
│   │   │   ├── Requests/               Validasi yang dipakai lebih dari satu tempat atau panjang
│   │   │   └── Resources/              Bentuk JSON. Attempt dan Review sengaja terpisah
│   │   ├── Jobs/                Impor Excel, pembuatan soal AI
│   │   ├── Models/
│   │   ├── Notifications/
│   │   ├── Policies/            Kepemilikan
│   │   └── Services/
│   │       ├── Exam/            Mulai, simpan, jeda, selesai
│   │       ├── Analytics/       Penguasaan, kesiapan, peringkat
│   │       ├── Ai/              Satu-satunya tempat yang mengenal penyedia AI
│   │       └── Questions/       Simpan, versi, duplikat, impor
│   ├── config/cpns.php          Nilai bawaan pengaturan
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/data/        Bank soal 2026: satu berkas per submateri
│   │       └── <tahun>/         Bank soal menurut kisi-kisi tahun sebelumnya
│   ├── docker/                  Pengaturan PHP dan skrip mulai kontainer
│   ├── routes/api.php
│   └── tests/{Feature,Unit}/
├── frontend/                    SPA React; docker/nginx.conf menyajikan SPA dan meneruskan API
│   └── src/
│       ├── app/                 Router, penyedia, kerangka halaman
│       ├── components/ui/       shadcn/ui
│       ├── components/          Komponen bersama (petak jawaban, grafik, status)
│       ├── features/            Satu folder per fitur: halaman, komponen, hook
│       │   └── admin/
│       ├── lib/                 Klien API, tipe, format, merek
│       └── styles/              Token desain
├── docs/
└── docker-compose.yml
```

## Tempat menaruh kode baru

| Yang ditambah | Tempat |
|---|---|
| Aturan bisnis | `app/Services/<modul>`, dengan tes |
| CRUD tanpa aturan | Langsung di controller |
| Kemampuan admin baru | Izin di `RoleSeeder`, rute di grup `can:` |
| Panggilan AI baru | Kelas di `Services/Ai` yang memakai `AiClient` |
| Halaman | `features/<fitur>/<Nama>Page.tsx` dan satu baris di `app/router.tsx` |
| Komponen dipakai ≥ 2 fitur | Pindahkan ke `components/` |
| Soal bawaan | `database/seeders/data/` |
