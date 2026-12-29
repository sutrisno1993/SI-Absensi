<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="row align-items-center mb-4">
    <div class="col-12 col-md-7">
        <h3 class="fw-bold text-dark mb-1"><i class="bi bi-grid-1x2 text-primary me-2"></i>Plotting Guru Mengajar (Otomatis JP Fixed)</h3>
        <p class="text-muted small mb-0">
            TA Aktif: <strong class="text-primary"><?= esc($taAktif ? $taAktif['kode_ta'] . ' (' . $taAktif['semester'] . ')' : '-') ?></strong>.
            Cukup pilih <strong>Guru Pengampu</strong> untuk tiap mapel di kelas — jumlah JP/minggu otomatis mengikuti <em>Struktur Mapel Kelas</em> (tidak perlu input jam lagi).
        </p>
    </div>
    <div class="col-12 col-md-5 text-md-end mt-3 mt-md-0">
        <a href="<?= site_url('admin/struktur-mapel') ?>" class="btn btn-outline-primary rounded-pill px-4 shadow-sm">
            <i class="bi bi-list-columns-reverse me-1"></i> Atur Struktur Mapel &amp; JP Kelas
        </a>
    </div>
</div>

<!-- Statistik Ringkas Plotting -->
<div class="row g-3 mb-4">
    <div class="col-4">
        <div class="card card-custom border-0 p-3 shadow-sm">
            <div class="small text-muted fw-semibold">Total Slot Mapel-Kelas</div>
            <div class="fs-4 fw-bold text-dark"><?= (int)$totalSlot ?> Slot</div>
        </div>
    </div>
    <div class="col-4">
        <div class="card card-custom border-0 p-3 shadow-sm">
            <div class="small text-muted fw-semibold">Sudah Ada Guru</div>
            <div class="fs-4 fw-bold text-success"><?= (int)$slotTerisi ?> Slot</div>
        </div>
    </div>
    <div class="col-4">
        <div class="card card-custom border-0 p-3 shadow-sm">
            <div class="small text-muted fw-semibold">Belum Ada Guru</div>
            <div class="fs-4 fw-bold text-warning"><?= (int)$slotKosong ?> Slot</div>
        </div>
    </div>
</div>

<!-- Filter Cepat -->
<div class="card card-custom border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <form method="GET" action="<?= site_url('admin/plotting') ?>" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold text-secondary mb-1">Filter Kelas</label>
                <select name="kelas_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">-- Semua Kelas --</option>
                    <?php foreach ($kelasList as $k): ?>
                        <option value="<?= $k['id'] ?>" <?= (int)$filterKelas === (int)$k['id'] ? 'selected' : '' ?>><?= esc($k['nama_kelas']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold text-secondary mb-1">Filter Guru Pengampu</label>
                <select name="guru_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">-- Semua Guru --</option>
                    <?php foreach ($guruList as $g): ?>
                        <option value="<?= $g['id'] ?>" <?= (int)$filterGuru === (int)$g['id'] ? 'selected' : '' ?>><?= esc($g['nama_guru']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <a href="<?= site_url('admin/plotting') ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Reset Filter</a>
            </div>
        </form>
    </div>
</div>

<div class="row g-4">
    <!-- Tabel Utama Plotting (Tinggal Pilih Guru per Slot Mapel Kelas) -->
    <div class="col-12 col-xl-8">
        <div class="card card-custom border-0 shadow-sm">
            <form action="<?= site_url('admin/plotting/simpan-batch') ?>" method="POST">
                <?= csrf_field() ?>
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0"><i class="bi bi-person-lines-fill text-primary me-2"></i>Penugasan Guru per Mapel Kelas</h5>
                    <?php if (! empty($slotList)): ?>
                        <button type="submit" class="btn btn-sm btn-primary-custom rounded-pill px-4 fw-semibold shadow-sm">
                            <i class="bi bi-save me-1"></i> Simpan Semua Plotting
                        </button>
                    <?php endif; ?>
                </div>
                <div class="table-responsive">
                    <table class="table table-custom table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="text-center" style="width:45px;">No</th>
                                <th style="width:120px;">Kelas</th>
                                <th>Mata Pelajaran</th>
                                <th class="text-center" style="width:95px;">JP Fixed</th>
                                <th style="width:270px;">Guru Pengampu</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($slotList)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted">
                                        <i class="bi bi-exclamation-circle fs-1 d-block mb-2 text-warning"></i>
                                        Belum ada daftar mapel pada struktur kelas.<br>
                                        Silakan isi dulu di menu <a href="<?= site_url('admin/struktur-mapel') ?>" class="fw-bold">Struktur Mapel &amp; JP Kelas</a>.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($slotList as $i => $row): ?>
                                    <tr>
                                        <td class="text-center text-muted fw-semibold"><?= $i + 1 ?></td>
                                        <td><span class="badge bg-primary bg-opacity-15 text-primary border border-primary px-2 py-1"><?= esc($row['nama_kelas']) ?></span></td>
                                        <td>
                                            <div class="fw-bold text-dark"><?= esc($row['nama_mapel']) ?></div>
                                            <small class="text-muted"><?= esc($row['kategori'] ?: 'Umum') ?></small>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-info bg-opacity-15 text-info border border-info rounded-pill px-2 py-1 fw-bold">
                                                <?= (int)$row['jp_per_minggu'] ?> JP
                                            </span>
                                        </td>
                                        <td>
                                            <select name="assign[<?= $row['id'] ?>]" class="form-select form-select-sm <?= empty($row['guru_id']) ? 'border-warning' : 'border-success' ?>">
                                                <option value="0">-- Belum Ditugaskan --</option>
                                                <?php foreach ($guruList as $g): ?>
                                                    <option value="<?= $g['id'] ?>" <?= (int)$row['guru_id'] === (int)$g['id'] ? 'selected' : '' ?>>
                                                        <?= esc($g['nama_guru']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (! empty($slotList)): ?>
                    <div class="card-footer bg-white border-0 py-3 text-end">
                        <button type="submit" class="btn btn-primary-custom rounded-pill px-4 fw-semibold shadow-sm">
                            <i class="bi bi-save me-1"></i> Simpan Semua Plotting
                        </button>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Panel Kanan: Rekap Total Beban JP Mengajar Otomatis per Guru -->
    <div class="col-12 col-xl-4">
        <div class="card card-custom border-0 shadow-sm">
            <div class="card-header bg-white border-0 py-3">
                <h6 class="fw-bold text-dark mb-0"><i class="bi bi-clock-history text-success me-2"></i>Rekap Beban JP Mengajar Guru</h6>
                <small class="text-muted">Otomatis dijumlahkan dari JP Fixed tiap kelas</small>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-3">Nama Guru</th>
                            <th class="text-center">Kelas/Mapel</th>
                            <th class="text-end pe-3">Total JP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rekapJpGuru)): ?>
                            <tr><td colspan="3" class="text-center py-4 text-muted small">Belum ada guru yang di-plotting.</td></tr>
                        <?php else: ?>
                            <?php foreach ($rekapJpGuru as $rg): ?>
                                <tr>
                                    <td class="ps-3 small fw-semibold text-dark"><?= esc($rg['nama_guru']) ?></td>
                                    <td class="text-center small text-muted"><?= (int)$rg['total_slot'] ?> slot</td>
                                    <td class="text-end pe-3">
                                        <span class="badge bg-success rounded-pill px-2 py-1"><?= (int)$rg['total_jp'] ?> JP</span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
