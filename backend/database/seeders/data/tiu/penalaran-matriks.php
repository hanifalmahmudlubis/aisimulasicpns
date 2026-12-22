<?php

use Database\Seeders\Support\Figure as F;

// [kesulitan, soal, [5 SVG opsi], pembahasan, SVG soal]. Opsi pertama = kunci. Seeder yang mengacak urutan.
$options = fn (string ...$shapes) => array_map(F::option(...), $shapes);

// Delapan gambar matriks dari fungsi (baris, kolom), tanpa sel kanan bawah.
$matrix = fn (callable $cell) => F::matrix(array_map(fn ($i) => $cell(intdiv($i, 3), $i % 3), range(0, 7)));

$figure = fn (string $shape, string $fill) => match ($shape) {
    'circle' => F::circle(50, 50, 32, $fill),
    'square' => F::square(50, 50, 58, $fill),
    'triangle' => F::triangle(50, 58, 40, $fill),
};

// Garis dalam sel: T, R, B, L = sisi atas, kanan, bawah, kiri; X, Y = diagonal \ dan /.
$strokes = fn (string $names) => implode('', array_map(fn ($name) => F::line(...[
    'T' => [22, 22, 78, 22], 'R' => [78, 22, 78, 78], 'B' => [22, 78, 78, 78], 'L' => [22, 22, 22, 78],
    'X' => [22, 22, 78, 78], 'Y' => [78, 22, 22, 78],
][$name]), str_split($names)));

$counts = fn (int $circles, int $squares) => F::row($circles, fn ($x) => F::circle($x, 32, 5, F::BLACK))
    .F::row($squares, fn ($x) => F::square($x, 68, 9));

// Panah dengan garis melintang di batangnya.
$barred = fn (int $degrees, int $bars) => F::rotate(F::arrow(50, 50, 76)
    .implode('', array_map(fn ($i) => F::line(38, 78 - $i * 11, 62, 78 - $i * 11), range(0, $bars - 1))), $degrees);

// Tiga bangun tak simetris, satu untuk setiap baris.
$asymmetric = fn (int $row, string $fill) => [
    F::polygon('28,18 48,18 48,62 74,62 74,82 28,82', $fill),
    F::polygon('28,18 28,82 72,82', $fill),
    F::polygon('62,18 62,62 24,62', $fill).F::line(62, 18, 62, 80).F::line(22, 80, 78, 80),
][$row];
$fills = [F::WHITE, F::GREY, F::BLACK];

