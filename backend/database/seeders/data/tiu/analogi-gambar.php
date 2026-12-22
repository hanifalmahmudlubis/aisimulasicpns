<?php

use Database\Seeders\Support\Figure as F;

// [kesulitan, soal, [5 SVG opsi], pembahasan, SVG soal]. Opsi pertama = kunci. Seeder yang mengacak urutan.
$options = fn (string ...$shapes) => array_map(F::option(...), $shapes);

// Lubang tanpa garis tepi agar ukurannya sama saat isian ditukar.
$hole = fn (string $shape) => '<g stroke="none">'.$shape.'</g>';
$house = fn (string $body, string $fill) => F::polygon('50,14 80,44 80,84 20,84 20,44', $body).$hole(F::circle(50, 62, 11, $fill));
$dome = fn (string $body, string $fill) => '<path d="M16 70A34 40 0 0 1 84 70Z" fill="'.$body.'"/>'.$hole(F::square(50, 53, 20, $fill));

$boot = fn (string $dot) => F::polygon('26,18 46,18 46,62 76,62 76,82 26,82', F::GREY).F::circle(68, 32, 9, $dot);
$wedge = fn (string $dot) => F::polygon('24,16 24,82 72,82', F::GREY).F::circle(68, 32, 9, $dot);

// Bangun besar memuat sebaris bangun kecil hitam.
$holder = function (string $outer, string $inner, int $count) {
    $small = ['circle' => 6, 'square' => 11, 'triangle' => 8];
    $y = $outer === 'triangle' ? 70 : 50;

    return ['circle' => F::circle(50, 50, 40), 'square' => F::square(50, 50, 78), 'triangle' => F::triangle(50, 61, 50)][$outer]
        .F::row($count, fn ($x) => F::$inner($x, $y, $small[$inner], F::BLACK), 19);
};

// Empat kuadran searah jarum jam mulai kiri atas; null = kosong.
$quadrants = function (?string ...$shapes) {
    $svg = F::line(50, 2, 50, 98).F::line(2, 50, 98, 50);
    foreach ([[-24, -24], [24, -24], [24, 24], [-24, 24]] as $i => [$dx, $dy]) {
        $svg .= $shapes[$i] ? "<g transform=\"translate($dx $dy)\">{$shapes[$i]}</g>" : '';
    }

    return $svg;
};
$circle = fn (string $fill) => F::circle(50, 50, 12, $fill);
$square = fn (string $fill) => F::square(50, 50, 22, $fill);
$triangle = fn (string $fill) => F::triangle(50, 53, 15, $fill);

