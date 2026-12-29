-- =======================================================================
-- SQL SCRIPT MIGRATION / UPDATE DATABASE PRODUCTION — FASE 1 LMS MASTER
-- SISTEM INFORMASI PRESENSI & LMS SMKS 11 MARET BEKASI / SMKS 1 MARET
-- TANGGAL : 2026-12-06
-- SIFAT   : 100% NON-DESTRUCTIVE, IDEMPOTENT, TANPA STORED PROCEDURE
--           Aman dijalankan di phpMyAdmin / cPanel (MySQL & MariaDB).
--           Tidak ada DROP TABLE / DROP COLUMN / TRUNCATE / DELETE.
-- =======================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------------------
-- 1. TABEL MASTER BARU
-- -----------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `tahun_ajaran` (
  `id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_ta` VARCHAR(20) NOT NULL,
  `semester` ENUM('Ganjil','Genap') NOT NULL DEFAULT 'Ganjil',
  `tanggal_mulai` DATE DEFAULT NULL,
  `tanggal_selesai` DATE DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ta_kode_sem` (`kode_ta`, `semester`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `jurusan` (
  `id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_jurusan` VARCHAR(20) NOT NULL,
  `nama_jurusan` VARCHAR(150) NOT NULL,
  `kaprog_guru_id` INT(10) UNSIGNED DEFAULT NULL,
  `status` ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_kode_jurusan` (`kode_jurusan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rombel_siswa` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tahun_ajaran_id` INT(10) UNSIGNED NOT NULL,
  `kelas_id` INT(10) UNSIGNED NOT NULL,
  `siswa_id` INT(10) UNSIGNED NOT NULL,
  `is_pj_kelas` TINYINT(1) NOT NULL DEFAULT 0,
  `status_rombel` ENUM('Aktif','Naik Kelas','Tinggal Kelas','Lulus','Mutasi') NOT NULL DEFAULT 'Aktif',
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_rombel_ta_kelas` (`tahun_ajaran_id`, `kelas_id`),
  KEY `idx_rombel_ta_siswa` (`tahun_ajaran_id`, `siswa_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `guru_penugasan` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tahun_ajaran_id` INT(10) UNSIGNED DEFAULT NULL,
  `guru_id` INT(10) UNSIGNED NOT NULL,
  `jenis_penugasan` ENUM('walas','guru_piket','kaprog','bk','kurikulum','kepsek') NOT NULL,
  `kelas_id` INT(10) UNSIGNED DEFAULT NULL,
  `jurusan_id` INT(10) UNSIGNED DEFAULT NULL,
  `keterangan` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_gp_guru_jenis` (`guru_id`, `jenis_penugasan`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kelas_mapel` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tahun_ajaran_id` INT(10) UNSIGNED DEFAULT NULL,
  `kelas_id` INT(10) UNSIGNED NOT NULL,
  `mapel_id` INT(11) UNSIGNED NOT NULL,
  `jp_per_minggu` TINYINT(3) UNSIGNED NOT NULL DEFAULT 2,
  `created_at` DATETIME DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_km_ta_kelas` (`tahun_ajaran_id`, `kelas_id`),
  UNIQUE KEY `uniq_ta_kelas_mapel` (`tahun_ajaran_id`, `kelas_id`, `mapel_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -----------------------------------------------------------------------
-- 2. UPGRADE NON-DESTRUCTIVE TABEL EXISTING (IDEMPOTENT)
-- -----------------------------------------------------------------------

-- 2.1 Users: perluas ENUM role (dual-support role lama + 3 role utama)
ALTER TABLE `users`
  MODIFY COLUMN `role` ENUM('admin','guru','murid','walas','pj_kelas','guru_piket') NOT NULL DEFAULT 'murid';

-- 2.2 Kelas / Rombel
SET @sql = (SELECT IF(COUNT(*)=0, 'ALTER TABLE `kelas` ADD COLUMN `jurusan_id` INT(10) UNSIGNED NULL AFTER `nama_kelas`', 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kelas' AND COLUMN_NAME='jurusan_id');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = (SELECT IF(COUNT(*)=0, "ALTER TABLE `kelas` ADD COLUMN `tingkat` ENUM('X','XI','XII') NULL AFTER `jurusan_id`", 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kelas' AND COLUMN_NAME='tingkat');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = (SELECT IF(COUNT(*)=0, "ALTER TABLE `kelas` ADD COLUMN `fase` ENUM('E','F') NULL AFTER `tingkat`", 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kelas' AND COLUMN_NAME='fase');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = (SELECT IF(COUNT(*)=0, 'ALTER TABLE `kelas` ADD COLUMN `tahun_ajaran_id` INT(10) UNSIGNED NULL AFTER `fase`', 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kelas' AND COLUMN_NAME='tahun_ajaran_id');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = (SELECT IF(COUNT(*)=0, "ALTER TABLE `kelas` ADD COLUMN `status` ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif' AFTER `walas_id`", 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kelas' AND COLUMN_NAME='status');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 2.3 Guru
SET @sql = (SELECT IF(COUNT(*)=0, 'ALTER TABLE `guru` ADD COLUMN `nuptk` VARCHAR(30) NULL AFTER `nip`', 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='guru' AND COLUMN_NAME='nuptk');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = (SELECT IF(COUNT(*)=0, "ALTER TABLE `guru` ADD COLUMN `jenis_kelamin` ENUM('L','P') NULL AFTER `nama_guru`", 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='guru' AND COLUMN_NAME='jenis_kelamin');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = (SELECT IF(COUNT(*)=0, 'ALTER TABLE `guru` ADD COLUMN `email` VARCHAR(120) NULL AFTER `no_hp`', 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='guru' AND COLUMN_NAME='email');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = (SELECT IF(COUNT(*)=0, 'ALTER TABLE `guru` ADD COLUMN `status_kepegawaian` VARCHAR(50) NULL AFTER `email`', 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='guru' AND COLUMN_NAME='status_kepegawaian');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = (SELECT IF(COUNT(*)=0, 'ALTER TABLE `guru` ADD COLUMN `foto` VARCHAR(255) NULL AFTER `status_kepegawaian`', 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='guru' AND COLUMN_NAME='foto');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = (SELECT IF(COUNT(*)=0, "ALTER TABLE `guru` ADD COLUMN `status` ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif' AFTER `foto`", 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='guru' AND COLUMN_NAME='status');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 2.4 Siswa (nis, email, no_hp_siswa, nama_ortu, no_wa_ortu, foto, tahun_masuk, is_pj_kelas; nisn jadi opsional/NULL)
SET @sql = (SELECT IF(COUNT(*)=0, 'ALTER TABLE `siswa` ADD COLUMN `nis` VARCHAR(30) NULL AFTER `id`', 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='siswa' AND COLUMN_NAME='nis');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

ALTER TABLE `siswa` MODIFY COLUMN `nisn` VARCHAR(20) NULL;

SET @sql = (SELECT IF(COUNT(*)=0, 'ALTER TABLE `siswa` ADD UNIQUE KEY `siswa_nis_unique` (`nis`)', 'SELECT 1') FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='siswa' AND INDEX_NAME='siswa_nis_unique');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = (SELECT IF(COUNT(*)=0, 'ALTER TABLE `siswa` ADD COLUMN `email` VARCHAR(120) NULL AFTER `jenis_kelamin`', 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='siswa' AND COLUMN_NAME='email');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = (SELECT IF(COUNT(*)=0, 'ALTER TABLE `siswa` ADD COLUMN `no_hp_siswa` VARCHAR(20) NULL AFTER `email`', 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='siswa' AND COLUMN_NAME='no_hp_siswa');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = (SELECT IF(COUNT(*)=0, 'ALTER TABLE `siswa` ADD COLUMN `nama_ortu` VARCHAR(100) NULL AFTER `no_hp_siswa`', 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='siswa' AND COLUMN_NAME='nama_ortu');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = (SELECT IF(COUNT(*)=0, 'ALTER TABLE `siswa` ADD COLUMN `no_wa_ortu` VARCHAR(20) NULL AFTER `nama_ortu`', 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='siswa' AND COLUMN_NAME='no_wa_ortu');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = (SELECT IF(COUNT(*)=0, 'ALTER TABLE `siswa` ADD COLUMN `foto` VARCHAR(255) NULL AFTER `no_wa_ortu`', 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='siswa' AND COLUMN_NAME='foto');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = (SELECT IF(COUNT(*)=0, 'ALTER TABLE `siswa` ADD COLUMN `tahun_masuk` SMALLINT(4) UNSIGNED NULL AFTER `foto`', 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='siswa' AND COLUMN_NAME='tahun_masuk');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = (SELECT IF(COUNT(*)=0, 'ALTER TABLE `siswa` ADD COLUMN `is_pj_kelas` TINYINT(1) NOT NULL DEFAULT 0 AFTER `tahun_masuk`', 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='siswa' AND COLUMN_NAME='is_pj_kelas');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 2.5 Mapel
SET @sql = (SELECT IF(COUNT(*)=0, 'ALTER TABLE `mapel` ADD COLUMN `jurusan_id` INT(10) UNSIGNED NULL AFTER `kategori`', 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='mapel' AND COLUMN_NAME='jurusan_id');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = (SELECT IF(COUNT(*)=0, "ALTER TABLE `mapel` ADD COLUMN `tingkat` ENUM('Semua','X','XI','XII') NOT NULL DEFAULT 'Semua' AFTER `jurusan_id`", 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='mapel' AND COLUMN_NAME='tingkat');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = (SELECT IF(COUNT(*)=0, "ALTER TABLE `mapel` ADD COLUMN `fase` ENUM('Semua','E','F') NOT NULL DEFAULT 'Semua' AFTER `tingkat`", 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='mapel' AND COLUMN_NAME='fase');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = (SELECT IF(COUNT(*)=0, 'ALTER TABLE `mapel` ADD COLUMN `kkm` TINYINT(3) UNSIGNED NOT NULL DEFAULT 75 AFTER `fase`', 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='mapel' AND COLUMN_NAME='kkm');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = (SELECT IF(COUNT(*)=0, "ALTER TABLE `mapel` ADD COLUMN `status` ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif' AFTER `kkm`", 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='mapel' AND COLUMN_NAME='status');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 2.6 Plotting Guru-Kelas-Mapel
SET @sql = (SELECT IF(COUNT(*)=0, 'ALTER TABLE `guru_kelas_mapel` ADD COLUMN `tahun_ajaran_id` INT(10) UNSIGNED NULL AFTER `id`', 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='guru_kelas_mapel' AND COLUMN_NAME='tahun_ajaran_id');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = (SELECT IF(COUNT(*)=0, 'ALTER TABLE `guru_kelas_mapel` ADD COLUMN `kelas_mapel_id` INT(11) UNSIGNED NULL AFTER `tahun_ajaran_id`', 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='guru_kelas_mapel' AND COLUMN_NAME='kelas_mapel_id');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = (SELECT IF(COUNT(*)=0, 'ALTER TABLE `guru_kelas_mapel` ADD COLUMN `jam_per_minggu` TINYINT(3) UNSIGNED NOT NULL DEFAULT 2 AFTER `mapel_id`', 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='guru_kelas_mapel' AND COLUMN_NAME='jam_per_minggu');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- -----------------------------------------------------------------------
-- 3. AUTO-SEED & BACKFILL AMAN DATA PRODUCTION EXISTING
-- -----------------------------------------------------------------------

INSERT INTO `tahun_ajaran` (`kode_ta`, `semester`, `tanggal_mulai`, `tanggal_selesai`, `is_active`, `created_at`, `updated_at`)
SELECT '2026/2027', 'Ganjil', '2026-07-01', '2026-12-31', 1, NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `tahun_ajaran` WHERE `is_active` = 1);

SET @ta_aktif_id = (SELECT `id` FROM `tahun_ajaran` WHERE `is_active` = 1 ORDER BY `id` DESC LIMIT 1);

INSERT IGNORE INTO `jurusan` (`kode_jurusan`, `nama_jurusan`, `status`, `created_at`, `updated_at`) VALUES
  ('TKJ',  'Teknik Komputer dan Jaringan (TJKT)', 'Aktif', NOW(), NOW()),
  ('OTKP', 'Otomatisasi & Tata Kelola Perkantoran (MPLB)', 'Aktif', NOW(), NOW()),
  ('AK',   'Akuntansi dan Keuangan Lembaga (AKL)', 'Aktif', NOW(), NOW());

UPDATE `kelas` SET `tingkat` = 'XII', `fase` = 'F' WHERE `tingkat` IS NULL AND UPPER(`nama_kelas`) REGEXP '^XII[[:space:]]';
UPDATE `kelas` SET `tingkat` = 'XI',  `fase` = 'F' WHERE `tingkat` IS NULL AND UPPER(`nama_kelas`) REGEXP '^XI[[:space:]]';
UPDATE `kelas` SET `tingkat` = 'X',   `fase` = 'E' WHERE `tingkat` IS NULL AND UPPER(`nama_kelas`) REGEXP '^X[[:space:]]';

UPDATE `kelas` SET `jurusan_id` = (SELECT `id` FROM `jurusan` WHERE `kode_jurusan` = 'TKJ'  LIMIT 1)
  WHERE `jurusan_id` IS NULL AND (UPPER(`nama_kelas`) LIKE '%TKJ%' OR UPPER(`nama_kelas`) LIKE '%TJKT%');
UPDATE `kelas` SET `jurusan_id` = (SELECT `id` FROM `jurusan` WHERE `kode_jurusan` = 'OTKP' LIMIT 1)
  WHERE `jurusan_id` IS NULL AND (UPPER(`nama_kelas`) LIKE '%OTKP%' OR UPPER(`nama_kelas`) LIKE '%MPLB%');
UPDATE `kelas` SET `jurusan_id` = (SELECT `id` FROM `jurusan` WHERE `kode_jurusan` = 'AK'   LIMIT 1)
  WHERE `jurusan_id` IS NULL AND UPPER(`nama_kelas`) LIKE '%AK%';

UPDATE `kelas` SET `tahun_ajaran_id` = @ta_aktif_id WHERE `tahun_ajaran_id` IS NULL;

INSERT INTO `rombel_siswa` (`tahun_ajaran_id`, `kelas_id`, `siswa_id`, `is_pj_kelas`, `status_rombel`, `created_at`, `updated_at`)
SELECT @ta_aktif_id, s.`kelas_id`, s.`id`, 0,
       CASE WHEN s.`status` = 'Nonaktif' THEN 'Mutasi' ELSE 'Aktif' END,
       NOW(), NOW()
FROM `siswa` s
WHERE s.`kelas_id` IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM `rombel_siswa` rs
      WHERE rs.`tahun_ajaran_id` = @ta_aktif_id AND rs.`siswa_id` = s.`id`
  );

UPDATE `guru_kelas_mapel` SET `tahun_ajaran_id` = @ta_aktif_id WHERE `tahun_ajaran_id` IS NULL;

-- Backfill kelas_mapel dari data guru_kelas_mapel existing (jika guru pernah input mapel sebelumnya)
INSERT IGNORE INTO `kelas_mapel` (`tahun_ajaran_id`, `kelas_id`, `mapel_id`, `jp_per_minggu`, `created_at`, `updated_at`)
SELECT COALESCE(gkm.`tahun_ajaran_id`, @ta_aktif_id), gkm.`kelas_id`, gkm.`mapel_id`,
       COALESCE(NULLIF(gkm.`jam_per_minggu`, 0), 2), NOW(), NOW()
FROM `guru_kelas_mapel` gkm;

UPDATE `guru_kelas_mapel` gkm
JOIN `kelas_mapel` km
  ON km.`kelas_id` = gkm.`kelas_id`
 AND km.`mapel_id` = gkm.`mapel_id`
 AND km.`tahun_ajaran_id` = COALESCE(gkm.`tahun_ajaran_id`, @ta_aktif_id)
SET gkm.`kelas_mapel_id` = km.`id`
WHERE gkm.`kelas_mapel_id` IS NULL;

INSERT INTO `guru_penugasan` (`tahun_ajaran_id`, `guru_id`, `jenis_penugasan`, `kelas_id`, `is_active`, `created_at`, `updated_at`)
SELECT @ta_aktif_id, k.`walas_id`, 'walas', k.`id`, 1, NOW(), NOW()
FROM `kelas` k
WHERE k.`walas_id` IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM `guru_penugasan` gp
      WHERE gp.`tahun_ajaran_id` = @ta_aktif_id
        AND gp.`guru_id`         = k.`walas_id`
        AND gp.`jenis_penugasan` = 'walas'
        AND gp.`kelas_id`        = k.`id`
  );

SET FOREIGN_KEY_CHECKS = 1;
