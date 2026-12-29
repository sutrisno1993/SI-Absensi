<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Fase 1 Evolusi LMS Profesional:
 * - Master Tahun Ajaran & Semester (tahun_ajaran)
 * - Master Jurusan / Kompetensi Keahlian (jurusan)
 * - Master Histori Rombel Siswa per Tahun Ajaran (rombel_siswa)
 * - Master Penyematan / Penugasan Jabatan Guru (guru_penugasan)
 * - Upgrade non-destructive tabel: users, kelas, guru, siswa, mapel, guru_kelas_mapel
 * - Auto-backfill aman untuk data production yang sudah ada (zero data loss)
 */
class CreateLmsMasterPhase1 extends Migration
{
    public function up()
    {
        $db = $this->db;

        // 1. Tabel Master Tahun Ajaran & Semester
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'kode_ta' => [
                'type'       => 'VARCHAR',
                'constraint' => 20, // contoh: 2026/2027
            ],
            'semester' => [
                'type'       => 'ENUM',
                'constraint' => ['Ganjil', 'Genap'],
                'default'    => 'Ganjil',
            ],
            'tanggal_mulai' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'tanggal_selesai' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['kode_ta', 'semester']);
        $this->forge->createTable('tahun_ajaran', true);

        // 2. Tabel Master Jurusan / Kompetensi Keahlian
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'kode_jurusan' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'nama_jurusan' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'kaprog_guru_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['Aktif', 'Nonaktif'],
                'default'    => 'Aktif',
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('kode_jurusan');
        $this->forge->createTable('jurusan', true);

        // 3. Tabel Histori Rombel Siswa per Tahun Ajaran
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'tahun_ajaran_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'kelas_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'siswa_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'is_pj_kelas' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'status_rombel' => [
                'type'       => 'ENUM',
                'constraint' => ['Aktif', 'Naik Kelas', 'Tinggal Kelas', 'Lulus', 'Mutasi'],
                'default'    => 'Aktif',
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tahun_ajaran_id', 'kelas_id']);
        $this->forge->addKey(['tahun_ajaran_id', 'siswa_id']);
        $this->forge->createTable('rombel_siswa', true);

