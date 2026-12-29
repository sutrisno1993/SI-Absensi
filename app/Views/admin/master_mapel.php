<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="row align-items-center mb-4">
    <div class="col-12 col-md-7">
        <h3 class="fw-bold text-dark mb-1"><i class="bi bi-book text-primary me-2"></i>Master Mata Pelajaran</h3>
        <p class="text-muted small mb-0">Kelola daftar mata pelajaran Umum &amp; Kejuruan (Produktif) beserta Fase (E/F) dan KKTP/KKM.</p>
    </div>
    <div class="col-12 col-md-5 text-md-end mt-3 mt-md-0">
        <button type="button" class="btn btn-primary-custom rounded-pill px-4 shadow-sm" onclick="bukaModalMapel()">
            <i class="bi bi-plus-circle me-1"></i> Tambah Mapel
        </button>
    </div>
</div>

<div class="card card-custom border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-custom table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th class="text-center" style="width:50px;">No</th>
                    <th style="width:110px;">Kode</th>
                    <th>Nama Mata Pelajaran</th>
                    <th>Kelompok</th>
                    <th>Jurusan</th>
                    <th class="text-center">Tingkat / Fase</th>
                    <th class="text-center">KKM</th>
                    <th class="text-center">Status</th>
                    <th class="text-end" style="width:120px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($list)): ?>
                    <tr><td colspan="9" class="text-center py-5 text-muted">Belum ada data mata pelajaran.</td></tr>
                <?php else: ?>
                    <?php foreach ($list as $i => $row): ?>
                        <tr>
                            <td class="text-center text-muted fw-semibold"><?= $i + 1 ?></td>
                            <td><span class="badge bg-light text-dark border font-monospace"><?= esc($row['kode_mapel'] ?: '-') ?></span></td>
                            <td class="fw-bold text-dark"><?= esc($row['nama_mapel']) ?></td>
                            <td><span class="badge bg-info bg-opacity-15 text-info border border-info rounded-pill px-2"><?= esc($row['kategori'] ?: 'Umum') ?></span></td>
                            <td class="small"><?= esc($row['kode_jurusan'] ? $row['kode_jurusan'] . ' - ' . $row['nama_jurusan'] : 'Semua Jurusan (Umum)') ?></td>
                            <td class="text-center small">
                                <span class="badge bg-light text-dark border"><?= esc($row['tingkat'] ?? 'Semua') ?></span>
                                <span class="badge bg-primary bg-opacity-15 text-primary border border-primary">Fase <?= esc($row['fase'] ?? 'Semua') ?></span>
                            </td>
                            <td class="text-center fw-bold"><?= (int)($row['kkm'] ?? 75) ?></td>
                            <td class="text-center">
                                <span class="badge <?= ($row['status'] ?? 'Aktif') === 'Aktif' ? 'bg-success' : 'bg-secondary' ?> rounded-pill px-2"><?= esc($row['status'] ?? 'Aktif') ?></span>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2"
                                    onclick='editMapel(<?= json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <a href="<?= site_url('admin/mapel/hapus/' . $row['id']) ?>" class="btn btn-sm btn-outline-danger rounded-pill px-2" onclick="return confirm('Hapus mata pelajaran ini?')">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Form Mapel -->
<div class="modal fade" id="modalMapel" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-dark" id="modalMapelTitle">Tambah Mata Pelajaran</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= site_url('admin/mapel/simpan') ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="mp_id">
                <div class="modal-body py-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-secondary">Kode Mapel</label>
                            <input type="text" class="form-control text-uppercase" name="kode_mapel" id="mp_kode" placeholder="AIJ-XI">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold text-secondary">Nama Mata Pelajaran <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nama_mapel" id="mp_nama" required placeholder="Administrasi Infrastruktur Jaringan">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Kelompok Mapel</label>
                            <select class="form-select" name="kategori" id="mp_kategori">
                                <option value="Umum">Umum</option>
                                <option value="Kejuruan">Kejuruan / Produktif</option>
                                <option value="Muatan Lokal">Muatan Lokal</option>
                                <option value="P5">Projek Penguatan Profil Pelajar Pancasila (P5)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Khusus Jurusan (Opsional)</label>
                            <select class="form-select" name="jurusan_id" id="mp_jurusan">
                                <option value="">-- Semua Jurusan (Mapel Umum) --</option>
                                <?php foreach ($jurusanList as $j): ?>
                                    <option value="<?= $j['id'] ?>"><?= esc($j['kode_jurusan']) ?> - <?= esc($j['nama_jurusan']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold text-secondary">Tingkat</label>
                            <select class="form-select" name="tingkat" id="mp_tingkat">
                                <option value="Semua">Semua</option>
                                <option value="X">X</option>
                                <option value="XI">XI</option>
                                <option value="XII">XII</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold text-secondary">Fase</label>
                            <select class="form-select" name="fase" id="mp_fase">
                                <option value="Semua">Semua</option>
                                <option value="E">Fase E (X)</option>
                                <option value="F">Fase F (XI-XII)</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold text-secondary">KKM / KKTP</label>
                            <input type="number" class="form-control" name="kkm" id="mp_kkm" value="75" min="0" max="100">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold text-secondary">Status</label>
                            <select class="form-select" name="status" id="mp_status">
                                <option value="Aktif">Aktif</option>
                                <option value="Nonaktif">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary-custom rounded-pill px-4 fw-semibold">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function bukaModalMapel() {
    document.getElementById('modalMapelTitle').textContent = 'Tambah Mata Pelajaran';
    document.getElementById('mp_id').value = '';
    document.getElementById('mp_kode').value = '';
    document.getElementById('mp_nama').value = '';
    document.getElementById('mp_kategori').value = 'Umum';
    document.getElementById('mp_jurusan').value = '';
    document.getElementById('mp_tingkat').value = 'Semua';
    document.getElementById('mp_fase').value = 'Semua';
    document.getElementById('mp_kkm').value = 75;
    document.getElementById('mp_status').value = 'Aktif';
    new bootstrap.Modal(document.getElementById('modalMapel')).show();
}
function editMapel(row) {
    document.getElementById('modalMapelTitle').textContent = 'Edit Mata Pelajaran';
    document.getElementById('mp_id').value = row.id;
    document.getElementById('mp_kode').value = row.kode_mapel || '';
    document.getElementById('mp_nama').value = row.nama_mapel;
    document.getElementById('mp_kategori').value = row.kategori || 'Umum';
    document.getElementById('mp_jurusan').value = row.jurusan_id || '';
    document.getElementById('mp_tingkat').value = row.tingkat || 'Semua';
    document.getElementById('mp_fase').value = row.fase || 'Semua';
    document.getElementById('mp_kkm').value = row.kkm || 75;
    document.getElementById('mp_status').value = row.status || 'Aktif';
    new bootstrap.Modal(document.getElementById('modalMapel')).show();
}
</script>
<?= $this->endSection() ?>
