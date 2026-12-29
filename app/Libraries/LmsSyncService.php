<?php

namespace App\Libraries;

use App\Models\GuruModel;
use App\Models\KelasModel;
use App\Models\LmsSyncLogModel;
use App\Models\PembinaanModel;
use App\Models\RombelSiswaModel;
use App\Models\SiswaModel;
use App\Models\TahunAjaranModel;
use Config\LmsSync;

/**
 * Client API Bridge SI-Absensi (CI4) <-> LMS_Shared_Hosting (Laravel 12).
 * Prinsip Keamanan:
 * 1. Simpan lokal dulu -> push ke LMS dengan timeout 5 detik & full try/catch (tidak pernah menjatuhkan SI-Absensi).
 * 2. Semua pengiriman dicatat di `lms_sync_logs` agar yang gagal bisa dikirim ulang (Outbox Pattern).
 * 3. `pullMaster()` bersifat UPSERT ONLY — dilarang DELETE agar riwayat `absensi` 100% aman dari ON DELETE CASCADE.
 */
class LmsSyncService
{
    protected LmsSync $config;
    protected LmsSyncLogModel $logModel;

    public function __construct(?LmsSync $config = null)
    {
        $this->config   = $config ?? config(LmsSync::class);
        $this->logModel = new LmsSyncLogModel();
    }

    public function getConfig(): LmsSync
    {
        return $this->config;
    }

    /**
     * Push absensi harian / keterlambatan ke POST /api/v1/sync-attendance.
     * Menerima array of records: [['siswa_id' => ..., 'status' => 'H', 'keterangan' => ..., 'is_terlambat' => ..., 'waktu_datang' => ...], ...]
     * Tidak pernah melempar exception agar simpan lokal SI-Absensi tetap 100% sukses.
     */
    public function pushAttendance(string $tanggal, array $records, string $role = 'WALI_KELAS', string $tipe = 'ATTENDANCE'): array
    {
        if (! $this->config->enabled) {
            return ['status' => 'DISABLED', 'message' => 'Integrasi LMS sedang nonaktif (lms.enabled = false).'];
        }

        if (empty($records)) {
            return ['status' => 'SKIPPED', 'message' => 'Tidak ada record untuk dikirim.'];
        }

        try {
            $enriched = $this->enrichRecordsWithIdentity($tanggal, $records, $role);
            $payload = [
                'branch'  => $this->config->branch,
                'records' => $enriched,
            ];

            // 1. Catat ke outbox lms_sync_logs lebih dulu (PENDING)
            $logId = (int) $this->logModel->insert([
                'tanggal'          => substr($tanggal, 0, 10),
                'tipe'             => in_array($tipe, ['ATTENDANCE', 'LATE', 'MASTER'], true) ? $tipe : 'ATTENDANCE',
                'payload_json'     => json_encode($payload, JSON_UNESCAPED_UNICODE),
                'status'           => 'PENDING',
                'response_message' => null,
                'attempts'         => 0,
                'synced_at'        => null,
            ]);

            return $this->dispatchSyncLog($logId, $payload);
        } catch (\Throwable $e) {
            log_message('error', '[LmsSyncService::pushAttendance] ' . $e->getMessage());
            return ['status' => 'FAILED', 'message' => $e->getMessage()];
        }
    }

    /**
     * Push perubahan status siswa (AKTIF, DO, MENGUNDURKAN_DIRI, PINDAH_KELUAR, LULUS) ke POST /api/v1/sync-student-status.
     */
    public function pushStudentStatus(array $records): array
    {
        if (! $this->config->enabled) {
            return ['status' => 'DISABLED', 'message' => 'Integrasi LMS sedang nonaktif (lms.enabled = false).'];
        }

        if (empty($records)) {
            return ['status' => 'SKIPPED', 'message' => 'Tidak ada data status siswa untuk dikirim.'];
        }

        try {
            $enriched = $this->enrichStudentStatusRecords($records);
            $payload = [
                'branch'  => $this->config->branch,
                'records' => $enriched,
            ];

            $logId = (int) $this->logModel->insert([
                'tanggal'          => date('Y-m-d'),
                'tipe'             => 'STUDENT_STATUS',
                'payload_json'     => json_encode($payload, JSON_UNESCAPED_UNICODE),
                'status'           => 'PENDING',
                'response_message' => null,
                'attempts'         => 0,
                'synced_at'        => null,
            ]);

            return $this->dispatchSyncLog($logId, $payload);
        } catch (\Throwable $e) {
            log_message('error', '[LmsSyncService::pushStudentStatus] ' . $e->getMessage());
            return ['status' => 'FAILED', 'message' => $e->getMessage()];
        }
    }

