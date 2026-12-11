# Product Requirements Document (PRD): Lapor Fasilitas Kampus (Versi 2.0 Non-Game)

## 1. Informasi Dokumen & Ringkasan Produk

### 1.1 Identitas Dokumen
| Atribut | Detail |
| --- | --- |
| Nama Produk (Usulan) | Lapor Fasilitas Kampus |
| Versi Dokumen | 2.0 (Non-Game Pivot) |
| Status Dokumen | Draft untuk Review |
| Tanggal Penyusunan | 9 Desember 2026 |
| Cakupan | Spesifikasi produk dan kebutuhan teknis ulang (kode aplikasi belum diubah pada tahap ini) |
| Stack Teknis Dasar | PHP native 8.1+ (tanpa framework, PDO), tampilan PHP biasa, Tailwind CSS (hasil build), MySQL, Dompdf |

### 1.2 Latar Belakang Perubahan Konsep
Sistem sebelumnya dibangun dengan pendekatan gamifikasi (Kampus Quest) yang memakai konsep quest, XP, HP ruangan, party, raid boss, tier, lencana, papan peringkat, serta tema RPG/pixel art. Dalam evaluasi kebutuhan operasional kampus, konsep permainan tersebut tidak dilanjutkan agar sistem berfokus penuh sebagai aplikasi layanan pelaporan dan pemeliharaan sarana prasarana kampus yang formal, transparan, dan mudah digunakan oleh sivitas akademika, teknisi lapangan, admin pengelola, serta verifikator BEM.

Dokumen ini menjadi acuan tunggal untuk membangun ulang atau merefaktor aplikasi agar seluruh unsur permainan dibuang total, sementara alur pelaporan berbasis QR lokasi ruangan, penindakan teknisi dengan foto bukti, administrasi pengguna serta gedung/ruangan, dan penerbitan e-sertifikat resmi tetap berjalan terukur.

### 1.3 Tujuan Produk & Metrik Keberhasilan
| Tujuan | Indikator Keberhasilan |
| --- | --- |
| Memastikan laporan kerusakan berasal dari lokasi fisik ruangan | 100% pembuatan laporan dan konfirmasi laporan melewati pemindaian atau unggah QR ruangan valid |
| Mengurangi duplikasi tiket pada kerusakan yang sama | Laporan dengan gedung, ruangan, dan kategori sama yang masih terbuka diarahkan ke Konfirmasi Laporan |
| Mempercepat respons penanganan masalah prioritas | Laporan yang dikonfirmasi banyak pelapor naik otomatis menjadi status Mendesak dan diprioritaskan di antrean teknisi |
| Memberikan transparansi tindak lanjut kepada sivitas | Pelapor dapat melihat seluruh laporan terbuka maupun selesai beserta foto Before/After dan status terkininya |
| Menekan laporan palsu dan menyederhanakan penutupan tiket | Teknisi dapat menutup laporan secara langsung sebagai Selesai (wajib foto After) atau Laporan Bodong/Tidak Valid (wajib alasan) |
| Menghargai kontribusi pelapor secara resmi dan terukur | E-sertifikat diterbitkan otomatis berdasarkan jumlah laporan valid selesai dan dapat diverifikasi publik oleh BEM |

### 1.4 Cakupan Awal Data Lokasi
Data awal lokasi mengacu pada `database/data/ruangan-ftk.php` yang memuat **7 gedung** (`Gedung B`, `Gedung C`, `Gedung E`, `Gedung F`, `Gedung G`, `Denpasar`, `Puskom`) dan **22 ruangan fisik** Fakultas Teknik dan Kejuruan (FTK) Undiksha. Admin dapat menambah gedung dan ruangan baru secara dinamis melalui panel administrasi.

---

## 2. Penghapusan Unsur Game & Pemetaan Konsep Baru

Seluruh istilah, mekanik, tabel, tampilan, dan aturan bertema permainan dihapus dari sistem aktif dan diganti menjadi istilah layanan operasional kampus berikut:

| Konsep Lama (Game) | Keputusan Baru (Non-Game) | Keterangan |
| --- | --- | --- |
| Nama aplikasi `Kampus Quest` | `Lapor Fasilitas Kampus` | Penamaan layanan resmi (usulan, dapat disesuaikan) |
| `Quest` / `New Quest` (`KQ-YYMM-XXXX`) | `Laporan` (`LP-YYMM-XXXX`) | Nomor tiket laporan kerusakan fasilitas |
| `First Discoverer` | `Pelapor` | Pembuat laporan pertama untuk kerusakan terkait |
| `Join Party` / `Party` | `Konfirmasi Laporan` / `Pendukung Laporan` | Mekanisme konfirmasi masalah yang sama agar tidak duplikat |
| `Raid Boss` | `Prioritas Mendesak` | Penanda eskalasi otomatis bila laporan dikonfirmasi >= 10 orang dalam 60 menit |
| `HP Ruangan (0-100)` & komponen `hp-meter` | `Status Kondisi Ruangan` | Menampilkan status `Normal`, `Ada Laporan Aktif`, atau `Mendesak` beserta jumlah laporan terbuka |
| `XP`, `Pending XP`, `Penalti -20 XP`, `xp_transactions` | **Dihapus total** | Tidak ada poin, penalti poin, atau buku besar poin |
| `Tier` (Penjaga Kampus, Ksatria Fasilitas, Pahlawan Sarpras) & `Badges/Lencana` | **Dihapus total** | Tidak ada level karakter atau lencana permainan |
| `Leaderboard` / `Peringkat Fakultas` | **Dihapus total** | Tidak ada kompetisi peringkat antar pelapor |
| Syarat sertifikat berbasis XP (`1.500 / 3.000 XP`) | Syarat berbasis **Jumlah Laporan Valid Selesai** (`5` & `15` laporan) | Dihitung dari laporan yang dibuat sendiri dan berstatus selesai |
| Tema `RPG / Pixel Art` & `HUD` | Antarmuka Layanan Formal Bersih | Gaya Light Hairline yang bersih (`Instrument Sans` + `DM Mono`), tanpa pixel art atau dekorasi game |

---

## 3. Pengguna, Peran & Matriks Hak Akses (RBAC)

