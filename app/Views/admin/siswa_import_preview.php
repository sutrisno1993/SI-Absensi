<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<?php
    $isPreview      = ($mode ?? 'preview') === 'preview';
    $summary        = $report['summary'] ?? [];
    $terupdate      = $report['terupdate'] ?? [];
    $sudahCocok     = $report['sudah_cocok'] ?? [];
    $tidakDitemukan = $report['tidak_ditemukan'] ?? [];
    $konflik        = $report['konflik'] ?? [];
    $warnings       = $report['warnings'] ?? [];

    $cntUpdate   = (int) ($summary['terupdate'] ?? count($terupdate));
    $cntCocok    = (int) ($summary['sudah_cocok'] ?? count($sudahCocok));
    $cntNotFound = (int) ($summary['tidak_ditemukan'] ?? count($tidakDitemukan));
    $cntKonflik  = (int) ($summary['konflik'] ?? count($konflik));
    $cntWarnings = (int) ($summary['warnings'] ?? count($warnings));
?>

<div class="row mb-4 align-items-center">
    <div class="col-12 col-lg-7">
        <div class="d-flex align-items-center gap-2 mb-1">
            <?php if ($isPreview): ?>
                <span class="badge bg-warning text-dark px-3 py-1 rounded-pill fw-semibold">
                    <i class="bi bi-eye-fill me-1"></i> MODE PREVIEW (DRY-RUN) — BELUM DISIMPAN
                </span>
            <?php else: ?>
                <span class="badge bg-success px-3 py-1 rounded-pill fw-semibold">
                    <i class="bi bi-check-circle-fill me-1"></i> IMPORT SELESAI — LAPORAN AKHIR
                </span>
            <?php endif; ?>
        </div>
        <h3 class="fw-bold text-dark mb-1">
            <i class="bi bi-file-earmark-spreadsheet text-success me-2"></i>
            <?= $isPreview ? 'Preview Sinkronisasi NIS/NISN Siswa' : 'Laporan Akhir Sinkronisasi NIS/NISN Siswa' ?>
        </h3>
        <p class="text-muted small mb-0">
            Berkas: <strong class="text-dark"><?= esc($originalName ?? '-') ?></strong>
            &bull; Total Baris Data: <strong><?= (int) ($summary['total_rows'] ?? 0) ?></strong>
            <?php if (! $isPreview && ! empty($report['committed_at'])): ?>
                &bull; Disimpan: <strong><?= esc($report['committed_at']) ?></strong>
            <?php endif; ?>
        </p>
    </div>

    <div class="col-12 col-lg-5 text-lg-end mt-3 mt-lg-0 d-flex flex-wrap justify-content-lg-end gap-2">
        <?php if ($isPreview): ?>
            <form action="<?= site_url('admin/siswa/import/cancel') ?>" method="POST" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="import_token" value="<?= esc($importToken) ?>">
                <button type="submit" class="btn btn-outline-secondary fw-semibold">
                    <i class="bi bi-x-circle me-1"></i> Batal
                </button>
            </form>

            <button type="button" class="btn btn-success fw-semibold px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalKonfirmasiImportSiswa" <?= $cntUpdate === 0 ? 'disabled' : '' ?>>
                <i class="bi bi-check2-circle me-1"></i> Konfirmasi &amp; Simpan (<?= $cntUpdate ?> Siswa)
            </button>
        <?php else: ?>
            <?php if (! empty($reportToken)): ?>
                <a href="<?= site_url('admin/siswa/import/report/' . $reportToken . '/xlsx') ?>" class="btn btn-success fw-semibold shadow-sm">
                    <i class="bi bi-file-earmark-excel me-1"></i> Unduh Laporan (.xlsx)
                </a>
                <a href="<?= site_url('admin/siswa/import/report/' . $reportToken . '/csv') ?>" class="btn btn-outline-success fw-semibold">
                    <i class="bi bi-filetype-csv me-1"></i> Unduh CSV
                </a>
            <?php endif; ?>
            <a href="<?= site_url('admin/siswa') ?>" class="btn btn-primary-custom fw-semibold">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Master Siswa
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Ringkasan 4 Kategori -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card card-custom border-0 shadow-sm h-100 border-start border-4 border-success">
            <div class="card-body py-3">
                <div class="text-muted small fw-semibold"><?= $isPreview ? 'Akan Terupdate' : 'Terupdate' ?></div>
                <div class="fs-2 fw-bold text-success"><?= $cntUpdate ?></div>
                <div class="small text-muted">Diperbarui di baris yang sama</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card card-custom border-0 shadow-sm h-100 border-start border-4 border-primary">
            <div class="card-body py-3">
                <div class="text-muted small fw-semibold">Sudah Cocok</div>
                <div class="fs-2 fw-bold text-primary"><?= $cntCocok ?></div>
                <div class="small text-muted">Tidak ada perubahan data</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card card-custom border-0 shadow-sm h-100 border-start border-4 border-warning">
            <div class="card-body py-3">
                <div class="text-muted small fw-semibold">Tidak Ditemukan</div>
                <div class="fs-2 fw-bold text-warning"><?= $cntNotFound ?></div>
                <div class="small text-muted">Dilewati (tidak dibuat baru)</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card card-custom border-0 shadow-sm h-100 border-start border-4 border-danger">
            <div class="card-body py-3">
                <div class="text-muted small fw-semibold">Konflik / Error Baris</div>
                <div class="fs-2 fw-bold text-danger"><?= $cntKonflik ?></div>
                <div class="small text-muted">Dilewati (duplikat / kelas asing)</div>
            </div>
        </div>
    </div>