    /**
     * Push catatan pembinaan/kasus siswa ke POST /api/v1/sync-pembinaan (idempoten via external_ref).
     */
    public function pushPembinaan(array $records): array
    {
        if (! $this->config->enabled) {
            return ['status' => 'DISABLED', 'message' => 'Integrasi LMS sedang nonaktif (lms.enabled = false).'];
        }

        if (empty($records)) {
            return ['status' => 'SKIPPED', 'message' => 'Tidak ada data pembinaan untuk dikirim.'];
        }

        try {
            $enriched = $this->enrichPembinaanRecords($records);
            $payload = [
                'branch'  => $this->config->branch,
                'records' => $enriched,
            ];

            $logId = (int) $this->logModel->insert([
                'tanggal'          => date('Y-m-d'),
                'tipe'             => 'PEMBINAAN',
                'payload_json'     => json_encode($payload, JSON_UNESCAPED_UNICODE),
                'status'           => 'PENDING',
                'response_message' => null,
                'attempts'         => 0,
                'synced_at'        => null,
            ]);

            return $this->dispatchSyncLog($logId, $payload);
        } catch (\Throwable $e) {
            log_message('error', '[LmsSyncService::pushPembinaan] ' . $e->getMessage());
            return ['status' => 'FAILED', 'message' => $e->getMessage()];
        }
    }

    /**
     * Sinkronkan data historis siswa non-aktif dan seluruh catatan pembinaan ke LMS (batch per 50).
     */
    public function pushHistoricalData(): array
    {
        if (! $this->config->isConfigured()) {
            return [
                'status'  => 'FAILED',
                'message' => 'Integrasi LMS belum aktif atau konfigurasi lms.baseUrl / lms.apiToken belum lengkap.',
            ];
        }

        $siswaModel     = new SiswaModel();
        $pembinaanModel = new PembinaanModel();

        $nonaktifRows = $siswaModel->select('siswa.*, kelas.nama_kelas')
            ->join('kelas', 'kelas.id = siswa.kelas_id', 'left')
            ->where('siswa.status', 'Nonaktif')
            ->findAll();

        $statusBatches = 0;
        $statusSynced  = 0;
        foreach (array_chunk($nonaktifRows, 50) as $chunk) {
            $records = [];
            foreach ($chunk as $s) {
                $records[] = [
                    'siswa_id'       => (int) $s['id'],
                    'nis'            => $s['nis'] ?? null,
                    'nisn'           => $s['nisn'] ?? null,
                    'nama_siswa'     => $s['nama_siswa'],
                    'nama_kelas'     => $s['nama_kelas'] ?? null,
                    'status_siswa'   => self::mapLocalMutasiToLmsStatus($s['status'], $s['alasan_nonaktif'] ?? null),
                    'tanggal_keluar' => $s['tanggal_nonaktif'] ?: null,
                    'alasan_keluar'  => $s['catatan_nonaktif'] ?: ($s['alasan_nonaktif'] ?: null),
                ];
            }
            $res = $this->pushStudentStatus($records);
            $statusBatches++;
            if (($res['status'] ?? '') === 'SYNCED') {
                $statusSynced++;
            }
        }

        $pembinaanRows = $pembinaanModel->select('pembinaan.*, s.nis, s.nisn, s.nama_siswa, k.nama_kelas')
            ->join('siswa s', 's.id = pembinaan.siswa_id', 'inner')
            ->join('kelas k', 'k.id = s.kelas_id', 'left')
            ->orderBy('pembinaan.id', 'ASC')
            ->findAll();

        $pembinaanBatches = 0;
        $pembinaanSynced  = 0;
        foreach (array_chunk($pembinaanRows, 50) as $chunk) {
            $records = [];
            foreach ($chunk as $p) {
                $records[] = [
                    'external_ref'     => 'SIABSEN-PEMBINAAN-' . (int) $p['id'],
                    'siswa_id'         => (int) $p['siswa_id'],
                    'nis'              => $p['nis'] ?? null,
                    'nisn'             => $p['nisn'] ?? null,
                    'nama_siswa'       => $p['nama_siswa'],
                    'nama_kelas'       => $p['nama_kelas'] ?? null,
                    'kategori_kasus'   => 'PEMBINAAN',
                    'kasus_detail'     => $p['catatan_pembinaan'] ?? null,
                    'tipe_tindakan'    => $p['jenis_tindakan'] ?: 'Pembinaan Walas',
                    'tanggal_tindakan' => substr((string) ($p['tanggal_tindakan'] ?: date('Y-m-d')), 0, 10),
                    'keterangan'       => $p['catatan_pembinaan'] ?? null,
                    'tindakan_lanjut'  => null,
                ];
            }
            $res = $this->pushPembinaan($records);
            $pembinaanBatches++;
            if (($res['status'] ?? '') === 'SYNCED') {
                $pembinaanSynced++;
            }
        }

        return [
            'status'  => 'DONE',
            'message' => sprintf(
                'Sync historis selesai: %d/%d batch Status Siswa (%d data) & %d/%d batch Pembinaan (%d data) berhasil.',
                $statusSynced,
                $statusBatches,
                count($nonaktifRows),
                $pembinaanSynced,
                $pembinaanBatches,
                count($pembinaanRows)
            ),
        ];
    }

