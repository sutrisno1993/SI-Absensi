<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="row mb-4 align-items-center">
    <div class="col-12 col-md-7">
        <h3 class="fw-bold text-dark mb-1">
            <i class="bi bi-speedometer2 text-primary me-2"></i>Dashboard Wali Kelas <?= esc($kelas['nama_kelas']) ?>
        </h3>
        <p class="text-muted small mb-0">Pantau perkembangan kedisiplinan dan input tindakan pembinaan untuk siswa binaan Anda.</p>
    </div>
    <div class="col-12 col-md-5 mt-3 mt-md-0 text-md-end d-flex justify-content-md-end gap-2">
        <a href="<?= site_url('walas/rekap?periode=rentang') ?>" class="btn btn-outline-secondary fw-semibold rounded-3 shadow-sm">
            <i class="bi bi-calendar-range me-1"></i> Rekap Rentang Waktu
        </a>
        <a href="<?= site_url('walas/absen') ?>" class="btn btn-outline-primary fw-semibold rounded-3 shadow-sm">
            <i class="bi bi-clipboard-check me-1"></i> Input Presensi Kelewat
        </a>
        <button type="button" class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#modalBinaSiswa">
            <i class="bi bi-plus-circle-fill me-1"></i> Input Pembinaan
        </button>
    </div>
</div>

<!-- Statistik Ringkas -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-4">
        <div class="card card-custom border-0 p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-4 p-3 bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-door-open-fill fs-3"></i>
                </div>
                <div>
                    <div class="text-muted small fw-semibold">Kelas Binaan</div>
                    <div class="fs-4 fw-bold text-dark"><?= esc($kelas['nama_kelas']) ?></div>
                    <a href="<?= site_url('walas/siswa') ?>" class="text-primary text-decoration-none small fw-semibold d-inline-block">
                        <?= count($daftarSiswa) ?> Siswa Aktif · Kelola <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-4">
        <div class="card card-custom border-0 p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-4 p-3 bg-danger bg-opacity-10 text-danger">
                    <i class="bi bi-exclamation-octagon-fill fs-3"></i>
                </div>
                <div>
                    <div class="text-muted small fw-semibold">Siswa Perlu Pembinaan</div>
                    <div class="fs-4 fw-bold text-danger"><?= count($siswaBermasalah) + count($siswaTerlambatBina ?? []) ?> Siswa</div>
                    <small class="text-muted">Alpa > 3 atau Terlambat > 3x</small>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-4">
        <div class="card card-custom border-0 p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-4 p-3 bg-warning bg-opacity-10 text-warning">
                    <i class="bi bi-clock-history fs-3"></i>
                </div>
                <div>
                    <div class="text-muted small fw-semibold">Laporan Terlambat (>1x)</div>
                    <div class="fs-4 fw-bold text-warning"><?= count($siswaTerlambatLapor ?? []) ?> Siswa</div>
                    <small class="text-muted"><a href="<?= site_url('walas/keterlambatan') ?>" class="text-decoration-none">Lihat rincian piket &rarr;</a></small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- CRITICAL ALERT: Presensi Hari Aktif Belajar Belum Diinput (Kelewat) -->
