<?php

namespace App\Controllers;

use App\Libraries\LmsSyncService;
use App\Models\LmsSyncLogModel;

class LmsSyncController extends BaseController
{
    protected LmsSyncService $syncService;
    protected LmsSyncLogModel $logModel;

    public function __construct()
    {
        $this->syncService = new LmsSyncService();
        $this->logModel    = new LmsSyncLogModel();
    }

    /**
     * Halaman Admin: Status Konfigurasi, Sinkron Master dari LMS, & Log Kirim Ulang
     */
    public function index()
    {
        return view('admin/lms_sync', [
            'title'   => 'Integrasi & Sinkronisasi LMS',
            'config'  => $this->syncService->getConfig(),
            'summary' => $this->logModel->getSummary(),
            'logs'    => $this->logModel->getRecentLogs(60),
        ]);
    }

    /**
     * Tarik Master Guru, Kelas, dan Siswa Aktif dari LMS (Upsert Only — Tanpa DELETE)
     */
    public function pullMaster()
    {
        $res = $this->syncService->pullMaster();
        if (($res['status'] ?? '') === 'SYNCED') {
            return redirect()->to('/admin/lms-sync')->with('success', $res['message']);
        }
        return redirect()->to('/admin/lms-sync')->with('error', $res['message'] ?? 'Gagal menarik master dari LMS.');
    }

    /**
     * Kirim ulang seluruh log FAILED / PENDING ke LMS
     */
    public function retryFailed()
    {
        $res = $this->syncService->retryFailed(100);
        if (($res['status'] ?? '') === 'DONE') {
            $type = ((int) ($res['failed'] ?? 0) === 0) ? 'success' : 'error';
            return redirect()->to('/admin/lms-sync')->with($type, $res['message']);
        }
        return redirect()->to('/admin/lms-sync')->with('error', $res['message'] ?? 'Gagal mengirim ulang log.');
    }

    /**
     * Kirim ulang satu log gagal berdasarkan ID
     */
    public function retryOne($id)
    {
        $res = $this->syncService->retryLogById((int) $id);
        if (($res['status'] ?? '') === 'SYNCED') {
            return redirect()->to('/admin/lms-sync')->with('success', "Log #{$id} berhasil dikirim ulang: " . ($res['message'] ?? 'OK'));
        }
        return redirect()->to('/admin/lms-sync')->with('error', "Log #{$id} masih gagal: " . ($res['message'] ?? 'Error'));
    }

    /**
     * Kirim data historis Status Siswa (Nonaktif) & Catatan Pembinaan ke LMS
     */
    public function syncHistorical()
    {
        $res = $this->syncService->pushHistoricalData();
        if (($res['status'] ?? '') === 'DONE') {
            return redirect()->to('/admin/lms-sync')->with('success', $res['message']);
        }
        return redirect()->to('/admin/lms-sync')->with('error', $res['message'] ?? 'Gagal menjalankan sync historis.');
    }
}
