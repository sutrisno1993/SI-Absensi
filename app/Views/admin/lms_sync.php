<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="row align-items-center mb-4">
    <div class="col-12 col-md-7">
        <h3 class="fw-bold text-dark mb-1">
            <i class="bi bi-arrow-left-right text-primary me-2"></i>Integrasi &amp; Sinkronisasi LMS
        </h3>
        <p class="text-muted small mb-0">
            API Bridge 2-arah antara <strong>SI-Absensi (CI4)</strong> dan <strong>LMS (Laravel 12)</strong>. Simpan lokal dulu, lalu push otomatis ke LMS dengan pengaman <em>outbox retry</em>.
        </p>
    </div>
    <div class="col-12 col-md-5 text-md-end mt-3 mt-md-0 d-flex flex-wrap justify-content-md-end gap-2">
        <form action="<?= site_url('admin/lms-sync/pull-master') ?>" method="POST" class="d-inline" onsubmit="return confirm('Tarik Master Guru, Kelas, dan Siswa Aktif dari LMS cabang <?= esc($config->branch) ?>?\n\nAman: Sistem hanya melakukan Upsert (update/tambah) dan mengubah siswa keluar menjadi Nonaktif — TIDAK PERNAH menghapus riwayat absensi lama.')">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-primary-custom rounded-pill px-4 shadow-sm" <?= $config->isConfigured() ? '' : 'disabled' ?>>
                <i class="bi bi-cloud-download me-1"></i> Sinkron Master dari LMS
            </button>
        </form>
        <form action="<?= site_url('admin/lms-sync/retry-failed') ?>" method="POST" class="d-inline">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-warning text-dark fw-semibold rounded-pill px-4 shadow-sm" <?= ($config->isConfigured() && (($summary['failed'] + $summary['pending']) > 0)) ? '' : 'disabled' ?>>
                <i class="bi bi-arrow-repeat me-1"></i> Kirim Ulang yang Gagal (<?= (int) ($summary['failed'] + $summary['pending']) ?>)
            </button>
        </form>
        <form action="<?= site_url('admin/lms-sync/sync-historical') ?>" method="POST" class="d-inline" onsubmit="return confirm('Kirim data historis siswa Nonaktif & seluruh catatan Pembinaan ke LMS cabang <?= esc($config->branch) ?>?')">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-primary fw-semibold rounded-pill px-4 shadow-sm" <?= $config->isConfigured() ? '' : 'disabled' ?>>
                <i class="bi bi-clock-history me-1"></i> Sync Historis Status &amp; Pembinaan
            </button>
        </form>
    </div>
</div>

<!-- Status Konfigurasi .env -->
<div class="card card-custom border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="row g-3 align-items-center">
            <div class="col-md-3">
                <div class="small text-muted fw-semibold">Status Integrasi (.env)</div>
                <?php if ($config->isConfigured()): ?>
                    <span class="badge bg-success rounded-pill px-3 py-2 mt-1"><i class="bi bi-check-circle-fill me-1"></i> AKTIF &amp; SIAP</span>
                <?php elseif (! $config->enabled): ?>
                    <span class="badge bg-secondary rounded-pill px-3 py-2 mt-1"><i class="bi bi-pause-circle-fill me-1"></i> NONAKTIF (lms.enabled = false)</span>
                <?php else: ?>
                    <span class="badge bg-danger rounded-pill px-3 py-2 mt-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> URL / Token Belum Lengkap</span>
                <?php endif; ?>
            </div>
            <div class="col-md-2">
                <div class="small text-muted fw-semibold">Cabang Terisolasi</div>
                <span class="badge bg-primary bg-opacity-15 text-primary border border-primary rounded-pill px-3 py-1 mt-1 font-monospace"><?= esc($config->branch ?: '-') ?></span>
            </div>
            <div class="col-md-5">
                <div class="small text-muted fw-semibold">URL Server LMS Tujuan</div>
                <div class="fw-semibold text-dark font-monospace small mt-1"><?= esc($config->baseUrl ?: '(belum diatur di .env)') ?></div>
            </div>
            <div class="col-md-2 text-md-end">
                <div class="small text-muted fw-semibold">Timeout HTTP</div>
                <div class="fw-bold text-dark mt-1"><?= (int) $config->timeout ?> Detik</div>
            </div>
        </div>
    </div>