<?php if (! empty($tanggalKelewat)): ?>
    <div class="card border-warning border-2 shadow-sm rounded-4 mb-4 overflow-hidden">
        <div class="card-header bg-warning bg-opacity-25 border-warning py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-clock-history fs-3 text-warning"></i>
                <div>
                    <h5 class="mb-0 fw-bold text-dark">Peringatan: Presensi Kelas Belum Diinput!</h5>
                    <small class="text-muted">Terdapat <strong><?= count($tanggalKelewat) ?> hari aktif belajar (Senin-Sabtu)</strong> sejak 21 Juli 2026 yang belum memiliki catatan absensi.</small>
                </div>
            </div>
            <span class="badge bg-warning text-dark fw-bold px-3 py-2 rounded-pill">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> Perlu Dilengkapi
            </span>
        </div>
        <div class="card-body p-3 bg-light" style="max-height: 420px; overflow-y: auto;">
            <div class="row g-2">
                <?php foreach ($tanggalKelewat as $tk): ?>
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="card border-0 shadow-sm p-3 rounded-3 bg-white h-100 d-flex flex-column justify-content-between">
                            <div class="d-flex align-items-start justify-content-between mb-2">
                                <div>
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 mb-1">
                                        <i class="bi bi-calendar-x me-1"></i> <?= $tk['hari'] ?>
                                    </span>
                                    <div class="fw-bold text-dark fs-6"><?= esc($tk['formatted']) ?></div>
                                    <small class="text-muted"><?= $tk['is_today'] ? 'Hari Ini (Belum Diinput)' : 'Hari Belajar Terlewat' ?></small>
                                </div>
                            </div>
                            <div class="d-flex gap-2 mt-2 pt-2 border-top">
                                <a href="<?= site_url('walas/absen?tanggal=' . $tk['tanggal']) ?>" class="btn btn-sm btn-primary-custom flex-grow-1 rounded-pill fw-semibold shadow-sm text-center">
                                    <i class="bi bi-pencil-square me-1"></i> Isi Absen
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-warning text-dark border-warning rounded-pill px-3 fw-semibold text-nowrap" onclick="bukaModalTandaiLibur('<?= $tk['tanggal'] ?>', '<?= esc($tk['formatted']) ?>')">
                                    <i class="bi bi-calendar-event me-1"></i> Libur / Acara
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- CRITICAL ALERT: Siswa Terlambat > 3 Kali (Wajib Pembinaan) -->
<?php if (! empty($siswaTerlambatBina)): ?>
    <div class="card border-danger border-2 shadow-sm rounded-4 mb-4 overflow-hidden">
        <div class="card-header bg-danger text-white py-3 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-shield-fill-exclamation fs-4"></i>
                <h5 class="mb-0 fw-bold">Peringatan Disiplin: Siswa Terlambat Lebih Dari 3 Kali (Wajib Pembinaan)!</h5>
            </div>
            <a href="<?= site_url('walas/keterlambatan') ?>" class="badge bg-white text-danger fw-bold px-3 py-2 rounded-pill text-decoration-none">
                Buka Laporan Terlambat &rarr;
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-danger">
                    <tr>
                        <th class="text-center" style="width: 50px;">No</th>
                        <th style="width: 140px;">NISN</th>
                        <th>Nama Siswa</th>
                        <th class="text-center" style="width: 140px;">Frekuensi Terlambat</th>
                        <th style="width: 240px;">Riwayat Tanggal</th>
                        <th class="text-end" style="width: 280px;">Status Pembinaan &amp; Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($siswaTerlambatBina as $idx => $st): ?>
                        <?php
                            $sidTerlambat = (int)$st['siswa_id'];
                            $binaTerlambat = $pembinaanBySiswa[$sidTerlambat] ?? [];
                        ?>
                        <tr>
                            <td class="text-center fw-bold"><?= $idx + 1 ?></td>
                            <td><span class="badge bg-light text-dark border font-monospace"><?= esc($st['nisn']) ?></span></td>
                            <td class="fw-bold text-dark fs-6"><?= esc($st['nama_siswa']) ?></td>
                            <td class="text-center">
                                <span class="badge bg-danger px-3 py-2 fs-6 rounded-pill">
                                    <i class="bi bi-stopwatch-fill me-1"></i> <?= $st['total_terlambat'] ?>x (<?= $st['total_menit'] ?> Menit)
                                </span>
                            </td>
                            <td>
                                <small class="text-muted font-monospace d-block" style="font-size: 0.76rem;">
                                    <?= esc($st['riwayat_tgl'] ?? '-') ?>
                                </small>
                            </td>
                            <td class="text-end">
                                <?php if (! empty($binaTerlambat)): ?>
                                    <div class="d-inline-flex flex-wrap align-items-center justify-content-end gap-2">
                                        <button type="button" class="btn btn-sm btn-success fw-bold rounded-pill px-3 shadow-sm" onclick="lihatDetailPembinaan(<?= $sidTerlambat ?>, '<?= addslashes(esc($st['nama_siswa'])) ?>', '<?= addslashes(esc($st['nisn'])) ?>')">
                                            <i class="bi bi-check-circle-fill me-1"></i> Pernah Dibina (<?= count($binaTerlambat) ?>x) &middot; Detail
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger fw-bold rounded-pill px-2" title="Tambah Pembinaan Lanjutan" onclick="binaSiswaCepat(<?= $sidTerlambat ?>, '<?= addslashes($st['nama_siswa']) ?>')">
                                            <i class="bi bi-plus-circle me-1"></i> Bina Lagi
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <div class="d-inline-flex flex-wrap align-items-center justify-content-end gap-2">
                                        <span class="badge bg-warning text-dark border border-warning px-2 py-1 rounded-pill">
                                            <i class="bi bi-exclamation-circle me-1"></i> Belum Dibina
                                        </span>
                                        <button type="button" class="btn btn-sm btn-danger fw-bold rounded-pill px-3 shadow-sm" onclick="binaSiswaCepat(<?= $sidTerlambat ?>, '<?= addslashes($st['nama_siswa']) ?>')">
                                            <i class="bi bi-pencil-square me-1"></i> Bina Siswa
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- CRITICAL ALERT: Siswa Perlu Pembinaan (Alpa > 3) -->
<?php if (! empty($siswaBermasalah)): ?>
    <div class="card border-danger border-2 shadow-sm rounded-4 mb-4 overflow-hidden">
        <div class="card-header bg-danger text-white py-3 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-exclamation-triangle-fill fs-4"></i>
                <h5 class="mb-0 fw-bold">Peringatan: Siswa Memiliki Alpa Lebih Dari 3 Kali!</h5>
            </div>
            <span class="badge bg-white text-danger fw-bold px-3 py-2 rounded-pill">Tindakan Diperlukan</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-danger">
                    <tr>
                        <th class="text-center" style="width: 60px;">No</th>
                        <th style="width: 150px;">NISN</th>
                        <th>Nama Siswa</th>
                        <th class="text-center" style="width: 140px;">Akumulasi Alpa</th>
                        <th class="text-end" style="width: 280px;">Status Pembinaan &amp; Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($siswaBermasalah as $idx => $sb): ?>
                        <?php
                            $sidAlpa = (int)$sb['siswa_id'];
                            $binaAlpa = $pembinaanBySiswa[$sidAlpa] ?? [];
                        ?>
                        <tr>
                            <td class="text-center fw-bold"><?= $idx + 1 ?></td>
                            <td><span class="badge bg-light text-dark border font-monospace"><?= esc($sb['nisn']) ?></span></td>
                            <td class="fw-bold text-dark fs-6"><?= esc($sb['nama_siswa']) ?></td>
                            <td class="text-center">
                                <span class="badge bg-danger px-3 py-2 fs-6 rounded-pill">
                                    <i class="bi bi-x-circle me-1"></i> <?= $sb['total_alpa'] ?> Alpa
                                </span>
                            </td>
                            <td class="text-end">
                                <?php if (! empty($binaAlpa)): ?>
                                    <div class="d-inline-flex flex-wrap align-items-center justify-content-end gap-2">
                                        <button type="button" class="btn btn-sm btn-success fw-bold rounded-pill px-3 shadow-sm" onclick="lihatDetailPembinaan(<?= $sidAlpa ?>, '<?= addslashes(esc($sb['nama_siswa'])) ?>', '<?= addslashes(esc($sb['nisn'])) ?>')">
                                            <i class="bi bi-check-circle-fill me-1"></i> Pernah Dibina (<?= count($binaAlpa) ?>x) &middot; Detail
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger fw-bold rounded-pill px-2" title="Tambah Pembinaan Lanjutan" onclick="binaSiswaCepat(<?= $sidAlpa ?>, '<?= addslashes($sb['nama_siswa']) ?>')">
                                            <i class="bi bi-plus-circle me-1"></i> Bina Lagi
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <div class="d-inline-flex flex-wrap align-items-center justify-content-end gap-2">
                                        <span class="badge bg-warning text-dark border border-warning px-2 py-1 rounded-pill">
                                            <i class="bi bi-exclamation-circle me-1"></i> Belum Dibina
                                        </span>
                                        <button type="button" class="btn btn-sm btn-danger fw-bold rounded-pill px-3 shadow-sm" onclick="binaSiswaCepat(<?= $sidAlpa ?>, '<?= addslashes($sb['nama_siswa']) ?>')">
                                            <i class="bi bi-pencil-square me-1"></i> Bina Siswa
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- Riwayat Pembinaan Siswa -->
<div class="card card-custom border-0 mb-4">
    <div class="card-header bg-white border-0 py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <h5 class="fw-bold text-dark mb-0">
                <i class="bi bi-journal-text text-primary me-2"></i>Riwayat Tindakan Pembinaan Kelas
            </h5>
            <?php if (! empty($totalDuplikatPembinaan)): ?>
                <span class="badge bg-warning text-dark rounded-pill px-2 py-1">
                    <i class="bi bi-files me-1"></i><?= (int)$totalDuplikatPembinaan ?> Dobel
                </span>
            <?php endif; ?>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <?php if (! empty($totalDuplikatPembinaan)): ?>
                <form action="<?= site_url('walas/pembinaan/bersihkan-duplikat') ?>" method="POST" class="d-inline" onsubmit="return confirm('Bersihkan <?= (int)$totalDuplikatPembinaan ?> catatan pembinaan dobel di kelas Anda? Sistem akan menyisakan 1 catatan terbaik di tiap kasus (catatan buatan Admin tetap terlindungi).')">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-warning text-dark fw-bold rounded-pill px-3 shadow-sm">
                        <i class="bi bi-stars me-1"></i> Bersihkan Duplikat (<?= (int)$totalDuplikatPembinaan ?>)
                    </button>
                </form>
            <?php endif; ?>
            <a href="<?= site_url('walas/rekap') ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                <i class="bi bi-calendar-check me-1"></i> Rekap Presensi Lengkap
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-custom table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th class="text-center" style="width: 50px;">No</th>
                    <th style="width: 115px;">Tanggal</th>
                    <th style="width: 180px;">Nama Siswa</th>
                    <th style="width: 185px;">Jenis Tindakan</th>
                    <th>Catatan Pembinaan</th>
                    <th class="text-center" style="width: 115px;">Bukti Berkas</th>
                    <th class="text-center" style="width: 110px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($riwayatPembinaan)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-shield-check fs-1 d-block mb-2 text-success"></i>
                            Belum ada riwayat tindakan pembinaan yang dicatat.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($riwayatPembinaan as $idx => $rp): ?>
                        <tr>
                            <td class="text-center fw-semibold text-muted"><?= $idx + 1 ?></td>
                            <td class="text-nowrap fw-semibold"><?= date('d/m/Y', strtotime($rp['tanggal_tindakan'])) ?></td>
                            <td>
                                <div class="fw-bold text-dark"><?= esc($rp['nama_siswa']) ?></div>
                                <small class="text-muted font-monospace"><?= esc($rp['nisn']) ?></small>
                            </td>
                            <td>
                                <span class="badge bg-light text-primary border px-2 py-1">
                                    <?= esc($rp['jenis_tindakan']) ?>
                                </span>
                                <?php if (! empty($rp['is_duplikat'])): ?>
                                    <div class="mt-1">
                                        <span class="badge bg-warning text-dark border border-warning rounded-pill px-2" style="font-size: 0.7rem;">
                                            <i class="bi bi-files me-1"></i>Dobel (<?= (int)$rp['jumlah_grup'] ?>x)
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="small text-secondary"><?= nl2br(esc($rp['catatan_pembinaan'])) ?></div>
                            </td>
                            <td class="text-center">
                                <?php if (! empty($rp['file_bukti'])): ?>
                                    <a href="<?= base_url('uploads/pembinaan/' . $rp['file_bukti']) ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-1" title="Lihat Berkas Bukti">
                                        <i class="bi bi-paperclip me-1"></i> Berkas
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if (! empty($rp['walas_id'])): ?>
                                    <form action="<?= site_url('walas/pembinaan/hapus/' . $rp['id']) ?>" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus catatan pembinaan ini?')">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-1" title="Hapus Catatan Pembinaan">
                                            <i class="bi bi-trash-fill"></i> Hapus
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="badge bg-secondary bg-opacity-25 text-muted rounded-pill px-2 py-1" title="Dicatat oleh Admin / Kesiswaan">
                                        <i class="bi bi-lock-fill me-1"></i>Admin
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Input Tindakan Pembinaan -->
<div class="modal fade" id="modalBinaSiswa" tabindex="-1" aria-labelledby="modalBinaSiswaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <div class="d-flex align-items-center gap-2">
                    <div class="bg-primary text-white rounded-3 p-2">
                        <i class="bi bi-person-check-fill fs-5"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark" id="modalBinaSiswaLabel">Input Tindakan Pembinaan Siswa</h5>
                        <p class="text-muted small mb-0">Catat tindakan pembinaan dan lampirkan bukti berkas fisik/foto.</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            
            <form action="<?= site_url('walas/pembinaan/simpan') ?>" method="POST" enctype="multipart/form-data" onsubmit="const b=this.querySelector('button[type=submit]'); if(b){b.disabled=true; b.innerHTML='<span class=\'spinner-border spinner-border-sm me-1\'></span>Menyimpan...';}">
                <?= csrf_field() ?>
                
                <div class="modal-body py-4">
                    <div class="row g-3">
                        <div class="col-12 col-md-7">
                            <label for="modal_siswa_id" class="form-label fw-semibold small text-secondary">Pilih Siswa Binaan <span class="text-danger">*</span></label>
                            <select class="form-select" id="modal_siswa_id" name="siswa_id" required>
                                <option value="">-- Pilih Siswa --</option>
                                <?php foreach ($daftarSiswa as $s): ?>
                                    <option value="<?= $s['id'] ?>"><?= esc($s['nama_siswa']) ?> (<?= esc($s['nisn']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12 col-md-5">
                            <label for="tanggal_tindakan" class="form-label fw-semibold small text-secondary">Tanggal Tindakan <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="tanggal_tindakan" name="tanggal_tindakan" value="<?= date('Y-m-d') ?>" required>
                        </div>

                        <div class="col-12">
                            <label for="jenis_tindakan" class="form-label fw-semibold small text-secondary">Jenis Tindakan Pembinaan <span class="text-danger">*</span></label>
                            <select class="form-select" id="jenis_tindakan" name="jenis_tindakan" required>
                                <option value="">-- Pilih Jenis Tindakan --</option>
                                <option value="Konseling Khusus Wali Kelas">Konseling Khusus Wali Kelas</option>
                                <option value="Pemanggilan Orang Tua / Wali">Pemanggilan Orang Tua / Wali</option>
                                <option value="Surat Peringatan 1 (SP1)">Surat Peringatan 1 (SP1)</option>
                                <option value="Surat Peringatan 2 (SP2)">Surat Peringatan 2 (SP2)</option>
                                <option value="Kunjungan Rumah (Homevisit)">Kunjungan Rumah (Homevisit)</option>
                                <option value="Pelimpahan ke Guru BK / Konselor">Pelimpahan ke Guru BK / Konselor</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="catatan_pembinaan" class="form-label fw-semibold small text-secondary">Catatan Pembinaan & Hasil Diskusi <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="catatan_pembinaan" name="catatan_pembinaan" rows="4" placeholder="Tuliskan latar belakang masalah, kesepakatan pembinaan, dan komitmen siswa..." required></textarea>
                        </div>

                        <div class="col-12">
                            <label for="file_bukti" class="form-label fw-semibold small text-secondary">Upload Bukti Berkas (Foto / Surat / PDF)</label>
                            <input type="file" class="form-control" id="file_bukti" name="file_bukti" accept=".jpg,.jpeg,.png,.pdf">
                            <div class="form-text small">Format file: JPG, PNG, atau PDF. Ukuran berkas maksimal 2MB.</div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary-custom px-4">
                        <i class="bi bi-save-fill me-1"></i> Simpan Tindakan Pembinaan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Walas Tandai Libur / Acara Khusus -->
<div class="modal fade" id="modalTandaiLibur" tabindex="-1" aria-labelledby="modalTandaiLiburLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-warning bg-opacity-25 border-bottom border-warning py-3">
                <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2" id="modalTandaiLiburLabel">
                    <i class="bi bi-calendar2-check-fill text-warning"></i>
                    Tandai Hari Libur / Acara Non-KBM
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= site_url('walas/tandai-libur') ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="tanggal" id="libur_tanggal" value="">
                
                <div class="modal-body p-4">
                    <div class="alert alert-warning bg-opacity-10 border-0 rounded-3 mb-3 d-flex align-items-start gap-2">
                        <i class="bi bi-info-circle-fill text-warning fs-5 mt-1"></i>
                        <div class="small text-muted">
                            Fitur ini digunakan jika ada kegiatan/libur (misal: <strong>Maulid Nabi, Class Meeting, HUT Sekolah, Hari Libur Bersama</strong>) yang belum tercatat oleh Admin di Kalender Pendidikan. Presensi pada tanggal ini akan dinonaktifkan (bebas absen / otomatis belum diisi) dan notifikasi kelewat akan langsung hilang.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">Tanggal Terpilih</label>
                        <input type="text" class="form-control bg-light fw-bold text-primary" id="libur_tanggal_formatted" readonly>
                    </div>

                    <div class="mb-3">
                        <label for="nama_agenda" class="form-label fw-bold text-dark small">Nama Agenda / Keterangan Libur <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nama_agenda" name="nama_agenda" placeholder="Contoh: Libur Acara Maulid Nabi Muhammad SAW" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">Kategori Kegiatan <span class="text-danger">*</span></label>
                        <div class="d-flex gap-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="tipe" id="tipe_libur" value="libur" checked>
                                <label class="form-check-label small fw-semibold" for="tipe_libur">
                                    <i class="bi bi-calendar-x text-danger me-1"></i> Hari Libur / Bebas KBM
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="tipe" id="tipe_acara" value="acara">
                                <label class="form-check-label small fw-semibold" for="tipe_acara">
                                    <i class="bi bi-trophy text-primary me-1"></i> Acara / Kegiatan Sekolah
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">Cakupan Keterangan</label>
                        <select class="form-select" name="cakupan">
                            <option value="kelas" selected>Hanya Berlaku Untuk Kelas Ini (<?= esc($kelas['nama_kelas'] ?? 'Kelas Saya') ?>)</option>
                            <option value="tingkat">Berlaku Untuk Seluruh Kelas Se-Tingkat</option>
                        </select>
                        <div class="form-text small">Pilih "Hanya Berlaku Untuk Kelas Ini" agar tidak memengaruhi kelas lain, atau se-tingkat jika seluruh angkatan memiliki kegiatan serupa.</div>
                    </div>
                </div>

                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning text-dark fw-bold rounded-pill px-4 shadow-sm">
                        <i class="bi bi-check2-circle me-1"></i> Simpan & Bebaskan Absen
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Detail Riwayat Pembinaan Siswa -->
<div class="modal fade" id="modalDetailPembinaanSiswa" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-2">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-success text-white rounded-3 p-2">
                        <i class="bi bi-journal-check fs-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="detailBinaNamaSiswa">Detail Riwayat Pembinaan</h5>
                        <div class="small text-muted">
                            NISN: <span class="font-monospace fw-semibold" id="detailBinaNisn">-</span> &bull;
                            Total Dibina: <span class="badge bg-success rounded-pill" id="detailBinaTotal">0 Kali</span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body py-3" id="detailBinaListContainer" style="max-height: 450px; overflow-y: auto;">
                <!-- Diisi otomatis via JavaScript -->
            </div>
            <div class="modal-footer border-0 pt-2 d-flex justify-content-between">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-primary-custom rounded-pill px-4 fw-semibold" id="btnTambahBinaLanjutan">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Pembinaan Lanjutan
                </button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    const PEMBINAAN_BY_SISWA = <?= json_encode($pembinaanBySiswa ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function lihatDetailPembinaan(siswaId, namaSiswa, nisn) {
        const list = PEMBINAAN_BY_SISWA[siswaId] || [];
        document.getElementById('detailBinaNamaSiswa').textContent = 'Riwayat Pembinaan: ' + namaSiswa;
        document.getElementById('detailBinaNisn').textContent = nisn || '-';
        document.getElementById('detailBinaTotal').textContent = list.length + ' Kali Dibina';

        const container = document.getElementById('detailBinaListContainer');
        if (list.length === 0) {
            container.innerHTML = '<div class="text-center py-4 text-muted">Belum ada catatan pembinaan untuk siswa ini.</div>';
        } else {
            let html = '<div class="d-flex flex-column gap-3">';
            const csrfName = '<?= csrf_token() ?>';
            const csrfHash = '<?= csrf_hash() ?>';
            const baseHapusUrl = '<?= rtrim(site_url('walas/pembinaan/hapus'), '/') ?>/';

            list.forEach((item, idx) => {
                const berkasBtn = item.file_url
                    ? `<a href="${escapeHtml(item.file_url)}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1">
                           <i class="bi bi-paperclip me-1"></i> Lihat Bukti Berkas
                       </a>`
                    : `<span class="badge bg-light text-muted border">Tanpa Lampiran Berkas</span>`;

                const dobelBadge = item.is_duplikat
                    ? `<span class="badge bg-warning text-dark border border-warning rounded-pill px-2"><i class="bi bi-files me-1"></i>Dobel</span>`
                    : '';

                const hapusBtn = item.can_delete
                    ? `<form action="${baseHapusUrl}${item.id}" method="POST" class="d-inline ms-2" onsubmit="return confirm('Hapus catatan pembinaan ini?')">
                           <input type="hidden" name="${csrfName}" value="${csrfHash}">
                           <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-1" title="Hapus Catatan Ini">
                               <i class="bi bi-trash-fill me-1"></i>Hapus
                           </button>
                       </form>`
                    : `<span class="badge bg-secondary bg-opacity-25 text-muted rounded-pill px-2 py-1 ms-2" title="Dicatat oleh Admin / Kesiswaan"><i class="bi bi-lock-fill me-1"></i>Dicatat Admin</span>`;

                html += `
                    <div class="p-3 rounded-3 border bg-light">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 pb-2 border-bottom">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="badge bg-success rounded-pill">#${idx + 1}</span>
                                <span class="fw-bold text-dark"><i class="bi bi-calendar-event me-1 text-primary"></i>${escapeHtml(item.tanggal_formatted)}</span>
                                <span class="badge bg-primary bg-opacity-15 text-primary border border-primary px-2 py-1">${escapeHtml(item.jenis_tindakan)}</span>
                                ${dobelBadge}
                            </div>
                            <div class="d-flex align-items-center">${berkasBtn}${hapusBtn}</div>
                        </div>
                        <div class="small text-secondary mb-2" style="white-space: pre-line;">${escapeHtml(item.catatan_pembinaan)}</div>
                        <div class="text-end">
                            <small class="text-muted" style="font-size: 0.74rem;"><i class="bi bi-person-badge me-1"></i>Dicatat oleh: <strong>${escapeHtml(item.nama_walas)}</strong></small>
                        </div>
                    </div>
                `;
            });
            html += '</div>';
            container.innerHTML = html;
        }

        const btnLanjut = document.getElementById('btnTambahBinaLanjutan');
        btnLanjut.onclick = function() {
            const modalDetail = bootstrap.Modal.getInstance(document.getElementById('modalDetailPembinaanSiswa'));
            if (modalDetail) modalDetail.hide();
            binaSiswaCepat(siswaId, namaSiswa);
        };

        const modal = new bootstrap.Modal(document.getElementById('modalDetailPembinaanSiswa'));
        modal.show();
    }

    function binaSiswaCepat(siswaId, namaSiswa) {
        var selectSiswa = document.getElementById('modal_siswa_id');
        if (selectSiswa) {
            selectSiswa.value = siswaId;
        }
        var modal = new bootstrap.Modal(document.getElementById('modalBinaSiswa'));
        modal.show();
    }

    function bukaModalTandaiLibur(tanggal, formatted) {
        document.getElementById('libur_tanggal').value = tanggal;
        document.getElementById('libur_tanggal_formatted').value = formatted;
        document.getElementById('nama_agenda').value = '';
        var modal = new bootstrap.Modal(document.getElementById('modalTandaiLibur'));
        modal.show();
    }
</script>
<?= $this->endSection() ?>
