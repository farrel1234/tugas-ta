<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Pemetaan Prefix 3 Digit Awal NIM Polibatam ke Program Studi
    |--------------------------------------------------------------------------
    |
    | Prefix diambil dari 3 digit angka pertama pada NIM mahasiswa Polibatam.
    | Daftar ini mudah diperluas jika ada program studi baru di masa depan.
    |
    */
    'prefixes' => [
        // Jurusan Teknik Informatika
        '331' => 'D3 Teknik Informatika',
        '431' => 'D4 Teknik Multimedia dan Jaringan',
        '432' => 'D4 Animasi',
        '433' => 'D4 Rekayasa Keamanan Siber',
        '434' => 'D4 Teknologi Rekayasa Perangkat Lunak',
        '435' => 'D4 Teknologi Geomatika',
        '436' => 'D4 Teknologi Rekayasa Multimedia',

        // Jurusan Manajemen Bisnis
        '311' => 'D3 Akuntansi',
        '411' => 'D4 Akuntansi Manajerial',
        '412' => 'D4 Administrasi Bisnis Terapan',
        '413' => 'D4 Logistik Perdagangan Internasional',

        // Jurusan Teknik Elektro
        '321' => 'D3 Teknik Elektronika Manufaktur',
        '322' => 'D3 Teknik Instrumentasi',
        '421' => 'D4 Teknik Mekatronika',
        '422' => 'D4 Teknik Robotika',
        '423' => 'D4 Teknologi Rekayasa Elektronika',
        '424' => 'D4 Teknologi Rekayasa Pembangkit Energi',

        // Jurusan Teknik Mesin
        '341' => 'D3 Teknik Mesin',
        '342' => 'D3 Teknik Perencanaan dan Konstruksi Kapal',
        '441' => 'D4 Teknologi Rekayasa Konstruksi Perkapalan',
        '442' => 'D4 Teknologi Rekayasa Pengelasan dan Fabrikasi',
        '443' => 'D4 Teknologi Rekayasa Metalurgi',
    ],

    'fallback' => 'Lainnya / Non-Mahasiswa',
];
