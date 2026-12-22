<?php

use Database\Seeders\Support\Figure as F;

// [kesulitan, soal, [5 SVG opsi], pembahasan, SVG soal]. Opsi pertama = kunci. Seeder yang mengacak urutan.
$options = fn (string ...$shapes) => array_map(F::option(...), $shapes);

// Garis zigzag dari kiri ke kanan dengan bulatan di salah satu ujungnya.
$zigzag = function (int $segments, string $fill, bool $atEnd = true) {
    $point = fn (int $i) => [50 + ($i - $segments / 2) * 12, $i % 2 ? 30 : 70];

    return '<polyline points="'.implode(' ', array_map(fn ($i) => implode(',', $point($i)), range(0, $segments))).'"/>'
        .F::circle(...$point($atEnd ? $segments : 0), r: 7, fill: $fill);
};

// Bola di kisi 4 x 4, baris dan kolom mulai dari 0 di kiri atas.
$ball = fn (int $row, int $column, string $fill) => implode('', array_map(fn ($at) => F::line($at, 2, $at, 98).F::line(2, $at, 98, $at), [26, 50, 74]))
    .F::circle(14 + $column * 24, 14 + $row * 24, 8, $fill);

return [
    [
        'easy',
        'Garis zigzag dan bulatan di ujungnya berubah secara teratur. Gambar yang tepat untuk melanjutkan deret berikut adalah ....',
        $options($zigzag(5, F::BLACK), $zigzag(4, F::BLACK), $zigzag(6, F::BLACK), $zigzag(5, F::WHITE), $zigzag(5, F::BLACK, false)),
        'Banyaknya ruas garis bertambah satu pada setiap langkah: 1, 2, 3, 4, lalu 5 ruas. Bulatan selalu berada di ujung kanan dan warnanya berselang-seling: hitam, putih, hitam, putih, lalu hitam. Jadi, gambar berikutnya memiliki lima ruas dengan bulatan hitam di ujung kanan. Zigzag lima ruas dengan bulatan hitam di ujung kiri mengecoh karena banyaknya ruas dan warnanya benar, tetapi letak bulatannya berpindah.',
        F::series([$zigzag(1, F::BLACK), $zigzag(2, F::WHITE), $zigzag(3, F::BLACK), $zigzag(4, F::WHITE)]),
    ],
    [
        'hard',
        'Sebuah bola bergerak di dalam kisi 4 x 4 sambil berganti warna. Dengan memperhatikan arah geraknya ketika mencapai tepi, di manakah bola itu pada gambar berikutnya?',
        $options($ball(2, 1, F::BLACK), $ball(2, 3, F::BLACK), $ball(3, 1, F::BLACK), $ball(0, 1, F::BLACK), $ball(2, 1, F::WHITE)),
        'Bola bergerak satu petak secara diagonal. Mula-mula arahnya ke kanan bawah. Setelah menyentuh tepi kanan pada gambar ketiga, bola memantul ke kiri bawah hingga menyentuh tepi bawah pada gambar keempat. Pantulan berikutnya mengubah arah turun menjadi naik, sedangkan gerak ke kiri tetap, sehingga bola berada di baris ketiga kolom kedua. Warnanya berselang-seling sehingga kini hitam. Bola di baris ketiga kolom keempat mengecoh karena bola dianggap kembali lewat jalan semula, padahal pada pantulan pertama hanya arah mendatarnya yang berbalik.',
        F::series([$ball(0, 1, F::BLACK), $ball(1, 2, F::WHITE), $ball(2, 3, F::BLACK), $ball(3, 2, F::WHITE)]),
    ],
];
