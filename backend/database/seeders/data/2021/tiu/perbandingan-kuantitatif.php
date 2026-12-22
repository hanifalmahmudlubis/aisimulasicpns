<?php

// [kesulitan, soal, [5 opsi], pembahasan]. Opsi pertama = kunci. Seeder yang mengacak urutan.
return [
    ['easy', "P = 5/8 dari 240\nQ = 45% dari 300\n\nHubungan yang benar antara P dan Q adalah ...", ['P > Q', 'P < Q', 'P = Q', 'P = 2Q', 'Hubungan P dan Q tidak dapat ditentukan'], 'P = 5/8 × 240 = 150, sedangkan Q = 45/100 × 300 = 135. Jadi P lebih besar daripada Q. Angka dasar yang lebih besar pada Q tidak cukup untuk membuatnya lebih besar karena bagian yang diambil lebih kecil.'],
    ['medium', "Diketahui x : y = 3 : 4 dengan x dan y bilangan positif.\nP = 4x\nQ = 3y\n\nHubungan yang benar antara P dan Q adalah ...", ['P = Q', 'P > Q', 'P < Q', 'P = 2Q', 'Hubungan P dan Q tidak dapat ditentukan'], 'Dari perbandingan x : y = 3 : 4 diperoleh 4x = 3y, apa pun nilai x dan y yang memenuhi. Jadi P = Q. Dugaan bahwa hubungan tidak dapat ditentukan keliru karena nilai masing-masing tidak perlu diketahui.'],
    ['hard', "Diketahui a dan b bilangan bulat dengan 2 < a < 6 dan 3 < b < 7.\nP = a + b\nQ = 9\n\nHubungan yang benar antara P dan Q adalah ...", ['Hubungan P dan Q tidak dapat ditentukan', 'P > Q', 'P < Q', 'P = Q', 'P = 2Q'], 'Nilai a dapat 3, 4, atau 5 dan nilai b dapat 4, 5, atau 6, sehingga P berkisar dari 7 sampai 11. P bisa lebih kecil, sama dengan, atau lebih besar daripada 9. Mengambil nilai tengah a = 4 dan b = 5 saja akan menyesatkan.'],
];
