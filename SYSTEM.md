# System Architecture & Design System: Lapor Fasilitas Kampus (Versi 2.0 Non-Game)

## 1. Informasi Dokumen & Prinsip Arsitektur

| Atribut | Detail |
| --- | --- |
| Nama Sistem | Lapor Fasilitas Kampus (v2.0 Non-Game) |
| Acuan Kebutuhan Produk | [PRD.md](file:///d:/CODING/quest-kampus/PRD.md) |
| Status Dokumen | Spesifikasi Target Arsitektur & Design System |
| Tanggal Penyusunan | 9 Desember 2026 |
| Stack Teknologi | Laravel 13, Blade Components, Tailwind CSS, Vanilla JS (`jsQR` + `BarcodeDetector`), Dompdf, MySQL 8+ (lokal) / PostgreSQL (produksi), Docker + Apache MPM Prefork |

### Prinsip Arsitektur Utama
1. **Zero Gamification**: Seluruh konsep, entitas, logika poin, level, peringkat, serta aset visual bertema permainan dihapus total dari desain sistem aktif.
2. **Single Source of Truth Konfigurasi**: Parameter bisnis (masa berlaku sesi QR, ambang batas prioritas mendesak, syarat klaim sertifikat, batas ukuran foto, dan mode penyimpanan) terpusat di `config/laporfasilitas.php`.
3. **Verifikasi Fisik Berbasis QR Token**: Pembuatan laporan baru dan konfirmasi laporan hanya diizinkan setelah memindai atau mengunggah QR ruangan yang memuat token acak unik (`rooms.qr_token`) dalam rentang waktu sesi yang ditentukan.
4. **Penyimpanan Foto Privat**: Seluruh foto bukti (`before`, `after`, `rejection`) tidak disimpan di direktori `public/`, melainkan di penyimpanan privat (`disk` atau tabel `photos`) dan hanya diakses melalui controller terautentikasi.
5. **Mandiri Tanpa CDN Eksternal**: Font tunggal `Plus Jakarta Sans` dan ikon SVG di-host lokal agar sistem tetap bekerja cepat di jaringan internal kampus maupun kondisi internet terbatas.

---

## 2. Arsitektur Sistem Tingkat Tinggi

```mermaid
flowchart LR
    subgraph "Aktor"
        A1["Pelapor (Mahasiswa / Sivitas)"]
        A2["Teknisi Sarpras"]
        A3["Admin Kampus"]
        A4["Publik / Verifikator BEM"]
    end

    subgraph "Lapisan HTTP & Middleware"
        M1["guest / auth / throttle:login"]
        M2["EnsureRole (role:mahasiswa, teknisi, admin) + Cek is_active"]
        M3["Publik Tanpa Login (/verifikasi)"]
    end

    subgraph "Controllers"
        C1["AuthController"]
        C2["Student Controllers & ReportController"]
        C3["Technician\\QueueController"]
        C4["Admin Controllers (Stats, ReportAudit, User, Room/Building)"]
        C5["PhotoController & CertificateController"]
    end

    subgraph "Domain Services"
        S1["ReportService"]
        S2["CertificateService"]
        S3["QrCode & PhotoStore"]
    end

    subgraph "Data & Storage"
        D1["MySQL / PostgreSQL (users, buildings, rooms, reports, report_confirmations, certificates, sessions)"]
        D2["Private Disk / Tabel photos"]
        D3["Dompdf (PDF A4 Landscape)"]
    end

    A1 --> M1 --> M2 --> C2
    A2 --> M1 --> M2 --> C3
    A3 --> M1 --> M2 --> C4
    A1 & A2 & A3 --> C1
    A1 & A2 & A3 --> C5
    A4 --> M3 --> C5

    C2 & C3 & C4 --> S1
    C2 & C5 --> S2
    C2 & C3 & C4 & C5 --> S3

    S1 & S2 --> D1
    S3 --> D2
    C5 --> D3
```

---

## 3. Struktur Direktori & Tanggung Jawab Modul Target

Berikut peta struktur kode target non-game setelah pembersihan modul permainan lama:

| Direktori / File | Tanggung Jawab Modul | Catatan Perubahan dari Versi Lama |
| --- | --- | --- |
| `config/laporfasilitas.php` | Sumber tunggal aturan operasional (`scan_ttl_minutes`, `urgent`, `certificates`, `auto_flag`, `photo_max_kb`, `photo_store`) | Menggantikan `config/kampusquest.php`; blok `hp`, `xp`, `tiers`, `raid_boss` dihapus |
| `app/Models/User.php` | Autentikasi, role (`mahasiswa`, `teknisi`, `admin`), status `is_active`, relasi laporan & sertifikat, `validReportsCount()` | Hapus `xp`, `xpTransactions()`, `tier()`, `nextTier()`, `pendingXp()` |
| `app/Models/Building.php` | Master data gedung & relasi ruangan | Tetap dipertahankan |
| `app/Models/Room.php` | Data ruangan, token QR, `scanUrl()`, `openReports()`, dan `conditionStatus()` | Hapus `hp()` dan `zoneFor()` |
| `app/Models/Report.php` | Entitas laporan (`LP-YYMM-XXXX`), status, prioritas `is_urgent`, relasi `reporter`, `technician`, `rejector`, `auditor` | Menggantikan `Quest.php`; hapus istilah `First Discoverer`, `Party`, `Raid Boss` |
| `app/Models/ReportConfirmation.php` | Catatan konfirmasi pelapor lain (maks 1 per akun per laporan) | Menggantikan `QuestConfirmation.php` |
| `app/Models/Certificate.php` | Metadata e-sertifikat (`LFK-M/U-YYYY-XXXXXX`), `verifyUrl()`, dan info tingkat sertifikat | Hapus `xp_at_issue` |
| `app/Models/Photo.php` | Penyimpanan biner foto terenkode di database saat mode `database` | Tetap dipertahankan |
| `app/Services/ReportService.php` | Buat laporan, deteksi duplikat, konfirmasi, eskalasi `Mendesak`, mulai kerjakan, selesai (foto After), tolak bodong oleh teknisi, pulihkan oleh admin | Menggantikan `QuestService.php`; hapus `XpService.php` dan `XpTransaction.php` |
| `app/Services/CertificateService.php` | Validasi syarat `validReportsCount()` (5 Madya, 15 Utama) dan penerbitan sertifikat idempoten | Syarat berbasis jumlah laporan valid selesai, bukan XP |
| `app/Services/QrCode.php` | Generator QR SVG dan data URI untuk stiker ruangan dan PDF sertifikat | Tetap dipertahankan |
| `app/Support/` | `Categories.php`, `Format.php`, `Icon.php`, `PhotoStore.php` | Hapus `Tiers.php` dan method `Format::xp()` |
| `app/Http/Controllers/AuthController.php` | Login NIM/NIP, rate limit, blokir login jika `is_active = false`, redirect intended URL | Tambah cek status aktif akun |
| `app/Http/Controllers/ReportController.php` | Form buat laporan, konfirmasi laporan, dan detail laporan | Menggantikan `QuestController.php` |
| `app/Http/Controllers/PhotoController.php` | Menyajikan foto privat `before`, `after`, dan `rejection` | Tambah dukungan jenis foto `rejection` |
| `app/Http/Controllers/CertificateController.php` | Verifikasi publik `/verifikasi` dan generate PDF e-sertifikat | Disesuaikan dengan format sertifikat non-game |
| `app/Http/Controllers/Student/` | `HomeController`, `ScanController`, `RoomController`, `AllReportsController`, `MyReportsController`, `ProfileController` | Tambah `AllReportsController` (`/laporan`); ganti `MyQuestsController` -> `MyReportsController`; hapus `LeaderboardController` |
| `app/Http/Controllers/Technician/QueueController.php` | Antrean 4 tab, filter prioritas, `start()`, `resolve()` (wajib foto After), `reject()` (tutup bodong wajib alasan) | Ganti `flag()` menjadi `reject()` penutupan langsung laporan bodong |
| `app/Http/Controllers/Admin/` | `StatsController`, `ReportAuditController`, `UserController`, `RoomController` (dan/atau `BuildingController`) | Tambah `UserController` (`/admin/akun`) & CRUD gedung; ganti `ModerationController` -> `ReportAuditController` |

---

## 4. Model Data & Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    USERS ||--o{ REPORTS : "reporter_id (melapor)"
    USERS ||--o{ REPORTS : "technician_id (mengerjakan)"
    USERS ||--o{ REPORTS : "rejected_by (menolak)"
    USERS ||--o{ REPORTS : "audited_by (mengaudit)"
    USERS ||--o{ REPORT_CONFIRMATIONS : "user_id"
    USERS ||--o{ CERTIFICATES : "user_id"
    BUILDINGS ||--o{ ROOMS : "building_id"
    ROOMS ||--o{ REPORTS : "room_id"
    REPORTS ||--o{ REPORT_CONFIRMATIONS : "report_id"

    USERS {
        bigint id PK
        string name
        string identifier UK "NIM / NIP"
        string role "mahasiswa | teknisi | admin"
        string faculty "nullable"
        boolean is_active "default true"
        string password
        timestamps created_at_updated_at
    }

    BUILDINGS {
        bigint id PK
        string code UK "maks 10 karakter"
        string name
        timestamps created_at_updated_at
    }

    ROOMS {
        bigint id PK
        bigint building_id FK
        string code UK "maks 20 karakter"
        string name
        tinyint floor "nullable"
        string qr_token UK "40 karakter"
        timestamp qr_printed_at "nullable"
        decimal qr_pin_x "nullable (0-100)"
        decimal qr_pin_y "nullable (0-100)"
        string qr_location_note "nullable"
        boolean qr_needs_reprint "default false"
        timestamps created_at_updated_at
    }

    FLOOR_PLANS {
        bigint id PK
        bigint building_id FK
        tinyint floor "nullable"
        string image_path
        string label "nullable"
        timestamps created_at_updated_at
    }

    REPORTS {
        bigint id PK
        string number UK "LP-YYMM-XXXX"
        bigint room_id FK
        bigint reporter_id FK
        string category
        string description "maks 200 karakter"
        string photo_before
        string photo_after "nullable"
        string photo_rejection "nullable"
        string status "menunggu | sedang_dikerjakan | selesai | ditolak"
        boolean is_urgent "default false"
        timestamp urgent_at "nullable"
        bigint technician_id FK "nullable"
        timestamp started_at "nullable"
        timestamp resolved_at "nullable"
        string technician_note "nullable"
        string flagged_reason "nullable"
        timestamp flagged_at "nullable"
        bigint rejected_by FK "nullable"
        timestamp rejected_at "nullable"
        string reject_reason "nullable"
        bigint audited_by FK "nullable"
        timestamp audited_at "nullable"
        text audit_note "nullable"
        timestamps created_at_updated_at
    }

    REPORT_CONFIRMATIONS {
        bigint id PK
        bigint report_id FK
        bigint user_id FK
        timestamps created_at_updated_at
    }

    CERTIFICATES {
        bigint id PK
        bigint user_id FK
        string tier "madya | utama"
        string serial UK "LFK-M/U-YYYY-XXXXXX"
        int valid_reports
        timestamp issued_at
        timestamps created_at_updated_at
    }

    PHOTOS {
        bigint id PK
        string path UK
        string mime
        int size
        longtext data
        timestamps created_at_updated_at
    }
```

### Indeks, Batasan Unik & Perubahan Skema
| Tabel | Indeks & Batasan Kunci | Kebijakan Relasi & Catatan Migrasi |
| --- | --- | --- |
| `users` | `UNIQUE(identifier)`, `INDEX(role)`, `INDEX(is_active)` | Hapus kolom `xp`; tambah `is_active` (`true`). Hapus tabel `xp_transactions` sepenuhnya |
| `buildings` | `UNIQUE(code)` | Penghapusan ditolak di lapisan aplikasi jika gedung masih memiliki `rooms` |
| `rooms` | `UNIQUE(code)`, `UNIQUE(qr_token)` | `building_id` memakai `cascadeOnDelete` di DB (terjaga aturan aman pada level controller) |
| `reports` | `UNIQUE(number)`, `INDEX(status)`, `INDEX(room_id, category, status)` | Migrasi dari `quests`: `is_raid_boss` -> `is_urgent`, `raid_boss_at` -> `urgent_at`, tambah `rejected_by`, `rejected_at`, `photo_rejection`, `audited_by`, `audited_at`, `audit_note`. FK `technician_id`, `rejected_by`, `audited_by` memakai `nullOnDelete` |
| `report_confirmations` | `UNIQUE(report_id, user_id)` | Migrasi dari `quest_confirmations`: ganti `quest_id` -> `report_id` dengan `cascadeOnDelete` |
| `certificates` | `UNIQUE(serial)`, `UNIQUE(user_id, tier)` | Hapus kolom `xp_at_issue`; `valid_reports` mencatat jumlah laporan valid selesai milik pelapor saat diterbitkan |
| `photos` | `UNIQUE(path)` | Dipakai saat `photo_store=database`; kompatibel lintas MySQL dan PostgreSQL |
| `sessions` | `PRIMARY(id)`, `INDEX(user_id)`, `INDEX(last_activity)` | Menyimpan sesi login, intended URL, dan cap waktu scan QR (`scans.{room_id}`) |

---

## 5. Kontrak Rute, State Machine & Mekanisme Inti

### 5.1 State Machine Status Laporan

```mermaid
stateDiagram-v2
    [*] --> menunggu : "Pelapor buat laporan via QR valid"
    menunggu --> sedang_dikerjakan : "Teknisi klik Mulai Kerjakan"
    sedang_dikerjakan --> selesai : "Teknisi upload foto After + konfirmasi selesai"
    menunggu --> ditolak : "Teknisi konfirmasi bodong / Admin tolak spam (wajib alasan)"
    sedang_dikerjakan --> ditolak : "Teknisi konfirmasi bodong (wajib alasan)"
    ditolak --> menunggu : "Admin pulihkan laporan melalui audit"
    selesai --> [*]
```

### 5.2 Kontrak Rute Aplikasi Target
| Akses | Metode & Path | Nama Rute | Tujuan |
| --- | --- | --- | --- |
| Guest | `GET /masuk`, `POST /masuk` | `login`, `login.attempt` | Autentikasi NIM/NIP + rate limiting |
| Publik | `GET /verifikasi`, `GET /verifikasi/{serial}` | `verify`, `verify.show` | Verifikasi keaslian e-sertifikat tanpa login |
| Auth | `POST /keluar` | `logout` | Akhiri sesi |
| Auth | `GET /foto/{report}/{which}` | `photo` | Akses privat foto `before`, `after`, `rejection` |
| Auth | `GET /sertifikat/{certificate}/pdf` | `certificate.pdf` | Unduh PDF sertifikat (pemilik atau Admin) |
| Pelapor | `GET /beranda` | `beranda` | Ringkasan pribadi, kartu gedung interaktif, aktivitas terbaru |
| Pelapor | `GET /gedung/{building}` | `buildings.show` | Daftar ruangan di dalam gedung terpilih untuk pelaporan langsung |
| Pelapor | `GET /ruangan/{room}` | `rooms.show` | Profil ruangan & daftar laporan aktif dari dashboard |
| Pelapor | `GET /lapor`, `POST /lapor` | `report.direct.create`, `report.direct.store` | Form & simpan laporan langsung dari dashboard tanpa wajib scan QR |
| Pelapor | `GET /pindai` | `scan` | Kamera QR live + unggah file gambar QR |
| Pelapor | `GET /r/{token}` | `room.show` | Profil ruangan & pencatatan sesi scan QR (`scans.{room_id}`) |
| Pelapor | `GET /r/{token}/lapor`, `POST /r/{token}/lapor` | `report.create`, `report.store` | Form & simpan laporan baru via jalur cepat QR |
| Pelapor | `GET /laporan` | `reports.index` | Feed semua laporan kampus (cari & filter tanpa bocor `qr_token`) |
| Pelapor | `GET /laporan-saya` | `my-reports` | Daftar laporan milik sendiri & yang dikonfirmasi |
| Pelapor | `GET /laporan/{report}` | `reports.show` | Detail satu laporan |
| Pelapor | `GET /laporan/{report}/konfirmasi`, `POST /laporan/{report}/konfirmasi` | `reports.confirm.show`, `reports.confirm` | Halaman & aksi konfirmasi laporan |
| Pelapor | `GET /profil`, `POST /sertifikat/{tier}/klaim` | `profile`, `certificate.claim` | Progres kontribusi & klaim e-sertifikat |
| Teknisi | `GET /teknisi` | `technician.queue` | Antrean masalah 4 tab + filter gedung, kategori, prioritas |
| Teknisi | `GET /teknisi/denah`, `GET /teknisi/denah/gambar/{floorPlan}` | `technician.floorplans.*` | Denah ruangan & lokasi stiker QR (*read-only*, tanpa ubah pin/upload) |
| Teknisi | `GET /teknisi/laporan/{report}` | `technician.ticket` | Detail tiket teknisi |
| Teknisi | `POST /teknisi/laporan/{report}/mulai` | `technician.start` | Ubah status ke `sedang_dikerjakan` |
| Teknisi | `POST /teknisi/laporan/{report}/selesai` | `technician.resolve` | Wajib foto After + konfirmasi selesai diperbaiki |
| Teknisi | `POST /teknisi/laporan/{report}/tolak` | `technician.reject` | Tutup langsung sebagai laporan bodong (alasan wajib) |
| Admin | `GET /admin/statistik` | `admin.stats` | Dashboard KPI operasional & tren mingguan |
| Admin | `GET /admin/laporan`, `POST /admin/laporan/{report}/pulihkan`, `POST /admin/laporan/{report}/tolak` | `admin.reports`, `admin.reports.restore`, `admin.reports.reject` | Audit laporan ditolak/bodong & moderasi laporan aktif |
| Admin | `GET /admin/akun`, `POST /admin/akun`, `GET /admin/akun/{user}/ubah`, `PUT /admin/akun/{user}`, `PATCH /admin/akun/{user}/status` | `admin.users.*` | CRUD akun pengguna, reset sandi, aktif/nonaktif akun |
| Admin | `GET /admin/gedung`, `POST /admin/gedung`, `PUT /admin/gedung/{building}`, `DELETE /admin/gedung/{building}` | `admin.buildings.*` | Manajemen data gedung |
| Admin | `GET /admin/ruangan`, `POST /admin/ruangan`, `GET /admin/ruangan/{room}/ubah`, `PUT /admin/ruangan/{room}`, `POST /admin/ruangan/cetak` | `admin.rooms.*` | Manajemen ruangan, reset token QR, & cetak stiker QR |
| Admin | `GET /admin/denah`, `POST /admin/denah/gambar`, `GET /admin/denah/gambar/{floorPlan}`, `POST /admin/denah/pin/{room}`, `DELETE /admin/denah/pin/{room}`, `POST /admin/denah/reset-token/{room}` | `admin.floorplans.*` | Denah penempatan pin QR ruangan & unggah gambar denah lantai (khusus Admin) |

### 5.3 Mekanisme Teknis Inti & Guard Aturan Bisnis
1. **Dua Jalur Pelaporan (Langsung dari Dashboard & Jalur Cepat QR)**:
   - Pelapor dapat menekan kartu **Gedung** di `/beranda` -> `/gedung/{building}` -> `/ruangan/{room}` atau langsung ke `/lapor` untuk membuat laporan dan mengonfirmasi laporan aktif tanpa wajib memindai QR.
   - Jalur cepat QR (`/pindai` -> `/r/{token}`) tetap mencatat `scans.{room_id}` dan langsung mengunci ruangan terpilih tanpa membocorkan `qr_token` pada halaman feed publik (`/beranda`, `/laporan`).
2. **Pemindai QR Live & Upload Gambar QR (`resources/js/app.js`)**:
   - Pemindai kamera menggunakan `BarcodeDetector` (bila didukung browser) dengan fallback `jsQR` multi-skala.
   - Input unggah gambar QR (`accept="image/*"`, tanpa paksaan atribut `capture`) memproses gambar dari galeri maupun kamera perangkat melalui canvas multi-resolusi untuk mengekstrak URL `/r/{token}`, lalu memvalidasi kesesuaian prefix URL aplikasi.
3. **Eskalasi Otomatis Prioritas Mendesak**:
   - Setiap konfirmasi baru mengevaluasi jumlah konfirmasi pada laporan tersebut dalam `60` menit terakhir. Jika `>= 10` dan laporan masih terbuka, `is_urgent = true` dan `urgent_at = now()` disimpan.
4. **Abstraksi Penyimpanan Foto (`PhotoStore`)**:
   - Mendukung driver `disk` (`storage/app/private`) dan `database` (tabel `photos`).
   - Controller `PhotoController` membaca parameter `which` (`before`, `after`, `rejection`) dan menolak request tidak valid dengan HTTP 404.
5. **Penerbitan E-Sertifikat & Verifikasi Publik**:
   - `CertificateService::claim()` memeriksa `$user->validReportsCount() >= $info['min_valid_reports']` (`5` untuk `madya`, `15` untuk `utama`) dan melakukan penyimpanan dalam transaksi database idempoten (`LFK-M-YYYY-XXXXXX` / `LFK-U-YYYY-XXXXXX`).
   - Dompdf merender template `certificate/pdf.blade.php` ukuran A4 landscape memakai font lokal dan menyematkan QR code menuju `/verifikasi/{serial}`.

---

## 6. Design System Non-Game (Lively Hybrid Light + Dark)

Seluruh tampilan antarmuka memadukan tata letak dashboard yang rapi (Sidebar kiri `240 px`, Top Utility Bar `64 px`), token dual-mode **Light + Dark** (`DESIGN.md`), dan komponen **Lively UI** (kartu gelombang berwarna 4 tone semantik, kartu linimasa ber-timestamp, serta bilah navigasi mengambang ponsel) tanpa dekorasi permainan.

### 6.1 Token Warna Light & Dark (`resources/css/app.css` & `tailwind.config.js`)
| Peran Token | Nama Token | Light Mode | Dark Mode (`html.dark`) | Penggunaan |
| --- | --- | --- | --- | --- |
| Kanvas utama | `background` | `#F7F9FC` | `#121212` | Latar belakang halaman |
| Sidebar | `sidebar` | `#F1F5FA` | `#171719` | Panel navigasi kiri desktop Teknisi & Admin |
| Permukaan kartu | `surface` / `surface-raised` | `#FFFFFF` | `#1E1E1E` | Kartu laporan, formulir, tabel, panel |
| Permukaan sekunder | `surface-inset` / `surface-muted` | `#F3F6FA` / `#EEF2F7` | `#252525` | Panel penunjang, input fokus netral, header tabel |
| Teks utama & sekunder | `on-surface` / `on-surface-variant` | `#0F172A` / `#64748B` | `#FFFFFF` / `#98989D` | Judul, isi teks, metadata |
| Garis batas | `outline-variant` / `outline` | `#E5EAF1` / `#CBD5E1` | `#2C2C2E` / `#3A3A3C` | Hairline 1 px kartu, tabel, input |
| Aksi utama & menunggu | `primary` / `primary-container` | `#2563EB` / `#EFF6FF` | `#00E5FF` / `#0D2B31` | Tombol utama, tautan, cap `Menunggu` |
| Peringatan & proses kerja | `secondary` / `secondary-container` | `#B45309` / `#FFFBEB` | `#FFD60A` / `#332912` | Cap `Sedang dikerjakan`, `Belum dicetak` |
| Berhasil & terverifikasi | `success` / `success-container` | `#16A34A` / `#ECFDF5` | `#32D74B` / `#142E1B` | Cap `Selesai`, `Sertifikat sah`, `Aktif` |
| Mendesak, ditolak, destruktif | `accent` / `accent-container` | `#DC2626` / `#FEF2F2` | `#FF453A` / `#3A1C1C` | Cap `Mendesak`, `Ditolak / Bodong`, `Nonaktif` |
| Kartu Gelombang 4 Tone | `--wave-*-bg` / `--wave-*-blob` | Merah `#FDE2E1`, Kuning `#FDE79C`, Hijau `#C1F5D2`, Biru `#C2E2FF` | Merah `#2D1517`, Kuning `#2D220F`, Hijau `#112A1A`, Biru `#0D2632` | Kartu gedung, KPI wave card, linimasa laporan, kartu sertifikat |

> **Pembersihan Token Game**: Token warna `gold` (sebelumnya untuk XP), komponen `hp-meter`, `hud`, serta font `RetroGaming.ttf` dihapus dari design system aktif.

### 6.2 Tipografi & Skala Ukuran
- **Font Tunggal Antarmuka & Angka (`sans`, `display`, `headline`, `title`, `body`, `label`, `caption`, `code`)**: Seluruh UI menggunakan 1 jenis font, yaitu `Plus Jakarta Sans` (bundle lokal `@fontsource/plus-jakarta-sans` untuk web dan `PlusJakartaSans-Regular/Bold.ttf` untuk PDF Dompdf) dengan fallback `system-ui`, `sans-serif`.
- **Keselarasan Numerik (`tabular-nums`)**: Kelas `.font-code` dan `.tabular-nums` memakai `font-variant-numeric: tabular-nums` agar nomor laporan (`LP-YYMM-XXXX`), kode ruangan, stopwatch, dan nomor seri sertifikat (`LFK-M-2026-000001`) tetap sejajar tanpa berganti jenis font.

| Skala | Ukuran / Line Height | Bobot & Tracking | Penggunaan |
| --- | --- | --- | --- |
| `display` | `40px / 46px` | `600`, `-0.03em` | Angka utama metrik atau judul hero |
| `headline` | `26px / 32px` | `600`, `-0.025em` | Judul halaman |
| `title` | `20px / 26px` | `600`, `-0.02em` | Judul bagian / dialog |
| `body` | `15px / 23px` | `400` | Deskripsi laporan & teks bacaan utama |
| `label` | `14px / 20px` | `500` | Label form, tombol, tab navigasi |
| `caption` | `13px / 18px` | `400` | Metadata tanggal, lokasi, catatan kaki |
| `code` / `code-sm` | `14px / 20px`, `13px / 18px` | `400-500` | ID tiket, kode ruangan, nomor seri |

### 6.3 Spasi, Radius, Transisi & Responsivitas
- **Skala Spasi**: `xs` (`4px`), `sm` (`8px`), `md` (`12px`), `lg` (`16px`), `xl` (`24px`), `2xl` (`32px`), `3xl` (`48px`).
- **Radius Sudut**: `sm` (`4px`), `md` (`8px`), `lg` (`12px`), `xl` (`16px`), `2xl` (`20px` untuk `.wave-card`), `full` (`9999px` untuk pill dan floating bottom nav).
- **Transisi**: `state-change` (`140ms ease-out`), `surface-enter` (`160ms ease-out`), `surface-exit` (`120ms ease-out`), tanpa animasi dekoratif; mematuhi `@media (prefers-reduced-motion: reduce)`.
- **Pola Tabel Responsif (`.table-stack`)**:
  - Lebar `< 1024 px`: setiap baris `<tr>` otomatis berubah menjadi kartu ringkas dengan label kolom via `data-label`.
  - Lebar `>= 1024 px`: tabel standar dengan header kolom penuh.

### 6.4 Katalog Komponen UI Utama
| Komponen | Lokasi Target | Fungsi & Varian |
| --- | --- | --- |
| `navbar` | `resources/views/components/navbar.blade.php` | Navigasi atas Pelapor & tamu plus tombol pengalih tema Light/Dark |
| `bottom-nav` | `resources/views/components/bottom-nav.blade.php` | Navigasi pill mengambang ponsel (`Beranda`, `Semua`, tombol melingkar `Pindai`, `Saya`, `Profil`) |
| `wave-card` & `kpi-wave-card` | `resources/views/components/wave-card.blade.php`, `kpi-wave-card.blade.php` | Kartu berwarna 4 tone semantik dengan aksen gelombang SVG organik di sudut kanan |
| `timeline-report-card` | `resources/views/components/timeline-report-card.blade.php` | Kartu laporan dengan stempel waktu di kiri dan kartu berwarna per status |
| `stamp` | `resources/views/components/stamp.blade.php` | Pill status non-game (`menunggu`, `sedang_dikerjakan`, `selesai`, `mendesak`, `ditolak`, `valid`, `notfound`, `unprinted`, `aktif`, `nonaktif`) |
| `camera-field` & `photo-lightbox` | `resources/views/components/camera-field.blade.php`, `photo-lightbox.blade.php` | Ambil/pilih foto Before, After, dan bukti lapangan serta pembanding lightbox |
| `sticker` | `resources/views/admin/partials/sticker.blade.php` | Stiker cetak `8 x 8 cm` putih-hitam bersih (`.no-print` pada kontrol halaman cetak) |

### 6.5 Standar Aksesibilitas & Kualitas Antarmuka
- Rasio kontras teks memenuhi standar WCAG AA (`>= 4.5:1`).
- Seluruh kontrol klik/sentuh memiliki ukuran target minimal `44 px` (`.btn`, `.tab`, tautan navigasi).
- Setiap elemen input form wajib memiliki `<label>` yang terlihat serta pesan kesalahan validasi yang jelas di bawah field.
- Dukungan penuh navigasi keyboard (`skip-link`, `:focus-visible` outline `2px`, tombol `Escape` menutup dialog).
- Bebas overflow horizontal pada rentang lebar `320 px` hingga `1440 px`.

---

## 7. Keamanan & Kontrol Akses

| Aspek Keamanan | Mekanisme Implementasi |
| --- | --- |
| Autentikasi & Sesi | Hashing password Laravel, `session()->regenerate()` saat login, `invalidate()` saat logout, pembatasan percobaan login (`throttle:login`), pengecekan `is_active` pada login serta middleware autentikasi |
| Otorisasi Peran (RBAC) | Middleware `EnsureRole` membatasi grup rute `mahasiswa`, `teknisi`, dan `admin` (HTTP 403 bila tidak sesuai) |
| Perlindungan CSRF & XSS | Token `@csrf` pada seluruh form `POST`/`PUT`/`PATCH`/`DELETE` serta Blade escaping `{{ ... }}` untuk input pengguna |
| Integritas Lokasi QR | `qr_token` acak 24 karakter (`Str::random(24)`), sesi scan berbatas waktu 30 menit, `qr_token` disembunyikan dari halaman daftar publik internal (`/beranda`, `/laporan`) |
| Keamanan Upload & Berkas | Validasi ekstensi dan MIME gambar (`jpg`, `jpeg`, `png`, `webp`) maksimal `8 MB`; file disimpan di luar `public/` dan dilayani melalui `PhotoController` |
| Proteksi Sertifikat & Akun Admin | Unduh PDF dibatasi untuk pemilik sertifikat atau Admin; Admin tidak dapat menonaktifkan atau menurunkan peran akunnya sendiri |

---

## 8. Deployment, Konfigurasi Lingkungan & Strategi Pengujian

### 8.1 Profil Lingkungan
| Aspek | Lingkungan Lokal (Pengembangan) | Lingkungan Produksi (Contoh: Render Docker) |
| --- | --- | --- |
| Web Server & PHP | Laragon / `php artisan serve` (PHP 8.3+) | Apache MPM Prefork dalam container Docker (`Dockerfile`) |
| Database | MySQL 8+ / MariaDB 10.6+ | PostgreSQL (`render.yaml`) |
| Penyimpanan Foto | `photo_store=disk` (`storage/app/private`) | `photo_store=database` (menghindari hilangnya foto pada disk ephemeral) |
| Build Aset | `npm run dev` / `npm run build` | Build multi-stage atau aset terkompilasi di `public/build` |

### 8.2 Variabel Lingkungan Penting
- `APP_URL`: Harus sesuai domain/protokol aktual (HTTPS dibutuhkan agar browser mengizinkan akses kamera live di luar `localhost`; di HTTP non-localhost pelapor tetap dapat memakai fitur **Upload Gambar QR**).
- `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`: Koneksi MySQL atau PostgreSQL.
- `LF_PHOTO_STORE` (fallback `KQ_PHOTO_STORE`): Nilai `disk` atau `database`.

### 8.3 Strategi Pengujian & Verifikasi
1. **Feature Test Backend (`php artisan test`)**:
   - `ReportFlowTest` (pengganti `QuestFlowTest`): menguji redirect peran, akun nonaktif ditolak login, validasi sesi QR, pencegahan duplikat ke konfirmasi, eskalasi prioritas `Mendesak`, penutupan selesai dengan foto After, penolakan langsung laporan bodong oleh teknisi, halaman *Semua Laporan* tanpa kebocoran `qr_token`, klaim sertifikat berbasis `5` & `15` laporan valid, CRUD akun/gedung/ruangan/QR oleh Admin, serta audit pemulihan laporan.
   - `RoomDataTest`: memverifikasi integritas data 7 gedung dan 22 ruangan FTK Undiksha.
2. **Unit Test JS (`node --test tests/js/camera.test.mjs`)**:
   - Menguji logika pemrosesan gambar kamera/unggah QR.
3. **Verifikasi Build & Pembersihan Non-Game**:
   - Menjalankan `npm run build` tanpa error.
   - Memeriksa codebase agar tidak ada sisa istilah game pada rute, controller, view, PDF sertifikat, maupun stiker QR.
