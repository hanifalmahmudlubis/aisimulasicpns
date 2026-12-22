<?php

// [kesulitan, soal, [5 opsi urut bobot 5,4,3,2,1], pembahasan]. Seeder yang mengacak urutan.
return [
    ['easy', 'Portal layanan terpadu baru masih meminta pemohon mengisi ulang data yang sebenarnya sudah tersimpan di instansi. Pemohon di meja Anda sering mengeluhkannya. Anda tidak mengelola portal tersebut. Apa yang Anda lakukan?', [
        'Membantu pemohon mengisi, lalu meneruskan keluhan beserta contohnya kepada pengelola portal.',
        'Meneruskan keluhan para pemohon kepada pengelola portal melalui saluran resmi disertai contoh isian yang berulang.',
        'Membantu setiap pemohon mengisi ulang datanya dengan cepat agar antrean tidak menumpuk di meja Anda.',
        'Menjelaskan kepada pemohon bahwa isian berulang itu ketentuan sistem yang berada di luar kewenangan Anda.',
        'Mengisikan portal dengan data lama milik pemohon dari arsip tanpa memeriksanya kembali kepada yang bersangkutan.',
    ], 'Aspek yang diuji adalah dukungan terhadap perbaikan layanan digital. Membantu pemohon sekaligus mengirim keluhan dengan contoh menyelesaikan urusan hari ini dan mendorong integrasi data. Meneruskan keluhan saja berguna, tetapi pemohon di meja Anda tetap kesulitan. Mengisikan data lama tanpa pemeriksaan paling lemah karena permohonan dapat diproses dengan data keliru.'],
    ['hard', 'Anda menerima pesan suara yang terdengar seperti atasan, dikirim dari nomor baru, berisi perintah segera mentransfer uang kegiatan ke sebuah rekening. Suaranya sangat mirip dan nadanya mendesak. Anda memegang akses pembayaran. Sikap Anda adalah...', [
        'Menahan pembayaran, menghubungi atasan lewat nomor yang sudah dikenal, dan melaporkan pesan itu.',
        'Menahan pembayaran dan meminta pengirim menyampaikan perintah tertulis lengkap dengan dokumen pendukungnya.',
        'Membalas pesan itu dan mengajukan pertanyaan tentang kegiatan untuk memastikan pengirimnya benar atasan.',
        'Mentransfer sebagian dana lebih dahulu dan menahan sisanya sampai atasan datang ke kantor.',
        'Mentransfer sesuai perintah karena suara atasan jelas terdengar dan urusannya tampak mendesak.',
    ], 'Soal menguji kewaspadaan terhadap suara tiruan berbasis kecerdasan buatan. Verifikasi lewat nomor yang sudah dikenal dan pelaporan memastikan kebenaran sekaligus memperingatkan organisasi. Meminta perintah tertulis menahan uang, tetapi dokumennya pun dapat dipalsukan dan atasan asli tidak tahu namanya dicatut. Mentransfer karena percaya pada suara paling lemah karena suara kini mudah ditiru dan uang sulit ditarik kembali.'],
    ['medium', 'Server aplikasi layanan unit Anda mati pada jam ramai dan perkiraan pulihnya belum ada. Puluhan warga sudah menunggu, sebagian datang dari tempat jauh. Anda petugas yang berjaga. Apa yang Anda lakukan?', [
        'Menjalankan prosedur cadangan dengan mencatat berkas, memberi kepastian, dan melapor ke pengelola.',
        'Melapor kepada pengelola server, mengumumkan gangguan, dan meminta warga menunggu sampai sistem pulih kembali.',
        'Menerima berkas warga secara manual tanpa nomor urut lalu memasukkannya ke aplikasi bila sempat.',
        'Meminta warga pulang dan datang lagi pada hari lain ketika aplikasi sudah dapat digunakan.',
        'Menunggu di meja tanpa pengumuman sampai teknisi menyelesaikan gangguan server.',
    ], 'Aspek yang diuji adalah kesiapan layanan saat teknologi gagal. Prosedur cadangan yang tercatat, kepastian bagi warga, dan laporan menjaga layanan tetap berjalan serta tertib. Melapor dan meminta warga menunggu itu terbuka, tetapi layanan berhenti tanpa batas waktu. Diam menunggu paling lemah karena warga tidak tahu apa yang terjadi dan gangguan mungkin belum dilaporkan.'],
    ['medium', 'Anda menemukan akun pegawai yang sudah pindah instansi tiga bulan lalu masih dapat membuka data pemohon. Pengelolaan akun bukan tugas Anda. Rekan menganggapnya biasa karena orang itu dikenal baik. Sikap Anda adalah...', [
        'Melaporkannya kepada pengelola sistem agar akses dicabut dan riwayat penggunaannya diperiksa.',
        'Memberi tahu pengelola sistem secara lisan bahwa akun pegawai tersebut tampaknya masih aktif sampai sekarang.',
        'Menghubungi pegawai yang sudah pindah itu dan memintanya tidak membuka aplikasi instansi lagi.',
        'Mengganti sendiri kata sandi akun tersebut memakai kata sandi lama yang masih tersimpan di unit.',
        'Membiarkannya selama pegawai itu dikenal baik dan tidak ada keluhan dari pemohon.',
    ], 'Soal menguji kepedulian pada keamanan data. Laporan kepada pengelola disertai pemeriksaan riwayat menutup celah dan mengungkap bila sudah ada penyalahgunaan. Pemberitahuan lisan yang samar dapat terlupa dan tidak memicu pemeriksaan. Membiarkannya paling lemah karena kepercayaan pribadi bukan dasar bagi seseorang untuk tetap mengakses data warga.'],
    ['medium', 'Anda diminta menerjemahkan dokumen perjanjian yang belum boleh diumumkan dalam waktu satu hari. Layanan penerjemah daring gratis tersedia dan cepat. Kemampuan bahasa asing Anda terbatas. Apa yang Anda lakukan?', [
        'Meminta bantuan penerjemah instansi atau alat resmi yang diizinkan untuk dokumen tertutup.',
        'Menerjemahkan sendiri dengan bantuan kamus dan meminta atasan memberi tambahan waktu bila diperlukan.',
        'Menyamarkan nama para pihak dan angka, menerjemahkan lewat layanan gratis, lalu mengisinya kembali.',
        'Memecah dokumen menjadi potongan kecil sebelum memasukkannya satu per satu ke layanan gratis.',
        'Memasukkan seluruh dokumen ke layanan gratis karena tenggatnya sempit dan hasilnya akan Anda periksa.',
    ], 'Aspek yang diuji adalah perlindungan dokumen tertutup. Penerjemah instansi atau alat yang diizinkan memberi hasil andal tanpa mengeluarkan isi dari kendali resmi. Menerjemahkan sendiri aman, tetapi mutu dan tenggatnya terancam oleh kemampuan yang terbatas. Memasukkan seluruh dokumen ke layanan gratis paling lemah karena isi rahasia keluar utuh dan pemeriksaan hasil tidak dapat menariknya kembali.'],
    ['hard', 'Rekan seunit berkali-kali menunda pembaruan keamanan di komputer kantornya karena aplikasi lama yang ia pakai dikhawatirkan tidak berjalan. Komputer itu tersambung ke jaringan yang sama dengan Anda. Sikap Anda adalah...', [
        'Mengajaknya melapor kepada pengelola TI agar aplikasi lama diuji dan pembaruan dijadwalkan.',
        'Mengingatkannya bahwa penundaan pembaruan membahayakan jaringan dan memintanya segera memasang.',
        'Melaporkan rekan itu kepada atasan sebagai pegawai yang tidak mematuhi aturan keamanan informasi.',
        'Memasang pembaruan di komputernya ketika ia keluar ruangan agar jaringan kantor segera terlindungi.',
        'Memastikan komputer Anda sendiri sudah diperbarui dan menyerahkan urusan komputernya kepada dirinya.',
    ], 'Soal menguji keamanan yang tetap memperhitungkan kelancaran kerja. Melibatkan pengelola TI menjawab kekhawatiran soal aplikasi sekaligus memastikan pembaruan terpasang. Mengingatkan agar segera memasang itu benar, tetapi aplikasi yang ia butuhkan dapat rusak. Sekadar mengurus komputer sendiri paling lemah karena celah di jaringan bersama tetap terbuka dan membahayakan data unit.'],
    ['easy', 'Unit Anda mulai memakai sistem berkas tanpa kertas. Sebagian rekan tetap mencetak setiap dokumen untuk diparaf sehingga alurnya menjadi dua kali. Anda sudah lancar memakai paraf elektronik. Apa yang Anda lakukan?', [
        'Menunjukkan cara paraf elektronik kepada rekan dan mengusulkan kesepakatan satu alur di unit.',
        'Memakai paraf elektronik secara konsisten dan menawarkan bantuan kepada rekan yang bertanya kepada Anda.',
        'Mengusulkan kepada atasan agar pencetakan dokumen dilarang dan mesin cetak unit segera dikurangi.',
        'Memindai dokumen cetakan rekan yang sudah diparaf lalu mengunggahnya ke sistem setiap sore.',
        'Ikut mencetak dokumen agar alurnya seragam dengan kebiasaan sebagian besar rekan.',
    ], 'Aspek yang diuji adalah peran mendorong perubahan digital. Menunjukkan caranya dan menyepakati satu alur mengatasi keraguan sekaligus menghapus pekerjaan ganda. Memberi contoh dan menunggu ditanya itu baik, tetapi rekan yang enggan bertanya tidak berubah. Ikut mencetak paling lemah karena kemampuan yang sudah Anda miliki ditinggalkan dan alur lama makin mengakar.'],
];