    public static function mapLocalMutasiToLmsStatus(string $status, ?string $alasanNonaktif = null): string
    {
        if (strcasecmp(trim($status), 'Aktif') === 0) {
            return 'AKTIF';
        }

        return match (strtolower(trim((string) $alasanNonaktif))) {
            'dikeluarkan'       => 'DO',
            'pindah_sekolah'    => 'PINDAH_KELUAR',
            'mengundurkan_diri' => 'MENGUNDURKAN_DIRI',
            default             => 'MENGUNDURKAN_DIRI',
        };
    }

    /**
     * Kirim ulang satu log gagal berdasarkan ID.
     */
    public function retryLogById(int $logId): array
    {
        $log = $this->logModel->find($logId);
        if (! $log || empty($log['payload_json'])) {
            return ['status' => 'FAILED', 'message' => 'Log tidak ditemukan atau payload kosong.'];
        }

        $payload = json_decode((string) $log['payload_json'], true);
        if (! is_array($payload)) {
            return ['status' => 'FAILED', 'message' => 'Payload JSON tidak valid.'];
        }

        return $this->dispatchSyncLog($logId, $payload);
    }

    /**
     * Kirim ulang seluruh log FAILED / PENDING di lms_sync_logs.
     */
    public function retryFailed(int $limit = 100): array
    {
        if (! $this->config->isConfigured()) {
            return [
                'status'  => 'FAILED',
                'message' => 'Integrasi LMS belum aktif atau konfigurasi lms.baseUrl / lms.apiToken belum lengkap di .env.',
                'synced'  => 0,
                'failed'  => 0,
            ];
        }

        $logs = $this->logModel->getFailedLogs($limit);
        $synced = 0;
        $failed = 0;

        foreach ($logs as $log) {
            $res = $this->retryLogById((int) $log['id']);
            if (($res['status'] ?? '') === 'SYNCED') {
                $synced++;
            } else {
                $failed++;
            }
        }

        return [
            'status'  => 'DONE',
            'total'   => count($logs),
            'synced'  => $synced,
            'failed'  => $failed,
            'message' => "Retry selesai: {$synced} berhasil terkirim, {$failed} masih gagal.",
        ];
    }

