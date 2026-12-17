<?php

/*
| Konfigurasi Lapor Fasilitas Kampus (PHP native).
| Sesuaikan bagian 'db' dengan MySQL di laptop (Laragon: user root, sandi kosong).
| Nilai bisa juga ditimpa lewat environment variable (DB_HOST, DB_DATABASE, ...).
*/

// DATABASE_URL (mis. dari Supabase) mengisi koneksi sekaligus: postgresql://user:sandi@host:5432/postgres
$dbUrl = getenv('DATABASE_URL') ? parse_url(getenv('DATABASE_URL')) : [];
$dbDriver = getenv('DB_CONNECTION') ?: (str_starts_with($dbUrl['scheme'] ?? '', 'postgres') ? 'pgsql' : 'mysql');

return [

    'app_name' => 'Lapor Fasilitas Kampus',
    'timezone' => 'Asia/Makassar',
    // Kosongkan agar alamat dasar dideteksi otomatis. Isi bila di balik proxy, mis. https://lapor.example.com
    'url' => getenv('APP_URL') ?: '',
    'debug' => getenv('APP_DEBUG') !== false ? getenv('APP_DEBUG') === 'true' : true,

    // file (Laragon, Railway) atau database (Vercel: tiap permintaan bisa dilayani instance berbeda)
    'session_driver' => getenv('SESSION_DRIVER') ?: (getenv('VERCEL') ? 'database' : 'file'),

    'db' => [
        // mysql (Laragon) atau pgsql (Supabase / PostgreSQL)
        'driver' => $dbDriver,
        'host' => getenv('DB_HOST') ?: ($dbUrl['host'] ?? '127.0.0.1'),
        'port' => getenv('DB_PORT') ?: ($dbUrl['port'] ?? ($dbDriver === 'pgsql' ? '5432' : '3306')),
        'database' => getenv('DB_DATABASE') ?: (isset($dbUrl['path']) ? ltrim($dbUrl['path'], '/') : 'quest_kampus'),
        'username' => getenv('DB_USERNAME') ?: (isset($dbUrl['user']) ? rawurldecode($dbUrl['user']) : 'root'),
        'password' => getenv('DB_PASSWORD') ?: (isset($dbUrl['pass']) ? rawurldecode($dbUrl['pass']) : ''),
        // Supabase mewajibkan SSL: isi "require". Kosongkan untuk MySQL / PostgreSQL lokal.
        'sslmode' => getenv('DB_SSLMODE') ?: (str_contains($dbUrl['host'] ?? '', 'supabase') ? 'require' : ''),
        // PostgreSQL saja: simpan tabel di skema sendiri bila database dipakai bersama aplikasi lain.
        'schema' => getenv('DB_SCHEMA') ?: '',
    ],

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
    'photo_store' => getenv('LF_PHOTO_STORE') ?: 'disk',

    // Batas percobaan login per akun + IP per menit.
    'login_attempts_per_minute' => 6,

    // Surat Laporan Sarpras (PDF resmi berkop Undiksha).
    'letter' => [
        // Nomor surat: LFK-0002/UN48.10/SP-LFK/XII/2026
        'code' => 'UN48.10/SP-LFK',
        'recipient' => 'Dekan / Wakil Dekan II Fakultas Teknik dan Kejuruan Universitas Pendidikan Ganesha',
        // Isi nama dan NIP Wakil Dekan II agar tercetak di kolom "Mengetahui".
        'vice_dean_name' => '',
        'vice_dean_nip' => '',
        'letterhead' => [
            'ministry' => 'Kementerian Pendidikan Tinggi, Sains, dan Teknologi',
            'university' => 'Universitas Pendidikan Ganesha',
            'faculty' => 'Fakultas Teknik dan Kejuruan',
            'unit' => 'Sistem Pelaporan dan Pemeliharaan Sarana Prasarana (Kampus Quest)',
            'address' => 'Alamat: Kampus Tengah Undiksha, Jalan Udayana No. 11, Singaraja - Bali, Kode Pos: 81112',
            'contact' => 'E-mail: ftk@undiksha.ac.id | Website: https://ftk.undiksha.ac.id/',
        ],
    ],

    // Alasan baku penutupan laporan bodong / tidak valid.
    'reject_reasons' => [
        'Kerusakan tidak ditemukan di lokasi',
        'Foto tidak sesuai ruangan',
        'Laporan palsu atau tidak relevan',
        'Duplikat dari laporan lain',
    ],

];
