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

$dots = fn (array ...$points) => implode('', array_map(fn ($point) => F::dot(...$point), $points));
$quad = [[38, 38], [62, 38], [38, 62], [62, 62]];

// Tiang dengan setengah lingkaran hitam di kanan atas dan persegi putih di kiri bawah: bayangan cerminnya tidak bisa diperoleh dengan memutar.
$post = F::line(50, 14, 50, 86).'<path d="M50 16A17 17 0 0 1 50 50Z" fill="'.F::BLACK.'"/>'.F::square(41, 74, 18);

return [
    $odd(
        'easy',
        'Perhatikan bangun dan titik-titik di dalamnya. Empat gambar mengikuti aturan yang sama. Gambar manakah yang tidak mengikuti aturan itu?',
        'Hitung sisi setiap bangun, lalu bandingkan dengan banyaknya titik di dalamnya. Segitiga berisi tiga titik, persegi empat titik, segi lima lima titik, dan segi enam enam titik. Jadi, banyaknya titik sama dengan banyaknya sisi. Trapesium bersisi empat, tetapi berisi lima titik sehingga menyimpang. Segi lima mudah dicurigai karena jumlah titiknya sama dengan trapesium, padahal lima titik memang sesuai dengan lima sisinya.',
        3,
        F::polygon('28,20 72,20 92,82 8,82').$dots([40, 38], [60, 38], [30, 64], [50, 64], [70, 64]),
        F::polygon('50,8 86.1,34.3 72.3,76.7 27.7,76.7 13.9,34.3').$dots([50, 48], ...$quad),
        F::triangle(50, 61, 50).$dots([50, 44], [37, 70], [63, 70]),
        F::polygon('29,13.6 71,13.6 92,50 71,86.4 29,86.4 8,50').$dots([30, 40], [50, 40], [70, 40], [30, 62], [50, 62], [70, 62]),
        F::square(50, 50, 72).$dots(...$quad),
    ),
    $odd(
        'medium',
        'Kelima gambar berikut tampak serupa. Empat di antaranya dapat saling berimpit jika diputar pada bidang kertas. Gambar manakah yang tidak dapat diimpitkan dengan keempat gambar lainnya?',
        'Bayangkan setiap gambar diputar sampai setengah lingkaran hitam berada di bagian atas tiang. Pada empat gambar, setengah lingkaran itu selalu berada di kanan tiang dan persegi putih di kiri bawah. Pada satu gambar, setengah lingkarannya justru berada di kiri dan perseginya di kanan bawah. Susunan ini adalah bayangan cermin sehingga tidak dapat diperoleh hanya dengan memutar gambar. Besar sudut putar bukan pembeda karena keempat gambar lainnya pun menghadap ke arah yang berlainan.',
        1,
        F::rotate(F::mirror($post), 315),
        F::rotate($post, 135),
        $post,
        F::rotate($post, 270),
        F::rotate($post, 45),
    ),
    $odd(
        'medium',
        'Setiap kisi 3 x 3 berikut memiliki tiga kotak hitam. Ditinjau dari sebarannya pada baris dan kolom, kisi manakah yang berbeda dari keempat kisi lainnya?',
        'Periksa setiap baris, kemudian setiap kolom. Pada empat kisi, setiap baris dan setiap kolom memuat tepat satu kotak hitam. Pada kisi yang berbeda, setiap barisnya memang memuat satu kotak hitam, tetapi kolom kanan memuat dua kotak hitam dan kolom tengah kosong. Kisi dengan tiga kotak hitam yang membentuk diagonal mudah dicurigai karena tampak paling teratur, padahal sebarannya tetap satu untuk setiap baris dan satu untuk setiap kolom.',
        2,
        F::grid([2, 3, 8]),
        F::grid([0, 5, 7]),
        F::grid([2, 4, 6]),
        F::grid([1, 5, 6]),
        F::grid([0, 4, 8]),
    ),
];