    /**
     * Tarik Master Guru, Kelas, dan Siswa Aktif dari GET /api/v1/master-attendance.
     * WAJIB UPSERT ONLY — dilarang DELETE agar riwayat absensi aman dari ON DELETE CASCADE.
     */
    public function pullMaster(): array
    {
        if (! $this->config->isConfigured()) {
            return [
                'status'  => 'FAILED',
                'message' => 'Integrasi LMS belum aktif atau lms.baseUrl / lms.apiToken belum diatur di .env.',
            ];
        }

        $url = $this->config->baseUrl . '/api/v1/master-attendance';
        $response = $this->httpRequest('GET', $url, null, max(10, $this->config->timeout));

        if (! $response['ok']) {
            $this->logModel->insert([
                'tanggal'          => date('Y-m-d'),
                'tipe'             => 'MASTER',
                'payload_json'     => null,
                'status'           => 'FAILED',
                'response_message' => $response['message'],
                'attempts'         => 1,
                'synced_at'        => null,
            ]);
            return ['status' => 'FAILED', 'message' => 'Gagal menghubungi LMS: ' . $response['message']];
        }

        $body = $response['json'];
        if (! is_array($body) || ($body['status'] ?? '') !== 'SUCCESS') {
            $msg = is_array($body) ? ($body['message'] ?? 'Respon LMS tidak valid.') : 'Respon JSON tidak valid.';
            $this->logModel->insert([
                'tanggal'          => date('Y-m-d'),
                'tipe'             => 'MASTER',
                'payload_json'     => null,
                'status'           => 'FAILED',
                'response_message' => $msg,
                'attempts'         => 1,
                'synced_at'        => null,
            ]);
            return ['status' => 'FAILED', 'message' => $msg];
        }

        // Validasi isolasi cabang ketat
        $remoteBranch = strtoupper(trim((string) ($body['branch'] ?? 'DEFAULT')));
        if ($remoteBranch !== '' && $remoteBranch !== 'DEFAULT' && $this->config->branch !== '' && $remoteBranch !== $this->config->branch) {
            $msg = "Isolasi cabang ditolak: SI-Absensi cabang {$this->config->branch}, tetapi server LMS merespons cabang {$remoteBranch}.";
            $this->logModel->insert([
                'tanggal'          => date('Y-m-d'),
                'tipe'             => 'MASTER',
                'payload_json'     => null,
                'status'           => 'FAILED',
                'response_message' => $msg,
                'attempts'         => 1,
                'synced_at'        => null,
            ]);
            return ['status' => 'FAILED', 'message' => $msg];
        }

        $guruModel   = new GuruModel();
        $kelasModel  = new KelasModel();
        $siswaModel  = new SiswaModel();
        $rombelModel = new RombelSiswaModel();

        // 0. Sinkronkan Tahun Ajaran & Semester Aktif dari LMS (jika tabel tahun_ajaran tersedia)
        $activeTaId = null;
        $taSyncedLabel = null;
        $academicYear = trim((string) ($body['academic_year'] ?? ''));
        $activeSemRaw = strtoupper(trim((string) ($body['active_semester'] ?? '')));
        if ($academicYear !== '') {
            try {
                $taModel = new TahunAjaranModel();
                $semLabel = ($activeSemRaw === 'GENAP') ? 'Genap' : 'Ganjil';
                $existingTa = $taModel->where('kode_ta', $academicYear)
                    ->where('semester', $semLabel)
                    ->first();
                if ($existingTa) {
                    $activeTaId = (int) $existingTa['id'];
                } else {
                    $activeTaId = (int) $taModel->insert([
                        'kode_ta'   => $academicYear,
                        'semester'  => $semLabel,
                        'is_active' => 0,
                    ]);
                }
                if ($activeTaId > 0) {
                    $taModel->setActive($activeTaId);
                    $taSyncedLabel = "{$academicYear} ({$semLabel})";
                }
            } catch (\Throwable $e) {
                // Jangan gagalkan pull master jika tabel tahun_ajaran belum ada
            }
        }

        // 1. Upsert Guru (LMS id_guru -> lokal guru.id)
        $guruIdMap = [];
        $guruUpserted = 0;
        foreach ((array) ($body['teachers'] ?? []) as $t) {
            $nama = trim((string) ($t['nama_guru'] ?? ''));
            $noWa = trim((string) ($t['no_wa'] ?? '')) ?: null;
            if ($nama === '') {
                continue;
            }

            $existing = null;
            if ($noWa) {
                $existing = $guruModel->where('no_hp', $noWa)->first();
            }
            if (! $existing) {
                $existing = $guruModel->where('nama_guru', $nama)->first();
            }

            $payloadGuru = [
                'nama_guru' => $nama,
                'no_hp'     => $noWa ?? ($existing['no_hp'] ?? null),
                'status'    => ! empty($t['is_active']) ? 'Aktif' : 'Nonaktif',
            ];

            if ($existing) {
                $guruModel->update($existing['id'], $payloadGuru);
                $localGuruId = (int) $existing['id'];
            } else {
                $localGuruId = (int) $guruModel->insert($payloadGuru);
            }

            if (isset($t['id_guru'])) {
                $guruIdMap[(int) $t['id_guru']] = $localGuruId;
            }
            $guruUpserted++;
        }

        // 2. Upsert Kelas (LMS id_kelas -> lokal kelas.id)
        $kelasIdMap = [];
        $kelasNameMap = [];
        $kelasUpserted = 0;
        foreach ((array) ($body['classes'] ?? []) as $c) {
            $namaKelas = trim((string) ($c['nama_kelas'] ?? ''));
            if ($namaKelas === '') {
                continue;
            }

            $existing = $kelasModel->where('nama_kelas', $namaKelas)->first();
            $shiftRaw = strtoupper((string) ($c['shift_operasional'] ?? 'PAGI'));
            $shift    = str_contains($shiftRaw, 'SIANG') ? 'Siang' : 'Pagi';
            $walasId  = isset($c['id_guru_wali'], $guruIdMap[(int) $c['id_guru_wali']])
                ? $guruIdMap[(int) $c['id_guru_wali']]
                : ($existing['walas_id'] ?? null);

            $tingkat = in_array($c['tingkat'] ?? '', ['X', 'XI', 'XII'], true) ? $c['tingkat'] : ($existing['tingkat'] ?? null);
            $fase    = $tingkat === 'X' ? 'E' : (in_array($tingkat, ['XI', 'XII'], true) ? 'F' : ($existing['fase'] ?? null));

            $payloadKelas = [
                'nama_kelas' => $namaKelas,
                'shift'      => $shift,
                'walas_id'   => $walasId,
                'tingkat'    => $tingkat,
                'fase'       => $fase,
                'status'     => 'Aktif',
            ];

            if ($existing) {
                $kelasModel->update($existing['id'], $payloadKelas);
                $localKelasId = (int) $existing['id'];
            } else {
                $localKelasId = (int) $kelasModel->insert($payloadKelas);
            }

            if (isset($c['id_kelas'])) {
                $kelasIdMap[(int) $c['id_kelas']] = $localKelasId;
            }
            $kelasNameMap[mb_strtolower($namaKelas)] = $localKelasId;
            $kelasUpserted++;
        }

        // 3. Upsert Siswa (cocokkan: nis -> nisn -> nama_siswa + nama_kelas) — TANPA DELETE!
        $activeLocalSiswaIds = [];
        $siswaUpserted = 0;
        foreach ((array) ($body['students'] ?? []) as $s) {
            $nis       = trim((string) ($s['nis'] ?? '')) ?: null;
            $nisn      = trim((string) ($s['nisn'] ?? '')) ?: null;
            $namaSiswa = trim((string) ($s['nama_siswa'] ?? ''));
            $namaKelas = trim((string) ($s['nama_kelas'] ?? ''));

            if ($namaSiswa === '') {
                continue;
            }

            $localKelasId = null;
            if (isset($s['id_kelas'], $kelasIdMap[(int) $s['id_kelas']])) {
                $localKelasId = $kelasIdMap[(int) $s['id_kelas']];
            } elseif ($namaKelas !== '' && isset($kelasNameMap[mb_strtolower($namaKelas)])) {
                $localKelasId = $kelasNameMap[mb_strtolower($namaKelas)];
            }

            if (! $localKelasId) {
                continue;
            }

            $existing = null;
            if ($nis !== null) {
                $existing = $siswaModel->where('nis', $nis)->first();
            }
            if (! $existing && $nisn !== null) {
                $existing = $siswaModel->where('nisn', $nisn)->first();
            }
            if (! $existing) {
                $existing = $siswaModel
                    ->where('kelas_id', $localKelasId)
                    ->where('nama_siswa', $namaSiswa)
                    ->first();
            }

            $jk = in_array(strtoupper((string) ($s['jenis_kelamin'] ?? '')), ['L', 'P'], true)
                ? strtoupper((string) $s['jenis_kelamin'])
                : ($existing['jenis_kelamin'] ?? 'L');

            $statusSiswa = strtoupper(trim((string) ($s['status_siswa'] ?? 'AKTIF')));
            $isAktifLms  = ($statusSiswa === 'AKTIF');

            $payloadSiswa = [
                'nis'           => $nis ?? ($existing['nis'] ?? null),
                'nisn'          => $nisn ?? ($existing['nisn'] ?? null),
                'nama_siswa'    => $namaSiswa,
                'jenis_kelamin' => $jk,
                'kelas_id'      => $localKelasId,
                'status'        => $isAktifLms ? 'Aktif' : 'Nonaktif',
            ];

            if (! $isAktifLms) {
                $payloadSiswa['alasan_nonaktif'] = match ($statusSiswa) {
                    'DO'                => 'dikeluarkan',
                    'PINDAH_KELUAR'     => 'pindah_sekolah',
                    'MENGUNDURKAN_DIRI' => 'mengundurkan_diri',
                    default             => ($existing['alasan_nonaktif'] ?? 'lainnya'),
                };
                $payloadSiswa['tanggal_nonaktif'] = $existing['tanggal_nonaktif'] ?? date('Y-m-d');
            }

            if ($existing) {
                $siswaModel->update($existing['id'], $payloadSiswa);
                $localSiswaId = (int) $existing['id'];
            } else {
                $localSiswaId = (int) $siswaModel->insert($payloadSiswa);
            }

            if ($isAktifLms) {
                $activeLocalSiswaIds[] = $localSiswaId;
            }
            try {
                $rombelModel->syncSiswaRombel($localSiswaId, $localKelasId, $activeTaId, $isAktifLms ? 'Aktif' : 'Nonaktif');
            } catch (\Throwable $e) {
                // Jangan gagalkan pull master jika tabel rombel_siswa belum ada di cabang tsb
            }
            $siswaUpserted++;
        }

        // Sesuai kebijakan: jangan menonaktifkan otomatis siswa lokal yang tidak ketemu di payload LMS.
        // Hanya siswa dengan status_siswa non-aktif eksplisit dari LMS yang diubah menjadi Nonaktif.
        $nonactivatedCount = 0;

        $taInfo = $taSyncedLabel ? " | TA aktif: {$taSyncedLabel}" : '';
        $summaryMsg = "Master LMS ({$remoteBranch}{$taInfo}) berhasil disinkronkan: {$guruUpserted} guru, {$kelasUpserted} kelas, {$siswaUpserted} siswa aktif (upsert), {$nonactivatedCount} siswa diubah Nonaktif.";

        $this->logModel->insert([
            'tanggal'          => date('Y-m-d'),
            'tipe'             => 'MASTER',
            'payload_json'     => json_encode([
                'branch'       => $remoteBranch,
                'guru'         => $guruUpserted,
                'kelas'        => $kelasUpserted,
                'siswa'        => $siswaUpserted,
                'nonactivated' => $nonactivatedCount,
            ]),
            'status'           => 'SYNCED',
            'response_message' => $summaryMsg,
            'attempts'         => 1,
            'synced_at'        => date('Y-m-d H:i:s'),
        ]);

        return [
            'status'  => 'SYNCED',
            'message' => $summaryMsg,
            'summary' => [
                'guru'         => $guruUpserted,
                'kelas'        => $kelasUpserted,
                'siswa'        => $siswaUpserted,
                'nonactivated' => $nonactivatedCount,
            ],
        ];
    }

