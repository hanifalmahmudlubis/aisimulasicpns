# Rencana Implementasi: 5 Tahap

**Tujuan:** platform simulasi SKD CPNS yang berjalan utuh dari pendaftaran sampai diskusi AI setelah tes.
**Acuan:** [PRD](PRD.md), [ARCHITECTURE](ARCHITECTURE.md), [DATABASE_DESIGN](DATABASE_DESIGN.md), [API_DOCUMENTATION](API_DOCUMENTATION.md), [DESIGN_SYSTEM](DESIGN_SYSTEM.md).

Status: ⬜ belum, 🔄 berjalan, ✅ selesai dan terverifikasi.

| Tahap | Hasil yang bisa dicoba | Status |
|---|---|---|
| 1. Fondasi | Daftar, masuk, lihat katalog. Skema database lengkap | ✅ |
| 2. Mesin ujian dan bank soal | Mengerjakan simulasi 110 soal sampai keluar nilai | ✅ |
| 3. Hasil, analitik, dan AI | Pembahasan, kelemahan, kesiapan, rencana belajar, diskusi AI | ✅ kecuali panggilan ke AI sungguhan, belum dicoba karena belum ada kunci API |
| 4. Panel admin | Mengelola seluruh isi platform tanpa menyentuh database | ✅ |
| 5. Mutu dan rilis | Tes, audit keamanan dan tampilan, Docker, dokumen sesuai kode | ✅ |

## Batasan umum

- PHP 8.3, Laravel 13, PostgreSQL 16, Redis 7, React 19, TypeScript *strict*, Tailwind 4.
- Tidak ada angka aturan ujian di kode; semuanya dari database.
- Kunci dan pembahasan tidak pernah keluar sebelum sesi selesai (kecuali umpan balik mode latihan).
- Teks antarmuka bahasa Indonesia; kode dan nama tabel bahasa Inggris.
- Setiap tahap ditutup dengan tes hijau dan satu commit atau lebih.

## Pembagian kerja paralel

Kontrak API dan skema dibekukan di tahap 1. Setelah itu berkas tiap jalur tidak saling bersinggungan, jadi bisa dikerjakan bersamaan.

```mermaid
flowchart LR
  T1[Tahap 1<br/>Fondasi + kontrak] --> E[Mesin ujian, analitik, AI]
  T1 --> Q1[Bank soal TWK]
  T1 --> Q2[Bank soal TIU + gambar]
  T1 --> Q3[Bank soal TKP]
  T1 --> BA[API admin]
  T1 --> FA[Layar admin]
  E --> FU[Layar peserta]
  Q1 & Q2 & Q3 & BA & FA & FU --> T5[Tahap 5<br/>Mutu]
```

---

## Tahap 1: Fondasi

**Tujuan.** Kerangka yang menetapkan semua kontrak.

| | |
|---|---|
| Fitur | FR-01, FR-02, FR-03, katalog publik |
| Berkas | `backend/database/migrations/*`, `backend/app/{Enums,Models,Policies}`, `AuthController`, `ProfileController`, `CatalogController`, `database/seeders/{Role,Catalog}Seeder`; `frontend/src/{lib,components/ui,app}`, halaman auth |
| Dependensi baru | `laravel/sanctum`, `spatie/laravel-permission`, `anthropic-ai/sdk`, `openspout/openspout`, `dedoc/scramble` (dev) |
| Database | Seluruh migrasi |
| Tes | Daftar, masuk, salah sandi 5×, akun ditangguhkan, `role` diabaikan dari `PATCH /me`, reset sandi |

**Diterima bila:** `migrate:fresh --seed` berhasil di database kosong; peserta bisa daftar dan masuk lewat peramban; akun ditangguhkan mendapat 403.

## Tahap 2: Mesin ujian dan bank soal

**Tujuan.** Ujian yang tidak kehilangan jawaban dan nilainya benar.

| | |
|---|---|
| Fitur | FR-20 s.d. FR-25, FR-30, bank soal |
| Berkas | `app/Services/Exam/{StartSession,SaveAnswer,PauseSession,FinishSession}`, `ExamSessionController`, `Console/FinishExpiredSessions`, `database/seeders/data/*`, `Support/FigureSvg`; `frontend/src/features/{catalog,exam,practice}` |
| Bergantung pada | Tahap 1 |
| Tes | Nilai per metode; kebocoran kunci; simpan terbalik; simpan setelah waktu habis; jeda ditolak di mode tekanan; jeda menggeser `ends_at`; sesi orang lain; kumpul ganda paralel; mulai ganda paralel; integritas data soal |

