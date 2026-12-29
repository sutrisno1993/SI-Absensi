<?php

namespace App\Models;

use CodeIgniter\Model;

class KelasModel extends Model
{
    protected $table            = 'kelas';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'nama_kelas',
        'jurusan_id',
        'tingkat',
        'fase',
        'tahun_ajaran_id',
        'shift',
        'walas_id',
        'status',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Ambil kelas beserta nama wali kelas & jurusan
     */
    public function getKelasWithWalas()
    {
        return $this->select('kelas.*, guru.nama_guru as nama_walas, guru.nama_guru, guru.nip, jurusan.kode_jurusan, jurusan.nama_jurusan')
                    ->join('guru', 'guru.id = kelas.walas_id', 'left')
                    ->join('jurusan', 'jurusan.id = kelas.jurusan_id', 'left')
                    ->orderBy('kelas.nama_kelas', 'ASC')
                    ->findAll();
    }

    /**
     * Cari kelas berdasarkan ID Guru yang mengampu
     */
    public function getKelasByWalas(int $walasId)
    {
        return $this->where('walas_id', $walasId)->first();
    }
}
