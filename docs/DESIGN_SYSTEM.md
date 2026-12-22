# Design System

Disusun dengan `ui-ux-pro-max` (basis data gaya, warna, UX), `frontend-design` (arah visual), dan `dataviz` (validasi warna grafik).

## Arah

**Penggunanya orang dewasa yang cemas menghadapi ujian penting**, sering belajar malam hari dari ponsel. Antarmuka harus terasa tenang dan bisa dipercaya, bukan mainan.

Rekomendasi otomatis `ui-ux-pro-max` untuk kata kunci edukasi adalah *Claymorphism* dengan Baloo 2 dan Comic Neue. **Ditolak**: itu gaya aplikasi anak-anak. Yang dipakai dari alat itu: *Swiss/Minimalism* sebagai dasar, Atkinson Hyperlegible dari pasangan "Accessibility First", dan aturan aksesibilitasnya.

### Tanda khas: petak 110

Setiap peserta CAT mengenal satu gambar: petak nomor soal. Petak itu menjadi bahasa visual produk. Satu sel = satu soal, dikelompokkan 30/35/45.

| Tempat | Arti sel |
|---|---|
| Beranda | Contoh ujian hidup yang bisa dicoba |
| Layar ujian | Terjawab, ragu, kosong, aktif |
| Hasil | Benar, salah, kosong; klik membuka pembahasan |

Semua keberanian visual dihabiskan di sini. Bagian lain dibuat tenang.

## Nama dan suara

Nama kerja **Kisi**, diatur di `frontend/src/lib/brand.ts` dan `APP_NAME`. Kalimat pendek, kata kerja jelas, tanpa seruan. Tombol menyebut hasilnya: "Kumpulkan jawaban", bukan "Submit". Pesan kesalahan menyebut apa yang terjadi dan langkah berikutnya. Produk selalu menyatakan tidak berafiliasi dengan BKN.

## Warna

| Token | Hex | Pemakaian |
|---|---|---|
| `ink` | `#16213E` | Teks utama |
| `ink-soft` | `#55607A` | Teks sekunder (5,9:1 di atas putih) |
| `brand` | `#2148C7` | Aksi utama, tautan, fokus. Biru batik KORPRI |
| `brand-deep` | `#152C7D` | Bidang gelap: hero, sidebar admin |
| `brand-wash` | `#EAF0FF` | Latar terpilih |
| `canvas` | `#F4F6FB` | Latar halaman |
| `surface` | `#FFFFFF` | Panel |
| `line` | `#D9DFEC` | Garis |

**Subtes** (kategorikal, urutan tetap, tidak pernah dipakai untuk arti lain):

| TWK | TIU | TKP |
|---|---|---|
| `#D6402B` | `#2148C7` | `#0E8A6B` |

Lolos `validate_palette.js --pairs all`: jarak terburuk untuk buta warna deutan ΔE 10,7 (batas 8), penglihatan normal 26,0 (batas 15), kontras ≥ 3:1.

**Semantik:**

| Status | Warna | Penanda selain warna |
|---|---|---|
| Benar / memenuhi | `#137A4B` | ikon centang |
| Salah / belum memenuhi | `#B3261E` | ikon silang |
| Ragu-ragu | `#F2B01E` dengan teks gelap | sudut terlipat pada sel |
| Kosong | putih, garis putus-putus | |

Status tidak pernah disampaikan lewat warna saja.

## Tipografi

| Peran | Huruf | Alasan |
|---|---|---|
| Antarmuka dan judul | **Plus Jakarta Sans** | Dirancang studio Indonesia Tokotype untuk Jakarta |
| Isi soal dan pembahasan | **Atkinson Hyperlegible Next** | Dibuat Braille Institute agar 1/l/I dan 0/O mudah dibedakan; penting untuk deret angka |

Dihosting sendiri lewat Fontsource. Tidak ada permintaan ke Google Fonts.

| Langkah | Ukuran / tinggi baris | Pemakaian |
|---|---|---|
| `display` | 44/48, 700 (30/36 di ponsel) | Hanya beranda |
| `title` | 26/32, 700 | Judul halaman |
| `heading` | 18/26, 650 | Judul bagian |
| `body` | 16/26 | Teks |
| `question` | 18/30 | Isi soal, bisa diubah 16–22 oleh peserta |
| `small` | 14/20 | Keterangan. Tidak ada teks di bawah 12 |

Angka memakai `tabular-nums` pada timer, nilai, dan tabel.

## Jarak, sudut, bayangan

