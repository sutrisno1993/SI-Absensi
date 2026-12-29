<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="row align-items-center mb-4">
    <div class="col-12 col-md-7">
        <h3 class="fw-bold text-dark mb-1"><i class="bi bi-diagram-3 text-primary me-2"></i>Master Jurusan / Kompetensi Keahlian</h3>
        <p class="text-muted small mb-0">Daftar program keahlian sekolah beserta Kepala Program (Kaprog) dan jumlah rombel terhubung.</p>
    </div>
    <div class="col-12 col-md-5 text-md-end mt-3 mt-md-0">
        <button type="button" class="btn btn-primary-custom rounded-pill px-4 shadow-sm" onclick="bukaModalJurusan()">
            <i class="bi bi-plus-circle me-1"></i> Tambah Jurusan
        </button>
    </div>
</div>

<div class="card card-custom border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-custom table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th class="text-center" style="width:55px;">No</th>
                    <th style="width:120px;">Kode</th>
                    <th>Nama Jurusan / Kompetensi Keahlian</th>
                    <th>Kepala Program (Kaprog)</th>
                    <th class="text-center" style="width:120px;">Total Rombel</th>
                    <th class="text-center" style="width:110px;">Status</th>
                    <th class="text-end" style="width:140px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($list)): ?>
                    <tr><td colspan="7" class="text-center py-5 text-muted">Belum ada data jurusan.</td></tr>
                <?php else: ?>
                    <?php foreach ($list as $i => $row): ?>
                        <tr>
                            <td class="text-center text-muted fw-semibold"><?= $i + 1 ?></td>
                            <td><span class="badge bg-primary bg-opacity-15 text-primary border border-primary font-monospace px-2 py-1"><?= esc($row['kode_jurusan']) ?></span></td>
                            <td class="fw-bold text-dark"><?= esc($row['nama_jurusan']) ?></td>
                            <td><?= esc($row['nama_kaprog'] ?? '-') ?></td>
                            <td class="text-center"><span class="badge bg-light text-dark border rounded-pill px-3"><?= (int)$row['total_kelas'] ?> Kelas</span></td>
                            <td class="text-center">
                                <span class="badge <?= $row['status'] === 'Aktif' ? 'bg-success' : 'bg-secondary' ?> rounded-pill px-3"><?= esc($row['status']) ?></span>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2"
                                    onclick='editJurusan(<?= json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <a href="<?= site_url('admin/jurusan/hapus/' . $row['id']) ?>" class="btn btn-sm btn-outline-danger rounded-pill px-2" onclick="return confirm('Hapus jurusan ini?')">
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

<!-- Modal Form Jurusan -->
<div class="modal fade" id="modalJurusan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-dark" id="modalJurusanTitle">Tambah Jurusan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= site_url('admin/jurusan/simpan') ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="jur_id">
                <div class="modal-body py-4">
                    <div class="row g-3">
                        <div class="col-4">
                            <label class="form-label small fw-semibold text-secondary">Kode <span class="text-danger">*</span></label>
                            <input type="text" class="form-control text-uppercase" name="kode_jurusan" id="jur_kode" required placeholder="TKJ">
                        </div>
                        <div class="col-8">
                            <label class="form-label small fw-semibold text-secondary">Status</label>
                            <select class="form-select" name="status" id="jur_status">
                                <option value="Aktif">Aktif</option>
                                <option value="Nonaktif">Nonaktif</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-secondary">Nama Jurusan <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nama_jurusan" id="jur_nama" required placeholder="Teknik Komputer dan Jaringan (TJKT)">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-secondary">Kepala Program (Kaprog)</label>
                            <select class="form-select" name="kaprog_guru_id" id="jur_kaprog">
                                <option value="">-- Opsional / Belum Ditentukan --</option>
                                <?php foreach ($guruList as $g): ?>
                                    <option value="<?= $g['id'] ?>"><?= esc($g['nama_guru']) ?></option>
                                <?php endforeach; ?>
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
function bukaModalJurusan() {
    document.getElementById('modalJurusanTitle').textContent = 'Tambah Jurusan';
    document.getElementById('jur_id').value = '';
    document.getElementById('jur_kode').value = '';
    document.getElementById('jur_nama').value = '';
    document.getElementById('jur_kaprog').value = '';
    document.getElementById('jur_status').value = 'Aktif';
    new bootstrap.Modal(document.getElementById('modalJurusan')).show();
}
function editJurusan(row) {
    document.getElementById('modalJurusanTitle').textContent = 'Edit Jurusan';
    document.getElementById('jur_id').value = row.id;
    document.getElementById('jur_kode').value = row.kode_jurusan;
    document.getElementById('jur_nama').value = row.nama_jurusan;
    document.getElementById('jur_kaprog').value = row.kaprog_guru_id || '';
    document.getElementById('jur_status').value = row.status || 'Aktif';
    new bootstrap.Modal(document.getElementById('modalJurusan')).show();
}
</script>
<?= $this->endSection() ?>
