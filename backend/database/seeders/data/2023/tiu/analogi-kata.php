<?php

// [kesulitan, soal, [5 opsi], pembahasan]. Opsi pertama = kunci. Seeder yang mengacak urutan.
return [
    ['easy', 'KAMUS : KATA = ... : ...', ['ATLAS : PETA', 'BUKU : PENA', 'PERPUSTAKAAN : PUSTAKAWAN', 'KORAN : LOPER', 'SURAT : PRANGKO'], 'Kamus berisi kumpulan kata, sebagaimana atlas berisi kumpulan peta. Perpustakaan dan pustakawan menunjukkan hubungan tempat dengan petugas, sedangkan koran dan loper menunjukkan barang dengan pengantarnya, bukan isi.'],
    ['medium', 'KATA SANDI : AKUN = ... : ...', ['KUNCI : BRANKAS', 'PINTU : JENDELA', 'GEMBOK : BESI', 'LAYAR : PAPAN KETIK', 'EMBER : AIR'], 'Kata sandi membuka sekaligus mengamankan akun, sebagaimana kunci membuka dan mengamankan brankas. Gembok dan besi menunjukkan benda dengan bahannya, sedangkan pintu dan jendela hanya dua benda sejenis.'],
    ['medium', 'PEMILIH : BILIK SUARA = ... : ...', ['HAKIM : RUANG SIDANG', 'PASAR : PEDAGANG', 'PETANI : CANGKUL', 'SOPIR : PENUMPANG', 'KOTAK : SURAT SUARA'], 'Pemilih menjalankan perannya di bilik suara, sebagaimana hakim menjalankan perannya di ruang sidang. Pasar dan pedagang juga menyangkut tempat, tetapi urutannya terbalik. Petani dan cangkul merupakan hubungan pelaku dengan alat.'],
    ['hard', 'AMNESIA : INGATAN = ... : ...', ['ANOSMIA : PENCIUMAN', 'INSOMNIA : MIMPI', 'MIOPIA : KACAMATA', 'MIGRAIN : OBAT', 'DEMAM : SUHU'], 'Amnesia adalah hilangnya kemampuan mengingat, sebagaimana anosmia adalah hilangnya kemampuan penciuman. Insomnia merupakan gangguan tidur, bukan hilangnya mimpi. Kacamata dan obat adalah sarana penanganan, bukan kemampuan yang hilang.'],
];
