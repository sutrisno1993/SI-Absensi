<?php

namespace App\Controllers;

use App\Models\TahunAjaranModel;
use App\Models\JurusanModel;
use App\Models\MapelModel;
use App\Models\GuruModel;
use App\Models\KelasModel;
use App\Models\GuruKelasMapelModel;
use App\Models\GuruPenugasanModel;
use App\Models\KelasMapelModel;

class MasterLmsController extends BaseController
{
    protected $taModel;
    protected $jurusanModel;
    protected $mapelModel;
    protected $guruModel;
    protected $kelasModel;
    protected $plottingModel;
    protected $penugasanModel;
    protected $kelasMapelModel;

    public function __construct()
    {
        $this->taModel         = new TahunAjaranModel();
        $this->jurusanModel    = new JurusanModel();
        $this->mapelModel      = new MapelModel();
        $this->guruModel       = new GuruModel();
        $this->kelasModel      = new KelasModel();
        $this->plottingModel   = new GuruKelasMapelModel();
        $this->penugasanModel  = new GuruPenugasanModel();
        $this->kelasMapelModel = new KelasMapelModel();
    }

    // =====================================================================
    // 1. MASTER TAHUN AJARAN & SEMESTER
    // =====================================================================
    public function tahunAjaran()
    {
        $list = $this->taModel->orderBy('kode_ta', 'DESC')->orderBy('semester', 'DESC')->findAll();
        return view('admin/master_tahun_ajaran', [
            'title' => 'Master Tahun Ajaran & Semester',
            'list'  => $list,
        ]);
    }

    public function simpanTahunAjaran()
    {
        $id       = (int)$this->request->getPost('id');
        $kodeTa   = trim((string)$this->request->getPost('kode_ta'));
        $semester = $this->request->getPost('semester') === 'Genap' ? 'Genap' : 'Ganjil';
        $mulai    = $this->request->getPost('tanggal_mulai') ?: null;
        $selesai  = $this->request->getPost('tanggal_selesai') ?: null;
        $isActive = $this->request->getPost('is_active') ? 1 : 0;

        if (empty($kodeTa)) {
            return redirect()->back()->with('error', 'Kode Tahun Ajaran wajib diisi (contoh: 2026/2027).');
        }

        $data = [
            'kode_ta'         => $kodeTa,
            'semester'        => $semester,
            'tanggal_mulai'   => $mulai,
            'tanggal_selesai' => $selesai,
        ];

        if ($id > 0) {
            $this->taModel->update($id, $data);
            if ($isActive) {
                $this->taModel->setActive($id);
            }
            $msg = "Tahun Ajaran {$kodeTa} ({$semester}) berhasil diperbarui.";
        } else {
            $data['is_active'] = 0;
            $newId = (int)$this->taModel->insert($data);
            if ($isActive) {
                $this->taModel->setActive($newId);
            }
            $msg = "Tahun Ajaran {$kodeTa} ({$semester}) berhasil ditambahkan.";
        }

        return redirect()->to('/admin/tahun-ajaran')->with('success', $msg);
    }

    public function aktifkanTahunAjaran($id)
    {
        $ta = $this->taModel->find((int)$id);
        if (! $ta) {
            return redirect()->back()->with('error', 'Tahun Ajaran tidak ditemukan.');
        }
        $this->taModel->setActive((int)$id);
        return redirect()->to('/admin/tahun-ajaran')->with('success', "Tahun Ajaran aktif diubah ke {$ta['kode_ta']} ({$ta['semester']}).");
    }

    public function hapusTahunAjaran($id)
    {
        $ta = $this->taModel->find((int)$id);
        if (! $ta) {
            return redirect()->back()->with('error', 'Data tidak ditemukan.');
        }
        if ((int)$ta['is_active'] === 1) {
            return redirect()->back()->with('error', 'Tahun Ajaran yang sedang aktif tidak boleh dihapus.');
        }
        $this->taModel->delete((int)$id);
        return redirect()->to('/admin/tahun-ajaran')->with('success', 'Tahun Ajaran berhasil dihapus.');
    }

