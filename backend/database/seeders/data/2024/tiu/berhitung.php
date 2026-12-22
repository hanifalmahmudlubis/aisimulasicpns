<?php

// [kesulitan, soal, [5 opsi], pembahasan]. Opsi pertama = kunci. Seeder yang mengacak urutan.
return [
    ['easy', 'Hasil dari 7,5 × 16 − 2,4 ÷ 0,08 adalah ...', ['90', '117', '150', '119,7', '1.470'], '7,5 × 16 = 120 dan 2,4 ÷ 0,08 = 240 ÷ 8 = 30, sehingga hasilnya 90. Nilai 117 muncul bila hasil bagi keliru dihitung 3. Nilai 1.470 muncul bila pengurangan dikerjakan lebih dahulu sebelum pembagian.'],
    ['medium', 'Nilai dari 2⁵ × 5³ ÷ 10² adalah ...', ['40', '20', '80', '400', '1.000.000'], '2⁵ = 32, 5³ = 125, dan 10² = 100. Maka 32 × 125 = 4.000, lalu dibagi 100 menjadi 40. Cara cepatnya 2⁵ × 5³ = 2² × 10³. Nilai 1.000.000 muncul bila basis berbeda dikalikan sambil pangkatnya dijumlahkan.'],
    ['medium', 'Hasil dari 4 1/5 − 1 3/4 + 35% adalah ...', ['2,8', '2,1', '2,45', '3,8', '37,45'], 'Ubah ke desimal: 4,2 − 1,75 + 0,35. Kerjakan dari kiri ke kanan sehingga 2,45 + 0,35 = 2,8. Nilai 2,1 muncul bila 1,75 dan 0,35 dijumlahkan dahulu lalu dikurangkan. Nilai 37,45 muncul bila tanda persen diabaikan.'],
    ['hard', 'Nilai dari (125² − 75²) ÷ 50 adalah ...', ['200', '50', '100', '400', '10.000'], 'Gunakan selisih dua kuadrat: 125² − 75² = (125 − 75) × (125 + 75) = 50 × 200. Setelah dibagi 50, hasilnya 200. Nilai 50 muncul bila selisih kuadrat dianggap sama dengan kuadrat selisih, dan 10.000 adalah hasil yang belum dibagi.'],
];
