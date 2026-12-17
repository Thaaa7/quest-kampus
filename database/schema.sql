-- Skema database Lapor Fasilitas Kampus (MySQL / MariaDB).
-- Sama dengan hasil migrasi versi Laravel, jadi database lama tetap bisa dipakai.
-- Aman dijalankan berulang: tabel yang sudah ada tidak diubah.

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    identifier VARCHAR(30) NOT NULL UNIQUE,          -- NIM untuk mahasiswa, NIP untuk teknisi dan admin
    role VARCHAR(20) NOT NULL,
    faculty VARCHAR(255) NULL,
    password VARCHAR(255) NOT NULL,
    remember_token VARCHAR(100) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    INDEX users_role_index (role),
    INDEX users_is_active_index (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS buildings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(10) NOT NULL UNIQUE,
    name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rooms (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    building_id BIGINT UNSIGNED NOT NULL,
    code VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(255) NOT NULL,
    floor TINYINT UNSIGNED NULL,                      -- kosong bila kode ruangan tidak memuat lantai
    qr_token VARCHAR(40) NOT NULL UNIQUE,             -- token acak di QR: kode ruangan bisa ditebak, token tidak
    qr_printed_at TIMESTAMP NULL,
    qr_pin_x DECIMAL(5,2) NULL,
    qr_pin_y DECIMAL(5,2) NULL,
    qr_location_note VARCHAR(150) NULL,
    qr_needs_reprint TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    CONSTRAINT rooms_building_id_foreign FOREIGN KEY (building_id) REFERENCES buildings (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reports (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    number VARCHAR(20) NULL UNIQUE,
    room_id BIGINT UNSIGNED NOT NULL,
    reporter_id BIGINT UNSIGNED NOT NULL,
    category VARCHAR(20) NOT NULL,
    description VARCHAR(200) NOT NULL,
    photo_before VARCHAR(255) NOT NULL,
    photo_after VARCHAR(255) NULL,
    photo_rejection VARCHAR(255) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'menunggu',   -- menunggu, sedang_dikerjakan, selesai, ditolak
    is_urgent TINYINT(1) NOT NULL DEFAULT 0,
    urgent_at TIMESTAMP NULL,
    technician_id BIGINT UNSIGNED NULL,
    started_at TIMESTAMP NULL,
    resolved_at TIMESTAMP NULL,
    technician_note VARCHAR(500) NULL,
    flagged_reason VARCHAR(255) NULL,
    flagged_at TIMESTAMP NULL,
    rejected_by BIGINT UNSIGNED NULL,
    rejected_at TIMESTAMP NULL,
    reject_reason VARCHAR(255) NULL,
    audited_by BIGINT UNSIGNED NULL,
    audited_at TIMESTAMP NULL,
    audit_note TEXT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    INDEX reports_status_index (status),
    INDEX reports_room_id_category_status_index (room_id, category, status),
    CONSTRAINT reports_room_id_foreign FOREIGN KEY (room_id) REFERENCES rooms (id) ON DELETE CASCADE,
    CONSTRAINT reports_reporter_id_foreign FOREIGN KEY (reporter_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT reports_technician_id_foreign FOREIGN KEY (technician_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT reports_rejected_by_foreign FOREIGN KEY (rejected_by) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT reports_audited_by_foreign FOREIGN KEY (audited_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS report_confirmations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    report_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    UNIQUE KEY report_confirmations_report_id_user_id_unique (report_id, user_id),
    CONSTRAINT report_confirmations_report_id_foreign FOREIGN KEY (report_id) REFERENCES reports (id) ON DELETE CASCADE,
    CONSTRAINT report_confirmations_user_id_foreign FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS certificates (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    tier VARCHAR(10) NOT NULL,
    serial VARCHAR(30) NOT NULL UNIQUE,
    valid_reports INT UNSIGNED NOT NULL,
    issued_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    UNIQUE KEY certificates_user_id_tier_unique (user_id, tier),
    CONSTRAINT certificates_user_id_foreign FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Foto yang disimpan di database (dipakai saat photo_store = database).
CREATE TABLE IF NOT EXISTS sessions (
    id VARCHAR(128) PRIMARY KEY,
    data MEDIUMTEXT NOT NULL,
    last_activity INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS photos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    path VARCHAR(255) NOT NULL UNIQUE,
    mime VARCHAR(100) NOT NULL,
    size INT UNSIGNED NOT NULL,
    data LONGTEXT NOT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS floor_plans (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    building_id BIGINT UNSIGNED NOT NULL,
    floor TINYINT NULL,
    image_path VARCHAR(255) NOT NULL,
    label VARCHAR(100) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    INDEX floor_plans_building_id_floor_index (building_id, floor),
    CONSTRAINT floor_plans_building_id_foreign FOREIGN KEY (building_id) REFERENCES buildings (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
