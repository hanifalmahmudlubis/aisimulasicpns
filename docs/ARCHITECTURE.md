# Arsitektur

## 1. Bentuk sistem

**Monolit modular**: satu API Laravel, satu SPA React, satu PostgreSQL, satu Redis.

```mermaid
flowchart LR
  B[Peramban<br/>React SPA] -->|HTTPS, cookie sesi + CSRF| N[Nginx]
  N -->|/| S[Berkas statis SPA]
  N -->|/api, /sanctum, /storage| A[Laravel API]
  A --> P[(PostgreSQL)]
  A --> R[(Redis<br/>cache, sesi, antrean)]
  W[Queue worker] --> R
  W --> P
  C[Scheduler<br/>tiap menit] --> F[Tutup ujian<br/>yang habis waktu] --> P
  A -->|diskusi, analisis, rencana| L[Claude API]
  W -->|buat soal| L
```

| Pilihan lain | Alasan ditolak |
|---|---|
| Microservices | Ujian, soal, dan hasil harus konsisten dalam satu transaksi. Memecahnya menukar `BEGIN…COMMIT` dengan saga tanpa manfaat pada skala ini |
| Inertia | Spesifikasi meminta REST API, dan API membuka jalan untuk aplikasi seluler |
| Token API di `localStorage` | Bisa dicuri lewat XSS. Sanctum mode SPA memakai cookie `HttpOnly` dan CSRF |
| WebSocket untuk timer | Timer cukup dihitung dari `ends_at` milik server |

**Kapan ditinjau ulang:** bila simpan jawaban melewati p95 300 ms pada uji beban, langkah pertama adalah menambah worker PHP dan replika baca, bukan memecah layanan.

## 2. Modul

| Modul | Tanggung jawab | Kode utama |
|---|---|---|
| Autentikasi & otorisasi | Masuk, RBAC, status akun | `AuthController`, `Policies`, `spatie/laravel-permission` |
| Pengguna | Profil, peran, penangguhan | `Admin/UserController` |
| Bank soal | Soal, versi, status, duplikat, impor | `Services/Questions` |
| Kategori & paket | Jenis ujian, subtes, submateri, paket, ambang batas | `Admin/CategoryController`, `Admin/ExamPackageController` |
| Mesin ujian | Mulai, simpan, jeda, kumpul, kedaluwarsa | `Services/Exam` |
| Penilaian | Hitung nilai, bekukan hasil | `Services/Exam/FinishSession` |
| Hasil & analitik | Penguasaan, kelemahan, kesiapan, peringkat | `Services/Analytics` |
| AI | Diskusi, analisis, rencana, generator | `Services/Ai` |
| Notifikasi | Notifikasi dalam aplikasi | `Notifications` |
| Administrasi | Dasbor, laporan, pengaturan, audit | `Controllers/Api/Admin` |

```
Request (validasi) → Controller (tipis) → Service (aturan bisnis, transaksi) → Model
                                                    ↓
                                      Resource (bentuk JSON) → Response
```

- **Service** hanya dibuat bila ada aturan bisnis. CRUD sederhana langsung dari controller ke model.
- **Repository tidak dipakai.** Eloquent sudah menjadi lapisan akses data; membungkusnya hanya menambah berkas.
- **Policy** untuk kepemilikan (sesi, rencana belajar). **Permission** untuk kemampuan admin.

## 3. Alur ujian

```mermaid
stateDiagram-v2
  [*] --> in_progress: mulai
  in_progress --> paused: jeda (simulasi)
  paused --> in_progress: lanjut, ends_at digeser
  in_progress --> finished: kumpulkan
  in_progress --> finished: waktu habis
  paused --> finished: kumpulkan
  finished --> [*]
```

```mermaid
sequenceDiagram
  participant U as Peramban
  participant A as API
  participant D as PostgreSQL
  U->>A: POST /exam-sessions
  A->>D: BEGIN, pilih soal, bekukan konfigurasi, buat 110 baris jawaban, COMMIT
  A-->>U: soal tanpa kunci + ends_at + server_time
  loop tiap jawaban
    U->>U: simpan ke antrean lokal, revision + 1
    U->>A: PUT /answers/{posisi}
    A->>D: kunci sesi, cek waktu, tulis bila revision lebih baru
    A-->>U: tersimpan
  end
  alt dikumpulkan
    U->>A: POST /submit
  else waktu habis
    A->>A: scheduler tiap menit, atau permintaan berikutnya
  end
  A->>D: BEGIN, kunci sesi, nilai, simpan hasil, COMMIT
```