    // =====================================================================
    // 2. MASTER JURUSAN / KOMPETENSI KEAHLIAN
    // =====================================================================
    public function jurusan()
    {
        $list     = $this->jurusanModel->getJurusanWithKaprog();
        $guruList = $this->guruModel->orderBy('nama_guru', 'ASC')->findAll();

        return view('admin/master_jurusan', [
            'title'    => 'Master Jurusan / Kompetensi Keahlian',
            'list'     => $list,
            'guruList' => $guruList,
        ]);
    }

    public function simpanJurusan()
    {
        $id          = (int)$this->request->getPost('id');
        $kode        = strtoupper(trim((string)$this->request->getPost('kode_jurusan')));
        $nama        = trim((string)$this->request->getPost('nama_jurusan'));
        $kaprogId    = (int)$this->request->getPost('kaprog_guru_id') ?: null;
        $status      = $this->request->getPost('status') === 'Nonaktif' ? 'Nonaktif' : 'Aktif';

        if (empty($kode) || empty($nama)) {
            return redirect()->back()->with('error', 'Kode dan Nama Jurusan wajib diisi.');
        }

        // Cek duplikat kode
        $dup = $this->jurusanModel->where('kode_jurusan', $kode)->first();
        if ($dup && (int)$dup['id'] !== $id) {
            return redirect()->back()->with('error', "Kode Jurusan \"{$kode}\" sudah digunakan.");
        }

        $data = [
            'kode_jurusan'   => $kode,
            'nama_jurusan'   => $nama,
            'kaprog_guru_id' => $kaprogId,
            'status'         => $status,
        ];

        if ($id > 0) {
            $this->jurusanModel->update($id, $data);
            $msg = "Jurusan \"{$nama}\" berhasil diperbarui.";
        } else {
            $this->jurusanModel->insert($data);
            $msg = "Jurusan \"{$nama}\" berhasil ditambahkan.";
        }

        return redirect()->to('/admin/jurusan')->with('success', $msg);
    }

    public function hapusJurusan($id)
    {
        $jurusan = $this->jurusanModel->find((int)$id);
        if (! $jurusan) {
            return redirect()->back()->with('error', 'Jurusan tidak ditemukan.');
        }
        $terpakai = $this->kelasModel->where('jurusan_id', (int)$id)->countAllResults();
        if ($terpakai > 0) {
            return redirect()->back()->with('error', "Jurusan tidak dapat dihapus karena masih digunakan oleh {$terpakai} kelas.");
        }
        $this->jurusanModel->delete((int)$id);
        return redirect()->to('/admin/jurusan')->with('success', 'Jurusan berhasil dihapus.');
    }

    // =====================================================================
    // 3. MASTER MATA PELAJARAN
    // =====================================================================
    public function mapel()
    {
        $list        = $this->mapelModel->getMapelWithJurusan();
        $jurusanList = $this->jurusanModel->where('status', 'Aktif')->orderBy('kode_jurusan', 'ASC')->findAll();

        return view('admin/master_mapel', [
            'title'       => 'Master Mata Pelajaran',
            'list'        => $list,
            'jurusanList' => $jurusanList,
        ]);
    }