### 3.1 Daftar Peran
1. **Pelapor (`mahasiswa`)**: Mahasiswa atau sivitas akademika yang masuk menggunakan NIM/NIP untuk memindai atau mengunggah QR ruangan, membuat laporan kerusakan, mengonfirmasi laporan yang sudah ada, memantau laporan pribadi maupun seluruh laporan kampus, dan mengklaim e-sertifikat.
2. **Teknisi (`teknisi`)**: Petugas sarana prasarana (Sarpras) yang masuk menggunakan NIP untuk melihat seluruh antrean masalah, memulai pengerjaan, mengunggah foto bukti perbaikan (After) guna menyelesaikan laporan, atau menutup laporan sebagai laporan bodong/tidak valid.
3. **Admin (`admin`)**: Pengelola fasilitas/fakultas yang masuk menggunakan NIP/ID Admin untuk membuat dan mengelola akun pengguna, menambah dan mengelola gedung serta ruangan, membuat dan mencetak stiker QR, memantau statistik operasional, serta mengaudit keputusan laporan.
4. **Publik / Verifikator BEM (tanpa login)**: Pihak eksternal atau pengurus BEM yang mengakses halaman verifikasi publik melalui tautan QR di PDF atau memasukkan nomor seri untuk memastikan keaslian e-sertifikat.

### 3.2 Matriks Hak Akses Fitur
| Fitur / Aksi | Pelapor | Teknisi | Admin | Publik / BEM |
| --- | --- | --- | --- | --- |
| Masuk & Keluar (`/masuk`, `/keluar`) | Ya | Ya | Ya | Tidak |
| Scan QR Live & Upload Gambar QR Ruangan | Ya | Tidak | Tidak | Tidak |
| Lihat Profil Ruangan & Buat Laporan Baru | Ya (wajib QR valid) | Tidak | Tidak | Tidak |
| Konfirmasi Laporan Ruangan | Ya (wajib QR valid) | Tidak | Tidak | Tidak |
| Lihat Laporan Saya | Ya | Tidak | Tidak | Tidak |
| Lihat Semua Laporan Kampus (Feed Transparan) | Ya | Ya (via antrean) | Ya (via audit) | Tidak |
| Klaim & Unduh PDF E-Sertifikat | Ya (milik sendiri) | Tidak | Tidak (unduh untuk audit) | Tidak |
| Lihat Antrean & Detail Masalah | Tidak | Ya | Tidak | Tidak |
| Tandai Sedang Dikerjakan | Tidak | Ya | Tidak | Tidak |
| Upload Foto After & Konfirmasi Selesai Diperbaiki | Tidak | Ya | Tidak | Tidak |
| Konfirmasi Laporan Bodong / Tidak Valid | Tidak | Ya | Ya (via koreksi audit) | Tidak |
| Buat Akun, Ubah Akun, Reset Sandi, Aktif/Nonaktif Akun | Tidak | Tidak | Ya | Tidak |
| Tambah & Ubah Gedung | Tidak | Tidak | Ya | Tidak |
| Tambah/Ubah Ruangan, Generate/Reset QR, Cetak QR | Tidak | Tidak | Ya | Tidak |
| Lihat Dashboard Statistik & Audit Laporan | Tidak | Tidak | Ya | Tidak |
| Verifikasi Keaslian E-Sertifikat | Tidak | Tidak | Ya | Ya |

---

## 4. Siklus Hidup Laporan & Alur Kerja Utama

```mermaid
flowchart TD
    A["Pelapor Scan / Upload Gambar QR Ruangan"] --> B{"QR Valid?"}
    B -- "Tidak" --> A1["Tampilkan Dialog QR Tidak Dikenali"]
    B -- "Ya (Sesi QR 30 Menit)" --> C["Halaman Profil Ruangan"]
    C --> D{"Kategori Masalah Sudah Ada?"}
    D -- "Belum / Masalah Berbeda" --> E["Isi Form + Foto Before -> Status: Menunggu"]
    D -- "Sudah Ada" --> F["Halaman Konfirmasi Laporan"]
    F --> G["Pelapor Klik Konfirmasi Masalah Ini"]
    G --> H{"Konfirmasi >= 10 dalam 60 Menit?"}
    H -- "Ya" --> I["Naik Prioritas: Mendesak"]
    H -- "Tidak" --> E
    E --> J["Masuk Antrean Teknisi"]
    I --> J
    J --> K{"Tindakan Teknisi"}
    K -- "Mulai Kerjakan" --> L["Status: Sedang Dikerjakan"]
    L --> M{"Hasil Pemeriksaan & Perbaikan"}
    M -- "Diperbaiki + Upload Foto After" --> N["Status: Selesai"]
    K -- "Laporan Bodong + Wajib Alasan" --> O["Status: Ditolak"]
    M -- "Laporan Bodong + Wajib Alasan" --> O
    N --> P["+1 Hitungan Laporan Valid Pelapor"]
    P --> Q{"Mencapai 5 atau 15 Laporan Valid?"}
    Q -- "Ya" --> R["Pelapor Klaim & Unduh E-Sertifikat PDF"]
    O --> S["Keluar Antrean, Tidak Dihitung Sertifikat, Masuk Log Audit Admin"]
```

---

## 5. Spesifikasi Fitur Rinci per Peran

### 5.1 Autentikasi & Sesi (`F-AUTH-01`)
- Pengguna masuk menggunakan **NIM / NIP** (`identifier`) dan **Kata Sandi** (`password`).
- Sistem menerapkan *rate limiting* percobaan login untuk mencegah brute force.
- Sistem memeriksa status akun (`is_active`). Jika akun dinonaktifkan oleh Admin, login ditolak dengan pesan informatif tanpa membocorkan detail teknis.
- Sistem menyimpan *intended URL* sebelum diarahkan ke halaman login. Jika pelapor memindai stiker QR menggunakan kamera bawaan ponsel saat belum login, setelah berhasil login pengguna otomatis diarahkan kembali ke halaman Profil Ruangan yang dipindai.
- Setelah login tanpa *intended URL*, pengguna diarahkan ke beranda sesuai peran (`Pelapor -> /beranda`, `Teknisi -> /teknisi`, `Admin -> /admin/statistik`).

### 5.2 Fitur Pelapor

