<?php

namespace App\Models;

use CodeIgniter\Model;

class JurusanModel extends Model
{
    protected $table            = 'jurusan';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'kode_jurusan',
        'nama_jurusan',
        'kaprog_guru_id',
        'status',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getJurusanWithKaprog(): array
    {
        return $this->select('jurusan.*, guru.nama_guru as nama_kaprog, (SELECT COUNT(*) FROM kelas WHERE kelas.jurusan_id = jurusan.id) as total_kelas')
            ->join('guru', 'guru.id = jurusan.kaprog_guru_id', 'left')
            ->orderBy('jurusan.kode_jurusan', 'ASC')
            ->findAll();
    }
}
