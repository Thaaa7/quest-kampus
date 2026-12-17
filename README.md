# Lapor Fasilitas Kampus (PHP native)

Versi tanpa framework dari branch `revisi/denah-dosen` repo `quest-kampus`. Fitur, tampilan, dan alurnya sama dengan versi Laravel: mahasiswa memindai QR ruangan lalu melapor atau mengonfirmasi kerusakan, teknisi menyelesaikan laporan dengan foto bukti, admin mengaudit laporan, mengelola akun, gedung, ruangan, stiker QR, dan denah. Rekap laporan bisa diunduh sebagai PDF atau CSV, juga sebagai **Surat Laporan Sarpras** resmi berkop Undiksha (per laporan atau rekap periode), dan e-sertifikat bisa diverifikasi publik lewat QR.

Laravel sudah tidak dipakai. Composer hanya memasang dua library: `dompdf/dompdf` untuk PDF dan `bacon/bacon-qr-code` untuk QR.

## Kebutuhan

- PHP 8.1 atau lebih baru dengan ekstensi `pdo_mysql`, `mbstring`, `fileinfo`, `dom`, `gd`
- Composer 2 (sudah ada di Laragon)
- MySQL atau MariaDB (Laragon atau XAMPP)
- Node.js tidak diperlukan: CSS dan JS hasil build sudah ada di `public/assets`

## Menjalankan

### Cara cepat (Windows + Laragon)

1. Buka Laragon, tekan **Start All**.
2. Klik dua kali `jalankan.bat`.

Skrip itu memasang library (sekali saja, butuh internet), membuat database `quest_kampus` beserta tabel dan data demo bila belum ada, lalu membuka http://127.0.0.1:8000.

### Cara manual

```bash
composer install
php database/setup.php                       # buat database, tabel, dan data demo
php -S localhost:8000 -t public server.php   # jalankan server
```

### Lewat Apache Laragon (http://nama-folder.test)

Taruh folder proyek di `C:\laragon\www`, jalankan `composer install` dan `php database/setup.php`, lalu buka `http://nama-folder.test`. `.htaccess` di folder proyek meneruskan semua permintaan ke `public/`, jadi folder `config`, `storage`, dan `vendor` tidak bisa dibuka dari browser. Aplikasi juga jalan di subfolder, misalnya `http://localhost/nama-folder`.

## Pengaturan

Semua pengaturan ada di `config/config.php`:

- `db`: host, nama database, user, dan sandi MySQL. Bawaan Laragon: user `root`, sandi kosong, database `quest_kampus`.
- `letter`: isi surat resmi. Isi `vice_dean_name` dan `vice_dean_nip` agar nama Wakil Dekan II tercetak di kolom "Mengetahui"; selama kosong, kolom itu berisi garis titik untuk tanda tangan basah. Kop, tujuan surat, dan kode nomor surat juga diatur di sini.
- `debug`: `true` menampilkan pesan error dan daftar akun demo di halaman masuk. Ubah ke `false` saat dipasang untuk umum.
- Aturan aplikasi: ambang konfirmasi Mendesak, syarat e-sertifikat, batas ukuran foto, alasan penolakan, dan batas percobaan masuk.