- Jarak kelipatan 4: 4, 8, 12, 16, 24, 32, 48, 72.
- Sudut mengikuti hierarki: sel 4, kontrol 8, panel 12, dialog 16.
- Panel memakai garis, bukan bayangan. Bayangan hanya untuk elemen yang mengambang (menu, dialog, toast).
- Kartu dipakai bila isinya objek yang berdiri sendiri. Bagian halaman biasa dipisahkan jarak dan garis.

## Komponen

shadcn/ui di atas Radix, disalin ke `frontend/src/components/ui`.

| Komponen | Varian |
|---|---|
| Button | `primary` (satu per layar), `secondary` (garis), `ghost`, `danger`. Tinggi 44, kecil 36 di admin |
| Input, Select, Textarea | Label selalu terlihat, kesalahan di bawah kolom, `aria-describedby` |
| Badge | netral, subtes, status |
| Dialog konfirmasi | Wajib untuk tindakan merusak; tombol menyebut tindakannya |
| Skeleton | Bentuknya mengikuti isi yang dimuat |
| EmptyState | Satu kalimat keadaan dan satu tindakan |
| ErrorState | Penyebab dan tombol "Coba lagi" |

Ikon: Lucide, 18 px, garis 1,75. Tombol ikon tanpa teks wajib `aria-label`.

## Navigasi dan breakpoint

| | Peserta | Admin |
|---|---|---|
| Desktop | Bilah atas terang | Sidebar gelap, tabel rapat |
| Ponsel | Bilah bawah 5 item | Sidebar jadi laci |
| Kepadatan | Lapang | Padat |
| Layar ujian | **Tanpa navigasi situs** | |

Breakpoint: 640, 768, 1024, 1280.

## Kerangka layar

Layar ujian (desktop). Soal di kiri dengan lebar baca maksimal 72 karakter, petak di kanan. Timer selalu di tempat yang sama.

```
┌──────────────────────────────────────────────────────────────┐
│ Simulasi SKD 01         Tersimpan ✓              01:12:45    │
├───────────────────────────────────────┬──────────────────────┤
│ TIU  Deret Angka            Soal 43   │ TWK        28/30     │
│                                       │ ▣▣▣▣▣▣▣▣▣▣           │
│ 3, 5, 9, 17, 33, ...                  │ ▣▣▣▣▣▣▣▣▣▣           │
│                                       │ TIU        12/35     │
│ ( ) A  49                             │ ▣▣▣▣▣▣▣▣▣▣           │
│ (●) B  65                             │ ▣▣▨□□□□□□□           │
│ ( ) C  66                             │ TKP         0/45     │
│                                       │ □□□□□□□□□□           │
│ [Sebelumnya] [Tandai ragu] [Lanjut]   │ [Kumpulkan jawaban]  │
└───────────────────────────────────────┴──────────────────────┘
```

Di ponsel, petak menjadi laci bawah yang dibuka dari tombol "43/110", dan tombol navigasi menempel di bawah layar.

Hasil. Jawaban atas "lulus atau tidak" muncul lebih dulu, lalu petak, lalu kelemahan.

```
┌──────────────────────────────────────────────────────────────┐
│ Belum memenuhi ambang batas TIU                              │
│ 352 dari 550                                                 │
│ TWK  95/150 ━━━━━━━│━━━━━━━        ambang 65   ✓ memenuhi    │
│ TIU  75/175 ━━━━━━│━               ambang 80   ✕ kurang 5    │
│ TKP 182/225 ━━━━━━━━━━━━━│━━       ambang 166  ✓ memenuhi    │
├──────────────────────────────────────────────────────────────┤
│ Peta jawaban   ▣▣✕▣▣□▣▣✕▣ ...                                │
│ Perlu diperkuat: Silogisme 2/5, Penalaran Matriks 1/3        │
└──────────────────────────────────────────────────────────────┘
```

## Gerak

Hanya satu momen teratur: petak terisi saat hasil dibuka, 600 ms. Selebihnya transisi 150 ms pada respons tindakan. Semua dimatikan bila `prefers-reduced-motion`.

## Aksesibilitas

- Fokus: garis 2 px `brand`, offset 2 px, tidak pernah dihapus.
- Ujian dengan papan ketik: `1–5` atau `A–E` memilih, `←/→` pindah, `R` ragu.
- Timer diumumkan pembaca layar hanya pada sisa 10, 5, dan 1 menit.
- Sel petak berlabel penuh, misalnya "Soal 43, ragu-ragu".
- Target sentuh minimal 44 px; sel petak 40 px dengan jarak 6 px.
