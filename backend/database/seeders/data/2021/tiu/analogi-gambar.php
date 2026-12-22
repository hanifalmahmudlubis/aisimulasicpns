<?php

use Database\Seeders\Support\Figure as F;

// [kesulitan, soal, [5 SVG opsi], pembahasan, SVG soal]. Opsi pertama = kunci. Seeder yang mengacak urutan.
$options = fn (string ...$shapes) => array_map(F::option(...), $shapes);

// Separuh kiri bangun; garis lipatnya di x = 50.
$tree = F::polygon('50,14 22,46 38,46 38,84 50,84', F::GREY);
$bottle = F::polygon('50,14 38,14 38,36 18,52 18,86 50,86', F::GREY);
$unfold = fn (string $half) => $half.F::mirror($half);

// Tiga bangun bertumpuk dari atas ke bawah.
$small = [
    'circle' => fn (float $y, string $fill) => F::circle(50, $y, 11.5, $fill),
    'square' => fn (float $y, string $fill) => F::square(50, $y, 21, $fill),
    'triangle' => fn (float $y, string $fill) => F::triangle(50, $y + 3, 14, $fill),
    'inverted' => fn (float $y, string $fill) => F::rotate(F::triangle(50, $y + 3, 14, $fill), 180, 50, $y),
];
$stack = fn (array ...$layers) => implode('', array_map(fn ($i) => $small[$layers[$i][0]](20 + $i * 30, $layers[$i][1]), range(0, 2)));

// Dua bangun yang saling menutupi: isian bangun kiri, bangun kanan, dan daerah irisannya.
$large = [
    'circle' => fn (float $x, string $fill) => F::circle($x, 50, 26, $fill),
    'square' => fn (float $x, string $fill) => F::square($x, 50, 48, $fill),
    'triangle' => fn (float $x, string $fill) => F::triangle($x, 57, 33, $fill),
    'inverted' => fn (float $x, string $fill) => F::rotate(F::triangle($x, 57, 33, $fill), 180, $x, 50),
];
$overlap = function (string $left, string $right, string $leftFill, string $rightFill, string $shared) use ($large) {
    $id = "irisan-$left-$right";

    return $large[$left](36, $leftFill).$large[$right](64, $rightFill)
        ."<clipPath id=\"$id\">".$large[$left](36, F::WHITE)."</clipPath><g clip-path=\"url(#$id)\">".$large[$right](64, $shared).'</g>'
        .$large[$left](36, 'none').$large[$right](64, 'none');
};

return [
    [
        'easy',
        'Gambar pertama berubah menjadi gambar kedua. Jika gambar ketiga diubah dengan cara yang sama, hasilnya adalah ....',
        $options(
            $unfold($bottle),
            F::mirror($bottle),
            $bottle.F::rotate($bottle, 180),
            $bottle.'<g transform="translate(32 0)">'.$bottle.'</g>',
            F::flip($unfold($bottle)),
        ),
        'Gambar pertama adalah separuh bangun yang sisi kanannya berupa garis lurus. Pada gambar kedua separuh itu dibuka seperti kertas lipat: bagian kiri tetap di tempatnya, lalu muncul bayangan cerminnya di sebelah kanan garis lipat. Jika gambar ketiga dibuka dengan cara yang sama, terbentuk botol utuh dengan leher di atas dan badan di bawah. Gambar yang bagian kanannya terbalik mengecoh karena sisi kirinya sudah benar, tetapi separuh kanannya diperoleh dengan pemutaran, bukan dengan pencerminan.',
        F::analogy($tree, $unfold($tree), $bottle),
    ],
    [
        'medium',
        'Tiga bangun kecil bertumpuk pada setiap kotak. Perhatikan urutan bangun dan letak warnanya, kemudian tentukan pasangan yang tepat bagi gambar ketiga.',
        $options(
            $stack(['circle', F::GREY], ['triangle', F::BLACK], ['square', F::WHITE]),
            $stack(['circle', F::WHITE], ['triangle', F::BLACK], ['square', F::GREY]),
            $stack(['square', F::GREY], ['circle', F::BLACK], ['triangle', F::WHITE]),
            $stack(['triangle', F::GREY], ['circle', F::BLACK], ['square', F::WHITE]),
            $stack(['circle', F::GREY], ['inverted', F::BLACK], ['square', F::WHITE]),
        ),
        "Pisahkan urutan bangun dari letak warna.\n\n1. Urutan bangun dibalik: lingkaran-persegi-segitiga menjadi segitiga-persegi-lingkaran.\n2. Warna tidak ikut pindah: tingkat atas tetap hitam, tengah tetap putih, dan bawah tetap abu-abu.\n3. Segitiga tetap menghadap ke atas.\n\nPada gambar ketiga urutannya persegi-segitiga-lingkaran sehingga menjadi lingkaran-segitiga-persegi, dengan warna abu-abu, hitam, lalu putih dari atas ke bawah. Tumpukan dengan lingkaran putih di atas mengecoh karena urutannya benar, tetapi warnanya terbawa oleh bangun.",
        F::analogy(
            $stack(['circle', F::BLACK], ['square', F::WHITE], ['triangle', F::GREY]),
            $stack(['triangle', F::BLACK], ['square', F::WHITE], ['circle', F::GREY]),
            $stack(['square', F::GREY], ['triangle', F::BLACK], ['circle', F::WHITE]),
        ),
    ],
    [
        'hard',
        'Dua bangun pada setiap kotak saling menutupi sebagian. Amati letak kedua bangun serta daerah yang berwarna abu-abu. Gambar manakah yang melengkapi hubungan berikut?',
        $options(
            $overlap('circle', 'triangle', F::WHITE, F::WHITE, F::GREY),
            $overlap('triangle', 'circle', F::WHITE, F::WHITE, F::GREY),
            $overlap('circle', 'triangle', F::GREY, F::GREY, F::WHITE),
            $overlap('circle', 'triangle', F::GREY, F::WHITE, F::GREY),
            $overlap('circle', 'inverted', F::WHITE, F::WHITE, F::GREY),
        ),
        'Ada dua perubahan dari gambar pertama ke gambar kedua. Pertama, kedua bangun bertukar tempat: lingkaran pindah ke kanan dan persegi pindah ke kiri tanpa berubah arah. Kedua, warnanya bertukar: daerah irisan yang semula abu-abu menjadi putih, sedangkan daerah di luar irisan yang semula putih menjadi abu-abu. Pada gambar ketiga, lingkaran harus pindah ke kiri, segitiga ke kanan, dan warna abu-abu tinggal di irisannya. Gambar yang seluruh lingkarannya abu-abu mengecoh karena irisannya sudah benar, tetapi bagian lingkaran di luar irisan belum menjadi putih.',
        F::analogy(
            $overlap('circle', 'square', F::WHITE, F::WHITE, F::GREY),
            $overlap('square', 'circle', F::GREY, F::GREY, F::WHITE),
            $overlap('triangle', 'circle', F::GREY, F::GREY, F::WHITE),
        ),
    ],
];