#### `F-PLP-01` Scan QR Live & Upload Gambar QR
- Pelapor dapat membuka halaman pemindai (`/pindai`) untuk memindai stiker QR ruangan secara langsung via kamera perangkat, lengkap dengan tombol **Senter**, **Ganti Kamera**, dan dialog **Cara Pindai**.
- Pelapor juga dapat memilih **Upload Gambar QR** dari galeri/file perangkat atau mengambil foto stiker QR langsung (input file menerima gambar secara umum `accept="image/*"` tanpa memaksa kamera saja agar pengguna laptop maupun ponsel yang menyimpan gambar QR tetap bisa mengunggahnya).
- Sistem memvalidasi bahwa QR mengarah ke prefix URL ruangan aplikasi dan membawa `qr_token` yang terdaftar di database.
- QR dari situs lain atau QR rusak menampilkan dialog penolakan yang jelas tanpa berpindah halaman.
- Pemindaian/unggah QR yang berhasil mencatat waktu pindai pada sesi (`scans.{room_id}`) yang berlaku selama **30 menit** (dapat dikonfigurasi). Akses ke form lapor dan aksi konfirmasi laporan wajib memiliki sesi QR ruangan yang masih aktif.

#### `F-PLP-02` Profil Ruangan & Buat Laporan Kerusakan (QR atau Langsung dari Dashboard)
- Pelapor dapat mengakses Profil Ruangan baik melalui pemindaian/unggah QR (`/r/{token}`) maupun mengklik kartu **Gedung** di Beranda -> memilih **Ruangan** (`/gedung/{building}` -> `/ruangan/{room}`), atau langsung membuka formulir pelaporan (`/lapor`) dan memilih gedung serta ruangan.
- Halaman Profil Ruangan menampilkan kode ruangan, nama ruangan, gedung, lantai (jika ada), **Status Kondisi Ruangan** (`Normal`, `Ada Laporan Aktif`, atau `Mendesak`), serta daftar laporan yang sedang terbuka di ruangan tersebut.
- Form pembuatan laporan (`/r/{token}/lapor` atau `/lapor`) berisi:
  1. **Kategori Kerusakan** (8 pilihan: `AC / Pendingin`, `Listrik & Lampu`, `Proyektor & Layar`, `Meja & Kursi`, `Air & Toilet`, `Internet / Wi-Fi`, `Pintu & Jendela`, `Lainnya`).
  2. **Saran Gejala Cepat** (*quick symptoms*) per kategori untuk membantu pengisian deskripsi secara cepat.
  3. **Deskripsi Kerusakan** (wajib diisi, maksimal 200 karakter).
  4. **Foto Before** (wajib diunggah, format `jpg`, `jpeg`, `png`, `webp`, ukuran maksimal 8 MB, mendukung kamera maupun unggah gambar).
- **Pencegahan Duplikat**: Sebelum menyimpan, sistem memeriksa apakah sudah ada laporan berstatus terbuka (`menunggu` atau `sedang_dikerjakan`) pada ruangan dan kategori yang sama. Jika ada, pelapor diarahkan ke halaman Konfirmasi Laporan yang sudah ada, kecuali pelapor memilih opsi **"Masalahnya berbeda?"** untuk melaporkan objek kerusakan lain pada kategori yang sama.
- Laporan baru mendapat nomor unik berformat `LP-YYMM-XXXX` dan status awal `menunggu`.
- Jika satu akun mengirim >= 3 laporan dalam 10 menit, sistem memberi penanda otomatis (`flagged_at`) untuk perhatian teknisi/admin tanpa memblokir pengiriman laporan.

#### `F-PLP-03` Konfirmasi Laporan (Non-Game)
- Pelapor lain dapat mengonfirmasi bahwa kerusakan yang dilaporkan memang benar terjadi baik setelah memindai QR ruangan maupun langsung dari daftar laporan di dashboard/profil ruangan/halaman konfirmasi.
- Syarat konfirmasi:
  1. Status laporan masih terbuka (`menunggu` atau `sedang_dikerjakan`).
  2. Pelapor bukan pembuat laporan utama (tidak bisa mengonfirmasi laporan sendiri).
  3. Maksimal 1 konfirmasi per akun per laporan.
- **Eskalasi Prioritas Mendesak**: Apabila jumlah konfirmasi pada satu laporan mencapai **>= 10 konfirmasi dalam 60 menit terakhir**, sistem otomatis mengubah flag `is_urgent` menjadi aktif (`Prioritas Mendesak`) dan mencatat `urgent_at`.

#### `F-PLP-04` Lihat Laporan Saya
- Halaman `/laporan-saya` menampilkan seluruh laporan yang dibuat sendiri oleh pelapor maupun laporan yang dikonfirmasi oleh pelapor.
- Dilengkapi tab status: **Aktif** (`menunggu` & `sedang_dikerjakan`), **Selesai** (`selesai`), dan **Ditolak / Tidak Valid** (`ditolak`).
- Halaman Detail Laporan (`/laporan/{nomor}`) menampilkan:
  - Nomor laporan, nama & kode ruangan, gedung, lantai, kategori, dan deskripsi.
  - Foto Before dan Foto After (jika sudah selesai diperbaiki), lengkap dengan lightbox perbesar.
  - Status terkini, label prioritas (`Normal` / `Mendesak`), peran pengguna (`Pelapor` / `Pendukung Laporan`), dan jumlah konfirmasi.
  - Waktu dibuat, waktu mulai dikerjakan, waktu selesai/ditolak, nama teknisi penanggung jawab, catatan teknisi, serta alasan penolakan apabila laporan dinyatakan bodong.

#### `F-PLP-05` Lihat Semua Laporan yang Ada (Fitur Baru)
- Halaman `/laporan` menyediakan daftar transparan seluruh laporan fasilitas di kampus lintas gedung dan ruangan agar pelapor dapat mengetahui masalah apa saja yang sudah dilaporkan dan sejauh mana progres perbaikannya.
- **Cakupan Data**: Menampilkan laporan berstatus `menunggu`, `sedang_dikerjakan`, dan `selesai`. Laporan berstatus `ditolak` (bodong) tidak ditampilkan di feed umum agar daftar tetap bersih dan hanya menjadi catatan pelapor terkait serta audit admin.
- **Pencarian & Filter**:
  - Pencarian teks berdasarkan nomor laporan, kode/nama ruangan, atau kata kunci deskripsi.
  - Filter **Gedung**, **Kategori**, **Status** (`Semua`, `Menunggu`, `Sedang Dikerjakan`, `Selesai`), dan **Prioritas** (`Semua`, `Mendesak`, `Normal`).
  - Ringkasan jumlah laporan per status agar mudah dipantau.