</div>

<?php if ($cntWarnings > 0): ?>
    <div class="alert alert-warning border-0 shadow-sm rounded-3 mb-4">
        <div class="fw-bold mb-1">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            <?= $cntWarnings ?> Peringatan Validasi NISN (NISN Lama di Sistem Tetap Dipertahankan)
        </div>
        <ul class="small mb-0 ps-3">
            <?php foreach (array_slice($warnings, 0, 15) as $w): ?>
                <li>
                    <strong>Baris <?= (int) $w['row_number'] ?></strong> — <?= esc($w['nama_siswa']) ?> (<?= esc($w['nama_kelas']) ?>):
                    <?= esc($w['message']) ?>
                </li>
            <?php endforeach; ?>
            <?php if ($cntWarnings > 15): ?>
                <li class="text-muted fst-italic">... dan <?= $cntWarnings - 15 ?> peringatan lainnya (lihat selengkapnya di file unduhan laporan).</li>
            <?php endif; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($isPreview && $cntUpdate === 0): ?>
    <div class="alert alert-info border-0 shadow-sm rounded-3 mb-4">
        <i class="bi bi-info-circle-fill me-1"></i>
        Tidak ada baris yang memerlukan pembaruan database. Periksa tab <strong>Sudah Cocok</strong>, <strong>Tidak Ditemukan</strong>, atau <strong>Konflik</strong> di bawah ini.
    </div>
<?php endif; ?>

