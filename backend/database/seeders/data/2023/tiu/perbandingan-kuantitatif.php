<?php

// [kesulitan, soal, [5 opsi], pembahasan]. Opsi pertama = kunci. Seeder yang mengacak urutan.
return [
    ['easy', "P = luas persegi dengan panjang sisi 12 cm\nQ = luas persegi panjang berukuran 16 cm × 9 cm\n\nHubungan yang benar antara P dan Q adalah ...", ['P = Q', 'P > Q', 'P < Q', 'P = 2Q', 'Hubungan P dan Q tidak dapat ditentukan'], 'Luas persegi P = 12 × 12 = 144 cm persegi, dan luas persegi panjang Q = 16 × 9 = 144 cm persegi. Keduanya sama besar, walaupun bentuk dan kelilingnya berbeda. Keliling tidak boleh dipakai untuk membandingkan luas.'],
    ['medium', "P = harga barang Rp500.000 setelah diskon 20% lalu diskon lagi 10%\nQ = harga barang Rp500.000 setelah diskon tunggal 30%\n\nHubungan yang benar antara P dan Q adalah ...", ['P > Q', 'P < Q', 'P = Q', 'P = 2Q', 'Hubungan P dan Q tidak dapat ditentukan'], 'Untuk P, harga menjadi 500.000 × 0,8 = 400.000, lalu 400.000 × 0,9 = 360.000. Untuk Q, harga menjadi 500.000 × 0,7 = 350.000. Jadi P lebih besar daripada Q. Diskon bertingkat tidak boleh langsung dijumlahkan menjadi 30%.'],
    ['hard', "Diketahui 0 < x < 1.\nP = 1/x\nQ = √x\nR = x²\n\nUrutan yang benar adalah ...", ['R < Q < P', 'Q < R < P', 'P < Q < R', 'R < P < Q', 'Hubungan P, Q, dan R tidak dapat ditentukan'], 'Untuk bilangan antara 0 dan 1, kuadratnya lebih kecil daripada bilangan itu, sedangkan akarnya lebih besar tetapi tetap kurang dari 1. Kebalikannya lebih dari 1. Jadi R < Q < P. Contoh x = 1/4 memberi R = 1/16, Q = 1/2, dan P = 4.'],
];
