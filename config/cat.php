<?php

/*
 | Konfigurasi Simulasi CAT SKD CPNS.
 | PERIKSA passing grade & jumlah soal pada pengumuman resmi seleksi
 | CPNS tahun yang kamu ikuti (SSCASN / BKN), nilainya bisa berubah.
 */
return [
    // Durasi SKD penuh (detik): 100 menit
    'full_duration' => 6000,

    // Jumlah soal SKD resmi per kategori
    'quota' => ['TWK' => 30, 'TIU' => 35, 'TKP' => 45],

    // Nilai ambang batas (passing grade) per kategori
    'passing' => ['TWK' => 65, 'TIU' => 80, 'TKP' => 166],

    // Skor maksimum per soal
    'max_per_question' => 5,

    'categories' => [
        'TWK' => 'Tes Wawasan Kebangsaan',
        'TIU' => 'Tes Intelegensia Umum',
        'TKP' => 'Tes Karakteristik Pribadi',
    ],
];