    public function simpanMapel()
    {
        $id        = (int)$this->request->getPost('id');
        $kode      = strtoupper(trim((string)$this->request->getPost('kode_mapel'))) ?: null;
        $nama      = trim((string)$this->request->getPost('nama_mapel'));
        $kategori  = trim((string)$this->request->getPost('kategori')) ?: 'Umum';
        $jurusanId = (int)$this->request->getPost('jurusan_id') ?: null;
        $tingkat   = $this->request->getPost('tingkat') ?: 'Semua';
        $fase      = $this->request->getPost('fase') ?: 'Semua';
        $kkm       = (int)($this->request->getPost('kkm') ?: 75);
        $status    = $this->request->getPost('status') === 'Nonaktif' ? 'Nonaktif' : 'Aktif';

        if (empty($nama)) {
            return redirect()->back()->with('error', 'Nama Mata Pelajaran wajib diisi.');
        }

        $data = [
            'kode_mapel' => $kode,
            'nama_mapel' => $nama,
            'kategori'   => $kategori,
            'jurusan_id' => $jurusanId,
            'tingkat'    => in_array($tingkat, ['Semua', 'X', 'XI', 'XII'], true) ? $tingkat : 'Semua',
            'fase'       => in_array($fase, ['Semua', 'E', 'F'], true) ? $fase : 'Semua',
            'kkm'        => max(0, min(100, $kkm)),
            'status'     => $status,
        ];

        if ($id > 0) {
            $this->mapelModel->update($id, $data);
            $msg = "Mata Pelajaran \"{$nama}\" berhasil diperbarui.";
        } else {
            $this->mapelModel->insert($data);
            $msg = "Mata Pelajaran \"{$nama}\" berhasil ditambahkan.";
        }

        return redirect()->to('/admin/mapel')->with('success', $msg);
    }

    public function hapusMapel($id)
    {
        $mapel = $this->mapelModel->find((int)$id);
        if (! $mapel) {
            return redirect()->back()->with('error', 'Mata pelajaran tidak ditemukan.');
        }
        $terpakai = $this->plottingModel->where('mapel_id', (int)$id)->countAllResults();
        if ($terpakai > 0) {
            return redirect()->back()->with('error', "Mapel tidak dapat dihapus karena masih digunakan pada {$terpakai} plotting mengajar.");
        }
        $this->mapelModel->delete((int)$id);
        return redirect()->to('/admin/mapel')->with('success', 'Mata pelajaran berhasil dihapus.');
    }

    // =====================================================================
    // 3B. STRUKTUR KURIKULUM MAPEL & JP FIXED PER KELAS
    // =====================================================================
    public function strukturMapel()
    {
        $taAktif     = $this->taModel->getActive();
        $taId        = $taAktif ? (int)$taAktif['id'] : null;
        $filterKelas = (int)$this->request->getGet('kelas_id') ?: null;

        $list      = $this->kelasMapelModel->getStrukturWithGuru($taId, $filterKelas, null);
        $kelasList = $this->kelasModel->orderBy('nama_kelas', 'ASC')->findAll();
        $mapelList = $this->mapelModel->where('status', 'Aktif')->orderBy('nama_mapel', 'ASC')->findAll();

        // Hitung total JP & total mapel per kelas
        $rekapKelas = [];
        foreach ($list as $item) {
            $kName = $item['nama_kelas'];
            if (! isset($rekapKelas[$kName])) {
                $rekapKelas[$kName] = ['jml_mapel' => 0, 'total_jp' => 0];
            }
            $rekapKelas[$kName]['jml_mapel']++;
            $rekapKelas[$kName]['total_jp'] += (int)$item['jp_per_minggu'];
        }

        return view('admin/master_struktur_mapel', [
            'title'       => 'Struktur Mapel & JP Fixed per Kelas',
            'taAktif'     => $taAktif,
            'list'        => $list,
            'kelasList'   => $kelasList,
            'mapelList'   => $mapelList,
            'filterKelas' => $filterKelas,
            'rekapKelas'  => $rekapKelas,
        ]);
    }

