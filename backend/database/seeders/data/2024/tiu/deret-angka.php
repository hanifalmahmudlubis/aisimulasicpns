<?php

// [kesulitan, soal, [5 opsi], pembahasan]. Opsi pertama = kunci. Seeder yang mengacak urutan.
return [
    ['easy', '81, 74, 67, 60, 53, ...', ['46', '45', '47', '39', '48'], 'Setiap suku berkurang 7 dari suku sebelumnya, sehingga setelah 53 adalah 46. Nilai 45 atau 47 muncul bila pengurangan meleset satu, sedangkan 39 adalah suku yang datang dua langkah setelah 53.'],
    ['medium', '2, 3, 6, 18, 108, ...', ['1.944', '216', '648', '324', '126'], 'Mulai suku ketiga, setiap suku adalah hasil kali dua suku sebelumnya: 2 × 3 = 6, 3 × 6 = 18, dan 6 × 18 = 108. Maka suku berikutnya 18 × 108 = 1.944. Nilai 648 muncul bila 108 hanya dikali 6.'],
    ['medium', '7, 10, 9, 12, 11, 14, 13, ..., ...', ['16, 15', '15, 16', '12, 15', '16, 19', '17, 16'], 'Operasinya bergantian ditambah 3 lalu dikurangi 1. Setelah 13 giliran ditambah 3 menjadi 16, kemudian dikurangi 1 menjadi 15. Dapat pula dilihat sebagai dua larik yang masing-masing bertambah 2.'],
    ['hard', '1, 2, 5, 14, 41, ...', ['122', '123', '121', '95', '82'], 'Setiap suku sama dengan suku sebelumnya dikali 3 lalu dikurangi 1: 1 × 3 − 1 = 2, 2 × 3 − 1 = 5, dan seterusnya. Maka 41 × 3 − 1 = 122. Selisihnya 1, 3, 9, 27, 81 memberi hasil sama. Nilai 123 muncul bila pengurangan 1 terlupa.'],
];
