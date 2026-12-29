<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="row align-items-center mb-4">
    <div class="col-12 col-md-7">
        <h3 class="fw-bold text-dark mb-1"><i class="bi bi-list-columns-reverse text-primary me-2"></i>Struktur Mapel &amp; JP Fixed per Kelas</h3>
        <p class="text-muted small mb-0">
            Tentukan daftar mata pelajaran dan jumlah <strong>JP/Minggu tetap (fixed)</strong> untuk setiap kelas pada TA
            <strong class="text-primary"><?= esc($taAktif ? $taAktif['kode_ta'] . ' (' . $taAktif['semester'] . ')' : '-') ?></strong>.
            Saat plotting guru nanti, jumlah JP otomatis mengikuti aturan ini.
        </p>
    </div>
    <div class="col-12 col-md-5 text-md-end mt-3 mt-md-0 d-flex flex-wrap justify-content-md-end gap-2">
        <a href="<?= site_url('admin/plotting') ?>" class="btn btn-outline-success rounded-pill px-3 shadow-sm">
            <i class="bi bi-grid-1x2 me-1"></i> Lanjut ke Plotting Guru &rarr;
        </a>
        <button type="button" class="btn btn-primary-custom rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambahStruktur">
            <i class="bi bi-plus-circle me-1"></i> Tambah Mapel ke Kelas
        </button>
    </div>
</div>

<!-- Filter Kelas -->
<div class="card card-custom border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <form method="GET" action="<?= site_url('admin/struktur-mapel') ?>" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold text-secondary mb-1">Filter Kelas / Rombel</label>
                <select name="kelas_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">-- Tampilkan Semua Kelas --</option>
                    <?php foreach ($kelasList as $k): ?>
                        <option value="<?= $k['id'] ?>" <?= (int)$filterKelas === (int)$k['id'] ? 'selected' : '' ?>><?= esc($k['nama_kelas']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-7 d-flex flex-wrap align-items-center gap-2">
                <?php if ($filterKelas): ?>
                    <a href="<?= site_url('admin/struktur-mapel') ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Reset Filter</a>
                <?php endif; ?>
                <?php if (! empty($rekapKelas)): ?>
                    <div class="ms-md-auto d-flex flex-wrap gap-1">
                        <?php foreach (array_slice($rekapKelas, 0, 5, true) as $kName => $rk): ?>
                            <span class="badge bg-light text-dark border rounded-pill px-2 py-1 small">
                                <?= esc($kName) ?>: <strong><?= $rk['jml_mapel'] ?> Mapel · <?= $rk['total_jp'] ?> JP</strong>
                            </span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card card-custom border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-custom table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th class="text-center" style="width:55px;">No</th>
                    <th style="width:140px;">Kelas</th>
                    <th>Mata Pelajaran</th>
                    <th style="width:180px;">JP / Minggu (Fixed)</th>
                    <th>Guru Pengampu Saat Ini</th>
                    <th class="text-end" style="width:90px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($list)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-journal-plus fs-1 d-block mb-2"></i>
                            Belum ada struktur mapel kelas. Klik <strong>"Tambah Mapel ke Kelas"</strong> untuk mengatur daftar mapel &amp; JP fixed per kelas.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($list as $i => $row): ?>
                        <tr>
                            <td class="text-center text-muted fw-semibold"><?= $i + 1 ?></td>
                            <td><span class="badge bg-primary bg-opacity-15 text-primary border border-primary px-2 py-1"><?= esc($row['nama_kelas']) ?></span></td>
                            <td>
                                <div class="fw-bold text-dark"><?= esc($row['nama_mapel']) ?></div>
                                <small class="text-muted"><?= esc($row['kode_mapel'] ?: '-') ?> · <?= esc($row['kategori'] ?: 'Umum') ?></small>
                            </td>
                            <td>
                                <form action="<?= site_url('admin/struktur-mapel/update-jp/' . $row['id']) ?>" method="POST" class="d-flex align-items-center gap-1">
                                    <?= csrf_field() ?>
                                    <input type="number" name="jp_per_minggu" value="<?= (int)$row['jp_per_minggu'] ?>" min="1" max="40" class="form-control form-control-sm text-center fw-bold" style="width:70px;">
                                    <span class="small text-muted">JP</span>
                                    <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-2 py-0" title="Simpan Perubahan JP">
                                        <i class="bi bi-check2"></i>
                                    </button>
                                </form>
                            </td>
                            <td>
                                <?php if (! empty($row['nama_guru'])): ?>
                                    <span class="badge bg-success bg-opacity-15 text-success border border-success rounded-pill px-3 py-1">
                                        <i class="bi bi-person-check-fill me-1"></i> <?= esc($row['nama_guru']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-warning bg-opacity-15 text-warning border border-warning rounded-pill px-3 py-1">
                                        Belum Ada Guru
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="<?= site_url('admin/struktur-mapel/hapus/' . $row['id']) ?>" class="btn btn-sm btn-outline-danger rounded-pill px-2" onclick="return confirm('Hapus mapel ini dari struktur kelas? Plotting guru pada slot ini juga akan dihapus.')">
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

<!-- Modal Tambah Mapel ke Struktur Kelas (Bisa Multi-Kelas) -->
<div class="modal fade" id="modalTambahStruktur" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-dark">Tambah Mapel &amp; JP Fixed ke Kelas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= site_url('admin/struktur-mapel/simpan') ?>" method="POST">
                <?= csrf_field() ?>
                <div class="modal-body py-4">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold text-secondary">Pilih Mata Pelajaran <span class="text-danger">*</span></label>
                            <select class="form-select" name="mapel_id" required>
                                <option value="">-- Pilih Mata Pelajaran --</option>
                                <?php foreach ($mapelList as $m): ?>
                                    <option value="<?= $m['id'] ?>"><?= esc($m['nama_mapel']) ?> <?= $m['kode_mapel'] ? '(' . esc($m['kode_mapel']) . ')' : '' ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-secondary">JP / Minggu (Fixed) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control fw-bold" name="jp_per_minggu" value="4" min="1" max="40" required>
                        </div>
                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label small fw-semibold text-secondary mb-0">Terapkan ke Kelas (Bisa Centang Banyak) <span class="text-danger">*</span></label>
                                <button type="button" class="btn btn-xs btn-link text-decoration-none p-0" onclick="toggleSemuaKelas()">Pilih / Batal Semua</button>
                            </div>
                            <div class="border rounded-3 p-3" style="max-height: 230px; overflow-y: auto;">
                                <div class="row g-2">
                                    <?php foreach ($kelasList as $k): ?>
                                        <div class="col-6 col-md-4">
                                            <div class="form-check">
                                                <input class="form-check-input chk-kelas-struktur" type="checkbox" name="kelas_ids[]" value="<?= $k['id'] ?>" id="strKelas<?= $k['id'] ?>" <?= (int)$filterKelas === (int)$k['id'] ? 'checked' : '' ?>>
                                                <label class="form-check-label small" for="strKelas<?= $k['id'] ?>"><?= esc($k['nama_kelas']) ?></label>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <small class="text-muted">Tips: Untuk mapel umum (misal Bahasa Indonesia 4 JP), Anda bisa mencentang seluruh kelas X sekaligus dalam 1 klik.</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary-custom rounded-pill px-4 fw-semibold">Simpan Struktur Mapel</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function toggleSemuaKelas() {
    const boxes = document.querySelectorAll('.chk-kelas-struktur');
    const allChecked = Array.from(boxes).every(b => b.checked);
    boxes.forEach(b => b.checked = !allChecked);
}
</script>
<?= $this->endSection() ?>
