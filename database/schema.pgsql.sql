-- Skema database Lapor Fasilitas Kampus untuk PostgreSQL (Supabase).
-- Isinya sama dengan schema.sql (MySQL). Kolom ya/tidak memakai SMALLINT 0/1 agar kueri sama di kedua database.
-- Aman dijalankan berulang: tabel yang sudah ada tidak diubah.

CREATE TABLE IF NOT EXISTS users (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    identifier VARCHAR(30) NOT NULL UNIQUE,          -- NIM untuk mahasiswa, NIP untuk teknisi dan admin
    role VARCHAR(20) NOT NULL,
    faculty VARCHAR(255) NULL,
    password VARCHAR(255) NOT NULL,
    remember_token VARCHAR(100) NULL,
    is_active SMALLINT NOT NULL DEFAULT 1,
    created_at TIMESTAMP(0) NULL,
    updated_at TIMESTAMP(0) NULL
);

CREATE TABLE IF NOT EXISTS buildings (
    id BIGSERIAL PRIMARY KEY,
    code VARCHAR(10) NOT NULL UNIQUE,
    name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP(0) NULL,
    updated_at TIMESTAMP(0) NULL
);

CREATE TABLE IF NOT EXISTS rooms (
    id BIGSERIAL PRIMARY KEY,
    building_id BIGINT NOT NULL,
    code VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(255) NOT NULL,
    floor SMALLINT NULL,                      -- kosong bila kode ruangan tidak memuat lantai
    qr_token VARCHAR(40) NOT NULL UNIQUE,             -- token acak di QR: kode ruangan bisa ditebak, token tidak
    qr_printed_at TIMESTAMP(0) NULL,
    qr_pin_x DECIMAL(5,2) NULL,
    qr_pin_y DECIMAL(5,2) NULL,
    qr_location_note VARCHAR(150) NULL,
    qr_needs_reprint SMALLINT NOT NULL DEFAULT 0,
    created_at TIMESTAMP(0) NULL,
    updated_at TIMESTAMP(0) NULL,
    CONSTRAINT rooms_building_id_foreign FOREIGN KEY (building_id) REFERENCES buildings (id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS reports (
    id BIGSERIAL PRIMARY KEY,
    number VARCHAR(20) NULL UNIQUE,
    room_id BIGINT NOT NULL,
    reporter_id BIGINT NOT NULL,
    category VARCHAR(20) NOT NULL,
    description VARCHAR(200) NOT NULL,
    photo_before VARCHAR(255) NOT NULL,
    photo_after VARCHAR(255) NULL,
    photo_rejection VARCHAR(255) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'menunggu',   -- menunggu, sedang_dikerjakan, selesai, ditolak
    is_urgent SMALLINT NOT NULL DEFAULT 0,
    urgent_at TIMESTAMP(0) NULL,
    technician_id BIGINT NULL,
    started_at TIMESTAMP(0) NULL,
    resolved_at TIMESTAMP(0) NULL,
    technician_note VARCHAR(500) NULL,
    flagged_reason VARCHAR(255) NULL,
    flagged_at TIMESTAMP(0) NULL,
    rejected_by BIGINT NULL,
    rejected_at TIMESTAMP(0) NULL,
    reject_reason VARCHAR(255) NULL,
    audited_by BIGINT NULL,
    audited_at TIMESTAMP(0) NULL,
    audit_note TEXT NULL,
    created_at TIMESTAMP(0) NULL,
    updated_at TIMESTAMP(0) NULL,
    CONSTRAINT reports_room_id_foreign FOREIGN KEY (room_id) REFERENCES rooms (id) ON DELETE CASCADE,
    CONSTRAINT reports_reporter_id_foreign FOREIGN KEY (reporter_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT reports_technician_id_foreign FOREIGN KEY (technician_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT reports_rejected_by_foreign FOREIGN KEY (rejected_by) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT reports_audited_by_foreign FOREIGN KEY (audited_by) REFERENCES users (id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS report_confirmations (
    id BIGSERIAL PRIMARY KEY,
    report_id BIGINT NOT NULL,
    user_id BIGINT NOT NULL,
    created_at TIMESTAMP(0) NULL,
    updated_at TIMESTAMP(0) NULL,
    CONSTRAINT report_confirmations_report_id_user_id_unique UNIQUE (report_id, user_id),
    CONSTRAINT report_confirmations_report_id_foreign FOREIGN KEY (report_id) REFERENCES reports (id) ON DELETE CASCADE,
    CONSTRAINT report_confirmations_user_id_foreign FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS certificates (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT NOT NULL,
    tier VARCHAR(10) NOT NULL,
    serial VARCHAR(30) NOT NULL UNIQUE,
    valid_reports INTEGER NOT NULL,
    issued_at TIMESTAMP(0) NOT NULL,
    created_at TIMESTAMP(0) NULL,
    updated_at TIMESTAMP(0) NULL,
    CONSTRAINT certificates_user_id_tier_unique UNIQUE (user_id, tier),
    CONSTRAINT certificates_user_id_foreign FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
);

-- Foto yang disimpan di database (dipakai saat photo_store = database).
CREATE TABLE IF NOT EXISTS sessions (
    id VARCHAR(128) PRIMARY KEY,
    data TEXT NOT NULL,
    last_activity INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS photos (
    id BIGSERIAL PRIMARY KEY,
    path VARCHAR(255) NOT NULL UNIQUE,
    mime VARCHAR(100) NOT NULL,
    size INTEGER NOT NULL,
    data TEXT NOT NULL,
    created_at TIMESTAMP(0) NULL,
    updated_at TIMESTAMP(0) NULL
);

CREATE TABLE IF NOT EXISTS floor_plans (
    id BIGSERIAL PRIMARY KEY,
    building_id BIGINT NOT NULL,
    floor SMALLINT NULL,
    image_path VARCHAR(255) NOT NULL,
    label VARCHAR(100) NULL,
    created_at TIMESTAMP(0) NULL,
    updated_at TIMESTAMP(0) NULL,
    CONSTRAINT floor_plans_building_id_foreign FOREIGN KEY (building_id) REFERENCES buildings (id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS users_role_index ON users (role);
CREATE INDEX IF NOT EXISTS users_is_active_index ON users (is_active);
CREATE INDEX IF NOT EXISTS reports_status_index ON reports (status);
CREATE INDEX IF NOT EXISTS reports_room_id_category_status_index ON reports (room_id, category, status);
CREATE INDEX IF NOT EXISTS floor_plans_building_id_floor_index ON floor_plans (building_id, floor);
