<?php

/*
| Aturan operasional Lapor Fasilitas Kampus. Angka-angka ini terpusat
| di sini dan dapat disesuaikan tanpa mengubah kode inti.
*/

return [

    'urgent' => [
        // Minimal konfirmasi dalam jendela waktu agar laporan naik prioritas menjadi Mendesak.
        'threshold' => 10,
        'window_minutes' => 60,
    ],

    'certificates' => [
        'madya' => [
            'key' => 'madya',
            'name' => 'E-Sertifikat Kontribusi Madya',
            'label' => 'Kontribusi Madya',
            'code' => 'M',
            'skp' => 5,
            'min_valid_reports' => 5,
        ],
        'utama' => [
            'key' => 'utama',
            'name' => 'E-Sertifikat Kontribusi Utama',
            'label' => 'Kontribusi Utama',
            'code' => 'U',
            'skp' => 10,
            'min_valid_reports' => 15,
        ],
    ],

    // Laporan hanya bisa dibuat atau dikonfirmasi dalam rentang ini setelah memindai QR ruangan.
    'scan_ttl_minutes' => 30,

    // Laporan otomatis ditandai untuk audit admin bila satu akun melapor terlalu cepat.
    'auto_flag' => [
        'max_reports' => 3,
        'window_minutes' => 10,
    ],

    'photo_max_kb' => 8192,

    // Tempat foto laporan disimpan: "disk" (storage/app/private) atau "database".
    // Pakai "database" di hosting dengan disk sementara, misalnya Render paket gratis.
    'photo_store' => env('LF_PHOTO_STORE', env('KQ_PHOTO_STORE', 'disk')),

    // Alasan baku penutupan laporan bodong / tidak valid.
    'reject_reasons' => [
        'Kerusakan tidak ditemukan di lokasi',
        'Foto tidak sesuai ruangan',
        'Laporan palsu atau tidak relevan',
        'Duplikat dari laporan lain',
    ],

];
