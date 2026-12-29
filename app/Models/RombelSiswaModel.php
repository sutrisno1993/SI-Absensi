<?php

namespace App\Models;

use CodeIgniter\Model;

class RombelSiswaModel extends Model
{
    protected $table            = 'rombel_siswa';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'tahun_ajaran_id',
        'kelas_id',
        'siswa_id',
        'is_pj_kelas',
        'status_rombel',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Sinkronisasi keanggotaan rombel siswa pada tahun ajaran aktif
     */
    public function syncSiswaRombel(int $siswaId, int $kelasId, ?int $tahunAjaranId = null, string $statusRombel = 'Aktif'): void
    {
        if (! $tahunAjaranId) {
            $taModel = new TahunAjaranModel();
            $ta = $taModel->getActive();
            $tahunAjaranId = $ta ? (int)$ta['id'] : 0;
        }
        if ($tahunAjaranId <= 0) {
            return;
        }

        $existing = $this->where('tahun_ajaran_id', $tahunAjaranId)
            ->where('siswa_id', $siswaId)
            ->first();

        if ($existing) {
            $this->update($existing['id'], [
                'kelas_id'      => $kelasId,
                'status_rombel' => $statusRombel,
            ]);
        } else {
            $this->insert([
                'tahun_ajaran_id' => $tahunAjaranId,
                'kelas_id'        => $kelasId,
                'siswa_id'        => $siswaId,
                'is_pj_kelas'     => 0,
                'status_rombel'   => $statusRombel,
            ]);
        }
    }
}
