<?php

use Database\Seeders\Support\Figure as F;

// [kesulitan, soal, [5 SVG opsi], pembahasan, SVG soal]. Opsi pertama = kunci, yaitu gambar yang menyimpang. Seeder yang mengacak urutan.
// Gambar soal menjajarkan kelima gambar yang sama; $at = letak kunci di deretan itu.
$odd = function (string $level, string $text, string $explanation, int $at, string $key, string ...$group) {
    $options = array_map(F::option(...), [$key, ...$group]);
    $strip = array_slice($options, 1);
    array_splice($strip, $at, 0, [$options[0]]);
    $cells = implode('', array_map(fn ($i) => str_replace('<svg ', '<svg x="'.(8 + $i * 116).'" y="8" ', $strip[$i]), range(0, 4)));

    return [$level, $text, $options, $explanation, '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 580 116" width="580" height="116"><rect width="580" height="116" fill="#FFFFFF"/>'.$cells.'</svg>'];
};

// Panah di tengah empat bulatan; satu bulatan hitam di arah $black derajat.
$compass = fn (int $arrow, int $black) => F::rotate(F::arrow(50, 50, 40), $arrow)
    .implode('', array_map(fn ($angle) => F::rotate(F::circle(50, 14, 8, $angle === $black ? F::BLACK : F::WHITE), $angle), [0, 90, 180, 270]));

// Segi-n beraturan yang dibagi menjadi n segitiga sama besar; $grey = nomor segitiga abu-abu.
$slices = function (int $sides, array $grey) {
    $point = fn (int $i) => round(50 + 43 * sin(2 * M_PI * ($i + 0.5) / $sides), 1).','.round(50 - 43 * cos(2 * M_PI * ($i + 0.5) / $sides), 1);

    return implode('', array_map(fn ($i) => F::polygon('50,50 '.$point($i).' '.$point($i + 1), in_array($i, $grey) ? F::GREY : F::WHITE), range(0, $sides - 1)));
};
// Persegi panjang yang dibagi menjadi $columns x $rows petak sama besar.
$tiles = fn (int $columns, int $rows, float $width, float $height, array $grey) => implode('', array_map(
    fn ($i) => F::rect(50 + ($i % $columns - ($columns - 1) / 2) * $width, 50 + (intdiv($i, $columns) - ($rows - 1) / 2) * $height, $width, $height, in_array($i, $grey) ? F::GREY : F::WHITE),
    range(0, $columns * $rows - 1),
));

$lines = fn (array ...$lines) => implode('', array_map(fn ($line) => F::line(...$line), $lines));

return [
    $odd(
        'easy',
        'Cermati arah panah dan letak bulatan hitam pada kelima gambar berikut. Gambar manakah yang menyimpang dari pola keempat gambar lainnya?',
        'Pada empat gambar, panah menunjuk tepat ke bulatan hitam, baik yang berada di atas, di kanan, di bawah, maupun di kiri. Pada satu gambar, panah menunjuk ke kanan, sedangkan bulatan hitamnya berada di bawah, sehingga yang ditunjuk adalah bulatan putih. Arah panah saja tidak dapat dijadikan pembeda karena ada gambar lain yang panahnya juga menunjuk ke kanan dan tetap memenuhi pola.',
        1,
        $compass(90, 180),
        $compass(270, 270),
        $compass(0, 0),
        $compass(90, 90),
        $compass(180, 180),
    ),
    $odd(
        'medium',
        'Setiap bangun berikut dibagi menjadi beberapa bagian yang sama besar. Berdasarkan perbandingan bagian abu-abu dengan keseluruhan bangun, manakah yang tidak sekelompok dengan bangun lainnya?',
        "Bandingkan banyaknya bagian abu-abu dengan banyaknya seluruh bagian.\n\nPersegi: 2 dari 4 bagian. Persegi panjang: 4 dari 8 bagian. Segi enam: 3 dari 6 bagian. Persegi panjang dengan enam petak: 3 dari 6 bagian. Keempatnya tepat setengah. Segi delapan hanya memuat 3 bagian abu-abu dari 8 bagian sehingga kurang dari setengah. Segi enam mengecoh karena banyaknya bagian abu-abu sama dengan segi delapan, padahal jumlah seluruh bagiannya berbeda.",
        4,
        $slices(8, [0, 1, 4]),
        $slices(6, [0, 2, 3]),
        $tiles(2, 2, 36, 36, [1, 2]),
        $tiles(4, 2, 21, 27, [0, 1, 4, 6]),
        $tiles(3, 2, 28, 32, [0, 2, 4]),
    ),
    $odd(
        'medium',
        'Garis-garis lurus pada setiap kotak saling berpotongan. Empat kotak memiliki banyak titik potong yang sama. Kotak manakah yang berbeda?',
        'Hitung titik potongnya, bukan garisnya. Empat kotak memiliki tepat tiga titik potong, baik yang tersusun dari tiga garis maupun empat garis. Kotak yang berbeda memiliki empat titik potong karena dua garis yang agak mendatar masing-masing memotong dua garis yang agak tegak. Kotak dengan tiga garis tegak dan satu garis miring mengecoh karena sama-sama memuat empat garis, tetapi ketiga garis tegaknya tidak saling berpotongan sehingga titik potongnya tetap tiga.',
        2,
        $lines([8, 28, 92, 40], [8, 76, 92, 62], [26, 10, 38, 92], [76, 10, 62, 92]),
        $lines([24, 14, 18, 86], [50, 14, 50, 86], [74, 14, 84, 86], [8, 66, 92, 32]),
        $lines([10, 74, 90, 64], [18, 90, 60, 10], [40, 10, 86, 88]),
        $lines([8, 30, 92, 24], [8, 72, 92, 78], [26, 10, 46, 92], [70, 10, 78, 52]),
        $lines([10, 24, 90, 46], [12, 60, 88, 14], [30, 10, 52, 90]),
    ),
];
