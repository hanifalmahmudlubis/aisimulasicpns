<?php

use Database\Seeders\Support\Figure as F;

// [kesulitan, soal, [5 SVG opsi], pembahasan, SVG soal]. Opsi pertama = kunci. Seeder yang mengacak urutan.
$options = fn (string ...$shapes) => array_map(F::option(...), $shapes);

$polygon = fn (int $sides, string $fill) => $sides === 4 ? F::square(50, 50, 66, $fill) : F::polygon(implode(' ', array_map(
    fn ($i) => round(50 + 40 * sin(2 * M_PI * $i / $sides), 1).','.round(($sides === 3 ? 58 : 51) - 40 * cos(2 * M_PI * $i / $sides), 1),
    range(0, $sides - 1),
)), $fill);

// Delapan titik di lingkaran, nomor 0-7 searah jarum jam mulai dari atas; $at = letak bulatan hitam.
$dial = function (int $at, string $center) {
    $ring = fn (int $i, float $r, string $fill) => F::circle(round(50 + 34 * sin($i * M_PI / 4), 1), round(50 - 34 * cos($i * M_PI / 4), 1), $r, $fill);

    return implode('', array_map(fn ($i) => $ring($i, 4, F::WHITE), range(0, 7))).$ring($at, 8, F::BLACK)
        .['circle' => F::circle(50, 50, 13, F::GREY), 'square' => F::square(50, 50, 24, F::GREY), 'triangle' => F::triangle(50, 53, 17, F::GREY)][$center];
};

return [
    [
        'medium',
        'Bentuk dan warna bangun berikut berubah secara teratur dari kiri ke kanan. Bangun manakah yang menempati kotak terakhir?',
        $options($polygon(3, F::GREY), $polygon(3, F::BLACK), $polygon(3, F::WHITE), $polygon(4, F::GREY), $polygon(5, F::GREY)),
        'Banyaknya sisi berkurang satu pada setiap langkah: segi tujuh, segi enam, segi lima, persegi, lalu segitiga. Warnanya berulang setiap tiga gambar: putih, abu-abu, hitam, putih, lalu abu-abu. Jadi, kotak terakhir berisi segitiga abu-abu. Segitiga hitam mengecoh bagi peserta yang mengira warna sesudah putih adalah hitam, padahal pada awal deret warna putih langsung diikuti abu-abu.',
        F::series([$polygon(7, F::WHITE), $polygon(6, F::GREY), $polygon(5, F::BLACK), $polygon(4, F::WHITE)]),
    ],
    [
        'hard',
        'Bulatan hitam berpindah di antara delapan titik yang tersusun melingkar, sedangkan bangun di tengahnya berganti-ganti. Gambar manakah yang tepat menjadi gambar kelima?',
        $options($dial(2, 'square'), $dial(1, 'square'), $dial(3, 'square'), $dial(2, 'triangle'), $dial(2, 'circle')),
        "Hitung jarak perpindahan bulatan searah jarum jam, bukan hanya letaknya.\n\nBulatan maju 1 titik, lalu 2 titik, lalu 3 titik. Langkah berikutnya 4 titik, yaitu dari kiri (arah jam 9) ke kanan (arah jam 3). Bangun di tengah berulang setiap tiga gambar: lingkaran, persegi, segitiga, lingkaran, lalu persegi. Jadi, gambar kelima memuat bulatan di kanan dan persegi di tengah. Gambar dengan bulatan di kanan atas mengecoh karena langkahnya tetap 3 titik, padahal jaraknya bertambah satu pada setiap perpindahan.",
        F::series([$dial(0, 'circle'), $dial(1, 'square'), $dial(3, 'triangle'), $dial(6, 'circle')]),
    ],
];
