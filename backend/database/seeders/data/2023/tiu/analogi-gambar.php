<?php

use Database\Seeders\Support\Figure as F;

// [kesulitan, soal, [5 SVG opsi], pembahasan, SVG soal]. Opsi pertama = kunci. Seeder yang mengacak urutan.
$options = fn (string ...$shapes) => array_map(F::option(...), $shapes);

// Garis tepi putus-putus.
$dashed = fn (string $shape) => '<g stroke-dasharray="6 6" stroke-linecap="butt">'.$shape.'</g>';
$pentagon = fn (float $r) => F::polygon(implode(' ', array_map(
    fn ($i) => round(50 + $r * sin(2 * M_PI * $i / 5), 1).','.round(50 + $r * 0.08 - $r * cos(2 * M_PI * $i / 5), 1),
    range(0, 4),
)));

// Dua jarum pada piringan: jarum panjang berujung segitiga hitam, jarum pendek berujung lingkaran putih.
$hands = fn (int $long, int $short, string $hub) => F::circle(50, 50, 44)
    .F::rotate(F::line(50, 50, 50, 22).F::polygon('50,11 58,26 42,26', F::BLACK), $long)
    .F::rotate(F::line(50, 50, 50, 32).F::circle(50, 28, 6), $short)
    .F::circle(50, 50, 7, $hub);

return [
    [
        'easy',
        'Perhatikan jenis garis pada bangun besar dan bangun kecil. Gambar yang tepat untuk mengisi kotak bertanda tanya adalah ....',
        $options(
            F::square(50, 50, 78).$dashed($pentagon(22)),
            $dashed(F::square(50, 50, 78)).$pentagon(22),
            F::square(50, 50, 78).$pentagon(22),
            $dashed(F::square(50, 50, 78).$pentagon(22)),
            $pentagon(43).$dashed(F::square(50, 53, 30)),
        ),
        'Dari gambar pertama ke gambar kedua, bentuk dan ukuran kedua bangun tetap. Yang bertukar adalah jenis garisnya: lingkaran besar bergaris utuh menjadi putus-putus, sedangkan segitiga kecil bergaris putus-putus menjadi utuh. Pada gambar ketiga, persegi besar bergaris putus-putus harus menjadi utuh dan segi lima kecil bergaris utuh menjadi putus-putus. Segi lima besar berisi persegi kecil mengecoh karena jenis garisnya benar, tetapi bentuk bangunnya ikut ditukar.',
        F::analogy(
            F::circle(50, 50, 41).$dashed(F::triangle(50, 55, 25)),
            $dashed(F::circle(50, 50, 41)).F::triangle(50, 55, 25),
            $dashed(F::square(50, 50, 78)).$pentagon(22),
        ),
    ],
    [
        'medium',
        'Kotak-kotak hitam pada kisi pertama berpindah sehingga menjadi kisi kedua. Jika kisi ketiga mengalami perpindahan yang sama, kisi yang dihasilkan adalah ....',
        $options(F::grid([1, 3, 5, 6]), F::grid([0, 4, 6, 8]), F::grid([0, 1, 4, 8]), F::grid([3, 5, 6]), F::grid([3, 5, 6, 7])),
        'Setiap kotak hitam turun satu baris pada kolom yang sama, dan kotak di baris terbawah muncul kembali di baris teratas. Buktinya, kotak kiri bawah pada kisi pertama menjadi kotak kiri atas pada kisi kedua. Pada kisi ketiga, dua kotak di baris atas turun ke baris tengah, kotak kiri di baris tengah turun ke kiri bawah, dan kotak tengah bawah muncul di tengah atas. Kisi yang hanya memuat tiga kotak hitam mengecoh karena kotak di baris terbawah dianggap hilang, padahal jumlah kotak hitam pada contoh tidak berkurang.',
        F::analogy(F::grid([0, 1, 5, 6]), F::grid([0, 3, 4, 8]), F::grid([0, 2, 3, 7])),
    ],
    [
        'hard',
        'Jarum panjang berujung segitiga dan jarum pendek berujung lingkaran bergerak menurut aturan masing-masing. Bagaimanakah keadaan piringan yang menjadi pasangan gambar ketiga?',
        $options(
            $hands(225, 315, F::BLACK),
            $hands(45, 315, F::BLACK),
            $hands(225, 45, F::BLACK),
            $hands(180, 315, F::BLACK),
            $hands(225, 315, F::WHITE),
        ),
        "Telusuri setiap bagian secara terpisah.\n\n1. Jarum panjang berputar 90 derajat searah jarum jam, dari atas ke kanan.\n2. Jarum pendek berputar 45 derajat berlawanan arah jarum jam, dari kiri bawah ke bawah.\n3. Poros di tengah berganti warna dari hitam menjadi putih.\n\nPada gambar ketiga, jarum panjang bergerak dari kanan bawah ke kiri bawah, jarum pendek dari atas ke kiri atas, dan poros putih menjadi hitam. Piringan dengan jarum pendek di kanan atas paling mengecoh karena jarum pendeknya ikut diputar searah jarum jam.",
        F::analogy($hands(0, 225, F::BLACK), $hands(90, 180, F::WHITE), $hands(135, 0, F::WHITE)),
    ],
];
