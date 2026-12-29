<?php

namespace App\Models;

use CodeIgniter\Model;

class KelasMapelModel extends Model
{
    protected $table            = 'kelas_mapel';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'tahun_ajaran_id',
        'kelas_id',
        'mapel_id',
        'jp_per_minggu',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Ambil seluruh struktur mapel per kelas beserta guru yang sudah di-plotting (jika ada)
     */
    public function getStrukturWithGuru(?int $tahunAjaranId = null, ?int $kelasId = null, ?int $guruId = null): array
    {
        $builder = $this->select('
                kelas_mapel.*,
                kelas.nama_kelas,
                kelas.tingkat,
                mapel.kode_mapel,
                mapel.nama_mapel,
                mapel.kategori,
                gkm.id as plotting_id,
                gkm.guru_id,
                guru.nama_guru,
                guru.nip
            ')
            ->join('kelas', 'kelas.id = kelas_mapel.kelas_id', 'inner')
            ->join('mapel', 'mapel.id = kelas_mapel.mapel_id', 'inner')
            ->join('guru_kelas_mapel gkm', 'gkm.kelas_id = kelas_mapel.kelas_id AND gkm.mapel_id = kelas_mapel.mapel_id AND (gkm.tahun_ajaran_id = kelas_mapel.tahun_ajaran_id OR gkm.tahun_ajaran_id IS NULL)', 'left')
            ->join('guru', 'guru.id = gkm.guru_id', 'left');

        if ($tahunAjaranId) {
            $builder->groupStart()
                ->where('kelas_mapel.tahun_ajaran_id', $tahunAjaranId)
                ->orWhere('kelas_mapel.tahun_ajaran_id', null)
                ->groupEnd();
        }
        if ($kelasId) {
            $builder->where('kelas_mapel.kelas_id', $kelasId);
        }
        if ($guruId) {
            $builder->where('gkm.guru_id', $guruId);
        }

        return $builder->orderBy('kelas.nama_kelas', 'ASC')
            ->orderBy('mapel.kategori', 'ASC')
            ->orderBy('mapel.nama_mapel', 'ASC')
            ->findAll();
    }

    /**
     * Hitung total JP beban mengajar per guru otomatis dari struktur kelas_mapel
     */
    public function getTotalJpPerGuru(?int $tahunAjaranId = null): array
    {
        $builder = $this->db->table('guru_kelas_mapel gkm')
            ->select('gkm.guru_id, guru.nama_guru, COUNT(gkm.id) as total_slot, SUM(COALESCE(km.jp_per_minggu, gkm.jam_per_minggu, 0)) as total_jp')
            ->join('guru', 'guru.id = gkm.guru_id', 'inner')
            ->join('kelas_mapel km', 'km.kelas_id = gkm.kelas_id AND km.mapel_id = gkm.mapel_id AND (km.tahun_ajaran_id = gkm.tahun_ajaran_id OR km.tahun_ajaran_id IS NULL)', 'left');

        if ($tahunAjaranId) {
            $builder->groupStart()
                ->where('gkm.tahun_ajaran_id', $tahunAjaranId)
                ->orWhere('gkm.tahun_ajaran_id', null)
                ->groupEnd();
        }

        return $builder->groupBy('gkm.guru_id, guru.nama_guru')
            ->orderBy('total_jp', 'DESC')
            ->get()->getResultArray();
    }
}
