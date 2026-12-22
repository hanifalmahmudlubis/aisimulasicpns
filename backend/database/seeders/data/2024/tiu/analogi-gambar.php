<?php

use Database\Seeders\Support\Figure as F;

// [kesulitan, soal, [5 SVG opsi], pembahasan, SVG soal]. Opsi pertama = kunci. Seeder yang mengacak urutan.
$options = fn (string ...$shapes) => array_map(F::option(...), $shapes);

$dots = fn (string $fill, array ...$points) => implode('', array_map(fn ($point) => F::circle($point[0], $point[1], 8, $fill), $points));
$middles = [[50, 20], [80, 50], [50, 80], [20, 50]];

// Garis patah: lingkaran di titik awal, kepala panah di titik akhir.
$path = function (array $points) {
    [[$x1, $y1], [$x2, $y2]] = array_slice($points, -2);

    return '<polyline points="'.implode(' ', array_map(fn ($point) => implode(',', $point), $points)).'"/>'.F::circle(...$points[0], r: 7)
        .F::rotate(F::polygon("$x2,".($y2 - 12).' '.($x2 + 10).','.($y2 + 6).' '.($x2 - 10).','.($y2 + 6), F::BLACK), rad2deg(atan2($x2 - $x1, $y1 - $y2)), $x2, $y2);
};
$hook = [[30, 20], [30, 76], [68, 76], [68, 54]];
$bend = [[24, 24], [72, 24], [72, 52], [44, 52], [44, 78]];

// Empat simbol di ujung lengan: atas, kanan, bawah, kiri.
$symbols = [
    'circle' => fn (string $fill) => F::circle(50, 50, 11, $fill),
    'square' => fn (string $fill) => F::square(50, 50, 20, $fill),
    'triangle' => fn (string $fill) => F::triangle(50, 53, 14, $fill),
    'diamond' => fn (string $fill) => F::polygon('50,37 59.5,50 50,63 40.5,50', $fill),
];
$cross = fn (array ...$ends) => F::line(50, 20, 50, 80).F::line(20, 50, 80, 50).implode('', array_map(
    fn ($i) => '<g transform="translate('.[0, 30, 0, -30][$i].' '.[-30, 0, 30, 0][$i].')">'.$symbols[$ends[$i][0]]($ends[$i][1]).'</g>',
    range(0, 3),
));

return [
    [
        'easy',
        'Letak dan warna bulatan pada segitiga berubah menurut aturan tertentu. Dengan aturan itu, persegi pada gambar ketiga berubah menjadi ....',
        $options(
            F::square(50, 50, 60).$dots(F::WHITE, ...$middles),
            F::square(50, 50, 60).$dots(F::WHITE, [20, 20], [80, 20], [80, 80], [20, 80]),
            F::square(50, 50, 60).$dots(F::BLACK, ...$middles),
            F::square(50, 50, 60).$dots(F::WHITE, ...array_slice($middles, 0, 3)),
            F::rotate(F::square(50, 50, 56).$dots(F::WHITE, [50, 22], [78, 50], [50, 78], [22, 50]), 45),
        ),
        'Pada gambar pertama, bulatan hitam berada di ketiga titik sudut segitiga. Pada gambar kedua, bulatan pindah ke tengah setiap sisi dan warnanya menjadi putih, sedangkan segitiganya tidak berubah. Dengan aturan yang sama, keempat bulatan hitam di sudut persegi pindah ke tengah keempat sisinya dan menjadi putih. Persegi dengan tiga bulatan mengecoh bagi peserta yang meniru banyaknya bulatan pada segitiga, padahal setiap sisi harus mendapat satu bulatan.',
        F::analogy(
            F::triangle(50, 58, 40).$dots(F::BLACK, [50, 18], [84.6, 78], [15.4, 78]),
            F::triangle(50, 58, 40).$dots(F::WHITE, [67.3, 48], [50, 78], [32.7, 48]),
            F::square(50, 50, 60).$dots(F::BLACK, [20, 20], [80, 20], [80, 80], [20, 80]),
        ),
    ],
    [
        'medium',
        'Sebuah garis patah memiliki lingkaran di satu ujung dan kepala panah di ujung lainnya. Perubahan pada pasangan pertama berlaku pula pada pasangan kedua. Gambar yang dicari adalah ....',
        $options(
            F::rotate($path(array_reverse($bend)), 270),
            F::rotate($path(array_reverse($bend)), 90),
            F::rotate($path($bend), 270),
            $path(array_reverse($bend)),
            F::flip(F::rotate($path(array_reverse($bend)), 270)),
        ),
        'Dua perubahan terjadi bersamaan. Garis patah berputar 90 derajat berlawanan arah jarum jam, terlihat dari sisi panjang di bawah yang pindah ke kanan. Selain itu, lingkaran dan kepala panah bertukar ujung. Jika kedua perubahan dikenakan pada gambar ketiga, sisi atasnya pindah ke kiri dan kepala panah berada di ujung yang semula ditempati lingkaran. Gambar yang putarannya sama tetapi lingkaran dan kepala panahnya belum bertukar mengecoh karena letak garisnya persis dengan gambar yang benar.',
        F::analogy($path($hook), F::rotate($path(array_reverse($hook)), 270), $path($bend)),
    ],
    [
        'hard',
        'Empat simbol terpasang di ujung sebuah palang. Simbol pada lengan tegak dan simbol pada lengan mendatar berubah dengan cara yang berbeda. Gambar manakah yang sesuai untuk melengkapi analogi berikut?',
        $options(
            $cross(['diamond', F::WHITE], ['triangle', F::BLACK], ['square', F::BLACK], ['circle', F::WHITE]),
            $cross(['diamond', F::WHITE], ['circle', F::WHITE], ['square', F::BLACK], ['triangle', F::BLACK]),
            $cross(['diamond', F::BLACK], ['triangle', F::BLACK], ['square', F::WHITE], ['circle', F::WHITE]),
            $cross(['diamond', F::WHITE], ['triangle', F::WHITE], ['square', F::BLACK], ['circle', F::BLACK]),
            $cross(['square', F::BLACK], ['triangle', F::BLACK], ['diamond', F::WHITE], ['circle', F::WHITE]),
        ),
        "Pisahkan lengan tegak dari lengan mendatar.\n\n1. Lengan tegak: simbol atas dan bawah bertukar tempat, tetapi warna masing-masing tetap.\n2. Lengan mendatar: simbol kanan dan kiri tetap di tempatnya, tetapi warnanya berganti dari hitam ke putih atau sebaliknya.\n\nPada gambar ketiga, belah ketupat putih naik dan persegi hitam turun. Segitiga di kanan menjadi hitam dan lingkaran di kiri menjadi putih. Palang dengan belah ketupat hitam di atas mengecoh karena letak semua simbolnya benar, tetapi warna simbol pada lengan tegak ikut diganti.",
        F::analogy(
            $cross(['circle', F::WHITE], ['square', F::WHITE], ['triangle', F::BLACK], ['diamond', F::BLACK]),
            $cross(['triangle', F::BLACK], ['square', F::BLACK], ['circle', F::WHITE], ['diamond', F::WHITE]),
            $cross(['square', F::BLACK], ['triangle', F::WHITE], ['diamond', F::WHITE], ['circle', F::BLACK]),
        ),
    ],
];
