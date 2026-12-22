<?php

// [kesulitan, soal, [5 opsi], pembahasan]. Opsi pertama = kunci. Seeder yang mengacak urutan.
return [
    ['easy', 'Hasil dari 2/3 × 45 + 0,4 × 35 adalah ...', ['44', '31,4', '34', '16', '1.064'], 'Perkalian dikerjakan lebih dahulu: 2/3 × 45 = 30 dan 0,4 × 35 = 14, sehingga jumlahnya 44. Nilai 31,4 muncul bila 0,4 × 35 keliru dihitung 1,4. Nilai 1.064 muncul bila 30 + 0,4 dijumlahkan dahulu lalu dikali 35.'],
    ['medium', 'Hasil dari 5² − 4 × (18 − 3 × 4) ÷ 2³ adalah ...', ['22', '13', '15,75', '−5', '21'], 'Di dalam kurung, perkalian didahulukan: 18 − 12 = 6. Lalu 4 × 6 ÷ 8 = 3, sehingga 25 − 3 = 22. Nilai −5 muncul bila isi kurung dihitung (18 − 3) × 4. Nilai 15,75 muncul bila 25 − 4 dikerjakan sebelum perkalian.'],
    ['medium', 'Nilai dari 1,25 × 0,8 × 360 − 16 2/3% × 90 adalah ...', ['345', '375', '300', '360', '3.585'], '1,25 × 0,8 = 1 sehingga bagian pertama bernilai 360. Bentuk 16 2/3% sama dengan 1/6, dan 1/6 × 90 = 15. Hasilnya 360 − 15 = 345. Nilai 300 muncul bila persentase itu dianggap 2/3, sedangkan 375 muncul bila kedua bagian dijumlahkan.'],
    ['hard', 'Hasil dari (1 − 1/3) × (1 − 1/4) × (1 − 1/5) × ... × (1 − 1/10) adalah ...', ['1/5', '1/10', '2/9', '3/10', '9/10'], 'Setiap faktor menjadi 2/3 × 3/4 × 4/5 × ... × 9/10. Pembilang dan penyebut yang sama saling menghapus sehingga tersisa 2/10 = 1/5. Nilai 1/10 muncul bila pembilang awal 2 ikut dihapus, dan 2/9 muncul bila perkalian berhenti satu faktor lebih awal.'],
];