    /**
     * Eksekusi pengiriman HTTP POST untuk 1 baris lms_sync_logs dan perbarui statusnya.
     */
    private function dispatchSyncLog(int $logId, array $payload): array
    {
        $log = $this->logModel->find($logId);
        $attempts = ((int) ($log['attempts'] ?? 0)) + 1;

        if (! $this->config->isConfigured()) {
            $msg = 'Konfigurasi lms.baseUrl atau lms.apiToken belum diatur di .env.';
            $this->logModel->update($logId, [
                'status'           => 'FAILED',
                'attempts'         => $attempts,
                'response_message' => $msg,
            ]);
            return ['status' => 'FAILED', 'message' => $msg, 'log_id' => $logId];
        }

        $tipeLog = strtoupper((string) ($log['tipe'] ?? 'ATTENDANCE'));
        $endpoint = match ($tipeLog) {
            'STUDENT_STATUS' => '/api/v1/sync-student-status',
            'PEMBINAAN'      => '/api/v1/sync-pembinaan',
            default          => '/api/v1/sync-attendance',
        };

        $url = $this->config->baseUrl . $endpoint;
        $res = $this->httpRequest('POST', $url, $payload, $this->config->timeout);

        if ($res['ok'] && is_array($res['json']) && ($res['json']['status'] ?? '') === 'SUCCESS') {
            $sum = $res['json']['summary'] ?? [];
            $msg = sprintf(
                'OK [%s] (%s) — synced: %d, locked: %d, unmatched: %d',
                $tipeLog,
                $res['json']['branch'] ?? $this->config->branch,
                (int) ($sum['synced'] ?? 0),
                (int) ($sum['skipped_locked'] ?? 0),
                (int) ($sum['unmatched'] ?? 0)
            );
            $this->logModel->update($logId, [
                'status'           => 'SYNCED',
                'attempts'         => $attempts,
                'response_message' => $msg,
                'synced_at'        => date('Y-m-d H:i:s'),
            ]);
            return ['status' => 'SYNCED', 'message' => $msg, 'log_id' => $logId];
        }

        $errMsg = $res['message'];
        if (is_array($res['json']) && ! empty($res['json']['message'])) {
            $errMsg = 'HTTP ' . $res['http_code'] . ': ' . $res['json']['message'];
        }

        $this->logModel->update($logId, [
            'status'           => 'FAILED',
            'attempts'         => $attempts,
            'response_message' => mb_substr($errMsg, 0, 1000),
        ]);

        return ['status' => 'FAILED', 'message' => $errMsg, 'log_id' => $logId];
    }

