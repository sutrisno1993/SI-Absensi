<?php

namespace App\Models;

use CodeIgniter\Model;

class GuruKelasMapelModel extends Model
{
    protected $table            = 'guru_kelas_mapel';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'tahun_ajaran_id',
        'kelas_mapel_id',
        'guru_id',
        'kelas_id',
        'mapel_id',
        'jam_per_minggu',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Dapatkan daftar mapel yang diajar guru tertentu pada kelas tertentu
     */
    public function getMapelByGuruDanKelas(int $guruId, int $kelasId, ?int $tahunAjaranId = null)
    {
        $builder = $this->select('guru_kelas_mapel.*, mapel.nama_mapel, mapel.kode_mapel')
                    ->join('mapel', 'mapel.id = guru_kelas_mapel.mapel_id')
                    ->where('guru_kelas_mapel.guru_id', $guruId)
                    ->where('guru_kelas_mapel.kelas_id', $kelasId);

        if ($tahunAjaranId) {
            $builder->groupStart()
                ->where('guru_kelas_mapel.tahun_ajaran_id', $tahunAjaranId)
                ->orWhere('guru_kelas_mapel.tahun_ajaran_id', null)
                ->groupEnd();
        }

        return $builder->orderBy('mapel.nama_mapel', 'ASC')->findAll();
    }

    /**
     * Dapatkan daftar kelas unik yang di-plotting untuk guru tertentu
     */
    public function getKelasByGuru(int $guruId, ?int $tahunAjaranId = null): array
    {
        $builder = $this->select('kelas.id, kelas.nama_kelas, kelas.tingkat, kelas.fase')
            ->join('kelas', 'kelas.id = guru_kelas_mapel.kelas_id')
            ->where('guru_kelas_mapel.guru_id', $guruId);

        if ($tahunAjaranId) {
            $builder->groupStart()
                ->where('guru_kelas_mapel.tahun_ajaran_id', $tahunAjaranId)
                ->orWhere('guru_kelas_mapel.tahun_ajaran_id', null)
                ->groupEnd();
        }

        return $builder->groupBy('kelas.id, kelas.nama_kelas, kelas.tingkat, kelas.fase')
            ->orderBy('kelas.nama_kelas', 'ASC')
            ->findAll();
    }

    /**
     * Daftar seluruh plotting guru-kelas-mapel lengkap untuk halaman Admin
     */
    public function getAllPlotting(?int $tahunAjaranId = null, ?int $guruId = null, ?int $kelasId = null): array
    {
        $builder = $this->select('guru_kelas_mapel.*, guru.nama_guru, guru.nip, kelas.nama_kelas, mapel.kode_mapel, mapel.nama_mapel, mapel.kategori')
            ->join('guru', 'guru.id = guru_kelas_mapel.guru_id')
            ->join('kelas', 'kelas.id = guru_kelas_mapel.kelas_id')
            ->join('mapel', 'mapel.id = guru_kelas_mapel.mapel_id');

        if ($tahunAjaranId) {
            $builder->groupStart()
                ->where('guru_kelas_mapel.tahun_ajaran_id', $tahunAjaranId)
                ->orWhere('guru_kelas_mapel.tahun_ajaran_id', null)
                ->groupEnd();
        }
        if ($guruId) {
            $builder->where('guru_kelas_mapel.guru_id', $guruId);
        }
        if ($kelasId) {
            $builder->where('guru_kelas_mapel.kelas_id', $kelasId);
        }

        return $builder->orderBy('guru.nama_guru', 'ASC')
            ->orderBy('kelas.nama_kelas', 'ASC')
            ->orderBy('mapel.nama_mapel', 'ASC')
            ->findAll();
    }
}