- **Aturan Keamanan Lokasi**: Pelapor dapat membuka halaman detail laporan dari daftar ini untuk melihat status dan foto perbaikan, tetapi `qr_token` ruangan **tidak pernah diekspos** pada halaman daftar maupun detail laporan. Untuk membuat laporan baru atau menekan tombol Konfirmasi Laporan di ruangan tersebut, pelapor tetap wajib melakukan scan/upload QR fisik di ruangan.

#### `F-PLP-06` Klaim & Unduh E-Sertifikat
- Halaman Profil & Sertifikat (`/profil`) menampilkan identitas pelapor (Nama, NIM/NIP, Fakultas) dan ringkasan kontribusi nyata tanpa elemen game:
  - Total **Laporan Valid Selesai** (laporan yang dibuat sendiri dan telah berstatus `selesai`).
  - Total **Laporan Aktif** (sedang menunggu atau dikerjakan).
  - Total **Konfirmasi Laporan** yang pernah diberikan.
- **Syarat Klaim Sertifikat** (berbasis jumlah laporan valid selesai, configurable di config):
  1. **E-Sertifikat Kontribusi Madya**: Terbuka setelah mencapai **5 laporan valid selesai** (rekomendasi **5 SKP**), format seri `LFK-M-YYYY-XXXXXX`.
  2. **E-Sertifikat Kontribusi Utama**: Terbuka setelah mencapai **15 laporan valid selesai** (rekomendasi **10 SKP**), format seri `LFK-U-YYYY-XXXXXX`.
- **Aturan Perhitungan**:
  - Hanya laporan yang dibuat oleh pelapor (`reporter_id = user.id`) dan berstatus `selesai` yang dihitung.
  - Konfirmasi laporan milik orang lain tidak dihitung sebagai syarat klaim sertifikat (atau dapat tetap dicatat sebagai statistik kontribusi pendukung saja).
  - Laporan berstatus `ditolak` (bodong) tidak pernah dihitung ke kuota sertifikat.
- **Mekanisme Klaim**:
  - Setiap tingkatan sertifikat hanya dapat diklaim 1 kali (idempoten).
  - Setelah diklaim, pelapor dapat mengunduh file **PDF A4 Landscape** (`/sertifikat/{serial}/pdf`) yang memuat nama pelapor, NIM, fakultas, jenis sertifikat, jumlah laporan valid saat diterbitkan, rekomendasi SKP, tanggal terbit, nomor seri unik, serta QR code menuju halaman verifikasi publik.

---

### 5.3 Fitur Teknisi

#### `F-TKN-01` Lihat Semua Masalah / Antrean Laporan
- Halaman utama teknisi (`/teknisi`) menampilkan seluruh masalah fasilitas yang masuk dalam 4 tab status:
  1. **Menunggu** (`menunggu`): Laporan baru yang belum ditangani. Laporan dengan prioritas **Mendesak** disematkan di panel teratas, kemudian diikuti urutan jumlah konfirmasi terbanyak dan waktu laporan terlama.
  2. **Sedang Dikerjakan** (`sedang_dikerjakan`): Laporan yang sedang ditangani teknisi.
  3. **Selesai** (`selesai`): Laporan yang telah selesai diperbaiki (default menampilkan penyelesaian hari ini atau dapat difilter rentang waktu).
  4. **Tidak Valid / Bodong** (`ditolak`): Riwayat laporan yang ditolak langsung oleh teknisi beserta alasan penolakannya.
- Dilengkapi filter **Gedung**, **Kategori**, **Prioritas** (`Semua`, `Mendesak`, `Normal`), serta kolom pencarian (nomor laporan, kode/nama ruangan, atau deskripsi).

#### `F-TKN-02` Detail Tiket & Mulai Pengerjaan
- Halaman detail tiket teknisi (`/teknisi/laporan/{nomor}`) menampilkan informasi lengkap:
  - Nomor laporan, status, prioritas, waktu tunggu, serta penanda sistem jika laporan terdeteksi anomali frekuensi.
  - Lokasi lengkap (gedung, lantai, kode ruangan, nama ruangan) dan kategori kerusakan.
  - Foto Before resolusi penuh (dapat diperbesar) serta deskripsi dan nama pelapor.
  - Daftar/jumlah pendukung yang mengonfirmasi laporan.
- Teknisi dapat menekan tombol **Mulai Kerjakan** pada tiket berstatus `menunggu` untuk mengubah status menjadi `sedang_dikerjakan`, mencatat `technician_id`, dan waktu mulai (`started_at`).

#### `F-TKN-03` Upload Foto After & Konfirmasi Sudah Diperbaiki
- Tersedia pada tiket berstatus `sedang_dikerjakan` (atau teknisi wajib memulai pengerjaan sebelum menyelesaikan).
- Form penyelesaian mewajibkan:
  - **Upload Foto After**: File gambar bukti perbaikan (`jpg`, `jpeg`, `png`, `webp`, maks 8 MB) dari kamera perangkat atau galeri.
  - **Catatan Perbaikan** (opsional, maksimal 500 karakter).
- Tombol **Konfirmasi Sudah Diperbaiki** tetap nonaktif hingga file Foto After berhasil dipilih.
- Saat dikonfirmasi:
  - Status berubah menjadi `selesai`.
  - Menyimpan `photo_after`, `resolved_at`, `technician_id`, dan `technician_note`.
  - Laporan otomatis dihitung ke dalam total **Laporan Valid Selesai** milik pelapor untuk keperluan klaim e-sertifikat.

#### `F-TKN-04` Konfirmasi Laporan Bodong / Tidak Valid
- Tersedia pada tiket berstatus `menunggu` maupun `sedang_dikerjakan` apabila saat pengecekan di lapangan teknisi mendapati laporan tidak benar atau tidak valid.
- Teknisi wajib memilih **Alasan Penolakan** dari daftar baku:
  - `Kerusakan tidak ditemukan di lokasi`
  - `Foto tidak sesuai ruangan`
  - `Laporan palsu atau tidak relevan`
  - `Duplikat dari laporan lain`
