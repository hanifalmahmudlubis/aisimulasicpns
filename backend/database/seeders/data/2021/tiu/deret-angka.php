<?php

// [kesulitan, soal, [5 opsi], pembahasan]. Opsi pertama = kunci. Seeder yang mengacak urutan.
return [
    ['easy', '6, 13, 20, 27, 34, ...', ['41', '40', '42', '39', '48'], 'Setiap suku bertambah 7 dari suku sebelumnya. Maka suku berikutnya 34 + 7 = 41. Nilai 40 atau 42 muncul bila penjumlahan meleset satu, sedangkan 48 adalah suku yang datang dua langkah setelah 34.'],
    ['medium', '2, 6, 7, 21, 22, 66, ..., ...', ['67, 201', '67, 68', '198, 199', '68, 204', '201, 67'], 'Operasinya bergantian dikali 3 lalu ditambah 1. Setelah 66 giliran ditambah 1 menjadi 67, kemudian dikali 3 menjadi 201. Pasangan 198 dan 199 muncul bila urutan operasi tertukar, yaitu 66 langsung dikali 3.'],
    ['medium', '5, 90, 9, 81, 13, 72, ..., ...', ['17, 63', '63, 17', '17, 64', '16, 63', '18, 63'], 'Ada dua larik berselang-seling. Larik pertama 5, 9, 13 bertambah 4 sehingga lanjutannya 17. Larik kedua 90, 81, 72 berkurang 9 sehingga lanjutannya 63. Urutan yang diminta mengikuti giliran, yaitu 17 dahulu baru 63.'],
    ['hard', '4, 6, 12, 30, 90, ...', ['315', '270', '360', '210', '180'], 'Pengali antarsuku naik setengah: × 1,5; × 2; × 2,5; × 3. Pengali berikutnya 3,5 sehingga 90 × 3,5 = 315. Nilai 270 muncul bila pengali 3 diulang, sedangkan 360 muncul bila pengali langsung dinaikkan menjadi 4.'],
];
