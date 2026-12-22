<?php

// [kesulitan, soal, [5 opsi], pembahasan]. Opsi pertama = kunci. Seeder yang mengacak urutan.
return [
    ['easy', 'Hasil dari 48 ÷ 0,6 − 25% × 120 adalah ...', ['50', '110', '55', '68', '−22'], 'Kerjakan pembagian dan perkalian lebih dahulu. 48 ÷ 0,6 = 80 dan 25% × 120 = 30, sehingga hasilnya 80 − 30 = 50. Nilai −22 muncul bila 48 ÷ 0,6 keliru dihitung 8, sedangkan 110 muncul bila tanda kurang dibaca sebagai tambah.'],
    ['medium', 'Hasil dari 3 3/4 ÷ 1 1/4 + 2/5 × 35 adalah ...', ['17', '119', '73', '18 11/16', '11'], 'Ubah ke pecahan biasa: 15/4 ÷ 5/4 = 3, dan 2/5 × 35 = 14, sehingga jumlahnya 17. Nilai 119 muncul bila 3 + 2/5 dijumlahkan dahulu lalu dikali 35. Nilai 18 11/16 muncul bila pembagian dikerjakan sebagai perkalian.'],
    ['medium', 'Nilai dari 12,5% × 96 + 40 × √0,0625 adalah ...', ['22', '13', '37', '112', '490'], '12,5% sama dengan 1/8 sehingga bagian pertama bernilai 12. Akar dari 0,0625 adalah 0,25, lalu 0,25 × 40 = 10. Jumlahnya 22. Nilai 13 muncul bila akarnya dianggap 0,025, dan 112 muncul bila akarnya dianggap 2,5.'],
    ['hard', 'Nilai dari √(47 × 53 + 9) adalah ...', ['50', '49', '51', '53', '2.500'], 'Perhatikan bahwa 47 × 53 = (50 − 3)(50 + 3) = 2.500 − 9. Setelah ditambah 9 diperoleh 2.500, dan akarnya 50. Angka 2.500 adalah hasil yang belum diakarkan. Akar tidak boleh dipisah menjadi akar tiap suku penjumlahan.'],
];