- Teknisi dapat menambahkan **Catatan Pemeriksaan** (opsional, maks 500 karakter) dan mengunggah **Foto Bukti Kondisi Lapangan** (opsional, maks 8 MB).
- Saat dikonfirmasi:
  - Status laporan langsung berubah menjadi `ditolak` tanpa menunggu persetujuan Admin.
  - Sistem mencatat `rejected_by` (ID teknisi), `rejected_at`, `reject_reason`, dan catatan pemeriksaan.
  - Laporan langsung keluar dari antrean pekerjaan aktif dan tidak lagi membebani status kondisi ruangan.
  - Pelapor dapat melihat status `Ditolak` beserta alasannya di halaman *Laporan Saya*.
  - Laporan tidak dihitung ke dalam kuota klaim sertifikat dan masuk ke log **Audit Laporan** Admin untuk pengawasan.

---

### 5.4 Fitur Admin

#### `F-ADM-01` Manajemen Akun Pengguna (Fitur Baru)
- Halaman `/admin/akun` memungkinkan Admin mengelola seluruh akun pengguna tanpa perlu akses terminal CLI.
- **Daftar Akun**: Menampilkan Nama, NIM/NIP, Peran (`Pelapor`, `Teknisi`, `Admin`), Fakultas/Unit, Status (`Aktif` / `Nonaktif`), serta jumlah laporan. Mendukung pencarian Nama/NIM/NIP dan filter berdasarkan Peran dan Status.
- **Buat Akun Baru**:
  - Field wajib: `Nama Lengkap`, `NIM / NIP` (unik, maks 30 karakter), `Peran` (`mahasiswa`/`pelapor`, `teknisi`, `admin`), `Kata Sandi` (minimal 8 karakter + konfirmasi kata sandi).
  - Field `Fakultas / Unit`: wajib apabila peran adalah Pelapor, opsional untuk Teknisi atau Admin.
- **Ubah Akun & Reset Kata Sandi**:
  - Mengubah nama, NIM/NIP (tetap unik), peran, atau fakultas/unit.
  - Fitur **Reset Kata Sandi** oleh Admin untuk membantu pengguna yang lupa sandi.
- **Nonaktifkan / Aktifkan Akun**:
  - Mengubah flag `is_active` untuk memblokir login akun yang melanggar atau sudah tidak aktif tanpa menghapus riwayat laporan yang pernah dibuat.
  - Guard keamanan: Admin tidak dapat menonaktifkan atau menurunkan peran akunnya sendiri yang sedang aktif login.

#### `F-ADM-02` Manajemen Gedung
- Halaman `/admin/gedung` (atau terintegrasi rapi dalam menu `Data Kampus` dengan pemisahan yang jelas) menyediakan:
  - Daftar semua gedung beserta kode gedung, nama gedung, jumlah ruangan terdaftar, dan jumlah laporan terbuka.
  - **Tambah Gedung Baru**: input `Kode Gedung` (unik, otomatis huruf kapital, maks 10 karakter) dan `Nama Gedung` (maks 100 karakter).
  - **Ubah Gedung**: memperbarui kode gedung dan nama gedung.
  - **Hapus Gedung (Aman)**: hanya diizinkan apabila gedung tersebut belum memiliki ruangan sama sekali, guna mencegah hilangnya data historis laporan.

#### `F-ADM-03` Manajemen Ruangan & Pembuatan / Cetak QR
- Halaman `/admin/ruangan` menyediakan:
  - Daftar ruangan per gedung dengan pencarian kode/nama ruangan, status kondisi ruangan, dan status apakah stiker QR sudah pernah dicetak (`qr_printed_at`).
  - **Tambah Ruangan Baru**: memilih `Gedung`, mengisi `Kode Ruangan` (unik, maks 20 karakter), `Nama Ruangan` (maks 100 karakter), dan `Lantai` (opsional/nullable, angka 0-50).
  - **Pembuatan QR Otomatis**: Saat ruangan dibuat, sistem otomatis membuat `qr_token` acak 24 karakter yang unik dan menghasilkan SVG/gambar QR Code yang mengarah ke `/r/{token}`.
  - **Ubah Ruangan & Buat Ulang QR (Reset Token)**: Admin dapat mengubah data ruangan serta mencentang opsi **Buat Ulang QR** apabila stiker QR lama rusak/hilang atau disalahgunakan. Token lama otomatis tidak berlaku lagi dan status cetak direset.
  - **Pratinjau & Cetak Stiker QR**:
    - Pratinjau QR langsung di panel samping untuk ruangan terpilih, termasuk tombol unduh gambar/SVG QR satuan.
    - Pemilihan ruangan dengan checkbox (satuan atau pilih semua per gedung) untuk membuka halaman cetak stiker (`/admin/ruangan/cetak`).
    - Halaman cetak dirancang khusus berwarna hitam-putih kontras tinggi untuk dicetak dan ditempel di pintu/dinding ruangan, berisi QR Code, kode ruangan, nama ruangan, nama gedung/lantai, dan instruksi singkat non-game (*"Pindai QR untuk melaporkan kerusakan fasilitas ruangan"*).
    - Saat halaman cetak dibuka, sistem memperbarui timestamp `qr_printed_at`.

#### `F-ADM-04` Dashboard Statistik & Audit Laporan
- **Dashboard Statistik** (`/admin/statistik`):
  - Filter periode waktu: `7 hari terakhir`, `30 hari terakhir`, `90 hari terakhir`.
  - Kartu metrik operasional: Total Laporan Terbuka, Laporan Prioritas Mendesak, Laporan Selesai (periode terpilih), Median Waktu Perbaikan Keseluruhan, dan Laporan Ditolak/Bodong (periode terpilih).
  - Daftar ruangan dengan laporan aktif terbanyak, median durasi perbaikan per gedung, distribusi jumlah laporan per kategori kerusakan, dan tren mingguan laporan masuk vs selesai.
