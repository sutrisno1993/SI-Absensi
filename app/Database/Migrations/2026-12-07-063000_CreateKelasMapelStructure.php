<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Fase 1.1: Struktur Kurikulum Mapel per Kelas (JP Fixed per Mapel di Kelas)
 * - Tabel baru `kelas_mapel`: menyimpan daftar mapel + jp_per_minggu fixed per kelas & tahun ajaran
 * - Tambah kolom opsional `kelas_mapel_id` pada `guru_kelas_mapel`
 * - Backfill aman dari data `guru_kelas_mapel` existing
 */
class CreateKelasMapelStructure extends Migration
{
    public function up()
    {
        $db = $this->db;

        // 1. Tabel Struktur Mapel & JP Fixed per Kelas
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
            'kelas_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'mapel_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'jp_per_minggu' => [
                'type'       => 'TINYINT',
                'constraint' => 3,
                'unsigned'   => true,
                'default'    => 2,
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tahun_ajaran_id', 'kelas_id']);
        $this->forge->addUniqueKey(['tahun_ajaran_id', 'kelas_id', 'mapel_id'], 'uniq_ta_kelas_mapel');
        $this->forge->createTable('kelas_mapel', true);

        // 2. Tambah kolom opsional kelas_mapel_id di guru_kelas_mapel
        $gkmFields = $db->getFieldNames('guru_kelas_mapel');
        if (! in_array('kelas_mapel_id', $gkmFields, true)) {
            $db->query("ALTER TABLE `guru_kelas_mapel` ADD COLUMN `kelas_mapel_id` INT(11) UNSIGNED NULL AFTER `tahun_ajaran_id`");
        }

        // 3. Backfill aman: pindahkan data guru_kelas_mapel existing ke kelas_mapel jika belum ada
        $taAktif = $db->table('tahun_ajaran')->where('is_active', 1)->get()->getRowArray();
        $taId = $taAktif ? (int)$taAktif['id'] : null;

        $existingGkm = $db->table('guru_kelas_mapel')->get()->getResultArray();
        $now = date('Y-m-d H:i:s');
        foreach ($existingGkm as $row) {
            $rowTaId = $row['tahun_ajaran_id'] ?: $taId;
            $km = $db->table('kelas_mapel')
                ->where('tahun_ajaran_id', $rowTaId)
                ->where('kelas_id', (int)$row['kelas_id'])
                ->where('mapel_id', (int)$row['mapel_id'])
                ->get()->getRowArray();

            if (! $km) {
                $db->table('kelas_mapel')->insert([
                    'tahun_ajaran_id' => $rowTaId,
                    'kelas_id'        => (int)$row['kelas_id'],
                    'mapel_id'        => (int)$row['mapel_id'],
                    'jp_per_minggu'   => (int)($row['jam_per_minggu'] ?? 2) ?: 2,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);
                $kmId = (int)$db->insertID();
            } else {
                $kmId = (int)$km['id'];
            }

            $db->table('guru_kelas_mapel')->where('id', $row['id'])->update([
                'tahun_ajaran_id' => $rowTaId,
                'kelas_mapel_id'  => $kmId,
            ]);
        }
    }

    public function down()
    {
        $this->forge->dropTable('kelas_mapel', true);
    }
}