### Keputusan penting

1. **Konfigurasi dibekukan saat mulai** (`exam_sessions.config`). Perubahan ambang batas tahun depan tidak mengubah hasil tahun ini.
2. **Baris jawaban dibuat di depan**, lengkap dengan urutan soal dan opsi. Refresh selalu menampilkan urutan yang sama, dan soal kosong tetap terhitung.
3. **`revision` dari klien.** Dua permintaan simpan bisa tiba terbalik. Server hanya menerima yang lebih baru.
4. **Kunci baris sesi (`FOR UPDATE`)** di simpan dan kumpul. Jawaban yang datang tepat saat pengumpulan masuk hitungan atau ditolak, tidak pernah setengah-setengah.
5. **Kelonggaran 3 detik** setelah `ends_at` untuk latensi jaringan. Setelah itu jawaban ditolak.
6. **Satu simulasi aktif per peserta** dijaga indeks unik parsial di database, bukan hanya pemeriksaan di kode.
7. **Pemilihan soal mengutamakan yang belum pernah dikerjakan** peserta, lalu acak. Paket dengan tahun pola hanya mengambil soal tahun itu dan soal tanpa tahun.

### Kunci jawaban tidak pernah bocor

`AttemptResource` (saat ujian) dan `ReviewResource` (setelah selesai) adalah dua kelas berbeda. Bobot dan pembahasan tidak diambil dari database untuk yang pertama, jadi tidak ada yang bisa lupa disembunyikan. Tes memeriksa isi JSON mentah.

## 4. Penilaian

Setiap opsi punya `weight`. Satu aturan untuk semua subtes:

| Metode subtes | Nilai soal |
|---|---|
| `binary` (TWK, TIU) | `weight > 0` → `correct_score`; selain itu `wrong_score`; kosong → `blank_score` |
| `weighted` (TKP) | `weight` (1–5); kosong → `blank_score` |

Memenuhi ambang bila setiap subtes ≥ minimalnya **dan** total ≥ `min_total`, sejauh jalur formasi menetapkannya.

## 5. Analitik

**Penguasaan submateri.** Rasio nilai terhadap maksimum pada 40 jawaban terakhir dari sesi selesai, ditarik ke 0,5 dengan bobot 4 soal semu: `(Σ rasio + 2) / (n + 4)`. Tanpa penarikan ini, satu jawaban salah tampil sebagai "0%, sangat lemah". Submateri dianggap lemah bila `n ≥ 5` dan penguasaan di bawah target subtes (bawaan TWK 0,65; TIU 0,65; TKP 0,80). TKP memakai `bobot / 5`; karena jawaban terburuk pun bernilai 0,2, targetnya lebih tinggi.

**Skor kesiapan.** Rata-rata berbobot, tiap komponen 0–100:

| Komponen | Bobot | Rumus |
|---|---:|---|
| Akurasi | 30% | Rata-rata tiap subtes `min(1, nilai / (ambang × 1,15))` pada 3 simulasi terakhir |
| Penguasaan | 30% | Submateri yang mencapai target ÷ seluruh submateri yang masih diujikan |
| Tren | 15% | 50 + kemiringan nilai 5 simulasi terakhir (naik 5% dari maksimum per simulasi = 100) |
| Konsistensi | 15% | 100 − koefisien variasi × 400 |
| Kecepatan | 10% | Soal terjawab sebelum waktu habis |

Butuh minimal 2 simulasi. Dibatasi 60 bila simulasi terakhir belum memenuhi ambang. Bobot diatur admin. Ini **heuristik produk yang belum divalidasi** terhadap data kelulusan nyata, dan antarmuka mengatakannya.

## 6. AI

| Fitur | Pemicu | Jalan di | Bila AI mati |
|---|---|---|---|
| Diskusi soal | Peserta, setelah tes | Permintaan langsung | Pesan jelas, pembahasan tertulis tetap ada |
| Analisis hasil | Peserta, satu kali per hasil | Permintaan langsung | Statistik kelemahan tetap tampil |
| Rencana belajar | Peserta | Permintaan langsung | Jadwal tetap jadi, fokus memakai kalimat baku |
| Soal serupa, generator | Peserta, editor | Antrean | Status gagal dengan alasan |

