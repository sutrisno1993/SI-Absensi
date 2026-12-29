<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="row align-items-center mb-4">
    <div class="col-12 col-md-7">
        <h3 class="fw-bold text-dark mb-1"><i class="bi bi-calendar3 text-primary me-2"></i>Master Tahun Ajaran &amp; Semester</h3>
        <p class="text-muted small mb-0">Kelola periode tahun ajaran dan semester aktif sebagai fondasi rombel, plotting mengajar, dan penilaian LMS.</p>
    </div>
    <div class="col-12 col-md-5 text-md-end mt-3 mt-md-0">
        <button type="button" class="btn btn-primary-custom rounded-pill px-4 shadow-sm" onclick="bukaModalTa()">
            <i class="bi bi-plus-circle me-1"></i> Tambah Tahun Ajaran
        </button>
    </div>
</div>

<div class="card card-custom border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-custom table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th class="text-center" style="width:55px;">No</th>
                    <th>Tahun Ajaran</th>
                    <th>Semester</th>
                    <th>Periode Tanggal</th>
                    <th class="text-center">Status</th>
                    <th class="text-end" style="width:220px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($list)): ?>
                    <tr><td colspan="6" class="text-center py-5 text-muted">Belum ada data Tahun Ajaran.</td></tr>
                <?php else: ?>
                    <?php foreach ($list as $i => $row): ?>
                        <tr>
                            <td class="text-center text-muted fw-semibold"><?= $i + 1 ?></td>
                            <td class="fw-bold text-dark"><?= esc($row['kode_ta']) ?></td>
                            <td>
                                <span class="badge <?= $row['semester'] === 'Ganjil' ? 'bg-info bg-opacity-15 text-info border border-info' : 'bg-warning bg-opacity-15 text-warning border border-warning' ?> rounded-pill px-3">
                                    <?= esc($row['semester']) ?>
                                </span>
                            </td>
                            <td class="small text-muted">
                                <?= $row['tanggal_mulai'] ? date('d/m/Y', strtotime($row['tanggal_mulai'])) : '-' ?>
                                s/d
                                <?= $row['tanggal_selesai'] ? date('d/m/Y', strtotime($row['tanggal_selesai'])) : '-' ?>
                            </td>
                            <td class="text-center">
                                <?php if ((int)$row['is_active'] === 1): ?>
                                    <span class="badge bg-success rounded-pill px-3 py-1"><i class="bi bi-check-circle-fill me-1"></i> AKTIF</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary bg-opacity-25 text-muted rounded-pill px-3 py-1">Tidak Aktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if ((int)$row['is_active'] !== 1): ?>
                                    <form action="<?= site_url('admin/tahun-ajaran/aktifkan/' . $row['id']) ?>" method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-3">Aktifkan</button>
                                    </form>
                                <?php endif; ?>
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2"
                                    onclick='editTa(<?= json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <?php if ((int)$row['is_active'] !== 1): ?>
                                    <a href="<?= site_url('admin/tahun-ajaran/hapus/' . $row['id']) ?>" class="btn btn-sm btn-outline-danger rounded-pill px-2" onclick="return confirm('Hapus tahun ajaran ini?')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Form Tahun Ajaran -->
<div class="modal fade" id="modalTa" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-dark" id="modalTaTitle">Tambah Tahun Ajaran</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= site_url('admin/tahun-ajaran/simpan') ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="ta_id">
                <div class="modal-body py-4">
                    <div class="row g-3">
                        <div class="col-7">
                            <label class="form-label small fw-semibold text-secondary">Kode Tahun Ajaran <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="kode_ta" id="ta_kode" required placeholder="2026/2027">
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-semibold text-secondary">Semester <span class="text-danger">*</span></label>
                            <select class="form-select" name="semester" id="ta_semester" required>
                                <option value="Ganjil">Ganjil</option>
                                <option value="Genap">Genap</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-secondary">Tanggal Mulai</label>
                            <input type="date" class="form-control" name="tanggal_mulai" id="ta_mulai">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-secondary">Tanggal Selesai</label>
                            <input type="date" class="form-control" name="tanggal_selesai" id="ta_selesai">
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="ta_active">
                                <label class="form-check-label small" for="ta_active">Jadikan Tahun Ajaran &amp; Semester Aktif Sekarang</label>
                            </div>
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
function bukaModalTa() {
    document.getElementById('modalTaTitle').textContent = 'Tambah Tahun Ajaran';
    document.getElementById('ta_id').value = '';
    document.getElementById('ta_kode').value = '';
    document.getElementById('ta_semester').value = 'Ganjil';
    document.getElementById('ta_mulai').value = '';
    document.getElementById('ta_selesai').value = '';
    document.getElementById('ta_active').checked = false;
    new bootstrap.Modal(document.getElementById('modalTa')).show();
}
function editTa(row) {
    document.getElementById('modalTaTitle').textContent = 'Edit Tahun Ajaran';
    document.getElementById('ta_id').value = row.id;
    document.getElementById('ta_kode').value = row.kode_ta;
    document.getElementById('ta_semester').value = row.semester;
    document.getElementById('ta_mulai').value = row.tanggal_mulai || '';
    document.getElementById('ta_selesai').value = row.tanggal_selesai || '';
    document.getElementById('ta_active').checked = (parseInt(row.is_active) === 1);
    new bootstrap.Modal(document.getElementById('modalTa')).show();
}
</script>
<?= $this->endSection() ?>
