<?php

namespace App\Models;

use CodeIgniter\Model;

class TahunAjaranModel extends Model
{
    protected $table            = 'tahun_ajaran';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'kode_ta',
        'semester',
        'tanggal_mulai',
        'tanggal_selesai',
        'is_active',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Ambil tahun ajaran & semester yang sedang aktif
     */
    public function getActive(): ?array
    {
        $row = $this->where('is_active', 1)->orderBy('id', 'DESC')->first();
        if (! $row) {
            $row = $this->orderBy('id', 'DESC')->first();
        }
        return $row ?: null;
    }

    /**
     * Aktifkan satu tahun ajaran (nonaktifkan yang lain)
     */
    public function setActive(int $id): bool
    {
        $this->builder()->update(['is_active' => 0]);
        return (bool)$this->update($id, ['is_active' => 1]);
    }

    /**
     * Ambil slug semester aktif ('ganjil' atau 'genap') dari tabel tahun_ajaran (fallback: 'ganjil').
     */
    public static function getActiveSemesterSlug(): string
    {
        try {
            $active = (new static())->getActive();
            if ($active && ! empty($active['semester'])) {
                return strtolower((string) $active['semester']) === 'genap' ? 'genap' : 'ganjil';
            }
        } catch (\Throwable $e) {
            // Fallback aman ke ganjil bila tabel tahun_ajaran belum tersedia
        }
        return 'ganjil';
    }

    /**
     * Ambil angka semester aktif ('1' untuk Ganjil, '2' untuk Genap).
     */
    public static function getActiveSemesterNumber(): string
    {
        return self::getActiveSemesterSlug() === 'genap' ? '2' : '1';
    }
}
