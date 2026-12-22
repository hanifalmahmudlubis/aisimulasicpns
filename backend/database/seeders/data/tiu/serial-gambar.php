<?php

use Database\Seeders\Support\Figure as F;

// [kesulitan, soal, [5 SVG opsi], pembahasan, SVG soal]. Opsi pertama = kunci. Seeder yang mengacak urutan.
$options = fn (string ...$shapes) => array_map(F::option(...), $shapes);

// Panah berputar, titik bertambah.
$arrowDots = fn (int $degrees, int $dots) => F::rotate(F::arrow(50, 38, 52), $degrees, 50, 38)
    .F::row($dots, fn ($x) => F::dot($x, 83));

// Dua benda berjalan di tepi kisi. Nomor 0-7 = tepi kisi searah jarum jam mulai kiri atas.
$walkers = function (int $dot, int $square) {
    $edge = [[18, 18], [50, 18], [82, 18], [82, 50], [82, 82], [50, 82], [18, 82], [18, 50]];

    return F::grid().F::circle(...$edge[$dot], r: 9, fill: F::BLACK).F::square(...$edge[$square], side: 17, fill: F::GREY);
};

// Lingkaran delapan juring; $size juring hitam berurutan searah jarum jam mulai dari juring $start.
$pie = function (int $start, int $size) {
    $point = fn (int $i) => round(50 + 38 * sin($i * M_PI / 4), 2).' '.round(50 - 38 * cos($i * M_PI / 4), 2);
    $spoke = fn (int $i) => F::rotate(F::line(50, 50, 50, 12), $i * 45);
    $black = '<path d="M50 50L'.$point($start).'A38 38 0 '.($size > 4 ? 1 : 0).' 1 '.$point($start + $size).'Z" fill="'.F::BLACK.'"/>';
    // Batas antarjuring hitam digambar putih supaya tetap bisa dihitung.
    $inner = $size > 1 ? implode('', array_map($spoke, range($start + 1, $start + $size - 1))) : '';

    return F::circle(50, 50, 38).implode('', array_map($spoke, range(0, 7))).$black
        .'<g stroke="'.F::WHITE.'" stroke-width="2">'.$inner.'</g>'.F::circle(50, 50, 38, 'none');
};

// Bangun luar berselang-seling, segitiga dalam berputar dan berganti isian.
$framed = fn (string $outer, int $degrees, string $fill) => ($outer === 'circle' ? F::circle(50, 50, 40) : F::square(50, 50, 76))
    .F::rotate(F::triangle(50, 50, 24, $fill), $degrees);

// Tiga bangun bersarang, ditulis dari luar ke dalam.
$nested = function (array $shapes, string $fill) {
    $sizes = ['circle' => [41, 20, 10], 'square' => [80, 40, 17], 'triangle' => [47, 31, 12]];
    // Segitiga luar diturunkan sedikit agar tampak di tengah kotak; isinya ikut turun.
    $y = $shapes[0] === 'triangle' ? 60 : 50;
    $svg = '';
    foreach ($shapes as $layer => $shape) {
        $svg .= F::$shape(50, $y, $sizes[$shape][$layer], $layer === 2 ? $fill : F::WHITE);
    }

    return $svg;
};

// Bendera: tiang, kain di kanan atas, bulatan di pangkal.
$flag = fn (string $knob) => F::line(50, 14, 50, 78).F::polygon('50,14 80,27 50,40', F::GREY).F::circle(50, 80, 7, $knob);

