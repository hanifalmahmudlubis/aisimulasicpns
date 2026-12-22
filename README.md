# Kisi: Simulasi SKD CPNS

Platform latihan dan simulasi SKD CPNS dengan aturan [KepmenPANRB 674/2026](https://data-jdih.menpan.go.id/dokumen/2026kepmenpanrb674.pdf), analisis kelemahan per submateri, dan diskusi soal dengan AI yang hanya terbuka setelah tes selesai.

> Proyek ini tidak berafiliasi dengan BKN, KemenPANRB, atau instansi pemerintah mana pun. Seluruh soal ditulis baru untuk latihan dan bukan soal resmi.

**Laravel 13 · PostgreSQL · Redis · React 19 · TypeScript · Tailwind 4 · shadcn/ui**

## Bank soal

550 soal baru: 220 menurut kisi-kisi 2026, dan masing-masing 110 menurut kisi-kisi 2021, 2023, dan 2024. Tahun 2022 dan 2025 tidak ada karena tidak ada seleksi CPNS umum ([sumber](docs/PRD.md#bank-soal-lima-tahun-terakhir)).

## Masalah yang diketahui

- **Semua soal baru ditulis dan diperiksa oleh AI.** Belum ada ahli yang meninjau. Fakta pasal UUD 1945, tenggat pelaporan gratifikasi, dan kaidah EYD belum dicocokkan dengan naskah resminya. Tinjau dulu sebelum dipakai umum.
- Keempat fitur AI sudah dicoba dengan Groq sungguhan, tetapi baru beberapa kali. Jawabannya bisa keliru; jangan setujui soal buatan AI tanpa memeriksanya. Batas akun Groq gratis kecil ([rinciannya](docs/ENVIRONMENT_CONFIGURATION.md#batas-akun-groq)).
- Skor kesiapan adalah perkiraan buatan kami, belum dibandingkan dengan data kelulusan.
- Pembahasan dikunci per akun. Orang yang memakai akun kedua saat ujian tetap bisa membukanya.
- Aksesibilitas: pilihan jawaban pada soal bergambar hanya punya teks alternatif umum, rincian grafik hanya muncul lewat tetikus, dan belum dicoba dengan pembaca layar sungguhan.

## Dokumen

| Dokumen | Isi |
|---|---|
| [PRD](docs/PRD.md) | Kebutuhan, peran, cakupan, asumsi |
| [ARCHITECTURE](docs/ARCHITECTURE.md) | Modul, alur ujian, penilaian, gerbang AI, keamanan, risiko |
| [DATABASE_DESIGN](docs/DATABASE_DESIGN.md) | ERD, tabel, indeks, kondisi balapan |
| [API_DOCUMENTATION](docs/API_DOCUMENTATION.md) | Endpoint dan bentuk data |
| [DESIGN_SYSTEM](docs/DESIGN_SYSTEM.md) | Warna, huruf, komponen, kerangka layar |
| [IMPLEMENTATION_PLAN](docs/IMPLEMENTATION_PLAN.md) | 5 tahap dan statusnya |
| [PROJECT_STRUCTURE](docs/PROJECT_STRUCTURE.md) | Letak kode |
| [DEVELOPMENT_GUIDE](docs/DEVELOPMENT_GUIDE.md) | Menjalankan di komputer sendiri |
| [ENVIRONMENT_CONFIGURATION](docs/ENVIRONMENT_CONFIGURATION.md) | Variabel lingkungan |
| [DEPLOYMENT_GUIDE](docs/DEPLOYMENT_GUIDE.md) | Rilis ke server |