```mermaid
flowchart TD
  Q[Permintaan diskusi soal] --> A{Sesi milik peserta<br/>dan selesai?}
  A -- tidak --> X[403]
  A -- ya --> B{Ada simulasi aktif,<br/>atau soal ini aktif<br/>di latihan lain?}
  B -- ya --> Y[423 Terkunci]
  B -- tidak --> C{Batas harian<br/>tersisa?}
  C -- tidak --> Z[429]
  C -- ya --> D[Kirim soal, kunci, pembahasan,<br/>jawaban peserta ke AI]
```

Gerbang yang sama dipakai untuk halaman pembahasan, karena kunci lama bisa dipakai menyontek di ujian yang sedang berjalan.

- Keluaran AI terstruktur **divalidasi ulang di server**: tepat 5 opsi, satu kunci atau bobot 1–5 tanpa ganda, tidak duplikat.
- Submateri bergambar tidak dibuat AI, karena keluaran teks tidak bisa mewakili soal figural.
- Pesan peserta adalah data, bukan instruksi. AI tidak punya alat atau akses database, sehingga *prompt injection* paling jauh menghasilkan jawaban ngawur untuk peserta itu sendiri.
- Tidak ada nama atau email yang dikirim ke penyedia AI.

## 7. Keamanan

| Ancaman | Penanganan |
|---|---|
| Melihat sesi orang lain (IDOR) | Policy kepemilikan, ID sesi UUID |
| Kunci bocor sebelum selesai | Resource terpisah, tes isi respons |
| Manipulasi waktu | Hanya jam server yang dipakai |
| Eskalasi peran | `role` tidak bisa diisi dari profil; hanya `users.manage` |
| XSS dari isi soal atau AI | Isi disimpan sebagai teks; React meng-escape; Markdown AI tanpa HTML mentah |
| CSRF | Cookie `SameSite=Lax` + token Sanctum |
| SQL injection | Eloquent dan binding |
| Unggahan berbahaya | Hanya PNG/JPG/WebP ≤ 2 MB, nama acak, **SVG ditolak**; Excel ≤ 5 MB dan dibaca sebagai data |
| Tebak kata sandi | 5 percobaan per menit per email+IP, 60 permintaan akun per menit per IP |
| Pengambilalihan lewat ganti email | Kata sandi saat ini wajib diisi |
| Peninjau menyetujui isi yang belum ia lihat | `version` isi soal dicek saat keputusan |
| Penyalahgunaan biaya AI | Batas harian per peserta yang juga menghitung permintaan gagal, satu permintaan pada satu waktu, throttle per menit |
| Melihat pembahasan dari akun kedua saat ujian | **Tidak dicegah.** Gerbang bekerja per akun, dan ini latihan mandiri tanpa pengawas |
| Tindakan admin tak terlacak | `audit_logs` otomatis dari event model |

## 8. Strategi pengujian

| Lapisan | Alat | Fokus |
|---|---|---|
| Unit | PHPUnit | Kesiapan, penyusun jadwal |
| Fitur | PHPUnit + PostgreSQL asli | Endpoint, otorisasi, kebocoran kunci, gerbang AI |
| Konkurensi | Proses paralel sungguhan | Pengumpulan ganda, dua kali mulai |
| Data | PHPUnit | Setiap soal bawaan: 5 opsi, 1 kunci atau bobot 1–5, pembahasan ada |
| Frontend | Vitest | Antrean simpan otomatis, timer |
| Ujung ke ujung | Playwright | Alur peserta dan admin, ponsel dan desktop |

PostgreSQL dipakai di tes karena indeks parsial, `FOR UPDATE`, dan `pg_trgm` tidak tersedia di SQLite.

## 9. Risiko

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Kunci soal bawaan salah | Kepercayaan hilang | Tes hitungan, statistik butir, tinjauan manusia sebelum rilis |
| Aturan berubah | Simulasi tidak relevan | Semua angka di database, hasil lama dibekukan |
| Biaya AI membengkak | Rugi | Batas harian, pilihan model di `.env` |
| Bank soal terlalu kecil | Soal berulang, nilai semu naik | Pemilihan mengutamakan soal yang belum dikerjakan |
| Klaim soal resmi | Masalah hukum | Kolom sumber dan lisensi, pernyataan non-afiliasi |
| Skor kesiapan disalahartikan | Keputusan keliru | Label estimasi, batas 60, rincian komponen |
| Data pribadi (UU 27/2022) | Sanksi | Minimalisasi data, nama di peringkat bersifat pilihan |
