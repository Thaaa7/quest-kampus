<?php

/*
 * Ruangan Fakultas Teknik dan Kejuruan Undiksha, dari jadwal aSc Timetables (RUANGAN.pdf, 13 Oktober 2026).
 * Huruf kedua pada kode adalah gedung, angka ketiga adalah lantai (FTK.C.2.03.L = Gedung C, lantai 2).
 * Kode yang tidak memuat lantai (FTK.H.xx, FTK ILKOM.A.02) disimpan tanpa lantai.
 * Delapan Virtual Class tidak dimasukkan karena tidak punya ruang fisik untuk ditempeli QR.
 */

return [
    'buildings' => [
        'B' => 'Gedung B',
        'C' => 'Gedung C',
        'E' => 'Gedung E',
        'F' => 'Gedung F',
        'G' => 'Gedung G',
        'H' => 'Denpasar',
        'PUSKOM' => 'Puskom',
    ],

    // [kode gedung, kode ruangan, nama, lantai]
    'rooms' => [
        ['B', 'FTK.B.2.01.L', 'Lab Manajemen Informatika II', 2],
        ['B', 'FTK.B.2.03.L', 'Lab Jaringan Ilmu Komputer', 2],
        ['C', 'FTK.C.1.01.L', 'Lab LCI', 1],
        ['C', 'FTK.C.1.02.L', 'Lab MI I (Hybrid)', 1],
        ['C', 'FTK.C.1.03.L', 'Lab Komputer SI & ILKOM', 1],
        ['C', 'FTK.C.2.02.L', 'Lab SI DAN (Hybrid)', 2],
        ['C', 'FTK.C.2.03.L', 'Lab Komputer Dasar', 2],
        ['E', 'FTK.E.1.01.L', 'IKI Barat (Hybrid)', 1],
        ['E', 'FTK.E.1.02.L', 'IKI Timur (Hybrid)', 1],
        ['E', 'FTK.E.2.02', 'R. Kuliah SI', 2],
        ['E', 'FTK.E.2.03', 'R. Kuliah PTI', 2],
        ['E', 'FTK.E.2.04', 'Ruang Kuliah TRPL/ILKOM', 2],
        ['F', 'FTK.F.3.02', 'R. Kuliah Bisma 11', 3],
        ['G', 'FTK.G.2.01', 'R. Kuliah Bisma 12', 2],
        ['G', 'FTK.G.2.02', 'R. Kuliah Bisma 13', 2],
        ['G', 'FTK.G.2.03', 'R. Kuliah Bisma 14', 2],
        ['G', 'FTK.G.2.04', 'R. Kuliah Bisma 15', 2],
        ['G', 'FTK.G.2.05', 'R. Kuliah Bisma 16', 2],
        ['H', 'FTK.H.01', 'PTI Denpasar', null],
        ['H', 'FTK.H.02', 'SI Denpasar', null],
        ['H', 'FTK.H.03', 'ILKOM Denpasar', null],
        ['PUSKOM', 'FTK ILKOM.A.02', 'Lab Puskom Timur', null],
    ],

    // Ruangan contoh lama => ruangan asli pengganti. Dipakai migrasi supaya data yang sudah ada (laporan, QR) tetap utuh.
    'legacy' => [
        'C-302' => 'FTK.C.2.03.L',
        'C-301' => 'FTK.B.2.03.L',
        'C-104' => 'FTK.C.1.03.L',
        'C-210' => 'FTK.C.2.02.L',
        'A-105' => 'FTK.E.2.02',
        'A-201' => 'FTK.E.2.03',
        'A-301' => 'FTK.E.2.04',
        'B-105' => 'FTK.G.2.01',
        'B-210' => 'FTK.G.2.02',
        'B-T01' => 'FTK.B.2.01.L',
        'P-101' => 'FTK.C.1.01.L',
        'P-201' => 'FTK.E.1.01.L',
    ],
];