</div>

<!-- Kartu Ringkasan Outbox -->
<div class="row g-3 mb-4">
    <div class="col-4">
        <div class="card card-custom border-0 p-3 shadow-sm">
            <div class="small text-muted fw-semibold">Berhasil Terkirim (SYNCED)</div>
            <div class="fs-4 fw-bold text-success"><?= (int) $summary['synced'] ?> Log</div>
        </div>
    </div>
    <div class="col-4">
        <div class="card card-custom border-0 p-3 shadow-sm">
            <div class="small text-muted fw-semibold">Gagal Terkirim (FAILED)</div>
            <div class="fs-4 fw-bold text-danger"><?= (int) $summary['failed'] ?> Log</div>
        </div>
    </div>
    <div class="col-4">
        <div class="card card-custom border-0 p-3 shadow-sm">
            <div class="small text-muted fw-semibold">Menunggu (PENDING)</div>
            <div class="fs-4 fw-bold text-warning"><?= (int) $summary['pending'] ?> Log</div>
        </div>
    </div>
</div>

<!-- Tabel Riwayat Log Outbox -->
<div class="card card-custom border-0 shadow-sm">
    <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
        <h5 class="fw-bold text-dark mb-0"><i class="bi bi-journal-code text-primary me-2"></i>Riwayat Log Sinkronisasi LMS (60 Terakhir)</h5>
        <span class="badge bg-light text-muted border"><?= count($logs) ?> Rekaman</span>
    </div>
    <div class="table-responsive">
        <table class="table table-custom table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th class="text-center" style="width:65px;">ID</th>
                    <th style="width:110px;">Tanggal</th>
                    <th style="width:115px;">Tipe</th>
                    <th class="text-center" style="width:110px;">Status</th>
                    <th class="text-center" style="width:90px;">Percobaan</th>
                    <th>Pesan / Respons LMS</th>
                    <th style="width:140px;">Waktu Sync</th>
                    <th class="text-end" style="width:120px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="bi bi-cloud-check fs-1 d-block mb-2"></i>
                            Belum ada log sinkronisasi LMS tercatat.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td class="text-center font-monospace small text-muted">#<?= (int) $log['id'] ?></td>
                            <td class="small fw-semibold"><?= $log['tanggal'] ? date('d/m/Y', strtotime($log['tanggal'])) : '-' ?></td>
                            <td>
                                <span class="badge bg-info bg-opacity-15 text-info border border-info rounded-pill px-2"><?= esc($log['tipe']) ?></span>
                            </td>
                            <td class="text-center">
                                <?php if ($log['status'] === 'SYNCED'): ?>
                                    <span class="badge bg-success rounded-pill px-2 py-1">SYNCED</span>
                                <?php elseif ($log['status'] === 'FAILED'): ?>
                                    <span class="badge bg-danger rounded-pill px-2 py-1">FAILED</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark rounded-pill px-2 py-1">PENDING</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center fw-semibold"><?= (int) $log['attempts'] ?>x</td>
                            <td class="small text-secondary" style="max-width: 360px; word-break: break-word;">
                                <?= esc($log['response_message'] ?: '-') ?>
                            </td>
                            <td class="small text-muted">
                                <?= $log['synced_at'] ? date('d/m/Y H:i', strtotime($log['synced_at'])) : ($log['created_at'] ? date('d/m/Y H:i', strtotime($log['created_at'])) : '-') ?>
                            </td>
                            <td class="text-end">
                                <?php if ($log['status'] !== 'SYNCED' && $log['tipe'] !== 'MASTER'): ?>
                                    <form action="<?= site_url('admin/lms-sync/retry/' . $log['id']) ?>" method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-warning text-dark rounded-pill px-3" <?= $config->isConfigured() ? '' : 'disabled' ?>>
                                            <i class="bi bi-arrow-repeat me-1"></i> Retry
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