return [
    [
        'easy',
        'Setiap baris dan setiap kolom pada matriks berikut mengikuti aturan yang sama. Gambar manakah yang melengkapi kotak kanan bawah?',
        $options($figure('square', F::WHITE), $figure('circle', F::WHITE), $figure('triangle', F::WHITE), $figure('square', F::HATCH), $figure('square', F::BLACK)),
        'Setiap baris dan kolom memuat lingkaran, persegi, dan segitiga masing-masing satu kali, serta isian putih, arsiran, dan hitam masing-masing satu kali. Baris ketiga sudah memiliki segitiga hitam dan lingkaran berarsir sehingga yang belum ada adalah persegi dan isian putih. Kolom ketiga menguatkan hal itu karena sudah berisi segitiga berarsir dan lingkaran hitam. Persegi hitam mengecoh karena bentuknya benar, tetapi isian hitam sudah dipakai segitiga pada baris yang sama.',
        $matrix(fn ($r, $c) => $figure(['circle', 'square', 'triangle'][($r + $c) % 3], [F::WHITE, F::HATCH, F::BLACK][($r + 2 * $c) % 3])),
    ],
    [
        'medium',
        'Pada setiap baris, garis-garis di kotak pertama dan kotak kedua digabungkan menurut aturan tertentu sehingga menghasilkan kotak ketiga. Gambar yang tepat untuk menggantikan tanda tanya adalah ....',
        $options($strokes('BLX'), $strokes('TRBLX'), $strokes('TR'), $strokes('BLXT'), $strokes('BX')),
        'Kotak ketiga hanya memuat garis yang muncul di salah satu kotak. Garis yang ada di kedua kotak sekaligus akan hilang. Contohnya, pada baris pertama kedua diagonal muncul dua kali sehingga hilang dan tersisa sisi kiri serta sisi kanan. Pada baris ketiga, sisi atas dan sisi kanan muncul di kedua kotak sehingga hilang. Yang tersisa adalah sisi bawah, sisi kiri, dan diagonal dari kiri atas ke kanan bawah. Gambar dengan empat sisi dan satu diagonal mengecoh karena hanya menumpuk semua garis tanpa menghapus yang sama.',
        F::matrix(array_map($strokes, ['RXY', 'LXY', 'LR', 'BTY', 'RTXY', 'BRX', 'BRTX', 'LRT'])),
    ],
    [
        'medium',
        'Banyaknya lingkaran dan banyaknya persegi pada matriks ini mengikuti dua operasi hitung yang berbeda dari kiri ke kanan. Kotak bertanda tanya seharusnya berisi ....',
        $options($counts(5, 4), $counts(4, 4), $counts(1, 4), $counts(5, 6), $counts(5, 3)),
        "Hitung kedua bangun secara terpisah pada setiap baris.\n\nLingkaran dijumlahkan: 1 + 2 = 3 dan 3 + 1 = 4 sehingga baris ketiga 2 + 3 = 5. Persegi dikurangkan: 4 - 1 = 3 dan 5 - 3 = 2 sehingga baris ketiga 5 - 1 = 4. Jadi, kotak bertanda tanya berisi lima lingkaran dan empat persegi. Gambar dengan lima lingkaran dan enam persegi mengecoh karena persegi ikut dijumlahkan (5 + 1), padahal dua baris sebelumnya menunjukkan pengurangan.",
        F::matrix([$counts(1, 4), $counts(2, 1), $counts(3, 3), $counts(3, 5), $counts(1, 3), $counts(4, 2), $counts(2, 5), $counts(3, 1)]),
    ],
    [
        'medium',
        'Amati arah panah dan banyaknya garis melintang pada batang panah. Panah manakah yang melengkapi matriks di bawah ini?',
        $options($barred(270, 2), $barred(90, 2), $barred(315, 2), $barred(270, 1), $barred(270, 3)),
        "Arah panah: dari kiri ke kanan panah berputar 90 derajat searah jarum jam. Baris ketiga dimulai dari kanan, lalu bawah, sehingga berikutnya menghadap ke kiri. Pemeriksaan per kolom juga cocok karena dari atas ke bawah panah berputar 45 derajat: bawah, kiri bawah, lalu kiri.\n\nGaris melintang: setiap baris memuat satu, dua, dan tiga garis masing-masing satu kali. Baris ketiga sudah memiliki tiga dan satu garis sehingga yang kurang adalah dua. Panah ke kiri dengan tiga garis mengecoh karena arahnya benar, tetapi banyaknya garis mengulang kotak pertama pada baris itu.",
        $matrix(fn ($r, $c) => $barred($r * 45 + $c * 90, ($r + $c) % 3 + 1)),
    ],
    [
        'hard',
        'Setiap baris menampilkan satu bangun yang mengalami dua kali perubahan posisi, sementara isiannya berganti. Temukan gambar yang seharusnya berada di kotak bertanda tanya.',
        $options(
            F::flip(F::mirror($asymmetric(2, F::GREY))),
            F::mirror($asymmetric(2, F::GREY)),
            F::flip($asymmetric(2, F::GREY)),
            F::flip(F::mirror($asymmetric(2, F::WHITE))),
            F::flip(F::mirror($asymmetric(2, F::BLACK))),
        ),
        "Posisi: dari kotak pertama ke kotak kedua, bangun dicerminkan kiri-kanan. Dari kotak kedua ke kotak ketiga, bangun dicerminkan atas-bawah. Perahu pada baris ketiga semula berlayar di kiri tiang, lalu di kanan tiang, kemudian terbalik dengan layar tetap di kanan tiang.\n\nIsian: setiap baris memuat putih, abu-abu, dan hitam masing-masing satu kali. Baris ketiga sudah memakai hitam dan putih sehingga yang kurang adalah abu-abu. Perahu terbalik dengan layar di kiri tiang mengecoh karena hanya mencerminkan kotak pertama ke bawah dan melewatkan cermin kiri-kanan.",
        $matrix(fn ($r, $c) => [
            $asymmetric($r, $fills[($r + $c) % 3]),
            F::mirror($asymmetric($r, $fills[($r + $c) % 3])),
            F::flip(F::mirror($asymmetric($r, $fills[($r + $c) % 3]))),
        ][$c]),
    ],
    [
        'hard',
        'Kotak ketiga pada setiap baris diperoleh dari dua kotak sebelumnya melalui dua langkah. Pola kisi manakah yang memenuhi aturan tersebut untuk baris terakhir?',
        $options(F::grid([2, 3, 4]), F::grid([0, 4, 7]), F::grid([4, 5, 6]), F::grid([1, 4, 8]), F::grid([2, 3])),
        "Langkah pertama, gabungkan semua petak hitam dari kotak pertama dan kedua; petak yang sama-sama hitam tetap hitam. Langkah kedua, putar hasil gabungan 90 derajat searah jarum jam.\n\nPada baris terakhir, gabungannya adalah petak kiri atas, tengah, dan tengah bawah. Setelah diputar, kiri atas pindah ke kanan atas, tengah tidak berpindah, dan tengah bawah pindah ke kiri tengah. Gambar yang petak tengahnya putih mengecoh karena menghapus petak yang sama, padahal pada dua baris pertama petak yang sama tetap dipertahankan.",
        F::matrix(array_map(F::grid(...), [[0, 1], [1, 5], [2, 5, 7], [3, 6], [6, 8], [0, 1, 6], [0, 4], [4, 7]])),
    ],
];
