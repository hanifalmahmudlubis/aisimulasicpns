<?php

// [kesulitan, soal, [5 opsi], pembahasan]. Opsi pertama = kunci. Seeder yang mengacak urutan.
return [
    ['easy', 'STETOSKOP : DOKTER = ... : ...', ['CANGKUL : PETANI', 'SAWAH : PETANI', 'BENGKEL : MONTIR', 'KUE : KOKI', 'PASIEN : PERAWAT'], 'Stetoskop adalah alat kerja dokter, sebagaimana cangkul adalah alat kerja petani. Sawah dan bengkel merupakan tempat kerja, sedangkan kue merupakan hasil kerja koki. Hubungan yang dicari khusus antara alat dan pemakainya.'],
    ['medium', 'MASKER : PERCIKAN = ... : ...', ['HELM : BENTURAN', 'SABUN : BUSA', 'SEPATU : KAKI', 'TERMOMETER : DEMAM', 'JAKET : LEMARI'], 'Masker melindungi pemakainya dari percikan, sebagaimana helm melindungi kepala dari benturan. Sepatu memang melindungi, tetapi kaki adalah bagian yang dilindungi, bukan bahayanya. Termometer hanya mengukur demam, tidak menangkalnya.'],
    ['medium', 'PADI : BERAS : NASI = ... : ... : ...', ['KAPAS : BENANG : KAIN', 'BENANG : KAPAS : KAIN', 'TEBU : GULA : MANIS', 'SAPI : SUSU : PETERNAK', 'KAYU : KURSI : MEJA'], 'Padi diolah menjadi beras, lalu beras diolah menjadi nasi. Urutan bahan asal, hasil olahan pertama, dan hasil olahan lanjutan sama dengan kapas, benang, dan kain. Tebu, gula, dan manis keliru karena unsur ketiganya berupa sifat, sedangkan susunan benang, kapas, dan kain urutannya terbalik.'],
    ['hard', 'MONOTON : BERVARIASI = ... : ...', ['SPORADIS : KERAP', 'STAGNAN : MANDEK', 'KONSISTEN : AJEK', 'MASIF : BESAR-BESARAN', 'EFEKTIF : EFISIEN'], 'Monoton berlawanan makna dengan bervariasi. Sporadis berarti sesekali atau tidak tentu, sehingga berlawanan dengan kerap. Pasangan stagnan dan mandek, konsisten dan ajek, serta masif dan besar-besaran bersinonim, sedangkan efektif dan efisien berbeda makna tetapi tidak berlawanan.'],
];
