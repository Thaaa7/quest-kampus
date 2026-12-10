<?php

/*
- Ruangan Fakultas Teknik dan Kejuruan Undiksha sesuai denah fisik Kampus Pusat (Gedung A, B, C, dan E).
- Huruf kedua pada kode adalah gedung, angka ketiga adalah lantai (FTK.C.2.03.L = Gedung C, lantai 2).
 */

return [
    'buildings' => [
        'A' => 'Gedung A',
        'B' => 'Gedung B',
        'C' => 'Gedung C',
        'E' => 'Gedung E',
    ],

    // [kode gedung, kode ruangan, nama, lantai]
    'rooms' => [
        // Gedung A (Dekanat) - Lantai 1 & Lantai 2
        ['A', 'FTK.A.1.01', 'R. Sidang Dekanat', 1],
        ['A', 'FTK.A.1.02', 'Ruang J', 1],
        ['A', 'FTK.A.1.03', 'R. Administrasi Umum & Kemahasiswaan', 1],
        ['A', 'FTK.A.2.01', 'Ruang Microteaching', 2],
        ['A', 'FTK.A.2.02', 'Ruang Ujian', 2],
        ['A', 'FTK.A.2.03', 'R. Perlengkapan', 2],

        // Gedung B - Lantai 2
        ['B', 'FTK.B.1.01', 'R. Prodi D3 Manajemen Informatika', 1],
        ['B', 'FTK.B.1.02', 'R. Dosen Manajemen Informatika', 1],
        ['B', 'FTK.B.2.01.L', 'Lab Manajemen Informatika II', 2],
        ['B', 'FTK.B.2.03.L', 'Lab Jaringan Ilmu Komputer', 2],

        // Gedung C - Lantai 1 & Lantai 2
        ['C', 'FTK.C.1.01.L', 'Lab LCI', 1],
        ['C', 'FTK.C.1.02.L', 'Lab MI I (Hybrid)', 1],
        ['C', 'FTK.C.1.03.L', 'Lab Komputer SI & ILKOM', 1],
        ['C', 'FTK.C.2.02.L', 'Lab SI DAN (Hybrid)', 2],
        ['C', 'FTK.C.2.03.L', 'Lab Komputer Dasar', 2],

        // Gedung E - Lantai 1 & Lantai 2
        ['E', 'FTK.E.1.01.L', 'IKI Barat (Hybrid)', 1],
        ['E', 'FTK.E.1.02.L', 'IKI Timur (Hybrid)', 1],
        ['E', 'FTK.E.2.02', 'R. Kuliah SI', 2],
        ['E', 'FTK.E.2.03', 'R. Kuliah PTI', 2],
        ['E', 'FTK.E.2.04', 'Ruang Kuliah TRPL/ILKOM', 2],
    ],

    // Ruangan contoh lama => ruangan asli pengganti.
    'legacy' => [
        'C-302' => 'FTK.C.2.03.L',
        'C-301' => 'FTK.B.2.03.L',
        'C-104' => 'FTK.C.1.03.L',
        'C-210' => 'FTK.C.2.02.L',
        'A-105' => 'FTK.E.2.02',
        'A-201' => 'FTK.E.2.03',
        'A-301' => 'FTK.E.2.04',
        'B-105' => 'FTK.A.1.01',
        'B-210' => 'FTK.A.2.01',
        'B-T01' => 'FTK.B.2.01.L',
        'P-101' => 'FTK.C.1.01.L',
        'P-201' => 'FTK.E.1.01.L',
    ],
];