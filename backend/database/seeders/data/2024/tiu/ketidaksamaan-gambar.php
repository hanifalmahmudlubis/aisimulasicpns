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

$domino = fn (int $black, int $white) => F::line(10, 50, 90, 50)
    .F::row($black, fn ($x) => F::circle($x, 28, 5, F::BLACK), 14).F::row($white, fn ($x) => F::circle($x, 72, 5), 14);

// Lima persegi yang menempel, ditulis sebagai [kolom, baris].
$tiles = fn (array ...$cells) => implode('', array_map(fn ($cell) => F::square(30 + $cell[0] * 20, 30 + $cell[1] * 20, 20, F::GREY), $cells));

return [
    $odd(
        'medium',
        'Setiap gambar tersusun atas tiga bangun, dari yang terluar hingga yang terdalam. Gambar manakah yang susunannya tidak sejalan dengan keempat gambar lainnya?',
        'Bandingkan bangun terluar dengan bangun terdalam. Pada empat gambar, keduanya sejenis: persegi dengan persegi, lingkaran dengan lingkaran, atau segitiga dengan segitiga, sedangkan bangun di tengahnya berlainan jenis. Pada satu gambar, bangun terluarnya lingkaran, tetapi bangun terdalamnya persegi sehingga ketiga bangunnya berbeda. Gambar dengan bangun terluar segitiga mudah dicurigai karena hanya satu, padahal bangun terdalamnya juga segitiga sehingga tetap mengikuti pola.',
        3,
        F::circle(50, 50, 43).F::triangle(50, 54, 36).F::square(50, 58, 17, F::BLACK),
        F::square(50, 50, 82).F::circle(50, 50, 31).F::square(50, 50, 24, F::BLACK),
        F::triangle(50, 61, 49).F::circle(50, 61, 21).F::triangle(50, 63, 13, F::BLACK),
        F::circle(50, 50, 43).F::square(50, 50, 52).F::circle(50, 50, 13, F::BLACK),
        F::square(50, 50, 82).F::triangle(50, 58, 38).F::square(50, 62, 17, F::BLACK),
    ),
    $odd(
        'medium',
        'Setiap kartu memuat titik hitam di atas garis dan titik putih di bawah garis. Empat kartu mengikuti aturan yang sama mengenai banyaknya titik. Kartu manakah yang melanggarnya?',
        'Jumlahkan titik hitam dan titik putih pada setiap kartu. Hasilnya 1 + 6, 2 + 5, 4 + 3, dan 5 + 2, semuanya 7. Kartu yang melanggar memuat 3 titik hitam dan 5 titik putih sehingga jumlahnya 8. Kartu dengan 2 titik hitam dan 5 titik putih mengecoh karena sama-sama memiliki 5 titik putih, padahal jumlah seluruh titiknya tetap 7.',
        1,
        $domino(3, 5),
        $domino(5, 2),
        $domino(2, 5),
        $domino(1, 6),
        $domino(4, 3),
    ),
    $odd(
        'medium',
        'Setiap bangun berikut tersusun dari lima persegi yang sama besar. Empat bangun dapat dilipat satu kali sehingga kedua bagiannya tepat berimpit. Bangun manakah yang tidak dapat dilipat seperti itu?',
        'Bangun yang dapat dilipat sampai kedua bagiannya tepat berimpit memiliki sumbu simetri. Bangun berbentuk huruf T dan U dilipat tepat di tengahnya, sedangkan bangun berbentuk siku dan tangga dilipat menurut garis miring yang melalui persegi tengahnya. Satu bangun tidak memiliki garis lipat seperti itu, baik tegak, mendatar, maupun miring. Bangun tangga mengecoh karena sekilas tampak tidak beraturan, padahal kedua sayapnya sama panjang dan bertemu pada garis lipat yang miring.',
        2,
        $tiles([1, 0], [2, 0], [0, 1], [1, 1], [1, 2]),
        $tiles([0, 0], [0, 1], [1, 1], [1, 2], [2, 2]),
        F::rotate($tiles([0, 0], [1, 0], [2, 0], [1, 1], [1, 2]), 45),
        $tiles([2, 0], [2, 1], [2, 2], [1, 2], [0, 2]),
        F::rotate('<g transform="translate(0 10)">'.$tiles([0, 0], [0, 1], [1, 1], [2, 1], [2, 0]).'</g>', 90),
    ),
];