<!-- Tabs Detail Per Kategori -->
<div class="card card-custom border-0 shadow-sm">
    <div class="card-header bg-transparent border-bottom pt-3 px-3">
        <ul class="nav nav-tabs card-header-tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-terupdate" type="button" role="tab">
                    <?= $isPreview ? 'Akan Terupdate' : 'Terupdate' ?>
                    <span class="badge bg-success ms-1"><?= $cntUpdate ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-cocok" type="button" role="tab">
                    Sudah Cocok
                    <span class="badge bg-primary ms-1"><?= $cntCocok ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-notfound" type="button" role="tab">
                    Tidak Ditemukan
                    <span class="badge bg-warning text-dark ms-1"><?= $cntNotFound ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-konflik" type="button" role="tab">
                    Konflik
                    <span class="badge bg-danger ms-1"><?= $cntKonflik ?></span>
                </button>
            </li>
        </ul>
    </div>

    <div class="tab-content p-0">
        <!-- Tab 1: Terupdate -->
        <div class="tab-pane fade show active" id="tab-terupdate" role="tabpanel">
            <div class="table-responsive">
                <table class="table table-custom table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 70px;">Baris</th>
                            <th class="text-center" style="width: 85px;">ID Siswa</th>
                            <th>Nama Siswa &amp; Kelas</th>
                            <th class="text-center" style="width: 110px;">Cocok Lewat</th>
                            <th>Perubahan NIS / NISN</th>
                            <th>Peringatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($terupdate)): ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">Tidak ada data pada kategori ini.</td></tr>
                        <?php else: ?>
                            <?php foreach ($terupdate as $item): ?>
                                <tr>
                                    <td class="text-center text-muted font-monospace"><?= (int) $item['row_number'] ?></td>
                                    <td class="text-center font-monospace fw-semibold">#<?= (int) $item['siswa_id'] ?></td>
                                    <td>
                                        <div class="fw-bold text-dark"><?= esc($item['nama_siswa']) ?></div>
                                        <small class="text-muted"><?= esc($item['nama_kelas']) ?></small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-info bg-opacity-15 text-primary border border-info border-opacity-25">
                                            <?= esc($item['matched_by']) ?>
                                        </span>
                                    </td>
                                    <td class="font-monospace small">
                                        <?php foreach ($item['changes'] as $chg): ?>
                                            <div class="text-success fw-semibold"><i class="bi bi-arrow-right-short"></i><?= esc($chg) ?></div>
                                        <?php endforeach; ?>
                                    </td>
                                    <td class="small">
                                        <?php if (! empty($item['warnings'])): ?>
                                            <?php foreach ($item['warnings'] as $w): ?>
                                                <div class="text-warning"><i class="bi bi-exclamation-triangle me-1"></i><?= esc($w) ?></div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tab 2: Sudah Cocok -->
        <div class="tab-pane fade" id="tab-cocok" role="tabpanel">
            <div class="table-responsive">
                <table class="table table-custom table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 70px;">Baris</th>
                            <th class="text-center" style="width: 85px;">ID Siswa</th>
                            <th>Nama Siswa &amp; Kelas</th>
                            <th class="text-center" style="width: 110px;">Cocok Lewat</th>
                            <th>NIS</th>
                            <th>NISN</th>
                            <th>Peringatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($sudahCocok)): ?>
                            <tr><td colspan="7" class="text-center py-4 text-muted">Tidak ada data pada kategori ini.</td></tr>
                        <?php else: ?>
                            <?php foreach ($sudahCocok as $item): ?>
                                <tr>
                                    <td class="text-center text-muted font-monospace"><?= (int) $item['row_number'] ?></td>
                                    <td class="text-center font-monospace">#<?= (int) $item['siswa_id'] ?></td>
                                    <td>
                                        <div class="fw-bold text-dark"><?= esc($item['nama_siswa']) ?></div>
                                        <small class="text-muted"><?= esc($item['nama_kelas']) ?></small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary bg-opacity-15 text-dark"><?= esc($item['matched_by']) ?></span>
                                    </td>
                                    <td class="font-monospace small"><?= esc($item['nis'] ?: '-') ?></td>
                                    <td class="font-monospace small"><?= esc($item['nisn'] ?: '-') ?></td>
                                    <td class="small">
                                        <?php if (! empty($item['warnings'])): ?>
                                            <?php foreach ($item['warnings'] as $w): ?>
                                                <div class="text-warning"><i class="bi bi-exclamation-triangle me-1"></i><?= esc($w) ?></div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tab 3: Tidak Ditemukan -->
        <div class="tab-pane fade" id="tab-notfound" role="tabpanel">
            <div class="table-responsive">
                <table class="table table-custom table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 70px;">Baris</th>
                            <th>NIS (File)</th>
                            <th>NISN (File)</th>
                            <th>Nama Siswa (File)</th>
                            <th>Kelas (File)</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($tidakDitemukan)): ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">Tidak ada siswa yang tidak ditemukan.</td></tr>
                        <?php else: ?>
                            <?php foreach ($tidakDitemukan as $item): ?>
                                <tr>
                                    <td class="text-center text-muted font-monospace"><?= (int) $item['row_number'] ?></td>
                                    <td class="font-monospace small"><?= esc($item['nis'] ?: '-') ?></td>
                                    <td class="font-monospace small"><?= esc($item['nisn'] ?: '-') ?></td>
                                    <td class="fw-semibold text-dark"><?= esc($item['nama_siswa'] ?: '-') ?></td>
                                    <td><?= esc($item['nama_kelas'] ?: '-') ?></td>
                                    <td class="small text-warning"><?= esc($item['reason']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tab 4: Konflik -->
        <div class="tab-pane fade" id="tab-konflik" role="tabpanel">
            <div class="table-responsive">
                <table class="table table-custom table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 70px;">Baris</th>
                            <th>NIS (File)</th>
                            <th>NISN (File)</th>
                            <th>Nama Siswa (File)</th>
                            <th>Kelas (File)</th>
                            <th>Alasan Konflik / Error Baris</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($konflik)): ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">Tidak ada konflik data.</td></tr>
                        <?php else: ?>
                            <?php foreach ($konflik as $item): ?>
                                <tr>
                                    <td class="text-center text-muted font-monospace"><?= (int) $item['row_number'] ?></td>
                                    <td class="font-monospace small"><?= esc($item['nis'] ?: '-') ?></td>
                                    <td class="font-monospace small"><?= esc($item['nisn'] ?: '-') ?></td>
                                    <td class="fw-semibold text-dark"><?= esc($item['nama_siswa'] ?: '-') ?></td>
                                    <td><?= esc($item['nama_kelas'] ?: '-') ?></td>
                                    <td class="small text-danger fw-semibold"><?= esc($item['reason']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php if ($isPreview && $cntUpdate > 0): ?>
<!-- Modal Konfirmasi Simpan Import (HTML Bootstrap, tanpa dialog confirm() bawaan browser) -->
<div class="modal fade" id="modalKonfirmasiImportSiswa" tabindex="-1" aria-labelledby="modalKonfirmasiImportSiswaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <div class="d-flex align-items-center gap-2">
                    <div class="bg-success text-white rounded-3 p-2">
                        <i class="bi bi-check2-circle fs-5"></i>
                    </div>
                    <h5 class="modal-title fw-bold text-dark" id="modalKonfirmasiImportSiswaLabel">Konfirmasi Simpan Import</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="<?= site_url('admin/siswa/import/confirm') ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="import_token" value="<?= esc($importToken) ?>">
                <div class="modal-body py-3">
                    <p class="mb-0 text-dark">
                        Konfirmasi simpan perubahan untuk <strong><?= $cntUpdate ?> siswa</strong> dalam 1 transaksi database? Baris tidak ditemukan &amp; konflik akan dilewati.
                    </p>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success fw-semibold px-4">
                        <i class="bi bi-check2-circle me-1"></i> Ya, Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