    public function simpanStrukturMapel()
    {
        $taAktif  = $this->taModel->getActive();
        $taId     = $taAktif ? (int)$taAktif['id'] : null;
        $mapelId  = (int)$this->request->getPost('mapel_id');
        $jp       = (int)($this->request->getPost('jp_per_minggu') ?: 2);
        $kelasIds = (array)$this->request->getPost('kelas_ids');

        if ($mapelId <= 0 || empty($kelasIds)) {
            return redirect()->back()->with('error', 'Mata Pelajaran dan minimal satu Kelas wajib dipilih.');
        }

        $jp = max(1, min(40, $jp));
        $inserted = 0;
        $updated  = 0;

        foreach ($kelasIds as $kId) {
            $kId = (int)$kId;
            if ($kId <= 0) {
                continue;
            }
            $existing = $this->kelasMapelModel
                ->where('tahun_ajaran_id', $taId)
                ->where('kelas_id', $kId)
                ->where('mapel_id', $mapelId)
                ->first();

            if ($existing) {
                $this->kelasMapelModel->update($existing['id'], ['jp_per_minggu' => $jp]);
                // Sinkronkan JP ke plotting guru jika sudah ada
                $this->plottingModel
                    ->where('kelas_id', $kId)
                    ->where('mapel_id', $mapelId)
                    ->where('tahun_ajaran_id', $taId)
                    ->set(['jam_per_minggu' => $jp, 'kelas_mapel_id' => $existing['id']])
                    ->update();
                $updated++;
            } else {
                $kmId = (int)$this->kelasMapelModel->insert([
                    'tahun_ajaran_id' => $taId,
                    'kelas_id'        => $kId,
                    'mapel_id'        => $mapelId,
                    'jp_per_minggu'   => $jp,
                ]);
                // Sinkronkan jika kebetulan sudah ada plotting lama
                $this->plottingModel
                    ->where('kelas_id', $kId)
                    ->where('mapel_id', $mapelId)
                    ->where('tahun_ajaran_id', $taId)
                    ->set(['jam_per_minggu' => $jp, 'kelas_mapel_id' => $kmId])
                    ->update();
                $inserted++;
            }
        }

        return redirect()->back()->with('success', "Struktur mapel tersimpan ({$inserted} baru, {$updated} diperbarui JP-nya).");
    }

    public function updateJpStruktur($id)
    {
        $row = $this->kelasMapelModel->find((int)$id);
        if (! $row) {
            return redirect()->back()->with('error', 'Data struktur mapel tidak ditemukan.');
        }
        $jp = max(1, min(40, (int)$this->request->getPost('jp_per_minggu')));
        $this->kelasMapelModel->update((int)$id, ['jp_per_minggu' => $jp]);

        // Otomatis sinkronkan JP ke guru yang sudah di-plotting pada slot ini
        $this->plottingModel
            ->where('kelas_id', (int)$row['kelas_id'])
            ->where('mapel_id', (int)$row['mapel_id'])
            ->where('tahun_ajaran_id', $row['tahun_ajaran_id'])
            ->set(['jam_per_minggu' => $jp, 'kelas_mapel_id' => (int)$id])
            ->update();

        return redirect()->back()->with('success', "JP fixed berhasil diperbarui menjadi {$jp} JP/minggu (otomatis tersinkron ke guru pengampu).");
    }

    public function hapusStrukturMapel($id)
    {
        $row = $this->kelasMapelModel->find((int)$id);
        if ($row) {
            // Hapus juga plotting guru di slot ini jika ada
            $this->plottingModel
                ->where('kelas_id', (int)$row['kelas_id'])
                ->where('mapel_id', (int)$row['mapel_id'])
                ->where('tahun_ajaran_id', $row['tahun_ajaran_id'])
                ->delete();
            $this->kelasMapelModel->delete((int)$id);
        }
        return redirect()->back()->with('success', 'Mapel berhasil dihapus dari struktur kelas.');
    }

