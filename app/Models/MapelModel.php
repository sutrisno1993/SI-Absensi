<?php

namespace App\Models;

use CodeIgniter\Model;

class MapelModel extends Model
{
    protected $table            = 'mapel';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'kode_mapel',
        'nama_mapel',
        'kategori',
        'jurusan_id',
        'tingkat',
        'fase',
        'kkm',
        'status',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getMapelWithJurusan(): array
    {
        return $this->select('mapel.*, jurusan.kode_jurusan, jurusan.nama_jurusan')
            ->join('jurusan', 'jurusan.id = mapel.jurusan_id', 'left')
            ->orderBy('mapel.kategori', 'ASC')
            ->orderBy('mapel.nama_mapel', 'ASC')
            ->findAll();
    }
}