- **Audit Laporan** (`/admin/laporan`):
  - Menyediakan pengawasan bagi Admin atas semua laporan, terutama untuk meninjau laporan yang dinyatakan bodong oleh teknisi atau menindak laporan spam yang masih terbuka.
  - Tab audit: **Ditolak / Bodong**, **Semua Aktif**, dan **Selesai**.
  - Aksi koreksi Admin:
    - Jika Admin menilai penolakan oleh teknisi keliru, Admin dapat **Pulihkan Laporan** (mengembalikan status dari `ditolak` ke `menunggu` beserta catatan audit) agar tiket kembali masuk antrean teknisi.
    - Jika Admin menemukan laporan spam yang masih terbuka, Admin dapat menolaknya langsung dengan alasan penolakan.

#### `F-ADM-05` Denah Penempatan QR Ruangan (Admin & Read-Only Teknisi)
- Halaman `/admin/denah` menyediakan pemetaan visual lokasi fisik stiker QR per gedung dan lantai untuk **Admin** (kelola penuh: edit koordinat pin dan unggah denah lantai), sementara **Teknisi** memiliki akses lihat saja (*read-only*) di `/teknisi/denah` untuk membantu mencari posisi ruangan laporan dan mengecek stiker QR di lapangan. Fitur ini **tidak pernah ditampilkan ke Pelapor (mahasiswa/dosen) atau publik**.
- Admin dapat:
  - Melihat ringkasan status stiker QR (`Total Ruangan`, `QR Terpasang`, `Belum Dicetak / Reset`, `Belum Dipetakan`).
  - Memfilter denah berdasarkan Gedung, Lantai, dan pencarian kode/lokasi ruangan.
  - Mengklik pin ruangan untuk melihat pratinjau QR, koordinat `X/Y`, catatan lokasi tempel fisik, mencetak ulang stiker QR, atau mereset token QR.
  - Mengaktifkan **Mode Edit Pin** untuk mengklik kanvas denah guna menentukan/memindahkan koordinat `X/Y` pin ruangan serta mengunggah gambar denah lantai (PNG, JPG, WEBP maks 5 MB).

---

### 5.5 Fitur Publik: Verifikasi E-Sertifikat (`F-PUB-01`)
- Halaman `/verifikasi` dan `/verifikasi/{serial}` dapat diakses publik tanpa login oleh pengurus BEM atau pihak terkait.
- Pengunjung dapat memindai QR Code pada file PDF sertifikat (yang langsung membuka `/verifikasi/{serial}`) atau mengetikkan nomor seri sertifikat pada kolom pencarian.
- Jika nomor seri valid: menampilkan status **Sertifikat Terverifikasi**, nama pemilik, NIM, fakultas, tingkat sertifikat (`Madya` / `Utama`), jumlah laporan valid selesai saat terbit, rekomendasi SKP, dan tanggal terbit.
- Jika nomor seri tidak ditemukan: menampilkan pesan resmi bahwa nomor seri tidak terdaftar di sistem.

---

## 6. Aturan Bisnis & Parameter Konfigurasi

Seluruh parameter aturan operasional disimpan terpusat di file konfigurasi `config/laporfasilitas.php` (menggantikan `config/kampusquest.php`):

| Parameter | Kunci Konfigurasi | Nilai Default | Penjelasan |
| --- | --- | --- | --- |
| Masa berlaku sesi scan QR | `scan_ttl_minutes` | `30` menit | Batas waktu pelapor boleh membuat atau mengonfirmasi laporan setelah scan/upload QR |
| Ambang prioritas mendesak | `urgent.threshold` | `10` konfirmasi | Jumlah konfirmasi minimal dalam jendela waktu untuk menaikkan status menjadi Mendesak |
| Jendela waktu prioritas mendesak | `urgent.window_minutes` | `60` menit | Rentang waktu penghitungan konfirmasi |
| Syarat Sertifikat Madya | `certificates.madya` | `5` laporan valid, `5` SKP, kode `M` | Diberikan jika pelapor memiliki minimal 5 laporan yang dibuat sendiri dan selesai |
| Syarat Sertifikat Utama | `certificates.utama` | `15` laporan valid, `10` SKP, kode `U` | Diberikan jika pelapor memiliki minimal 15 laporan yang dibuat sendiri dan selesai |
| Deteksi otomatis pelapor spam | `auto_flag` | `3` laporan dalam `10` menit | Memberi tanda peringatan otomatis pada tiket bila satu akun melapor terlalu cepat |
| Ukuran maksimal foto | `photo_max_kb` | `8192` KB (8 MB) | Berlaku untuk foto Before, foto After, dan foto bukti penolakan |
| Lokasi penyimpanan foto | `photo_store` | `disk` (opsi: `database`) | Mode `database` digunakan pada hosting dengan disk ephemeral |

---

## 7. Arsitektur Informasi & Peta Rute

Seluruh URL dan nama rute menggunakan istilah layanan pelaporan fasilitas yang bersih dari istilah game:

| Peran / Akses | URL | Nama Rute | Fungsi Halaman |
| --- | --- | --- | --- |
| Publik / Guest | `/masuk` | `login` | Halaman masuk menggunakan NIM/NIP dan kata sandi |
| Publik | `/verifikasi` | `verify` | Pencarian nomor seri e-sertifikat oleh BEM/publik |
| Publik | `/verifikasi/{serial}` | `verify.show` | Hasil verifikasi sertifikat berdasarkan nomor seri atau QR PDF |
| Auth (Semua) | `/keluar` | `logout` | Keluar dari sesi |
| Auth (Semua) | `/foto/{report}/{which}` | `photo` | Mengakses file foto `before`, `after`, atau `rejection` secara aman |
| Auth (Pelapor/Admin) | `/sertifikat/{certificate}/pdf` | `certificate.pdf` | Mengunduh file PDF e-sertifikat |
| Pelapor | `/beranda` | `beranda` | Ringkasan pribadi, status kondisi gedung (dapat diklik), laporan aktif terbaru |
| Pelapor | `/gedung/{building}` | `buildings.show` | Daftar ruangan per gedung beserta tombol lihat ruangan & lapor langsung |
| Pelapor | `/ruangan/{room}` | `rooms.show` | Profil ruangan & laporan aktif dari navigasi dashboard |
| Pelapor | `/lapor` | `report.direct.create` | Form buat laporan langsung dari dashboard (pilih gedung & ruangan) |
| Pelapor | `/pindai` | `scan` | Pemindai kamera QR live & unggah gambar QR ruangan |
| Pelapor | `/r/{token}` | `room.show` | Profil ruangan setelah scan/upload QR valid |
| Pelapor | `/r/{token}/lapor` | `report.create` | Form buat laporan kerusakan ruangan via QR |
| Pelapor | `/laporan` | `reports.index` | Daftar semua laporan fasilitas kampus (pencarian & filter) |
| Pelapor | `/laporan-saya` | `my-reports` | Daftar laporan milik sendiri & yang dikonfirmasi |
| Pelapor | `/laporan/{report}` | `reports.show` | Halaman detail satu laporan |
| Pelapor | `/laporan/{report}/konfirmasi` | `reports.confirm` | Halaman & aksi konfirmasi laporan yang sudah ada |
| Pelapor | `/profil` | `profile` | Profil kontribusi pelapor, progres sertifikat, & klaim e-sertifikat |
| Teknisi | `/teknisi` | `technician.queue` | Daftar antrean masalah fasilitas (tab status & filter) |
| Teknisi | `/teknisi/denah` | `technician.floorplans.index` | Denah ruangan & posisi stiker QR (*read-only*) untuk membantu penanganan lapangan |
| Teknisi | `/teknisi/laporan/{report}` | `technician.ticket` | Detail tiket teknisi, mulai kerjakan, upload foto After, atau tolak bodong |
| Admin | `/admin/statistik` | `admin.stats` | Dashboard KPI operasional, gedung, ruangan, dan kategori |
| Admin | `/admin/laporan` | `admin.reports` | Audit riwayat laporan ditolak/bodong & moderasi laporan aktif |
| Admin | `/admin/akun` | `admin.users` | Daftar, buat, ubah, reset sandi, dan aktif/nonaktifkan akun pengguna |
| Admin | `/admin/gedung` | `admin.buildings` | Daftar, tambah, ubah, dan hapus aman data gedung |
| Admin | `/admin/ruangan` | `admin.rooms` | Daftar, tambah, ubah ruangan, reset token QR, & pratinjau QR |
| Admin | `/admin/ruangan/cetak` | `admin.rooms.print` | Halaman cetak stiker QR ruangan satuan maupun massal |
| Admin | `/admin/denah` | `admin.floorplans.index` | Denah penempatan stiker QR per gedung & lantai (khusus Admin) |

---

## 8. Model Data & Rencana Perubahan Skema Database

### 8.1 Struktur Entitas Target
| Tabel | Kolom Kunci & Perubahan Utama | Relasi |
| --- | --- | --- |
| `users` | `id`, `name`, `identifier` (unik), `role` (`mahasiswa`, `teknisi`, `admin`), `faculty` (nullable), `is_active` (boolean, default `true`), `password`, timestamps. **Kolom `xp` dihapus.** | HasMany `reports`, `report_confirmations`, `certificates` |
| `buildings` | `id`, `code` (unik, maks 10), `name` (maks 100), timestamps | HasMany `rooms` |
| `rooms` | `id`, `building_id`, `code` (unik, maks 20), `name`, `floor` (nullable), `qr_token` (unik, 40), `qr_printed_at` (nullable), timestamps | BelongsTo `building`; HasMany `reports` |
| `reports` | `id`, `number` (`LP-YYMM-XXXX`, unik), `room_id`, `reporter_id`, `category`, `description`, `photo_before`, `photo_after` (nullable), `photo_rejection` (nullable), `status` (`menunggu`, `sedang_dikerjakan`, `selesai`, `ditolak`), `is_urgent` (boolean), `urgent_at` (nullable), `technician_id` (nullable), `started_at`, `resolved_at`, `technician_note`, `flagged_reason`, `flagged_at`, `rejected_by` (nullable), `rejected_at` (nullable), `reject_reason` (nullable), `audit_note` (nullable), `audited_by` (nullable), `audited_at` (nullable), timestamps | BelongsTo `room`, `reporter`, `technician`, `rejector`, `auditor`; HasMany `confirmations` |
| `report_confirmations` | `id`, `report_id`, `user_id`, timestamps. Unik pada `(report_id, user_id)` | BelongsTo `report`, `user` |
| `certificates` | `id`, `user_id`, `tier` (`madya`, `utama`), `serial` (`LFK-M/U-YYYY-XXXXXX`, unik), `valid_reports` (integer), `issued_at`, timestamps. Unik pada `(user_id, tier)`. **Kolom `xp_at_issue` dihapus.** | BelongsTo `user` |
| `photos` | `id`, `path` (unik), `mime`, `size`, `data` (longText), timestamps | Penyimpanan foto mode database |
| `sessions` | Sesi PHP bawaan (file), termasuk penyimpanan `scans[room_id]` | - |

### 8.2 Ringkasan Perubahan dari Skema Lama
1. Hapus tabel `xp_transactions` seluruhnya.
2. Hapus kolom `xp` pada tabel `users`, tambahkan kolom `is_active` (boolean, default `true`).
3. Migrasi atau ganti tabel `quests` menjadi `reports`:
   - Ganti `is_raid_boss` -> `is_urgent` dan `raid_boss_at` -> `urgent_at`.
   - Standarisasi status (`menunggu`, `sedang_dikerjakan`, `selesai`, `ditolak` atau mapping terkontrol).
   - Tambahkan kolom penolakan oleh teknisi: `rejected_by`, `rejected_at`, dan `photo_rejection` (opsional).
   - Tambahkan kolom audit admin: `audited_by`, `audited_at`, `audit_note`.
4. Migrasi atau ganti tabel `quest_confirmations` menjadi `report_confirmations`.
5. Hapus kolom `xp_at_issue` pada tabel `certificates`.

---

## 9. Kebutuhan Non-Fungsional & Arah Desain UI/UX

### 9.1 Responsivitas & Aksesibilitas
- **Responsif Multi-Layar**: Seluruh halaman wajib bebas overflow horizontal mulai dari lebar layar `320 px` (ponsel kecil) hingga `1440 px` (desktop).
- **Target Sentuh**: Tombol dan tautan aksi interaktif memiliki tinggi minimal `44 px` agar nyaman di layar sentuh.
- **Aksesibilitas (WCAG AA)**: Rasio kontras teks minimal 4.5:1, setiap input memiliki `<label>` terlihat, fokus keyboard terlihat jelas, dialog mendukung tombol `Escape`, serta bahasa antarmuka konsisten dalam Bahasa Indonesia (`lang="id"`).