Nilai `db` juga bisa diisi lewat environment variable `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.

## Akun demo

Kata sandi semua akun demo: `laporfasilitas`

| Peran | NIM / NIP |
|---|---|
| Mahasiswa (5 laporan valid, bisa klaim sertifikat Madya) | 2210001 |
| Mahasiswa (15 laporan valid, bisa klaim sertifikat Utama) | 2210002 |
| Teknisi | TKN001 |
| Admin | ADM001 |

Membuat akun dari terminal:

```bash
php database/create-user.php 2215101014 "Nama Lengkap" mahasiswa --faculty="Fakultas Teknik dan Kejuruan" --password=rahasia123
```

`php database/setup.php --fresh` menghapus semua tabel lalu membuat ulang data demo. **Semua data hilang.**

## Memakai database versi Laravel

Struktur tabelnya sama, jadi database `quest_kampus` dari versi Laravel bisa langsung dipakai: akun, laporan, ruangan, token QR, dan sertifikat tetap berlaku, dan kata sandi lama tetap bisa dipakai masuk. `setup.php` tidak mengubah tabel yang sudah ada. Foto lama ada di `storage/app/private` proyek Laravel: salin isinya ke `storage/app/private` proyek ini. Tabel bawaan Laravel (`sessions`, `cache`, `jobs`, `migrations`) tidak dipakai lagi dan boleh dihapus.

## Hosting di Railway dengan database Supabase

Aplikasi berjalan di MySQL (Laragon) maupun PostgreSQL (Supabase). Jenis database dipilih otomatis dari `DATABASE_URL`.

1. **Supabase**: buat proyek baru, lalu buka **Connect**. Salin connection string bagian **Session pooler** (port 5432, user `postgres.<kode-proyek>`) dan ganti `[YOUR-PASSWORD]` dengan kata sandi database. Pakai Session pooler: alamat Direct hanya IPv6, dan Transaction pooler (port 6543) tidak cocok dengan prepared statement.
2. Dorong (push) kode ke GitHub, misalnya branch `php-native`.
3. **Railway**: New Project, pilih **Deploy from GitHub repo**, pilih repo dan branch. Railway membaca `Dockerfile` secara otomatis.
4. Di tab **Variables** layanan Railway, isi:

   | Variabel | Nilai |
   |---|---|
   | `DATABASE_URL` | connection string Session pooler dari langkah 1 |
   | `LF_PHOTO_STORE` | `database` (disk Railway terhapus setiap deploy, jadi foto disimpan di Supabase) |
   | `APP_DEBUG` | `false` |
| `DB_SCHEMA` | isi (misalnya `lapor_fasilitas`) bila database dipakai bersama aplikasi lain, agar tabelnya terpisah |
   | `SEED_DEMO` | `true` hanya bila ingin akun demo (kata sandinya diketahui umum, ganti sebelum dipakai sungguhan) |

5. Di **Settings > Networking**, klik **Generate Domain**. Isi `APP_URL` dengan alamat itu (misalnya `https://lapor-fasilitas.up.railway.app`) agar tautan QR dan surat memakai alamat yang benar.

Setiap kali container menyala, `docker/start.sh` menjalankan `php database/setup.php`: tabel dibuat bila belum ada, data lama tidak diubah. Tanpa `SEED_DEMO=true`, buat admin pertama dari laptop dengan `DATABASE_URL` mengarah ke Supabase (ekstensi `pdo_pgsql` harus aktif di php.ini Laragon):

```
set DATABASE_URL=postgresql://postgres.xxxx:sandi@aws-0-ap-southeast-1.pooler.supabase.com:5432/postgres
php database/create-user.php ADM001 "Nama Admin" admin --password=sandi-kuat
```

## Hosting di Vercel

Vercel menjalankan `Dockerfile` yang sama dengan Railway lewat Container Runtime (beta, tersedia di semua paket). `vercel.json` menaruh server di Seoul (`icn1`), dekat dengan database Supabase.

1. Di vercel.com, pilih **Add New > Project**, impor repo `Thaaa7/quest-kampus`, lalu pilih branch `php-native`. Framework terdeteksi sebagai **Container** dari `Dockerfile`.
2. Isi **Environment Variables**:

   | Variabel | Nilai |
   |---|---|
   | `DB_CONNECTION` | `pgsql` |
   | `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | sama dengan database Supabase yang dipakai (port `5432`, Session pooler) |
   | `DB_SSLMODE` | `require` |
   | `DB_SCHEMA` | `lapor_fasilitas` |
   | `LF_PHOTO_STORE` | `database` |
   | `SESSION_DRIVER` | `database` |
   | `APP_DEBUG` | `false` |
   | `APP_URL` | alamat dari Vercel, misalnya `https://quest-kampus.vercel.app` |

3. Tekan **Deploy**.