return [
    [
        'easy',
        'Perhatikan arah panah dan banyaknya titik pada deret gambar berikut. Gambar manakah yang tepat untuk mengisi kotak bertanda tanya?',
        $options($arrowDots(0, 5), $arrowDots(90, 5), $arrowDots(270, 5), $arrowDots(0, 4), $arrowDots(0, 6)),
        'Ada dua aturan yang berjalan bersamaan. Pertama, panah berputar 90 derajat searah jarum jam pada setiap langkah: atas, kanan, bawah, kiri, lalu kembali ke atas. Kedua, titik di bawah panah selalu bertambah satu: 1, 2, 3, 4, lalu 5. Jadi, gambar berikutnya memuat panah ke atas dengan lima titik. Gambar dengan panah ke atas dan empat titik mengecoh karena arah panahnya sudah benar, tetapi banyaknya titik hanya mengulang gambar keempat.',
        F::series(array_map(fn ($i) => $arrowDots($i * 90, $i + 1), range(0, 3))),
    ],
    [
        'medium',
        'Dalam kisi 3 x 3 berikut, lingkaran hitam dan persegi abu-abu berpindah tempat dengan aturan masing-masing. Gambar manakah yang menjadi kelanjutannya?',
        $options($walkers(0, 1), $walkers(2, 1), $walkers(6, 1), $walkers(0, 2), $walkers(0, 3)),
        'Lingkaran hitam berpindah dari satu pojok ke pojok berikutnya searah jarum jam: kiri atas, kanan atas, kanan bawah, kiri bawah, lalu kembali ke kiri atas. Persegi abu-abu bergeser satu petak di sepanjang tepi berlawanan arah jarum jam: tengah bawah, kanan bawah, kanan tengah, kanan atas, lalu tengah atas. Jadi, lingkaran berada di kiri atas dan persegi di tengah atas. Gambar dengan persegi di kanan tengah keliru karena perseginya berbalik arah menjadi searah jarum jam.',
        F::series(array_map(fn ($i) => $walkers($i * 2, 5 - $i), range(0, 3))),
    ],
    [
        'hard',
        'Setiap lingkaran di bawah ini terbagi menjadi delapan juring sama besar. Bagaimanakah pola juring hitam pada gambar berikutnya?',
        $options($pie(0, 5), $pie(2, 5), $pie(6, 5), $pie(0, 4), $pie(0, 6)),
        "Amati juring hitam dari dua sisi, yaitu banyaknya dan titik awalnya.\n\nBanyaknya bertambah satu setiap langkah: 1, 2, 3, 4, lalu 5 juring. Titik awalnya, dibaca searah jarum jam, maju 90 derajat setiap langkah: arah jam 12, jam 3, jam 6, jam 9, lalu kembali ke jam 12. Jadi, gambar berikutnya memiliki lima juring hitam berurutan yang dimulai dari jam 12 searah jarum jam. Lima juring yang dimulai dari jam 9 mengecoh karena banyaknya benar, tetapi titik awalnya tidak berpindah dari gambar keempat.",
        F::series(array_map(fn ($i) => $pie($i * 2, $i + 1), range(0, 3))),
    ],
    [
        'medium',
        'Tentukan gambar keenam dari rangkaian berikut dengan memperhatikan bangun luar, arah segitiga, dan isian segitiganya.',
        $options($framed('square', 90, F::BLACK), $framed('circle', 90, F::BLACK), $framed('square', 180, F::BLACK), $framed('square', 90, F::GREY), $framed('square', 90, F::WHITE)),
        "Ada tiga aturan dengan panjang siklus yang berbeda.\n\n1. Bangun luar berselang-seling: lingkaran, persegi, lingkaran, persegi, lingkaran, lalu persegi.\n2. Segitiga berputar 90 derajat searah jarum jam: atas, kanan, bawah, kiri, atas, lalu kanan.\n3. Isian segitiga berulang tiap tiga gambar: putih, abu-abu, hitam, putih, abu-abu, lalu hitam.\n\nJadi, gambar keenam adalah persegi yang memuat segitiga hitam menghadap ke kanan. Segitiga abu-abu ke kanan mengecoh karena mirip gambar kedua, padahal siklus isiannya tiga langkah, bukan empat.",
        F::series(array_map(fn ($i) => $framed(['circle', 'square'][$i % 2], $i * 90, [F::WHITE, F::GREY, F::BLACK][$i % 3]), range(0, 4))),
    ],
    [
        'hard',
        'Sebuah bendera diputar dengan besar sudut yang tetap, sedangkan bulatan di pangkal tiangnya berganti warna. Gambar manakah yang muncul pada urutan kelima?',
        $options(F::rotate($flag(F::BLACK), 180), F::rotate($flag(F::BLACK), 225), F::rotate($flag(F::BLACK), 135), F::rotate($flag(F::WHITE), 180), F::rotate(F::mirror($flag(F::BLACK)), 180)),
        'Bendera berputar 135 derajat searah jarum jam pada setiap langkah: 0, 135, 270, 405 (sama dengan 45), lalu 540 (sama dengan 180). Pada urutan kelima bendera terbalik: pangkal tiang di atas, ujung tiang di bawah, dan kainnya di sebelah kiri. Bulatan berselang-seling hitam dan putih sehingga pada urutan kelima berwarna hitam. Bendera terbalik dengan kain di sebelah kanan adalah pengecoh terkuat, tetapi bentuk itu hanya diperoleh dengan pencerminan, bukan dengan pemutaran.',
        F::series(array_map(fn ($i) => F::rotate($flag([F::BLACK, F::WHITE][$i % 2]), $i * 135 % 360), range(0, 3))),
    ],
    [
        'easy',
        'Tiga bangun berikut tersusun dari luar ke dalam dan bertukar lapisan secara teratur. Gambar manakah yang melanjutkan susunan tersebut?',
        $options($nested(['square', 'triangle', 'circle'], F::BLACK), $nested(['square', 'circle', 'triangle'], F::BLACK), $nested(['triangle', 'circle', 'square'], F::BLACK), $nested(['square', 'triangle', 'circle'], F::WHITE), $nested(['square', 'triangle', 'circle'], F::GREY)),
        'Pada setiap langkah, bangun terluar pindah ke lapisan paling dalam, sedangkan dua bangun lainnya naik satu lapisan ke luar. Dibaca dari luar ke dalam, urutannya lingkaran-persegi-segitiga, persegi-segitiga-lingkaran, segitiga-lingkaran-persegi, lingkaran-persegi-segitiga, lalu persegi-segitiga-lingkaran. Bangun terdalam bergantian hitam dan putih sehingga pada gambar kelima berwarna hitam. Susunan yang sama dengan lingkaran dalam putih mengecoh karena sama persis dengan gambar kedua, tetapi melanggar pergantian warna.',
        F::series([
            $nested(['circle', 'square', 'triangle'], F::BLACK),
            $nested(['square', 'triangle', 'circle'], F::WHITE),
            $nested(['triangle', 'circle', 'square'], F::BLACK),
            $nested(['circle', 'square', 'triangle'], F::WHITE),
        ]),
    ],
];
