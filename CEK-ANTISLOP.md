# Cek antislop (Delivery Gate)

Mode: DURING. Arah desain: kampus resmi, gamifikasi halus (pilihan pemilik), dial ENERGY 1, RHYTHM 2, MOTION 1.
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
