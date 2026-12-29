-- =======================================================================
-- SQL PRODUCTION: INTEGRASI SI-ABSENSI <-> LMS (FASE 1)
-- CABANG  : JAKARTA & BEKASI (AMAN DIJALANKAN DI KEDUA CABANG)
-- SIFAT   : 100% NON-DESTRUCTIVE & IDEMPOTENT (TANPA DROP / DELETE)
-- =======================================================================

-- 1. Pastikan kolom `nis` ada di tabel `siswa` (NULL & UNIQUE)
SET @sql = (
  SELECT IF(
    COUNT(*) = 0,
    'ALTER TABLE `siswa` ADD COLUMN `nis` VARCHAR(20) NULL AFTER `id`',
    'SELECT 1'
  )
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'siswa' AND COLUMN_NAME = 'nis'
);
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = (
  SELECT IF(
    COUNT(*) = 0,
    'ALTER TABLE `siswa` ADD UNIQUE KEY `siswa_nis_unique` (`nis`)',
    'SELECT 1'
  )
  FROM INFORMATION_SCHEMA.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'siswa' AND INDEX_NAME = 'siswa_nis_unique'
);
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 2. Buat tabel outbox `lms_sync_logs`
CREATE TABLE IF NOT EXISTS `lms_sync_logs` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tanggal` DATE DEFAULT NULL,
  `tipe` ENUM('ATTENDANCE','LATE','MASTER') NOT NULL DEFAULT 'ATTENDANCE',
  `payload_json` LONGTEXT DEFAULT NULL,
  `status` ENUM('PENDING','SYNCED','FAILED') NOT NULL DEFAULT 'PENDING',
  `response_message` TEXT DEFAULT NULL,
  `attempts` INT(5) UNSIGNED NOT NULL DEFAULT 0,
  `synced_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_lms_sync_status_tipe` (`status`, `tipe`),
  KEY `idx_lms_sync_tanggal` (`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
