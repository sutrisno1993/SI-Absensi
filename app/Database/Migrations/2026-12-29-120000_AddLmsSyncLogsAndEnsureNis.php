<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Fase 1 Integrasi SI-Absensi <-> LMS (Jakarta & Bekasi)
 * - Pastikan kolom `siswa.nis` (VARCHAR(20) NULL UNIQUE) tersedia
 * - Buat tabel outbox `lms_sync_logs` untuk pencatatan & retry sinkronisasi API LMS
 * 100% non-destructive & idempotent.
 */
class AddLmsSyncLogsAndEnsureNis extends Migration
{
    public function up()
    {
        $db = $this->db;

        // 1. Pastikan kolom siswa.nis tersedia (non-destructive)
        $siswaFields = $db->getFieldNames('siswa');
        if (! in_array('nis', $siswaFields, true)) {
            $db->query("ALTER TABLE `siswa` ADD COLUMN `nis` VARCHAR(20) NULL AFTER `id`");
            $db->query("ALTER TABLE `siswa` ADD UNIQUE KEY `siswa_nis_unique` (`nis`)");
        }

        // 2. Buat tabel lms_sync_logs (Outbox log pengiriman & sinkronisasi LMS)
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'tanggal' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'tipe' => [
                'type'       => 'ENUM',
                'constraint' => ['ATTENDANCE', 'LATE', 'MASTER', 'STUDENT_STATUS', 'PEMBINAAN'],
                'default'    => 'ATTENDANCE',
            ],
            'payload_json' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['PENDING', 'SYNCED', 'FAILED'],
                'default'    => 'PENDING',
            ],
            'response_message' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'attempts' => [
                'type'       => 'INT',
                'constraint' => 5,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'synced_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['status', 'tipe']);
        $this->forge->addKey('tanggal');
        $this->forge->createTable('lms_sync_logs', true);
    }

    public function down()
    {
        $this->forge->dropTable('lms_sync_logs', true);
    }
}
