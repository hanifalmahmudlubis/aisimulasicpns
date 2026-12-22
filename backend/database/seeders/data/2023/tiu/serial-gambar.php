<?php

use Database\Seeders\Support\Figure as F;

// [kesulitan, soal, [5 SVG opsi], pembahasan, SVG soal]. Opsi pertama = kunci. Seeder yang mengacak urutan.
$options = fn (string ...$shapes) => array_map(F::option(...), $shapes);

$bars = fn (int $count, bool $upright) => F::rotate(F::row($count, fn ($x) => F::line($x, 22, $x, 78), 11), $upright ? 0 : 90);

// Empat simbol searah jarum jam mulai kiri atas.
$symbols = [
    'circle' => F::circle(50, 50, 13, F::BLACK),
    'square' => F::square(50, 50, 24, F::GREY),
    'triangle' => F::triangle(50, 54, 17, F::WHITE),
    'diamond' => F::rotate(F::square(50, 50, 21, F::HATCH), 45),
];
$corners = fn (string ...$names) => implode('', array_map(
    fn ($i) => '<g transform="translate('.[-23, 23, 23, -23][$i].' '.[-23, -23, 23, 23][$i].')">'.$symbols[$names[$i]].'</g>',
    range(0, 3),
));

return [
    [
        'medium',
        'Banyaknya garis dan arahnya pada deret ini berubah menurut pola tertentu. Gambar manakah yang seharusnya muncul sesudah gambar keempat?',
        $options($bars(5, true), $bars(5, false), $bars(7, true), $bars(8, true), $bars(4, true)),
        'Banyaknya garis berubah dengan pola bertambah dua, lalu berkurang satu: 3, 5, 4, 6, lalu 5. Arah garis berselang-seling: tegak, mendatar, tegak, mendatar, lalu tegak. Jadi, gambar berikutnya memuat lima garis tegak. Delapan garis tegak mengecoh karena arahnya benar, tetapi langkah bertambah dua sudah dipakai dari gambar ketiga ke gambar keempat sehingga kini giliran berkurang satu.',
        F::series([$bars(3, true), $bars(5, false), $bars(4, true), $bars(6, false)]),
    ],
    [
        'hard',
        'Pada setiap langkah, dua dari empat simbol berikut bertukar tempat, dan pasangan tempat yang ditukar mengikuti urutan tertentu. Bagaimanakah susunan simbol pada gambar kelima?',
        $options(
            $corners('circle', 'triangle', 'diamond', 'square'),
            $corners('triangle', 'square', 'diamond', 'circle'),
            $corners('square', 'diamond', 'triangle', 'circle'),
            $corners('square', 'triangle', 'circle', 'diamond'),
            $corners('diamond', 'triangle', 'square', 'circle'),
        ),
        "Cari dua simbol yang bertukar pada setiap langkah.\n\n1. Langkah pertama: kiri atas dan kanan atas (sisi atas).\n2. Langkah kedua: kanan atas dan kanan bawah (sisi kanan).\n3. Langkah ketiga: kanan bawah dan kiri bawah (sisi bawah).\n\nSisi yang ditukar bergeser searah jarum jam sehingga langkah keempat menukar sisi kiri: lingkaran di kiri bawah bertukar dengan persegi di kiri atas. Segitiga dan belah ketupat tetap di tempatnya. Susunan yang sama dengan gambar ketiga mengecoh karena mengulang pertukaran di sisi bawah.",
        F::series([
            $corners('circle', 'square', 'triangle', 'diamond'),
            $corners('square', 'circle', 'triangle', 'diamond'),
            $corners('square', 'triangle', 'circle', 'diamond'),
            $corners('square', 'triangle', 'diamond', 'circle'),
        ]),
    ],
];