    /**
     * Lengkapi payload status siswa dengan nis, nisn, nama_siswa, nama_kelas dari DB lokal.
     */
    private function enrichStudentStatusRecords(array $records): array
    {
        $siswaMap = $this->loadSiswaIdentityMap($records);
        $out = [];
        foreach ($records as $r) {
            $sid = (int) ($r['siswa_id'] ?? 0);
            $sInfo = $siswaMap[$sid] ?? [];
            $out[] = [
                'nis'            => $r['nis'] ?? ($sInfo['nis'] ?? null),
                'nisn'           => $r['nisn'] ?? ($sInfo['nisn'] ?? null),
                'nama_siswa'     => $r['nama_siswa'] ?? ($sInfo['nama_siswa'] ?? null),
                'nama_kelas'     => $r['nama_kelas'] ?? ($sInfo['nama_kelas'] ?? null),
                'status_siswa'   => (string) ($r['status_siswa'] ?? 'AKTIF'),
                'tanggal_keluar' => $r['tanggal_keluar'] ?? null,
                'alasan_keluar'  => $r['alasan_keluar'] ?? null,
            ];
        }
        return $out;
    }

    /**
     * Lengkapi payload pembinaan dengan nis, nisn, nama_siswa, nama_kelas dari DB lokal.
     */
    private function enrichPembinaanRecords(array $records): array
    {
        $siswaMap = $this->loadSiswaIdentityMap($records);
        $out = [];
        foreach ($records as $r) {
            $sid = (int) ($r['siswa_id'] ?? 0);
            $sInfo = $siswaMap[$sid] ?? [];
            $out[] = [
                'external_ref'     => $r['external_ref'] ?? null,
                'nis'              => $r['nis'] ?? ($sInfo['nis'] ?? null),
                'nisn'             => $r['nisn'] ?? ($sInfo['nisn'] ?? null),
                'nama_siswa'       => $r['nama_siswa'] ?? ($sInfo['nama_siswa'] ?? null),
                'nama_kelas'       => $r['nama_kelas'] ?? ($sInfo['nama_kelas'] ?? null),
                'kategori_kasus'   => $r['kategori_kasus'] ?? 'PEMBINAAN',
                'kasus_detail'     => $r['kasus_detail'] ?? null,
                'tipe_tindakan'    => (string) ($r['tipe_tindakan'] ?? 'Pembinaan'),
                'tanggal_tindakan' => substr((string) ($r['tanggal_tindakan'] ?? date('Y-m-d')), 0, 10),
                'keterangan'       => $r['keterangan'] ?? null,
                'tindakan_lanjut'  => $r['tindakan_lanjut'] ?? null,
            ];
        }
        return $out;
    }