**Diterima bila:** 110 soal selesai dikerjakan di peramban; refresh di tengah ujian tidak menghilangkan apa pun; bank soal cukup untuk dua simulasi tanpa soal berulang.

Bank soal minimum untuk dua simulasi:

| Subtes | Per simulasi | Bank |
|---|---:|---:|
| TWK | 5 submateri × 6 | 60 |
| TIU | silogisme 4, induktif 4, analitis 4, berhitung 4, deret 4, perbandingan 3, cerita 4, serial 3, analogi 2, matriks 3 | 70 |
| TKP | layanan 8, jejaring 8, sosbud 7, TIK 7, profesional 8, anti radikal 7 | 90 |

Ditambah satu simulasi penuh (110 soal) untuk masing-masing pola 2021, 2023, dan 2024.

## Tahap 3: Hasil, analitik, dan AI

**Tujuan.** Mengubah nilai menjadi langkah belajar.

| | |
|---|---|
| Fitur | FR-31 s.d. FR-34, FR-40 s.d. FR-43, FR-45 |
| Berkas | `app/Services/Analytics/{Mastery,Readiness,Leaderboard}`, `app/Services/Ai/{AiClient,QuestionTutor,ResultInsight,StudyPlanner,QuestionGenerator}`, `Jobs/GenerateQuestions`; `frontend/src/features/{result,review,analytics,study-plan,leaderboard,history}` |
| Bergantung pada | Tahap 2 |
| Tes | Gerbang AI: sesi berjalan, ujian lain aktif, soal sama di latihan lain, sesi orang lain, batas harian; jadwal tidak keluar rentang; keluaran AI cacat ditolak; kesiapan dibatasi 60 |

**Diterima bila:** semua cabang gerbang AI teruji; rencana belajar tetap terbentuk tanpa kunci API.

## Tahap 4: Panel admin

**Tujuan.** Pengelola bekerja mandiri.

| | |
|---|---|
| Fitur | FR-10 s.d. FR-14, FR-44, FR-50, FR-51 |
| Berkas | `app/Http/Controllers/Api/Admin/*`, `app/Services/Questions/*`, `Jobs/ImportQuestions`; `frontend/src/features/admin/*` |
| Bergantung pada | Tahap 1 (paralel dengan 2 dan 3) |
| Tes | Matriks izin tiap peran; alur status; versi baru untuk soal terpakai; impor sebagian gagal; SVG ditolak; audit tercatat; paket kurang stok tidak bisa terbit |

**Diterima bila:** 16 halaman admin berfungsi dengan data nyata, dan editor tidak bisa menerbitkan soal.

## Tahap 5: Mutu dan rilis

| | |
|---|---|
| Pekerjaan | Tes penuh, uji peramban di ponsel dan desktop, audit keamanan, audit tampilan, Docker Compose, uji beban ringan simpan jawaban, sinkronisasi dokumen |
| Berkas | `docker-compose.yml`, `backend/Dockerfile`, `frontend/Dockerfile`, `docs/*` |

**Diterima bila:** semua tes hijau, temuan audit tingkat tinggi sudah diperbaiki, dan masalah yang tersisa ditulis di README.

## Fokus tinjauan

Masukan yang paling mungkin mengganggu pengguna nyata, masing-masing dipasangkan dengan tes di tahapnya:

1. Koneksi putus tepat saat menekan "Kumpulkan". Klien mengirim ulang, hasil tetap satu. (Tahap 2)
2. Peramban ditutup sampai waktu habis. Scheduler menilai jawaban yang tersimpan. (Tahap 2)
3. Tanggal ujian besok atau hari ini saat membuat rencana belajar. (Tahap 3)
4. Excel dengan baris kosong di tengah, angka di kolom teks, dan kunci huruf kecil. (Tahap 4)
5. Admin mengubah durasi paket saat ada yang sedang ujian. Sesi berjalan tidak berubah. (Tahap 4)

## Setelah rilis ini

Verifikasi email dan masuk Google, jawaban AI mengalir, SKB per jabatan, langganan, mode gelap, CI di GitHub Actions.
