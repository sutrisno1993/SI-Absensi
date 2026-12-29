<?php

namespace App\Models;

use CodeIgniter\Model;

class GuruPenugasanModel extends Model
{
    protected $table            = 'guru_penugasan';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'tahun_ajaran_id',
        'guru_id',
        'jenis_penugasan',
        'kelas_id',
        'jurusan_id',
        'keterangan',
        'is_active',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Ambil seluruh penugasan aktif milik seorang guru (digunakan saat login untuk deteksi otomatis Walas/Piket/dll)
     */
    public function getPenugasanAktifByGuru(int $guruId): array
    {
        return $this->where('guru_id', $guruId)
            ->where('is_active', 1)
            ->findAll();
    }

    /**
     * Daftar penugasan lengkap dengan nama guru, kelas, jurusan
     */
    public function getPenugasanLengkap(?int $tahunAjaranId = null): array
    {
        $builder = $this->select('guru_penugasan.*, guru.nama_guru, guru.nip, kelas.nama_kelas, jurusan.kode_jurusan, jurusan.nama_jurusan')
            ->join('guru', 'guru.id = guru_penugasan.guru_id', 'inner')
            ->join('kelas', 'kelas.id = guru_penugasan.kelas_id', 'left')
            ->join('jurusan', 'jurusan.id = guru_penugasan.jurusan_id', 'left');

        if ($tahunAjaranId) {
            $builder->groupStart()
                ->where('guru_penugasan.tahun_ajaran_id', $tahunAjaranId)
                ->orWhere('guru_penugasan.tahun_ajaran_id', null)
                ->groupEnd();
        }

        return $builder->orderBy('guru_penugasan.jenis_penugasan', 'ASC')
            ->orderBy('guru.nama_guru', 'ASC')
            ->findAll();
    }
}