    private function loadSiswaIdentityMap(array $records): array
    {
        $siswaIds = [];
        foreach ($records as $r) {
            if (! empty($r['siswa_id'])) {
                $siswaIds[] = (int) $r['siswa_id'];
            }
        }
        if (empty($siswaIds)) {
            return [];
        }
        $siswaModel = new SiswaModel();
        $rows = $siswaModel->select('siswa.id, siswa.nis, siswa.nisn, siswa.nama_siswa, kelas.nama_kelas')
            ->join('kelas', 'kelas.id = siswa.kelas_id', 'left')
            ->whereIn('siswa.id', array_values(array_unique($siswaIds)))
            ->findAll();
        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['id']] = $row;
        }
        return $map;
    }

    /**
     * Lengkapi tiap record dengan nis, nisn, nama_siswa, nama_kelas dari DB lokal.
     */
    private function enrichRecordsWithIdentity(string $tanggal, array $records, string $role): array
    {
        $siswaIds = [];
        foreach ($records as $r) {
            if (! empty($r['siswa_id'])) {
                $siswaIds[] = (int) $r['siswa_id'];
            }
        }

        $siswaMap = [];
        if (! empty($siswaIds)) {
            $siswaModel = new SiswaModel();
            $rows = $siswaModel->select('siswa.id, siswa.nis, siswa.nisn, siswa.nama_siswa, kelas.nama_kelas')
                ->join('kelas', 'kelas.id = siswa.kelas_id', 'left')
                ->whereIn('siswa.id', array_values(array_unique($siswaIds)))
                ->findAll();
            foreach ($rows as $row) {
                $siswaMap[(int) $row['id']] = $row;
            }
        }

        $out = [];
        foreach ($records as $r) {
            $sid = (int) ($r['siswa_id'] ?? 0);
            $sInfo = $siswaMap[$sid] ?? [];

            $item = [
                'nis'              => $r['nis'] ?? ($sInfo['nis'] ?? null),
                'nisn'             => $r['nisn'] ?? ($sInfo['nisn'] ?? null),
                'nama_siswa'       => $r['nama_siswa'] ?? ($sInfo['nama_siswa'] ?? null),
                'nama_kelas'       => $r['nama_kelas'] ?? ($sInfo['nama_kelas'] ?? null),
                'tanggal'          => substr((string) ($r['tanggal'] ?? $tanggal), 0, 10),
                'recorded_by_role' => strtoupper(trim((string) ($r['recorded_by_role'] ?? $role))),
            ];

            if (array_key_exists('status', $r) && $r['status'] !== null && $r['status'] !== '') {
                $item['status'] = (string) $r['status'];
            }
            if (array_key_exists('is_terlambat', $r)) {
                $item['is_terlambat'] = (bool) $r['is_terlambat'];
            }
            if (array_key_exists('waktu_datang', $r)) {
                $item['waktu_datang'] = $r['waktu_datang'];
            }
            if (array_key_exists('keterangan', $r)) {
                $item['keterangan'] = $r['keterangan'];
            }
            if (array_key_exists('force', $r)) {
                $item['force'] = (bool) $r['force'];
            }

            $out[] = $item;
        }

        return $out;
    }

    /**
     * HTTP Client ringan berbasis cURL dengan timeout ketat & error handling aman.
     */
    private function httpRequest(string $method, string $url, ?array $payload, int $timeout): array
    {
        if (! function_exists('curl_init')) {
            return ['ok' => false, 'http_code' => 0, 'json' => null, 'message' => 'Ekstensi PHP cURL tidak tersedia.'];
        }

        $ch = curl_init($url);
        $headers = [
            'Accept: application/json',
            'Authorization: Bearer ' . $this->config->apiToken,
        ];

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(3, $timeout),
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
        ]);

        if ($payload !== null) {
            $jsonBody = json_encode($payload, JSON_UNESCAPED_UNICODE);
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonBody);
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $raw      = curl_exec($ch);
        $curlErr  = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $curlErr !== '') {
            return [
                'ok'        => false,
                'http_code' => $httpCode,
                'json'      => null,
                'message'   => 'Koneksi LMS gagal: ' . ($curlErr ?: 'Timeout / tidak merespons'),
            ];
        }

        $decoded = json_decode($raw, true);
        return [
            'ok'        => ($httpCode >= 200 && $httpCode < 300),
            'http_code' => $httpCode,
            'json'      => is_array($decoded) ? $decoded : null,
            'message'   => ($httpCode >= 200 && $httpCode < 300) ? 'OK' : "HTTP {$httpCode}: " . mb_substr($raw, 0, 300),
        ];
    }
}
