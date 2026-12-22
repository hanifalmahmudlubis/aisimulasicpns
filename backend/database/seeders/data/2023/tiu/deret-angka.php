<?php

// [kesulitan, soal, [5 opsi], pembahasan]. Opsi pertama = kunci. Seeder yang mengacak urutan.
return [
    ['easy', '192, 96, 48, 24, 12, ...', ['6', '8', '4', '0', '3'], 'Setiap suku adalah setengah dari suku sebelumnya, sehingga setelah 12 adalah 6. Nilai 0 muncul bila selisih terakhir, yaitu 12, dikurangkan lagi, padahal selisihnya tidak tetap. Nilai 3 adalah suku sesudah 6.'],
    ['medium', '5, 7, 10, 15, 22, 33, ...', ['46', '44', '45', '47', '50'], 'Selisih antarsuku adalah 2, 3, 5, 7, 11, yaitu bilangan prima berurutan. Selisih berikutnya 13 sehingga suku selanjutnya 33 + 13 = 46. Nilai 44 muncul bila selisih 11 diulang, dan 50 muncul bila bilangan prima 13 dilompati menjadi 17.'],
    ['medium', '1, 4, 9, 2, 8, 18, 3, 12, 27, ..., ..., ...', ['4, 16, 36', '4, 16, 32', '4, 15, 36', '5, 16, 36', '4, 20, 36'], 'Deret terbagi dalam kelompok tiga. Kelompok ke-n adalah n dikali 1, 4, dan 9: (1, 4, 9), (2, 8, 18), (3, 12, 27). Kelompok keempat menjadi 4, 16, 36. Melihat tiap posisi sebagai larik tersendiri juga memberi hasil yang sama.'],
    ['hard', '3, 4, 7, 16, 43, ...', ['124', '70', '97', '115', '129'], 'Selisih antarsuku adalah 1, 3, 9, 27, masing-masing tiga kali selisih sebelumnya. Selisih berikutnya 81 sehingga suku selanjutnya 43 + 81 = 124. Nilai 70 muncul bila selisih 27 diulang, dan 129 muncul bila 43 sekadar dikali 3.'],
];
