<?php

namespace App\Models;

use CodeIgniter\Model;

class LmsSyncLogModel extends Model
{
    protected $table            = 'lms_sync_logs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'tanggal',
        'tipe',
        'payload_json',
        'status',
        'response_message',
        'attempts',
        'synced_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Ambil daftar log sinkronisasi terbaru
     */
    public function getRecentLogs(int $limit = 50): array
    {
        return $this->orderBy('id', 'DESC')->findAll($limit);
    }

    /**
     * Ambil seluruh log yang gagal (FAILED) atau masih PENDING untuk dikirim ulang
     */
    public function getFailedLogs(int $limit = 100): array
    {
        return $this->whereIn('status', ['FAILED', 'PENDING'])
            ->whereIn('tipe', ['ATTENDANCE', 'LATE', 'STUDENT_STATUS', 'PEMBINAAN'])
            ->orderBy('id', 'ASC')
            ->findAll($limit);
    }

    /**
     * Ringkasan status log sinkronisasi
     */
    public function getSummary(): array
    {
        return [
            'synced'  => $this->where('status', 'SYNCED')->countAllResults(),
            'failed'  => $this->where('status', 'FAILED')->countAllResults(),
            'pending' => $this->where('status', 'PENDING')->countAllResults(),
        ];
    }
}
