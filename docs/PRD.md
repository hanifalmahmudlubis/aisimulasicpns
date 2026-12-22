# Product Requirement Document: Platform Simulasi SKD CPNS

| | |
|---|---|
| Nama kerja | **Kisi** (kisi-kisi = cakupan materi ujian, kisi = petak nomor soal di layar CAT). Diganti lewat satu konstanta, lihat [DESIGN_SYSTEM](DESIGN_SYSTEM.md#nama-dan-suara) |
| Versi dokumen | 1.0, 22 Desember 2026 |
| Status | Blueprint. Tanda status fitur ada di [IMPLEMENTATION_PLAN](IMPLEMENTATION_PLAN.md) |

## 1. Gambaran produk

Peserta CPNS sudah bisa menemukan ribuan soal gratis. Yang sulit mereka dapatkan adalah jawaban atas tiga pertanyaan: **bagian mana yang masih lemah, apa yang harus dipelajari hari ini, dan apakah saya sudah siap.** Produk ini menjawab ketiganya dengan simulasi yang aturannya sama dengan SKD CPNS 2026, analisis per submateri, dan AI yang menjelaskan *setelah* tes selesai.

Ukuran keberhasilan:

| Metrik | Target 3 bulan pertama |
|---|---|
| Peserta yang menyelesaikan simulasi kedua dalam 7 hari sejak yang pertama | ≥ 40% |
| Sesi ujian yang kehilangan jawaban karena gangguan koneksi | 0 |
| Peserta yang membuka pembahasan setelah simulasi | ≥ 60% |
| Soal terbit yang dilaporkan salah kunci | < 0,5% |

## 2. Acuan regulasi

Konfigurasi bawaan mengikuti **KepmenPANRB Nomor 674 Tahun 2026**. Semua angka di bawah disimpan di database dan bisa diubah admin; tidak ada yang ditulis mati di kode.

| Subtes | Soal | Penilaian | Nilai maks | Ambang batas umum |
|---|---:|---|---:|---:|
| TWK | 30 | benar 5, salah/kosong 0 | 150 | 65 |
| TIU | 35 | benar 5, salah/kosong 0 | 175 | 80 |
| TKP | 45 | bobot 1–5, kosong 0 | 225 | 166 |
| **Total** | **110** | 100 menit | **550** | |

Jalur khusus: cumlaude dan diaspora kumulatif ≥ 311 dan TIU ≥ 85; penyandang disabilitas dan putra/putri Papua kumulatif ≥ 286 dan TIU ≥ 60. Olahragawan berprestasi memakai nilai terendah pelamar di jalur itu, sehingga tidak bisa disimulasikan dan tidak disediakan. Peserta disabilitas sensorik netra mendapat **130 menit**. Peringkat nilai yang sama diurutkan TKP, TIU, lalu TWK.

Submateri 2026 (berubah dari 2024):

| Subtes | Submateri |
|---|---|
| TWK | Nasionalisme, Integritas, Bela Negara, **Empat Konsensus Kebangsaan** (dulu Pilar Negara), Bahasa Indonesia |
| TIU verbal | Silogisme, **Penalaran Induktif** (baru, menggantikan analogi kata), Analitis |
| TIU numerik | Berhitung, Deret Angka, Perbandingan Kuantitatif, Soal Cerita |
| TIU figural | Serial Gambar, Analogi Gambar, **Penalaran Matriks** (baru, menggantikan ketidaksamaan) |
| TKP | Pelayanan Publik, Jejaring Kerja, Sosial Budaya, Adaptasi TIK, Profesionalisme, Anti Radikalisme |

> **Sumber.** Bagian ini dibaca langsung dari [PDF KepmenPANRB 674/2026 di JDIH](https://data-jdih.menpan.go.id/dokumen/2026kepmenpanrb674.pdf), Lampiran I huruf F dan Lampiran II, pada 22 Desember 2026. Urutan peringkat berasal dari pengumuman instansi, bukan dari dokumen ini. Keputusan tersebut **tidak mengatur jumlah soal per submateri**, jadi distribusi bawaan kami adalah pilihan produk, bukan aturan BKN.

### Bank soal lima tahun terakhir

Periode 2021 sampai 2025, di samping 2026. Soal ujian asli bersifat rahasia dan tidak pernah dipublikasikan, jadi yang ditiru adalah **kisi-kisi tahun itu**, bukan soalnya.

| Tahun | Seleksi CPNS umum | Acuan | Soal bawaan |
|---|---|---|---:|
| 2021 | Ada | [KepmenPANRB 1023/2021](https://data-jdih.menpan.go.id/dokumen/2021kepmenpanrb1023.pdf) | 110 |
| 2022 | Tidak ada; pemerintah memprioritaskan PPPK | [KemenPANRB](https://www.menpan.go.id/site/berita-terkini/menteri-tjahjo-pemerintah-fokus-merekrut-pppk-di-tahun-2022) | |
| 2023 | Ada | [KepmenPANRB 651/2023](https://data-jdih.menpan.go.id/dokumen/2023kepmenpanrb651.pdf) | 110 |
| 2024 | Ada | [KepmenPANRB 321/2024](https://data-jdih.menpan.go.id/dokumen/2024kepmenpanrb321.pdf) | 110 |
| 2025 | Tidak ada | Pemberitaan media | |
| 2026 | Ada | KepmenPANRB 674/2026 | 220 |

Keputusan 2021, 2023, dan 2024 memuat materi, jumlah soal, waktu, bobot, dan ambang batas umum yang sama. Bedanya dengan 2026 hanya di TIU: ada Analogi Kata dan Ketidaksamaan Gambar, belum ada Penalaran Induktif dan Penalaran Matriks. Jumlah soal per submateri adalah pilihan produk.

## 3. Target pengguna

| Persona | Situasi | Kebutuhan utama |
|---|---|---|
| **Rani, 23, lulusan baru** | Pertama kali ikut CPNS, belajar dari ponsel | Tahu format ujian, tidak kewalahan, jadwal yang jelas |
| **Dimas, 29, pegawai swasta** | Belajar 45 menit per malam, pernah gagal TIU | Latihan terarah pada kelemahan, bukan mengulang semuanya |
| **Sari, 31, honorer** | Laptop kantor, koneksi putus-nyambung | Jawaban tidak hilang, bisa melanjutkan |
| **Editor/peninjau soal** | Menyiapkan bank soal | Impor cepat, deteksi duplikat, alur tinjau |
| **Admin** | Mengelola platform | Konfigurasi ujian saat aturan berubah, pemantauan, jejak audit |

## 4. Peran dan hak akses

| Izin | Peserta | Editor | Peninjau | Admin |
|---|:--:|:--:|:--:|:--:|
| Ujian, latihan, hasil, analitik milik sendiri | ✓ | ✓ | ✓ | ✓ |
| `questions.view` | | ✓ | ✓ | ✓ |
| `questions.manage` (buat, ubah, impor) | | ✓ | | ✓ |
| `questions.generate` (generator AI) | | ✓ | | ✓ |
| `questions.review` (setujui, tolak, terbitkan) | | | ✓ | ✓ |
| `catalog.manage` (kategori, paket, ambang batas) | | | | ✓ |
| `sessions.monitor`, `results.view`, `reports.view` | | | | ✓ |
| `users.manage`, `settings.manage`, `audit.view` | | | | ✓ |

Editor sengaja tidak bisa menerbitkan soalnya sendiri.

## 5. Kebutuhan fungsional

Prioritas: **P0** wajib untuk rilis pertama, **P1** ikut rilis pertama bila waktu cukup, **P2** setelahnya.

### Akun
- **FR-01** (P0) Daftar, masuk, keluar, lupa dan atur ulang kata sandi.
- **FR-02** (P0) Ubah profil, kata sandi, jalur formasi bawaan, dan visibilitas papan peringkat.
- **FR-03** (P0) Akun yang ditangguhkan tidak bisa masuk dan sesi aktifnya langsung ditolak.

### Bank soal
- **FR-10** (P0) Soal memiliki isi, submateri, tingkat kesulitan, 5 opsi, kunci atau bobot, pembahasan, sumber, lisensi, status, dan gambar opsional pada soal maupun opsi.
- **FR-11** (P0) Alur status: `draft → in_review → published`, dengan cabang `rejected` dan `archived`.
- **FR-12** (P0) Impor Excel massal dengan laporan kesalahan per baris. Baris yang salah tidak menggagalkan baris yang benar.
- **FR-13** (P0) Duplikat persis ditolak; soal yang mirip ditampilkan sebagai peringatan.
- **FR-14** (P0) Soal terbit yang sudah pernah dikerjakan tidak diubah di tempat. Pengeditan membuat versi baru dan mengarsipkan versi lama, agar hasil lama tetap benar.

### Mesin ujian
- **FR-20** (P0) Paket ujian yang bisa dikonfigurasi: durasi, jumlah soal per subtes, distribusi per submateri, penilaian, pengacakan.
- **FR-21** (P0) Tiga mode:

| | Latihan | Simulasi | Tekanan ujian |
|---|---|---|---|
| Waktu | tanpa batas | sesuai paket | sesuai paket |
| Jeda | bebas keluar-masuk | boleh, soal disembunyikan | **tidak bisa** |
| Pembahasan | setelah tiap jawaban | setelah selesai | setelah selesai |
| Layar penuh | tidak | tidak | diminta, keluar dicatat |
| Pindah tab | tidak dicatat | tidak dicatat | dicatat dan tampil di hasil |
| Diskusi AI | setelah latihan selesai | setelah selesai | setelah selesai |
| Masuk skor kesiapan | hanya penguasaan materi | ya | ya |

- **FR-22** (P0) Simpan otomatis setiap jawaban, tanda ragu, navigasi bebas, lanjut setelah refresh atau putus koneksi.
- **FR-23** (P0) Pengumpulan manual dan otomatis saat waktu habis, termasuk ketika peramban sudah ditutup.
- **FR-24** (P0) Satu peserta hanya boleh punya satu simulasi aktif.
- **FR-25** (P0) Peserta yang mengaktifkan akomodasi waktu di profil mendapat durasi tambahan paket (bawaan 130 menit).

### Hasil dan analitik
- **FR-30** (P0) Nilai per subtes dan total, status terhadap ambang batas, jumlah benar/salah/kosong, waktu.
- **FR-31** (P0) Pembahasan lengkap setelah selesai.
- **FR-32** (P0) **Deteksi kelemahan** per submateri, dengan syarat minimal data.
- **FR-33** (P0) **Skor kesiapan** 0–100 dari tren, konsistensi, akurasi, kecepatan, dan penguasaan materi. Selalu berlabel estimasi.
- **FR-34** (P0) Riwayat, tren nilai, papan peringkat per paket. Peserta yang tidak memilih tampil muncul sebagai "Peserta anonim".

### Fitur AI
- **FR-40** (P0) **Diskusi soal dengan AI, hanya setelah tes.** Ditolak server bila (a) sesi belum selesai, (b) peserta sedang menjalankan simulasi lain, atau (c) soal yang sama sedang aktif di latihan lain. Menyembunyikan tombol saja tidak cukup.
- **FR-41** (P0) **Soal serupa.** Dari soal yang dibahas, AI membuat soal baru dengan submateri dan tingkat kesulitan yang sama. Hanya terlihat oleh peserta itu, hanya di mode latihan, berlabel belum diverifikasi, dan masuk antrean tinjau admin.
- **FR-42** (P0) **Rencana belajar.** Jadwal disusun dari tanggal ujian, menit per hari, hari belajar, dan kelemahan.
- **FR-43** (P0) Analisis hasil oleh AI: ringkasan kelemahan dan langkah berikutnya.
- **FR-44** (P0) Generator soal admin. Hasilnya masuk `in_review`, tidak pernah langsung terbit.
- **FR-45** (P0) Batas pemakaian harian per peserta, diatur admin.

### Administrasi
- **FR-50** (P0) Dasbor, pengguna, kategori, submateri, soal, impor, generator AI, tinjauan, paket, ambang batas, pemantauan, hasil, laporan, pengaturan, log audit.
- **FR-51** (P0) Statistik butir soal untuk menemukan kunci yang dicurigai salah.

## 6. Kebutuhan nonfungsional

| Aspek | Target |
|---|---|
| Kinerja API | p95 < 300 ms untuk simpan jawaban; < 800 ms untuk memulai ujian 110 soal |
| Beban awal | 500 ujian serentak (± 10 permintaan simpan/detik) pada satu server 4 vCPU. **Harus dibuktikan dengan uji beban sebelum dipromosikan** |
| Keandalan | Jawaban terakhir tidak hilang saat refresh atau putus koneksi; pengumpulan ganda menghasilkan satu hasil |
| Aksesibilitas | WCAG 2.2 AA; seluruh ujian bisa dikerjakan dengan papan ketik |
| Perangkat | 360 px sampai 1440 px+, dua versi terakhir Chrome, Edge, Firefox, Safari |
| Privasi | Minimalisasi data (nama, email). Nama di papan peringkat bersifat pilihan |
| Bahasa | Antarmuka bahasa Indonesia |

## 7. Perjalanan pengguna

1. **Pertama kali.** Beranda → daftar → dasbor kosong yang menawarkan satu langkah: "Mulai simulasi pertama" → hasil → tiga submateri terlemah → buat rencana belajar.
2. **Harian.** Dasbor menampilkan tugas hari ini → latihan submateri → pembahasan per soal → tandai selesai.
3. **Gangguan koneksi.** Jawaban tersimpan di antrean peramban, indikator berubah, dikirim ulang saat tersambung. Server menolak kiriman lama yang datang terlambat.
4. **Setelah tes.** Hasil → pembahasan → "Diskusikan dengan AI" → "Buat soal serupa" → latihan khusus.
5. **Editor.** Impor Excel → perbaiki baris gagal → ajukan tinjauan → peninjau menyetujui → tersedia di ujian.

## 8. Cakupan

**MVP (rilis ini):** seluruh FR P0 di atas dan bank soal orisinal yang mencakup semua submateri 2026 dan pola 2021, 2023, serta 2024.

**Belum dikerjakan:**

| Fitur | Alasan ditunda |
|---|---|
| Pembayaran dan langganan | Model harga belum ditentukan |
| SKB | Struktur data sudah siap (`exam_types`), materi per jabatan belum ada |
| Verifikasi email, masuk dengan Google | Butuh kredensial SMTP/OAuth milik pemilik produk |
| Jawaban AI mengalir (streaming), mode gelap, aplikasi seluler | Peningkatan, bukan syarat fungsi inti |
| Pengawasan kamera | Risiko privasi, tidak sebanding untuk latihan |

## 9. Asumsi dan keputusan atas kebutuhan yang bertabrakan

| # | Persoalan | Keputusan |
|---|---|---|
| A1 | Spesifikasi menyebut soal AI "tidak terbit sebelum disetujui", sementara fitur soal serupa "masuk ke mode latihan" | Soal serupa bersifat **privat** untuk peserta pembuatnya dan berlabel. Baru masuk bank bersama setelah disetujui |
| A2 | "AI mendeteksi kelemahan" | Deteksi dihitung dengan **statistik**, AI menjelaskan artinya. Angka jadi bisa diuji, bisa diulang, dan tetap jalan saat layanan AI mati |
| A3 | "AI membuat jadwal" | Tanggal dan menit disusun **algoritme**, sehingga tidak mungkin keluar dari rentang atau melebihi waktu luang. AI mengisi fokus belajar tiap sesi |
| A4 | Menutup celah menyontek | Gerbang AI juga aktif saat peserta menjalankan ujian *lain*, bukan hanya sesi yang sama |
| A5 | "Semirip mungkin dengan CPNS 2026" | Format, submateri, dan tingkat kesulitan ditiru; isi soal **ditulis baru**. Tidak ada klaim soal resmi atau bocoran |
| A6 | Skor kesiapan bisa menyesatkan | Bila simulasi terakhir belum memenuhi ambang batas, skor dibatasi maksimal 60 |
| A7 | Penyedia AI tidak disebutkan | Groq (`openai/gpt-oss-120b`) lewat klien HTTP Laravel, dibungkus satu kelas agar mudah diganti |