Di Vercel setiap permintaan bisa dilayani server yang berbeda, dan disknya tidak permanen. Karena itu sesi login disimpan di tabel `sessions` (`SESSION_DRIVER=database`), dan foto disimpan di database. Bila Railway dan Vercel memakai database dan skema yang sama, keduanya menampilkan data yang sama.

## Struktur folder

```
public/            pintu masuk web: index.php, .htaccess, assets (CSS, JS, font)
routes/web.php     daftar semua URL dan controller-nya
app/
  helpers.php      fungsi bantu: config, db, route, redirect, auth, csrf, view, ...
  Controllers/     satu kelas per halaman, dikelompokkan Student, Technician, Admin
  Models/          kelas tabel di atas PDO (Model.php = dasar query dan simpan)
  Services/        logika laporan, sertifikat, QR, dan rekap PDF/CSV
  Support/         router, validasi, tampilan, paginasi, penyimpanan foto
resources/views/   tampilan PHP; komponen ada di views/components
database/          schema.sql (MySQL), schema.pgsql.sql (PostgreSQL), setup.php, seed.php (data demo), create-user.php
storage/           foto unggahan, cache font PDF, data batas login
tests/smoke.php    uji semua halaman dan alur utama
```

Cara kerja satu permintaan: `public/index.php` memulai sesi, memuat `routes/web.php`, lalu `Router` mencocokkan URL, memeriksa CSRF dan peran (middleware), mengubah parameter seperti `{report}` menjadi objek `Report`, dan memanggil method controller. Controller mengambil data lewat model, lalu mengembalikan `view('nama.tampilan', [...])`.

## Uji

Dengan server berjalan dan data demo terpasang:

```bash
php tests/smoke.php http://localhost:8000
```

Skrip ini masuk sebagai tiap peran, membuka semua halaman, lalu menjalankan alur lapor, konfirmasi, kerjakan, selesai, tolak, pulihkan, kelola gedung, ruangan, akun, pin denah, cetak QR, klaim dan unduh sertifikat, serta unduh rekap PDF dan CSV. Uji ini menambah data (laporan, gedung, ruangan, akun uji), jadi jalankan di database demo.

## Surat Laporan Sarpras

- **Per laporan:** tombol "Unduh Surat Laporan (PDF)" di halaman detail laporan (`/laporan/{nomor}/surat`).
- **Rekap:** tombol "Unduh Surat Resmi Berkop (PDF)" di dialog Unduh Rekap, memakai filter periode, gedung, kategori, dan cakupan yang sama (`/ekspor/surat`). Laporan ditolak tidak dimasukkan.

Isinya mengikuti template Word tim: kop Undiksha dan BEM FTK, nomor surat (`LFK-0002/UN48.10/SP-LFK/XII/2026`), tabel rekapitulasi, tanda tangan teknisi, admin, dan Wakil Dekan II dengan QR verifikasi, catatan UU ITE, serta lampiran foto before/after. Logo kop ada di `public/images/logo/undiksha.png` dan `bem-ftk.png`; ganti file itu bila logonya berubah.

## Logo

Set logo Lapor Fasilitas ada di `public/images/logo` (ikon, horizontal, versi putih, mono, favicon). Navbar, halaman masuk, panel admin/teknisi, favicon, PDF rekap, dan e-sertifikat memakai file dari folder ini.

## Mengubah tampilan

Kelas Tailwind sudah dibuild ke `public/assets/app.css`. Kelas yang sudah dipakai di tampilan bisa dipakai ulang di mana saja. Kelas Tailwind baru yang belum pernah dipakai tidak akan muncul sebelum CSS dibuild ulang dengan Tailwind (lihat repo versi Laravel untuk konfigurasi build-nya, arahkan `content` ke `resources/views/**/*.php`).

Tata letak sudah dicek di lebar 360, 390, 768, 1024, dan 1280 px tanpa scroll ke samping. Mahasiswa memakai navigasi bawah di HP dan tablet, lalu menu atas di laptop (mulai 1024 px).
