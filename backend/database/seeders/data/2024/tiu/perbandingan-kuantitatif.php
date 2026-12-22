<?php

// [kesulitan, soal, [5 opsi], pembahasan]. Opsi pertama = kunci. Seeder yang mengacak urutan.
return [
    ['easy', "P = 0,125\nQ = 2/15\n\nHubungan yang benar antara P dan Q adalah ...", ['P < Q', 'P > Q', 'P = Q', 'P = 2Q', 'Hubungan P dan Q tidak dapat ditentukan'], 'Nilai Q = 2 ÷ 15 ≈ 0,133, sedangkan P = 0,125 atau 1/8. Jadi P lebih kecil daripada Q. Dapat pula dibandingkan dengan perkalian silang: 1 × 15 = 15 lebih kecil daripada 2 × 8 = 16.'],
    ['medium', "Bilangan y memenuhi y² = 64.\nP = y\nQ = 8\n\nPernyataan tentang P dan Q yang tepat adalah ...", ['Hubungan P dan Q tidak dapat ditentukan', 'P > Q', 'P < Q', 'P = Q', 'P = 8Q'], 'Persamaan y² = 64 dipenuhi oleh y = 8 dan y = −8. Jika y = 8, P sama dengan Q, tetapi jika y = −8, P lebih kecil daripada Q. Karena itu hubungannya tidak dapat ditentukan. Menganggap y pasti positif adalah jebakannya.'],
    ['hard', "P = 2³⁰\nQ = 3²⁰\nR = 10⁹\n\nUrutan yang benar adalah ...", ['R < P < Q', 'P < R < Q', 'R < Q < P', 'Q < P < R', 'P < Q < R'], 'Samakan pangkat P dan Q: 2³⁰ = 8¹⁰ dan 3²⁰ = 9¹⁰, sehingga P < Q. Karena 2¹⁰ = 1.024, maka 2³⁰ = 1.024³, yang lebih besar daripada 1.000³ = 10⁹. Jadi R < P < Q.'],
];
