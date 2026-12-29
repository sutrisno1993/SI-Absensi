<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="row align-items-center mb-4">
    <div class="col-12 col-md-7">
        <h3 class="fw-bold text-dark mb-1"><i class="bi bi-award text-primary me-2"></i>Penyematan &amp; Penugasan Jabatan Guru</h3>
        <p class="text-muted small mb-0">
            Sematkan jabatan tambahan (<strong>Wali Kelas</strong>, <strong>Guru Piket</strong>, <strong>Kaprog</strong>, dll.) ke akun guru pada TA
            <strong class="text-primary"><?= esc($taAktif ? $taAktif['kode_ta'] . ' (' . $taAktif['semester'] . ')' : '-') ?></strong>.
            Saat guru login dengan 1 akun, menu jabatan aktif otomatis!
        </p>
    </div>
    <div class="col-12 col-md-5 text-md-end mt-3 mt-md-0">
        <button type="button" class="btn btn-primary-custom rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalPenugasan">
            <i class="bi bi-plus-circle me-1"></i> Sematkan Jabatan Guru
        </button>
    </div>
</div>

<div class="card card-custom border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-custom table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th class="text-center" style="width:55px;">No</th>
                    <th>Nama Guru</th>
                    <th style="width:170px;">Jabatan Disematkan</th>
                    <th>Unit / Kelas / Jurusan</th>
                    <th>Keterangan</th>
                    <th class="text-end" style="width:100px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($list)): ?>
                    <tr><td colspan="6" class="text-center py-5 text-muted">Belum ada data penyematan jabatan guru.</td></tr>
                <?php else: ?>
                    <?php
                        $badgeMap = [
                            'walas'      => ['Wali Kelas', 'bg-success'],
                            'guru_piket' => ['Guru Piket', 'bg-warning text-dark'],
                            'kaprog'     => ['Kepala Program', 'bg-info text-dark'],
                            'bk'         => ['Guru BK', 'bg-primary'],
                            'kurikulum'  => ['Waka Kurikulum', 'bg-secondary'],
                            'kepsek'     => ['Kepala Sekolah', 'bg-danger'],
                        ];
                    ?>
                    <?php foreach ($list as $i => $row): ?>
                        <?php $b = $badgeMap[$row['jenis_penugasan']] ?? [$row['jenis_penugasan'], 'bg-secondary']; ?>
                        <tr>
                            <td class="text-center text-muted fw-semibold"><?= $i + 1 ?></td>
                            <td>
                                <div class="fw-bold text-dark"><?= esc($row['nama_guru']) ?></div>
                                <small class="text-muted font-monospace"><?= esc($row['nip'] ?: '-') ?></small>
                            </td>
                            <td><span class="badge <?= $b[1] ?> rounded-pill px-3 py-1"><?= esc($b[0]) ?></span></td>
                            <td>
                                <?php if (! empty($row['nama_kelas'])): ?>
                                    <span class="badge bg-primary bg-opacity-15 text-primary border border-primary">Kelas <?= esc($row['nama_kelas']) ?></span>
                                <?php elseif (! empty($row['kode_jurusan'])): ?>
                                    <span class="badge bg-info bg-opacity-15 text-info border border-info">Jurusan <?= esc($row['kode_jurusan']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted small">Lingkup Sekolah</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted"><?= esc($row['keterangan'] ?: '-') ?></td>
                            <td class="text-end">
                                <a href="<?= site_url('admin/penugasan-guru/hapus/' . $row['id']) ?>" class="btn btn-sm btn-outline-danger rounded-pill px-2" onclick="return confirm('Cabut penyematan jabatan ini?')">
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

<!-- Modal Sematkan Jabatan -->
<div class="modal fade" id="modalPenugasan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-dark">Sematkan Jabatan ke Guru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= site_url('admin/penugasan-guru/simpan') ?>" method="POST">
                <?= csrf_field() ?>
                <div class="modal-body py-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Pilih Guru <span class="text-danger">*</span></label>
                        <select class="form-select" name="guru_id" required>
                            <option value="">-- Pilih Guru --</option>
                            <?php foreach ($guruList as $g): ?>
                                <option value="<?= $g['id'] ?>"><?= esc($g['nama_guru']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Jenis Penugasan / Jabatan <span class="text-danger">*</span></label>
                        <select class="form-select" name="jenis_penugasan" id="selectJenisPenugasan" required onchange="toggleUnitPenugasan(this.value)">
                            <option value="walas">Wali Kelas</option>
                            <option value="guru_piket">Guru Piket</option>
                            <option value="kaprog">Kepala Program (Kaprog)</option>
                            <option value="bk">Guru BK</option>
                            <option value="kurikulum">Waka Kurikulum</option>
                            <option value="kepsek">Kepala Sekolah</option>
                        </select>
                    </div>
                    <div class="mb-3" id="groupKelasPenugasan">
                        <label class="form-label small fw-semibold text-secondary">Kelas Binaan (Khusus Wali Kelas) <span class="text-danger">*</span></label>
                        <select class="form-select" name="kelas_id">
                            <option value="">-- Pilih Kelas --</option>
                            <?php foreach ($kelasList as $k): ?>
                                <option value="<?= $k['id'] ?>"><?= esc($k['nama_kelas']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3 d-none" id="groupJurusanPenugasan">
                        <label class="form-label small fw-semibold text-secondary">Jurusan (Khusus Kaprog)</label>
                        <select class="form-select" name="jurusan_id">
                            <option value="">-- Pilih Jurusan --</option>
                            <?php foreach ($jurusanList as $j): ?>
                                <option value="<?= $j['id'] ?>"><?= esc($j['kode_jurusan']) ?> - <?= esc($j['nama_jurusan']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold text-secondary">Catatan / SK Tugas (Opsional)</label>
                        <input type="text" class="form-control" name="keterangan" placeholder="Contoh: SK Kepala Sekolah No. 012/2026">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary-custom rounded-pill px-4 fw-semibold">Simpan Penyematan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function toggleUnitPenugasan(jenis) {
    document.getElementById('groupKelasPenugasan').classList.toggle('d-none', jenis !== 'walas');
    document.getElementById('groupJurusanPenugasan').classList.toggle('d-none', jenis !== 'kaprog');
}
</script>
<?= $this->endSection() ?>