    // =====================================================================
    // 4. MASTER PLOTTING GURU MENGAJAR (OTOMATIS IKUT JP FIXED STRUKTUR KELAS)
    // =====================================================================
    public function plotting()
    {
        $taAktif     = $this->taModel->getActive();
        $taId        = $taAktif ? (int)$taAktif['id'] : null;
        $filterGuru  = (int)$this->request->getGet('guru_id') ?: null;
        $filterKelas = (int)$this->request->getGet('kelas_id') ?: null;

        $slotList    = $this->kelasMapelModel->getStrukturWithGuru($taId, $filterKelas, $filterGuru);
        $rekapJpGuru = $this->kelasMapelModel->getTotalJpPerGuru($taId);
        $guruList    = $this->guruModel->orderBy('nama_guru', 'ASC')->findAll();
        $kelasList   = $this->kelasModel->orderBy('nama_kelas', 'ASC')->findAll();

        $totalSlot      = count($slotList);
        $slotTerisi     = count(array_filter($slotList, static fn($r) => ! empty($r['guru_id'])));
        $slotKosong     = $totalSlot - $slotTerisi;

        return view('admin/master_plotting', [
            'title'       => 'Plotting Guru Mengajar (Otomatis JP Fixed)',
            'taAktif'     => $taAktif,
            'slotList'    => $slotList,
            'rekapJpGuru' => $rekapJpGuru,
            'guruList'    => $guruList,
            'kelasList'   => $kelasList,
            'filterGuru'  => $filterGuru,
            'filterKelas' => $filterKelas,
            'totalSlot'   => $totalSlot,
            'slotTerisi'  => $slotTerisi,
            'slotKosong'  => $slotKosong,
        ]);
    }

    /**
     * Simpan plotting guru secara batch dari tabel slot Struktur Mapel Kelas (tanpa input JP manual)
     */
    public function simpanPlottingBatch()
    {
        $taAktif = $this->taModel->getActive();
        $taId    = $taAktif ? (int)$taAktif['id'] : null;
        $assign  = (array)$this->request->getPost('assign'); // [kelas_mapel_id => guru_id]

        $updated = 0;
        foreach ($assign as $kmId => $guruIdRaw) {
            $kmId   = (int)$kmId;
            $guruId = (int)$guruIdRaw;
            $km     = $this->kelasMapelModel->find($kmId);
            if (! $km) {
                continue;
            }

            $existing = $this->plottingModel
                ->where('kelas_id', (int)$km['kelas_id'])
                ->where('mapel_id', (int)$km['mapel_id'])
                ->where('tahun_ajaran_id', $km['tahun_ajaran_id'] ?: $taId)
                ->first();

            if ($guruId <= 0) {
                // Kosongkan pengampu jika dipilih "-- Belum Ditugaskan --"
                if ($existing) {
                    $this->plottingModel->delete($existing['id']);
                    $updated++;
                }
                continue;
            }

            // JP otomatis mengikuti jp_per_minggu fixed dari struktur kelas_mapel!
            $payload = [
                'tahun_ajaran_id' => $km['tahun_ajaran_id'] ?: $taId,
                'kelas_mapel_id'  => $kmId,
                'guru_id'         => $guruId,
                'kelas_id'        => (int)$km['kelas_id'],
                'mapel_id'        => (int)$km['mapel_id'],
                'jam_per_minggu'  => (int)$km['jp_per_minggu'],
            ];

            if ($existing) {
                if ((int)$existing['guru_id'] !== $guruId || (int)$existing['jam_per_minggu'] !== (int)$km['jp_per_minggu']) {
                    $this->plottingModel->update($existing['id'], $payload);
                    $updated++;
                }
            } else {
                $this->plottingModel->insert($payload);
                $updated++;
            }
        }

        return redirect()->back()->with('success', "Plotting guru berhasil disimpan ({$updated} perubahan). Total beban JP guru otomatis diperbarui sesuai JP fixed masing-masing mapel kelas.");
    }

    public function simpanPlotting()
    {
        return $this->simpanPlottingBatch();
    }

    public function hapusPlotting($id)
    {
        $this->plottingModel->delete((int)$id);
        return redirect()->back()->with('success', 'Penugasan guru pada slot mapel berhasil dikosongkan.');
    }