        // 4. Tabel Penyematan / Penugasan Jabatan Guru (Walas, Piket, Kaprog, dll.)
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'tahun_ajaran_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
            ],
            'guru_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'jenis_penugasan' => [
                'type'       => 'ENUM',
                'constraint' => ['walas', 'guru_piket', 'kaprog', 'bk', 'kurikulum', 'kepsek'],
            ],
            'kelas_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
            ],
            'jurusan_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
            ],
            'keterangan' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['guru_id', 'jenis_penugasan', 'is_active']);
        $this->forge->createTable('guru_penugasan', true);

        // =====================================================================
        // UPGRADE NON-DESTRUCTIVE TABEL EXISTING
        // =====================================================================

        // 5. Upgrade users.role (Dual-support 3 role utama + role lama)
        $db->query("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('admin','guru','murid','walas','pj_kelas','guru_piket') NOT NULL DEFAULT 'murid'");

        // 6. Upgrade kelas (tambah jurusan_id, tingkat, fase, tahun_ajaran_id, status)
        $kelasFields = $db->getFieldNames('kelas');
        if (! in_array('jurusan_id', $kelasFields, true)) {
            $db->query("ALTER TABLE `kelas` ADD COLUMN `jurusan_id` INT(10) UNSIGNED NULL AFTER `nama_kelas`");
        }
        if (! in_array('tingkat', $kelasFields, true)) {
            $db->query("ALTER TABLE `kelas` ADD COLUMN `tingkat` ENUM('X','XI','XII') NULL AFTER `jurusan_id`");
        }
        if (! in_array('fase', $kelasFields, true)) {
            $db->query("ALTER TABLE `kelas` ADD COLUMN `fase` ENUM('E','F') NULL AFTER `tingkat`");
        }
        if (! in_array('tahun_ajaran_id', $kelasFields, true)) {
            $db->query("ALTER TABLE `kelas` ADD COLUMN `tahun_ajaran_id` INT(10) UNSIGNED NULL AFTER `fase`");
        }
        if (! in_array('status', $kelasFields, true)) {
            $db->query("ALTER TABLE `kelas` ADD COLUMN `status` ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif' AFTER `walas_id`");
        }

        // 7. Upgrade guru
        $guruFields = $db->getFieldNames('guru');
        if (! in_array('nuptk', $guruFields, true)) {
            $db->query("ALTER TABLE `guru` ADD COLUMN `nuptk` VARCHAR(30) NULL AFTER `nip`");
        }
        if (! in_array('jenis_kelamin', $guruFields, true)) {
            $db->query("ALTER TABLE `guru` ADD COLUMN `jenis_kelamin` ENUM('L','P') NULL AFTER `nama_guru`");
        }
        if (! in_array('email', $guruFields, true)) {
            $db->query("ALTER TABLE `guru` ADD COLUMN `email` VARCHAR(120) NULL AFTER `no_hp`");
        }
        if (! in_array('status_kepegawaian', $guruFields, true)) {
            $db->query("ALTER TABLE `guru` ADD COLUMN `status_kepegawaian` VARCHAR(50) NULL AFTER `email`");
        }
        if (! in_array('foto', $guruFields, true)) {
            $db->query("ALTER TABLE `guru` ADD COLUMN `foto` VARCHAR(255) NULL AFTER `status_kepegawaian`");
        }
        if (! in_array('status', $guruFields, true)) {
            $db->query("ALTER TABLE `guru` ADD COLUMN `status` ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif' AFTER `foto`");
        }

        // 8. Upgrade siswa (nis, email, no_hp_siswa, nama_ortu, no_wa_ortu, foto, tahun_masuk; nisn boleh NULL)
        $siswaFields = $db->getFieldNames('siswa');
        if (! in_array('nis', $siswaFields, true)) {
            $db->query("ALTER TABLE `siswa` ADD COLUMN `nis` VARCHAR(30) NULL AFTER `id`");
            $db->query("ALTER TABLE `siswa` ADD UNIQUE KEY `siswa_nis_unique` (`nis`)");
        }
        // Pastikan nisn boleh NULL agar tidak wajib saat input siswa baru
        $db->query("ALTER TABLE `siswa` MODIFY COLUMN `nisn` VARCHAR(20) NULL");
        if (! in_array('email', $siswaFields, true)) {
            $db->query("ALTER TABLE `siswa` ADD COLUMN `email` VARCHAR(120) NULL AFTER `jenis_kelamin`");
        }
        if (! in_array('no_hp_siswa', $siswaFields, true)) {
            $db->query("ALTER TABLE `siswa` ADD COLUMN `no_hp_siswa` VARCHAR(20) NULL AFTER `email`");
        }
        if (! in_array('nama_ortu', $siswaFields, true)) {
            $db->query("ALTER TABLE `siswa` ADD COLUMN `nama_ortu` VARCHAR(100) NULL AFTER `no_hp_siswa`");
        }
        if (! in_array('no_wa_ortu', $siswaFields, true)) {
            $db->query("ALTER TABLE `siswa` ADD COLUMN `no_wa_ortu` VARCHAR(20) NULL AFTER `nama_ortu`");
        }
        if (! in_array('foto', $siswaFields, true)) {
            $db->query("ALTER TABLE `siswa` ADD COLUMN `foto` VARCHAR(255) NULL AFTER `no_wa_ortu`");
        }
        if (! in_array('tahun_masuk', $siswaFields, true)) {
            $db->query("ALTER TABLE `siswa` ADD COLUMN `tahun_masuk` SMALLINT(4) UNSIGNED NULL AFTER `foto`");
        }
        if (! in_array('is_pj_kelas', $siswaFields, true)) {
            $db->query("ALTER TABLE `siswa` ADD COLUMN `is_pj_kelas` TINYINT(1) NOT NULL DEFAULT 0 AFTER `tahun_masuk`");
        }

        // 9. Upgrade mapel
        $mapelFields = $db->getFieldNames('mapel');
        if (! in_array('jurusan_id', $mapelFields, true)) {
            $db->query("ALTER TABLE `mapel` ADD COLUMN `jurusan_id` INT(10) UNSIGNED NULL AFTER `kategori`");
        }
        if (! in_array('tingkat', $mapelFields, true)) {
            $db->query("ALTER TABLE `mapel` ADD COLUMN `tingkat` ENUM('Semua','X','XI','XII') NOT NULL DEFAULT 'Semua' AFTER `jurusan_id`");
        }
        if (! in_array('fase', $mapelFields, true)) {
            $db->query("ALTER TABLE `mapel` ADD COLUMN `fase` ENUM('Semua','E','F') NOT NULL DEFAULT 'Semua' AFTER `tingkat`");
        }
        if (! in_array('kkm', $mapelFields, true)) {
            $db->query("ALTER TABLE `mapel` ADD COLUMN `kkm` TINYINT(3) UNSIGNED NOT NULL DEFAULT 75 AFTER `fase`");
        }
        if (! in_array('status', $mapelFields, true)) {
            $db->query("ALTER TABLE `mapel` ADD COLUMN `status` ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif' AFTER `kkm`");
        }

        // 10. Upgrade guru_kelas_mapel
        $gkmFields = $db->getFieldNames('guru_kelas_mapel');
        if (! in_array('tahun_ajaran_id', $gkmFields, true)) {
            $db->query("ALTER TABLE `guru_kelas_mapel` ADD COLUMN `tahun_ajaran_id` INT(10) UNSIGNED NULL AFTER `id`");
        }
        if (! in_array('jam_per_minggu', $gkmFields, true)) {
            $db->query("ALTER TABLE `guru_kelas_mapel` ADD COLUMN `jam_per_minggu` TINYINT(3) UNSIGNED NOT NULL DEFAULT 2 AFTER `mapel_id`");
        }

        // =====================================================================
        // AUTO-BACKFILL AMAN UNTUK DATA PRODUCTION EXISTING
        // =====================================================================

        // A. Seed Tahun Ajaran aktif default jika belum ada
        $taAktif = $db->table('tahun_ajaran')->where('is_active', 1)->get()->getRowArray();
        if (! $taAktif) {
            $now = date('Y-m-d H:i:s');
            $db->table('tahun_ajaran')->insert([
                'kode_ta'         => '2026/2027',
                'semester'        => 'Ganjil',
                'tanggal_mulai'   => '2026-07-01',
                'tanggal_selesai' => '2026-12-31',
                'is_active'       => 1,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
            $taId = (int)$db->insertID();
        } else {
            $taId = (int)$taAktif['id'];
        }

        // B. Seed Master Jurusan awal (TKJ, OTKP, AK) jika belum ada
        $defaultJurusan = [
            ['kode_jurusan' => 'TKJ',  'nama_jurusan' => 'Teknik Komputer dan Jaringan (TJKT)'],
            ['kode_jurusan' => 'OTKP', 'nama_jurusan' => 'Otomatisasi & Tata Kelola Perkantoran (MPLB)'],
            ['kode_jurusan' => 'AK',   'nama_jurusan' => 'Akuntansi dan Keuangan Lembaga (AKL)'],
        ];
        $jurusanMap = [];
        foreach ($defaultJurusan as $j) {
            $ex = $db->table('jurusan')->where('kode_jurusan', $j['kode_jurusan'])->get()->getRowArray();
            if (! $ex) {
                $db->table('jurusan')->insert([
                    'kode_jurusan' => $j['kode_jurusan'],
                    'nama_jurusan' => $j['nama_jurusan'],
                    'status'       => 'Aktif',
                    'created_at'   => date('Y-m-d H:i:s'),
                    'updated_at'   => date('Y-m-d H:i:s'),
                ]);
                $jurusanMap[$j['kode_jurusan']] = (int)$db->insertID();
            } else {
                $jurusanMap[$j['kode_jurusan']] = (int)$ex['id'];
            }
        }

        // C. Backfill tingkat, fase, jurusan_id, tahun_ajaran_id pada tabel kelas existing
        $kelasRows = $db->table('kelas')->get()->getResultArray();
        foreach ($kelasRows as $k) {
            $nama = strtoupper(trim((string)$k['nama_kelas']));
            $tingkat = $k['tingkat'];
            $fase    = $k['fase'];
            if (empty($tingkat)) {
                if (preg_match('/^XII\b/', $nama)) {
                    $tingkat = 'XII';
                    $fase = 'F';
                } elseif (preg_match('/^XI\b/', $nama)) {
                    $tingkat = 'XI';
                    $fase = 'F';
                } elseif (preg_match('/^X\b/', $nama)) {
                    $tingkat = 'X';
                    $fase = 'E';
                }
            }

            $jurusanId = $k['jurusan_id'];
            if (empty($jurusanId)) {
                if (str_contains($nama, 'TKJ') || str_contains($nama, 'TJKT')) {
                    $jurusanId = $jurusanMap['TKJ'] ?? null;
                } elseif (str_contains($nama, 'OTKP') || str_contains($nama, 'MPLB')) {
                    $jurusanId = $jurusanMap['OTKP'] ?? null;
                } elseif (str_contains($nama, 'AK')) {
                    $jurusanId = $jurusanMap['AK'] ?? null;
                }
            }

            $db->table('kelas')->where('id', $k['id'])->update([
                'jurusan_id'      => $jurusanId,
                'tingkat'         => $tingkat,
                'fase'            => $fase,
                'tahun_ajaran_id' => $k['tahun_ajaran_id'] ?: $taId,
            ]);
        }

        // D. Backfill rombel_siswa untuk siswa yang sudah ada di tahun ajaran aktif
        $existingRombelCount = $db->table('rombel_siswa')->where('tahun_ajaran_id', $taId)->countAllResults();
        if ($existingRombelCount === 0) {
            $siswaRows = $db->table('siswa')->select('id, kelas_id, status')->get()->getResultArray();
            $now = date('Y-m-d H:i:s');
            $batch = [];
            foreach ($siswaRows as $s) {
                if (empty($s['kelas_id'])) {
                    continue;
                }
                $batch[] = [
                    'tahun_ajaran_id' => $taId,
                    'kelas_id'        => (int)$s['kelas_id'],
                    'siswa_id'        => (int)$s['id'],
                    'is_pj_kelas'     => 0,
                    'status_rombel'   => ($s['status'] === 'Nonaktif') ? 'Mutasi' : 'Aktif',
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ];
            }
            if (! empty($batch)) {
                $db->table('rombel_siswa')->insertBatch($batch);
            }
        }

        // E. Backfill guru_kelas_mapel.tahun_ajaran_id
        $db->table('guru_kelas_mapel')->where('tahun_ajaran_id', null)->update(['tahun_ajaran_id' => $taId]);

        // F. Backfill guru_penugasan dari kelas.walas_id yang sudah ada
        $now = date('Y-m-d H:i:s');
        foreach ($kelasRows as $k) {
            if (! empty($k['walas_id'])) {
                $exPenugasan = $db->table('guru_penugasan')
                    ->where('tahun_ajaran_id', $taId)
                    ->where('guru_id', (int)$k['walas_id'])
                    ->where('jenis_penugasan', 'walas')
                    ->where('kelas_id', (int)$k['id'])
                    ->get()->getRowArray();
                if (! $exPenugasan) {
                    $db->table('guru_penugasan')->insert([
                        'tahun_ajaran_id' => $taId,
                        'guru_id'         => (int)$k['walas_id'],
                        'jenis_penugasan' => 'walas',
                        'kelas_id'        => (int)$k['id'],
                        'is_active'       => 1,
                        'created_at'      => $now,
                        'updated_at'      => $now,
                    ]);
                }
            }
        }
    }

    public function down()
    {
        // Sengaja dibuat aman (tidak menghapus kolom data lama di production)
        $this->forge->dropTable('guru_penugasan', true);
        $this->forge->dropTable('rombel_siswa', true);
        $this->forge->dropTable('jurusan', true);
        $this->forge->dropTable('tahun_ajaran', true);
    }
}