return [
    [
        'easy',
        'Hubungan antara gambar pertama dan gambar kedua sama dengan hubungan antara gambar ketiga dan gambar ....',
        $options(
            F::rotate($dome(F::BLACK, F::WHITE), 90),
            F::rotate($dome(F::WHITE, F::BLACK), 90),
            F::rotate($dome(F::BLACK, F::WHITE), 270),
            F::rotate($dome(F::BLACK, F::WHITE), 180),
            $dome(F::BLACK, F::WHITE),
        ),
        'Dari gambar pertama ke gambar kedua terjadi dua perubahan: bangun berputar 90 derajat searah jarum jam sehingga puncaknya menghadap ke kanan, dan isiannya bertukar, yaitu bagian putih menjadi hitam dan bagian hitam menjadi putih. Dengan perubahan yang sama, kubah putih berisi persegi hitam menjadi kubah hitam berisi persegi putih dengan puncak menghadap ke kanan. Kubah putih yang menghadap ke kanan mengecoh karena arah putarnya sudah benar, tetapi isiannya belum ditukar.',
        F::analogy($house(F::WHITE, F::BLACK), F::rotate($house(F::BLACK, F::WHITE), 90), $dome(F::WHITE, F::BLACK)),
    ],
    [
        'medium',
        'Cermati perubahan bentuk dan bulatan dari gambar pertama ke gambar kedua. Jika perubahan yang sama dikenakan pada gambar ketiga, hasilnya adalah ....',
        $options(
            F::mirror($wedge(F::BLACK)),
            F::rotate($wedge(F::BLACK), 180),
            F::flip($wedge(F::BLACK)),
            $wedge(F::BLACK),
            F::mirror($wedge(F::WHITE)),
        ),
        'Gambar kedua adalah hasil pencerminan kiri-kanan dari gambar pertama: bagian yang semula menjulur ke kanan menjadi menjulur ke kiri, sedangkan posisi atas dan bawah tidak berubah. Selain itu, bulatan putih menjadi hitam. Pada gambar ketiga, sudut siku-siku di kiri bawah harus pindah ke kanan bawah dan bulatan yang kini hitam berada di kiri atas. Gambar yang sudut siku-sikunya berada di kanan atas adalah hasil pemutaran 180 derajat sehingga bagian atas dan bawahnya ikut tertukar.',
        F::analogy($boot(F::WHITE), F::mirror($boot(F::BLACK)), $wedge(F::WHITE)),
    ],
    [
        'medium',
        'Gambar 1 berubah menjadi gambar 2 menurut aturan tertentu. Dengan aturan yang sama, gambar 3 akan berubah menjadi gambar manakah?',
        $options($holder('triangle', 'square', 2), $holder('square', 'triangle', 2), $holder('triangle', 'circle', 2), $holder('triangle', 'square', 1), $holder('triangle', 'square', 3)),
        'Aturannya ada dua. Pertama, bangun besar dan bangun kecil bertukar peran: lingkaran besar berisi persegi kecil menjadi persegi besar berisi lingkaran kecil. Kedua, banyaknya bangun kecil bertambah satu, yaitu dari dua menjadi tiga. Gambar ketiga berupa persegi besar berisi satu segitiga kecil sehingga hasilnya segitiga besar berisi dua persegi kecil. Segitiga besar berisi tiga persegi kecil mengecoh bagi peserta yang meniru jumlah pada gambar kedua, bukan menambahkan satu dari jumlah pada gambar ketiga.',
        F::analogy($holder('circle', 'square', 2), $holder('square', 'circle', 3), $holder('square', 'triangle', 1)),
    ],
    [
        'hard',
        'Perhatikan letak, warna, dan arah setiap simbol di keempat petak. Pasangan yang sesuai untuk gambar ketiga adalah ....',
        $options(
            $quadrants($circle(F::BLACK), $square(F::BLACK), null, $triangle(F::WHITE)),
            $quadrants(null, $triangle(F::WHITE), $circle(F::BLACK), $square(F::BLACK)),
            $quadrants($triangle(F::WHITE), $circle(F::BLACK), $square(F::BLACK), null),
            $quadrants($circle(F::WHITE), $square(F::WHITE), null, $triangle(F::BLACK)),
            $quadrants($circle(F::BLACK), $square(F::BLACK), null, F::rotate($triangle(F::WHITE), 90)),
        ),
        "Bandingkan gambar pertama dan kedua simbol demi simbol.\n\n1. Letak: setiap simbol pindah satu petak searah jarum jam.\n2. Warna: hitam menjadi putih dan putih menjadi hitam.\n3. Arah: simbol tidak ikut berputar, terlihat dari segitiga yang tetap menghadap ke atas.\n\nPada gambar ketiga, persegi pindah ke kanan atas dan menjadi hitam, segitiga pindah ke kiri bawah dan menjadi putih, lingkaran pindah ke kiri atas dan menjadi hitam, sedangkan petak kanan bawah kosong. Gambar dengan segitiga menghadap ke kanan paling mengecoh karena memperlakukan seluruh kotak seolah-olah diputar.",
        F::analogy(
            $quadrants($triangle(F::BLACK), $circle(F::WHITE), $square(F::BLACK), null),
            $quadrants(null, $triangle(F::WHITE), $circle(F::BLACK), $square(F::WHITE)),
            $quadrants($square(F::WHITE), null, $triangle(F::BLACK), $circle(F::WHITE)),
        ),
    ],
];
