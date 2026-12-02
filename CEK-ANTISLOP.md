# Cek antislop (Delivery Gate)

Mode: DURING. Arah desain sejak 2 Desember 2026: RPG pixel art modern, tema gelap, dari DESIGN.md Kampus Quest milik pemilik (bagian paling bawah). Arah sebelumnya: Pixel Art terang (1 Desember), kampus resmi (20 November).
Diperiksa pertama 20 November 2026, diperiksa ulang 27 November 2026 dengan headless Chrome (390 px dan 1440 px), 17 feature test, dan uji klik alur lengkap 37 langkah (lihat bagian bawah).

## Hard Gate

| Aturan | Status | Bukti |
| --- | --- | --- |
| R-02 tanda pisah panjang | PASS | Pencarian karakter U+2014, U+2192, U+2197 di resources, app, config, lang, seeder: 0 hasil. |
| R-03 mobile | PASS | Cek `scrollWidth > clientWidth` di 35 screenshot: tidak ada overflow. Tabel lebar bergulir di dalam kartunya. Tombol minimal 44 sampai 48 px. |
| R-17, R-36 angka dan klaim | PASS | Tidak ada statistik pemasaran. Semua angka berasal dari database. |
| R-18, R-38 data karangan | PASS | Tidak ada testimoni. Akun demo bernama "Mahasiswa Demo 01", foto demo bertuliskan "Foto contoh". |
| R-23 aset | PASS | Logo memakai wordmark teks dan kotak `[LOGO KAMPUS]`. Avatar berupa inisial. Lencana tier memakai ikon shield. |
| R-24, R-26 navigasi dan kontrol | PASS | Klik satu per satu: Masuk ke /pindai, salah sandi ke pesan error, kategori duplikat ke peringatan + tautan, Terbitkan tanpa foto ke validasi, kamera ke foto tersimpan, Konfirmasi ke state "Sudah Kamu Konfirmasi", tab Quest Saya, Semua waktu di peringkat, Klaim ke nomor seri, Unduh PDF ke file PDF, Tandai Sedang Dikerjakan ke status dikerjakan, Selesaikan Quest nonaktif sampai foto After ada lalu sukses, filter gedung dan kategori, Tolak tanpa alasan ke error, Tolak ke penalti, Loloskan ke tanda dicabut dan tiket tetap di antrean, tab Semua laporan aktif ke laporan tanpa tanda, Tambah Ruangan duplikat ke error, Cetak Stiker nonaktif sampai ada centang lalu membuka halaman cetak, Menu admin di HP membuka dan menutup. |
| R-25 kontras | PASS | Teks terendah 4.70:1 (#9A5B0B di #F7EEDC). Border input #8A8F86 3.31:1. |
| R-27 state | PASS | Kosong, gagal, dan memuat ada di Quest Saya, Profil Ruangan, Antrean, Moderasi, Statistik, Verifikasi, Pindai (izin ditolak, QR asing), form (tombol "Menerbitkan..."). |
| R-28 FAQ | PASS | Tidak ada FAQ. |
| R-32 keyboard | PASS | Skip link, focus outline 2 px, dialog `<dialog>` tertutup dengan Escape (diuji), filter memakai tombol Terapkan bukan auto-submit. |
| R-33 skrip patch | PASS | Tidak ada skrip yang mengubah file sumber. |
| R-34, R-21 tema | PASS | Satu tema terang. Satu-satunya layar gelap adalah viewfinder kamera. |
| R-35 verifikasi | PASS | Server dijalankan, semua alur di atas diklik di Chrome, console bersih. Daftar klik 27 November ada di bagian bawah. |
| R-37 arah desain | PASS | Arah dari pemilik dan DESIGN.md dari Stitch. |
| R-39 semantik | PASS | `lang="id"`, `<title>` unik, landmark header/nav/main, label terlihat di setiap field, `aria-label` di tombol ikon, `cursor: pointer` di base CSS, `[hidden]` selalu menang. Zoom tidak dikunci. |
| R-40 performa | PASS | Foto memakai `width`/`height` atau rasio, font dan ikon di-host sendiri, tidak ada skrip pihak ketiga. Skor Lighthouse tidak diukur. |

## Purpose-Gate dan Liveliness

| Aturan | Status | Bukti |
| --- | --- | --- |
| R-01, R-10, R-12, R-13 | PASS | Tanpa gradien warna, glow, atau glassmorphism. Bayangan hanya di dialog. |
| R-04, R-22 | PASS | Ikon Material Symbols dipilih per kategori fasilitas, disalin sebagai SVG. Tidak ada ilustrasi. |
| R-06 | PASS | Plus Jakarta Sans untuk UI, IBM Plex Mono hanya untuk kode, nomor seri, HP, dan stopwatch. |
| R-09, R-14, R-19 | PASS | Cap status menandai status nyata. Daftar memakai baris, bukan grid kartu identik. Satu-satunya gerak adalah stopwatch. |
| Liveliness | PASS | Fokus per layar: HP (M3), stopwatch (M6, W1), XP (M8), ruangan kritis (W4). Satu aksen merah untuk Raid Boss. Motif: meter HP 10 segmen, cap status, nomor quest. |
| R-05, R-11, R-15, R-16, R-29, R-30, R-31 | PASS | Tanpa baris kartu statistik. Radius 2, 6, 8 px. Tombol memakai kalimat dari alur. Palet 2 inti + 1 aksen. Alasan desain ada di dokumen paket prompt Stitch. |

## Pemeriksaan ulang 27 November 2026: alur dokumen Kampus Quest

Uji klik memakai Chromium dengan kamera palsu yang menayangkan QR ruangan A-201, database Postgres baru dari `kq:setup`, dan tiga peran. Hasil: 37 dari 37 langkah lulus, console tanpa error JS.

### Yang diperbaiki

| No | Masalah | Aturan | Perbaikan |
| --- | --- | --- | --- |
| 1 | Admin hanya bisa memoderasi laporan yang ditandai. Laporan spam yang tidak pernah ditandai tidak bisa ditolak. | Alur ADM, R-26 | Tab "Ditandai" dan "Semua laporan aktif". Tolak tersedia di keduanya, Loloskan hanya untuk laporan yang ditandai. |
| 2 | Mahasiswa bisa mengonfirmasi laporan dari mana saja lewat tautan, tanpa memindai QR ruangan. | Tahap 2B | Konfirmasi butuh pindaian QR ruangan itu dalam 30 menit terakhir, sama seperti melapor. Tanpa pindaian, halaman menampilkan arahan "Pindai QR" dan POST langsung ditolak. |
| 3 | Halaman Gedung & Ruangan crash di console bila ada gedung tanpa ruangan. | R-26, R-35 | Skrip cetak stiker berhenti bila tombolnya tidak ada. |
| 4 | Papan peringkat memuat mahasiswa di bawah 500 XP. | Tabel tier | Hanya mahasiswa Tier 1 ke atas yang tampil. |
| 5 | Label teknisi "Mulai Kerjakan" berbeda dari alur ("In Progress"). | R-15 | Diganti "Tandai Sedang Dikerjakan", pesan error di layanan ikut disesuaikan. |
| 6 | Pesan tolak menyebut "riwayat moderasi" yang tidak ada di sistem. | R-36, R-38 | Kalimat diganti dengan efek yang benar: XP pelapor berkurang 20 dan tiket keluar dari antrean. |
| 7 | Kamera lapor di HP: foto kadang tidak menempel ke form. | R-26 | `video.play()` dipanggil eksplisit; bila browser menolak menempelkan foto, form membuka kamera bawaan HP. Blob kosong memunculkan pesan "Foto gagal disimpan". |
| 8 | Grafik Raid Boss hanya bisa dibaca dengan hover. | R-32, dataviz | Tabel angka per minggu bisa dibuka di bawah grafik. Kalimat "Arahkan kursor" dihapus. |

### Teks yang ditulis ulang (antislop-copywriting)

- Halaman masuk: kalimat tiga kata kerja berderet diganti dengan cara kerja yang nyata (lapor dari QR, XP cair saat teknisi selesai).
- Pemindai: aturan lokasi kini menyebut pelaku dan berlaku juga untuk konfirmasi.
- Form lapor: "Laporan palsu dikenai -20 XP" diganti dengan pelaku (admin) dan syaratnya. Petunjuk foto dipersingkat.
- Profil ruangan, verifikasi, dan pesan sertifikat: kalimat pasif tanpa pelaku diubah jadi aktif.
- Pemindaian ulang: tidak ada tanda pisah panjang, panah dekoratif, atau kata promosi di views dan app.

### Daftar klik R-35 (27 November)

1. Masuk sebagai mahasiswa, pemindai terbuka dan kamera membaca QR A-201, profil ruangan menampilkan 100/100.
2. Lapor: pilih kategori, ambil foto dari kamera, isi keterangan, Terbitkan Quest. HP turun 20, pelapor tercatat First Discoverer, +5 XP.
3. Mahasiswa kedua memilih kategori yang sama: muncul peringatan dan tautan ke laporan yang ada; tetap menekan Terbitkan dialihkan ke Join Party.
4. Konfirmasi Masalah Ini berhasil; konfirmasi ke-10 dalam satu jam menjadikan quest Raid Boss, HP turun ke zona merah, stopwatch publik berjalan dan terlihat mahasiswa lain.
5. Mahasiswa dengan izin kamera ditolak: pemindai menampilkan "Kamera belum diizinkan"; halaman Join Party tidak punya tombol konfirmasi, hanya arahan pindai; POST langsung tidak tercatat.
6. Teknisi: Raid Boss di panel teratas, Tandai Sedang Dikerjakan, Selesaikan Quest nonaktif sampai foto After ada, lalu selesai. Stopwatch berhenti, HP 100/100, pelapor +45 XP, 10 anggota party masing-masing +15 XP.
7. Teknisi menandai laporan "kerusakan tidak ditemukan" untuk admin. Tab dan filter antrean terbuka.
8. Quest Saya (aktif, selesai, ditolak), Peringkat (bulan ini, semua waktu), Profil, Pindai terbuka.
9. Klaim E-Sertifikat aktif di 1.500 XP, nomor seri terbit, PDF memuat nama, NIM, Total XP, laporan valid, nomor seri, dan QR. Verifikasi tanpa login lewat QR dan nomor seri; nomor seri palsu ditangani.
10. Admin: statistik terbuka, tabel angka Raid Boss bisa dibuka; tab Semua laporan aktif memoderasi laporan tanpa tanda; Tolak sebagai Spam mengurangi 20 XP; Loloskan mencabut tanda; ubah ruangan; tambah gedung dan ruangan; Cetak Stiker nonaktif sampai ada centang.
11. Peringkat tidak memuat mahasiswa di bawah 500 XP. Keluar kembali ke halaman masuk.

Belum diuji: klik di HP fisik pengguna. Kamera palsu Chromium tidak meniru perilaku izin kamera tiap merek HP.

## Ganti gaya ke Pixel Art, 1 Desember 2026

Arah dari pemilik: file design.md "Pixel Art" dan instruksi gaya (Press Start 2P, `image-rendering: pixelated`, bingkai piksel, palet terbatas, variabel `--pixel-size: 4px`). Pilihan pemilik di sesi ini: ganti gaya semua halaman tanpa mengubah fungsi, Press Start 2P hanya untuk judul, tombol, dan angka, isi teks memakai font piksel yang mudah dibaca, pratinjau sebelum deploy.

### Keputusan dan alasannya

| Keputusan | Alasan |
| --- | --- |
| Palet: tinta #1A1A1A, putih, biru #0066FF untuk aksi. Hijau #007A33, kuning #F8B800, merah #D82800 hanya untuk status HP, Raid Boss, dan selesai. | Palet terbatas sesuai .md. Warna status tetap punya arti, bukan dekorasi (R-01, R-29). |
| Isi teks memakai VT323, bukan Pixelify Sans. | Pixelify Sans dicoba lebih dulu. Di HP, huruf B, C, dan angka 5 terbaca seperti 8, 0, dan S, jadi "C-302" terbaca "0-302" dan "1.585 XP" terbaca "1.S8S XP". VT323 membedakan semuanya (uji perbandingan 7 font). |
| Sudut bertakik lewat `clip-path`, fokus tombol digambar sebagai garis putus-putus di dalam tombol. | Takik adalah ciri piksel. `clip-path` memotong apa pun di luar bingkai, jadi cincin fokus dipindah ke dalam supaya tetap terlihat (R-32). |
| Tombol bergaya arcade: bayangan dalam kanan bawah, saat ditekan pindah ke kiri atas dan turun 2 px. | Umpan balik tekan yang jelas, tanpa animasi meluncur. |
| Bar HP berbingkai tinta, ruas kosong diarsir pola papan catur. | Arsiran (dithering) dari panduan, dipakai untuk satu arti saja: kapasitas yang hilang. |
| Gerak: kursor kedip di judul masuk dan pemindai (berhenti setelah 5 detik), ruas HP merah berkedip 3 kali saat kritis, transisi bertahap `steps()`. | Gerak instan dan kedip dari panduan. Batas 5 detik mengikuti WCAG 2.2.2. Animasi masuk fade-up dan hover scale dari .md tidak dipakai karena bertentangan dengan "instant transitions" dan termasuk animasi template (R-19). |
| Satu tema terang. | .md mendukung terang dan gelap, tapi pemilik tidak memintanya di sesi ini. Tema gelap bisa ditambah nanti. |
| Testimoni, paket harga, dan landing page dari template tidak dibuat. | Pemilik memilih mengganti gaya halaman yang ada. Testimoni dan harga tanpa data asli melanggar R-17, R-18. |
| PDF e-sertifikat tidak diubah. | Dokumen resmi untuk SKP BEM, dibuat dompdf terpisah dari CSS aplikasi. |

### Bukti

| Cek | Hasil |
| --- | --- |
| Kontras teks | Tinta di putih 17.4:1, abu #4A4A4A 8.9:1, putih di biru 4.83:1, biru tua di biru muda 7.05:1, hijau 5.48:1, kuning tua 5.93:1, merah 4.97:1, merah tua di merah muda 5.12:1. Pasangan biru di biru muda (4.14:1) dan merah di merah muda (4.23:1) diganti. |
| Overflow 390 px | 13 halaman dicek. Dua form filter (antrean teknisi, statistik) sempat melebar karena Press Start 2P; diperbaiki dengan `flex-wrap`. |
| Fungsi | 17 feature test lulus. Uji klik alur lengkap 37 dari 37 lulus, console tanpa error. |
| Fokus keyboard | Tab ke tombol Masuk: garis putus-putus putih di dalam tombol terlihat. |
| Font | Press Start 2P dan VT323 di-host sendiri lewat @fontsource; dicek termuat di setiap halaman. |

### Uji pindai QR ruangan (1 Desember 2026)

Stiker asli dari halaman cetak, dipasang di gambar dinding 1280 x 720 dan diumpankan sebagai kamera ke Chromium. Pemindai membaca dengan jsQR (Chromium di Linux tidak punya BarcodeDetector, jadi jalur cadangan ini yang diuji).

| Kondisi | Hasil |
| --- | --- |
| Kamera: stiker dekat | Ruangan terbuka, 0,5 detik |
| Kamera: stiker kecil di pinggir bingkai | Terbuka, 0,4 detik |
| Kamera: miring 22 derajat dengan perspektif | Terbuka, 0,5 detik |
| Kamera: buram dan redup | Terbuka, 0,8 detik |
| Kamera: silau, kontras rendah | Terbuka, 0,5 detik |
| Kamera: QR situs lain | Dialog "QR asing", tetap di halaman pindai |
| Kamera: QR Kampus Quest dari domain lain | Dialog "QR asing" |
| Kamera: alamat benar tapi https di halaman http | Sebelumnya ditolak sebagai QR asing. Diperbaiki: host dan path /r/kode dicocokkan, skema mengikuti halaman. Sekarang terbuka. |
| Kamera: alamat dengan garis miring di akhir | Terbuka |
| Foto QR (kamera ditolak), foto HP 3024 x 4032: stiker kecil, miring, redup | Semua terbuka. Sebelumnya foto kecil dan redup gagal karena foto 4000 px diperkecil sekali jalan sehingga bergerigi; sekarang diperkecil bertahap dengan penghalusan tinggi dan dicoba di dua ukuran. |
| Foto QR: foto terlalu buram | Pesan "QR belum terbaca. Foto lebih dekat..." |
| Kamera bawaan HP: buka alamat stiker saat belum masuk | Diarahkan ke halaman masuk, setelah masuk kembali ke ruangan, form lapor terbuka |
| Fokus keyboard tombol Foto QR | Cincin fokus sebelumnya terpotong sudut bertakik; dipindah ke dalam tombol |

### Ruangan asli FTK (1 Desember 2026)

Sumber: RUANGAN.pdf dari pemilik (jadwal aSc Timetables FTK Undiksha, 30 halaman). Dipakai 22 ruangan fisik; 8 Virtual Class tidak dimasukkan karena tidak punya pintu untuk ditempeli QR. Gedung dan lantai dibaca dari kode (FTK.C.2.03.L = Gedung C, lantai 2). Empat kode tanpa lantai (FTK.H.01 sampai 03, FTK ILKOM.A.02) disimpan tanpa lantai, tidak ditebak (R-17, R-38). Nama ditulis seperti di PDF dengan huruf besar-kecil biasa; singkatan (SI, PTI, TRPL, ILKOM, IKI, LCI, MI) dan "DAN" pada "Lab SI DAN (Hybrid)" dibiarkan apa adanya karena artinya tidak jelas dari sumber.

Database yang sudah berjalan diubah lewat migrasi di tempat: 12 ruangan contoh diganti ruangan asli tanpa menghapus laporan, konfirmasi, XP, atau token QR; 10 ruangan sisanya dibuat baru. Diuji di Postgres berisi data lama (21 quest, 59 konfirmasi, total XP sama sebelum dan sesudah) dan di database kosong (22 ruangan, 7 gedung). Tes otomatis 20 lulus, uji klik 37 dari 37 lulus.


## Tema gelap RPG dan layout responsif dari DESIGN.md, 2 Desember 2026

Arah dari pemilik: DESIGN.md Kampus Quest (malam navy, aksi emas, tautan teal, kartu berbayangan keras, tombol 3D, Pixelify Sans + Space Grotesk, navbar HUD lengket). Pilihan pemilik di sesi ini: tampilan dan layout responsif saja (fitur baru seperti aset, eskalasi manual, Akun & Akses tidak dibuat), ilustrasi piksel dibuat sendiri, nama menu mengikuti DESIGN.md, langsung deploy.

### Keputusan dan alasannya

| Keputusan | Alasan |
| --- | --- |
| Token warna persis tabel DESIGN.md; nama token lama dipertahankan. | View lama ikut berubah tanpa disunting satu per satu. |
| Pixelify Sans hanya untuk judul halaman dan bagian (22 px ke atas); angka XP, HP, ID tiket memakai monospace sistem; judul kartu data memakai Space Grotesk tebal. | Sesuai tabel tipografi DESIGN.md. Angka 5 di Pixelify tetap mirip S walau 32 px, jadi semua angka di monospace. |
| Satu navbar HUD untuk mahasiswa, teknisi, admin; di bawah 768 px tautan pindah ke panel Menu (`details/summary`, status terbuka terbaca pembaca layar, Escape menutup dan mengembalikan fokus). | Bagian 2 DESIGN.md. Menggantikan navigasi bawah mahasiswa dan sidebar admin. |
| Bilah aksi lengket di bawah layar dihapus; tombol aksi utama ada setelah isi form. | DESIGN.md: aksi utama setelah isi form supaya terjangkau saat keyboard ponsel terbuka. |
| Tabel antrean dan Data Kampus jadi kartu di bawah 1024 px (dua kolom di 768 sampai 1023 px), tabel mulai 1024 px. | Tabel layout DESIGN.md. Label kolom ikut tampil lewat `data-label`. |
| Beranda mahasiswa baru: banner, quest aktif terakhir, status gedung, kartu karakter (tier, bar XP, XP tertunda), aktivitas terbaru. Semua dari data yang sudah ada. | Peta layar DESIGN.md. Status gedung tidak menautkan ke profil ruangan, karena membuka profil ruangan dihitung sebagai pindai QR (akan membuka celah lapor dari jauh). Ada tes yang memastikan token QR tidak muncul di Beranda. |
| Ilustrasi `kampus-malam.svg` dibuat sendiri (generator di `resources/art/kampus-malam.py`), bukan `.webp`. | File di DESIGN.md tidak ada di laptop. SVG piksel tetap tajam di semua lebar. Isinya gedung kampus malam dengan stiker QR di samping pintu. |
| Font Pixelify Sans dan Space Grotesk dari @fontsource, lisensi OFL-1.1 di paketnya. | DESIGN.md meminta lisensi dicatat dan font disimpan lokal. |
| Akun demo dengan tombol Isi hanya muncul bila `APP_ENV=local`. | Peta layar Masuk di DESIGN.md; situs live tidak menampilkan kata sandi. |
| Stiker cetak tetap putih dengan tinta hitam di tema gelap. | Bagian QR cetak DESIGN.md. |

### Bukti

| Cek | Hasil |
| --- | --- |
| Kontras | Teks di panel 13.04:1, teks redup 8.05:1, teal 9.38:1, teks tombol emas 11.71:1, merah di panel 7.39:1, batas kontrol vs input 4.93:1 dan vs kartu 3.81:1, fokus 14.68:1. Garis pemisah 1.43:1 hanya dekoratif (diizinkan DESIGN.md). |
| Lebar 320, 375, 768, 1024, 1440 px | 15 halaman per lebar (75 tangkapan), tanpa overflow horizontal dan tanpa error JS. Panel Menu dibuka di 320 dan 375 px: pas selebar layar. |
| Fungsi | 21 feature test lulus (termasuk tes Beranda baru). Uji klik alur lengkap 37 dari 37 lulus. |
| Pemindai QR | Kamera: 9 dari 9 kondisi lulus. Kondisi buram dan redup sempat gagal dengan stiker baru, jadi pemindai mendapat putaran ketiga: seluruh tampilan diperkecil ke 480 px. Foto QR: 4 dari 4 lulus. |
