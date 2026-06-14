-- ================================================================
-- E-SafetyLog K3 — Setup Database (Laragon / MySQL)
-- Jalankan file ini via phpMyAdmin → Import
-- ================================================================

CREATE DATABASE IF NOT EXISTS laporan_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE laporan_db;

-- ----------------------------------------------------------------
-- Tabel laporan_kecelakaan
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS laporan_kecelakaan (
  id                INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  kode_laporan      VARCHAR(30)     NOT NULL UNIQUE,
  nama_pelapor      VARCHAR(150)    NOT NULL,
  nim_nip           VARCHAR(50)     NOT NULL,
  nama_korban       VARCHAR(150)    NOT NULL,
  lokasi_kejadian   VARCHAR(255)    NOT NULL,
  tanggal_kejadian  DATE            NOT NULL,
  waktu_kejadian    TIME            NOT NULL,
  tingkat_keparahan ENUM('Low','Medium','High') NOT NULL DEFAULT 'Low',
  kronologi         TEXT            NOT NULL,
  tindakan_awal     TEXT            NOT NULL,
  foto_bukti        JSON                        DEFAULT ('[]'),
  ttd_korban        VARCHAR(120)               DEFAULT NULL,
  status            ENUM(
                      'Sedang Diinvestigasi',
                      'Selesai Ditangani',
                      'Ditutup'
                    ) NOT NULL DEFAULT 'Sedang Diinvestigasi',
  created_at        TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP
                    ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_status   (status),
  INDEX idx_tingkat  (tingkat_keparahan),
  INDEX idx_created  (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- Tabel users (login/logout)
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username   VARCHAR(80)  NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  nama       VARCHAR(150) NOT NULL,
  role       ENUM('admin','officer') NOT NULL DEFAULT 'officer',
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- Setelah import SQL ini, buka browser:
--   http://localhost/e-safetylog/generate_hash.php
-- Untuk insert akun admin & officer secara otomatis.
-- Hapus generate_hash.php setelah akun berhasil dibuat!
-- ================================================================