### 9.2 Keamanan & Integritas Data
- **Perlindungan CSRF & RBAC**: Seluruh aksi ubah data dilindungi token CSRF dan middleware peran (`role:mahasiswa`, `role:teknisi`, `role:admin`).
- **Validasi Lokasi QR**: Pelapor tidak boleh bisa mengirim `POST` buat laporan maupun konfirmasi tanpa token QR ruangan yang baru dipindai/diunggah ke sesi. Halaman daftar semua laporan (`/laporan`) tidak boleh membocorkan `qr_token`.
- **Proteksi Berkas Foto**: Foto laporan disimpan secara privat (disk private atau tabel `photos`) dan hanya disajikan melalui controller `/foto/{report}/{which}` setelah pemeriksaan autentikasi, bukan dibuka langsung lewat folder `public/`.
- **Validasi Upload**: Hanya menerima tipe MIME gambar resmi (`jpg`, `jpeg`, `png`, `webp`) dengan batas ukuran `8 MB`.

### 9.3 Performa & Lingkungan Hosting
- Mendukung MySQL/MariaDB untuk pengembangan lokal dan PostgreSQL untuk lingkungan produksi (misalnya Render).
- Penyimpanan foto mendukung konfigurasi `disk` maupun `database` (`LF_PHOTO_STORE` / `KQ_PHOTO_STORE`) agar tetap aman pada server dengan disk sementara.
- Font dan ikon disajikan secara lokal tanpa ketergantungan CDN pihak ketiga yang memperlambat muat halaman.

### 9.4 Arah Desain Antarmuka (Tanpa Unsur Game)
- Menggunakan antarmuka layanan publik/kampus yang bersih, profesional, dan ringan dibaca (**Light Hairline System**): latar belakang terang (`#FAFAFA`), permukaan kartu putih (`#FFFFFF`), garis pemisah tipis (`#EBECEF`), tipografi **Instrument Sans** untuk antarmuka dan **DM Mono** untuk kode ruangan, nomor laporan, waktu, serta nomor seri sertifikat.
- Menghapus seluruh elemen bertema RPG/pixel art, bar HP ruangan, ikon piala/perisai level, badge gamifikasi, serta navigasi berlabel HUD/Quest.

---

## 10. Tahapan Implementasi & Kriteria Penerimaan

### 10.1 Rencana Tahapan Implementasi
| Fase | Fokus Pekerjaan | Output Utama |
| --- | --- | --- |
| Fase 1: Skema & Konfigurasi | Migrasi penghapusan unsur game, penamaan ulang entitas ke `reports`, tambah `users.is_active`, `config/laporfasilitas.php` | Database bersih tanpa XP/Quest, model & service baru (`ReportService`, `CertificateService`) |
| Fase 2: Fitur Pelapor | Pembaruan scan & upload gambar QR, buat laporan, konfirmasi non-game, halaman **Semua Laporan**, **Laporan Saya**, dan klaim sertifikat berbasis jumlah laporan valid | Seluruh alur pelapor berjalan tanpa istilah game |
| Fase 3: Fitur Teknisi | Antrean masalah 4 tab (`Menunggu`, `Sedang Dikerjakan`, `Selesai`, `Tidak Valid/Bodong`), tombol mulai kerjakan, wajib foto After saat selesai, tutup langsung laporan bodong | Alur kerja lapangan teknisi lengkap & mandiri |
| Fase 4: Fitur Admin & Publik | CRUD Akun Pengguna, CRUD Gedung, CRUD Ruangan + Generate/Reset/Cetak Stiker QR, Dashboard Statistik, Audit Laporan, & Verifikasi BEM | Panel administrasi lengkap tanpa perlu terminal CLI |
| Fase 5: UI/UX & Pengujian | Pembersihan total copy/CSS/aset game, penyesuaian PDF sertifikat, pembaruan seluruh Feature Test & uji alur klik end-to-end | Semua automated test lulus & siap pakai |

### 10.2 Kriteria Penerimaan (Acceptance Criteria)
1. **Pembersihan Unsur Game**: Tidak ada kata *Quest*, *XP*, *HP*, *Raid Boss*, *Join Party*, *Tier*, *Leaderboard*, atau elemen visual RPG/pixel art yang muncul di UI, URL, PDF sertifikat, maupun stiker QR cetak.
2. **Alur Pelapor**:
   - Pelapor dapat memindai QR lewat kamera **dan** mengunggah file gambar QR dari penyimpanan perangkat.
   - Pelapor dapat membuat laporan baru, mengonfirmasi laporan yang sudah ada (naik menjadi *Mendesak* pada konfirmasi ke-10 dalam 60 menit), melihat daftar **Laporan Saya**, dan mencari/memfilter di halaman **Semua Laporan**.
   - Pelapor dapat melihat progres jumlah laporan valid selesai dan mengklaim serta mengunduh PDF e-sertifikat saat syarat (5 / 15 laporan) terpenuhi; laporan bodong yang ditolak tidak menambah hitungan klaim.
3. **Alur Teknisi**:
   - Teknisi dapat melihat seluruh masalah dengan filter gedung, kategori, prioritas, dan pencarian.
   - Teknisi dapat menandai tiket *Sedang Dikerjakan*, mengunggah foto After (tombol selesai terkunci bila belum ada foto After), dan mengonfirmasi perbaikan selesai.
   - Teknisi dapat langsung menutup laporan sebagai *Laporan Bodong / Tidak Valid* dengan memilih alasan wajib tanpa menunggu admin.
4. **Alur Admin**:
   - Admin dapat membuat akun baru (Pelapor/Teknisi/Admin), mengubah data akun, mereset sandi, dan menonaktifkan akun (akun nonaktif tidak bisa login).
   - Admin dapat menambah dan mengubah gedung.
   - Admin dapat menambah/mengubah ruangan, menghasilkan QR otomatis, mereset token QR, serta mencetak stiker QR satuan maupun massal.
   - Admin dapat memantau statistik operasional dan mengaudit/mengoreksi keputusan penolakan laporan.
5. **Verifikasi Publik**:
   - Pengurus BEM dapat memverifikasi nomor seri sertifikat melalui pemindaian QR pada PDF atau input manual tanpa login.