    // =====================================================================
    // 5. PENYEMATAN / PENUGASAN JABATAN GURU (WALAS, PIKET, KAPROG, DLL.)
    // =====================================================================
    public function penugasanGuru()
    {
        $taAktif     = $this->taModel->getActive();
        $taId        = $taAktif ? (int)$taAktif['id'] : null;
        $list        = $this->penugasanModel->getPenugasanLengkap($taId);
        $guruList    = $this->guruModel->orderBy('nama_guru', 'ASC')->findAll();
        $kelasList   = $this->kelasModel->orderBy('nama_kelas', 'ASC')->findAll();
        $jurusanList = $this->jurusanModel->orderBy('kode_jurusan', 'ASC')->findAll();

        return view('admin/master_penugasan_guru', [
            'title'       => 'Penyematan & Penugasan Jabatan Guru',
            'taAktif'     => $taAktif,
            'list'        => $list,
            'guruList'    => $guruList,
            'kelasList'   => $kelasList,
            'jurusanList' => $jurusanList,
        ]);
    }

    public function simpanPenugasanGuru()
    {
        $taAktif    = $this->taModel->getActive();
        $taId       = $taAktif ? (int)$taAktif['id'] : null;
        $guruId     = (int)$this->request->getPost('guru_id');
        $jenis      = (string)$this->request->getPost('jenis_penugasan');
        $kelasId    = (int)$this->request->getPost('kelas_id') ?: null;
        $jurusanId  = (int)$this->request->getPost('jurusan_id') ?: null;
        $keterangan = trim((string)$this->request->getPost('keterangan')) ?: null;

        $allowedJenis = ['walas', 'guru_piket', 'kaprog', 'bk', 'kurikulum', 'kepsek'];
        if ($guruId <= 0 || ! in_array($jenis, $allowedJenis, true)) {
            return redirect()->back()->with('error', 'Guru dan Jenis Penugasan wajib dipilih.');
        }

        if ($jenis === 'walas' && ! $kelasId) {
            return redirect()->back()->with('error', 'Untuk penyematan Wali Kelas, silakan pilih kelas binaannya.');
        }

        // Jika jenis walas: sinkronkan kelas.walas_id & nonaktifkan penugasan walas lama di kelas tsb
        if ($jenis === 'walas' && $kelasId) {
            $this->penugasanModel->where('jenis_penugasan', 'walas')
                ->where('kelas_id', $kelasId)
                ->where('tahun_ajaran_id', $taId)
                ->delete();
            $this->kelasModel->update($kelasId, ['walas_id' => $guruId]);
        }

        // Jika jenis kaprog: sinkronkan jurusan.kaprog_guru_id
        if ($jenis === 'kaprog' && $jurusanId) {
            $this->jurusanModel->update($jurusanId, ['kaprog_guru_id' => $guruId]);
        }

        // Cek duplikat penugasan
        $builder = $this->penugasanModel
            ->where('tahun_ajaran_id', $taId)
            ->where('guru_id', $guruId)
            ->where('jenis_penugasan', $jenis);
        if ($kelasId) {
            $builder->where('kelas_id', $kelasId);
        }
        if ($jurusanId) {
            $builder->where('jurusan_id', $jurusanId);
        }

        if (! $builder->first()) {
            $this->penugasanModel->insert([
                'tahun_ajaran_id' => $taId,
                'guru_id'         => $guruId,
                'jenis_penugasan' => $jenis,
                'kelas_id'        => $kelasId,
                'jurusan_id'      => $jurusanId,
                'keterangan'      => $keterangan,
                'is_active'       => 1,
            ]);
        }

        return redirect()->to('/admin/penugasan-guru')->with('success', 'Penyematan jabatan guru berhasil disimpan! Saat guru login, menu jabatan akan aktif otomatis.');
    }

    public function hapusPenugasanGuru($id)
    {
        $row = $this->penugasanModel->find((int)$id);
        if ($row) {
            if ($row['jenis_penugasan'] === 'walas' && ! empty($row['kelas_id'])) {
                $kelas = $this->kelasModel->find((int)$row['kelas_id']);
                if ($kelas && (int)$kelas['walas_id'] === (int)$row['guru_id']) {
                    $this->kelasModel->update((int)$row['kelas_id'], ['walas_id' => null]);
                }
            }
            $this->penugasanModel->delete((int)$id);
        }
        return redirect()->to('/admin/penugasan-guru')->with('success', 'Penugasan jabatan guru berhasil dicabut.');
    }
}
