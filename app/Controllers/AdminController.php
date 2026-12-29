<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Models\GuruModel;
use App\Models\KelasModel;
use App\Models\SiswaModel;
use App\Models\AbsensiModel;
use App\Models\PembinaanModel;
use App\Models\GuruJadwalModel;
use App\Models\AbsensiGuruModel;
use App\Models\KeterlambatanSiswaModel;
use App\Models\PiketPetugasModel;
use App\Models\PengaturanModel;
use App\Services\ExportService;

class AdminController extends BaseController
{
    protected $userModel;
    protected $guruModel;
    protected $kelasModel;
    protected $siswaModel;
    protected $absensiModel;
    protected $pembinaanModel;
    protected $guruJadwalModel;
    protected $absensiGuruModel;
    protected $keterlambatanSiswaModel;
    protected $piketPetugasModel;
    protected $pengaturanModel;
    protected $kalenderPendidikanModel;
    protected $exportService;

    public function __construct()
    {
        $this->userModel               = new UserModel();
        $this->guruModel               = new GuruModel();
        $this->kelasModel              = new KelasModel();
        $this->siswaModel              = new SiswaModel();
        $this->absensiModel            = new AbsensiModel();
        $this->pembinaanModel          = new PembinaanModel();
        $this->guruJadwalModel         = new GuruJadwalModel();
        $this->absensiGuruModel        = new AbsensiGuruModel();
        $this->keterlambatanSiswaModel = new KeterlambatanSiswaModel();
        $this->piketPetugasModel       = new PiketPetugasModel();
        $this->pengaturanModel         = new PengaturanModel();
        $this->kalenderPendidikanModel = new \App\Models\KalenderPendidikanModel();
        $this->exportService           = new ExportService();
    }

    /**
     * Dashboard Utama Admin
     */
    public function index()
    {
        $totalGuru  = $this->guruModel->countAllResults();
        $totalKelas = $this->kelasModel->countAllResults();
        $totalSiswa = $this->siswaModel->countAllResults();
        $totalUser  = $this->userModel->countAllResults();

        $rekapGlobal = $this->absensiModel->getRekapGlobal();
        $riwayatPembinaan = $this->pembinaanModel->getRiwayatPembinaan();
        $topSiswaAlpa = $this->absensiModel->getTopSiswaAlpa(10);

        // Status Pengisian Presensi Seluruh Kelas Hari Ini
        $tanggalHariIni = date('Y-m-d');
        $statusPresensiKelasHariIni = $this->absensiModel->getStatusInputPresensiKelas($tanggalHariIni);

        // Agenda Kalender Pendidikan Aktif Hari Ini (Libur / Acara Bebas Absen)
        $agendaHariIni = $this->kalenderPendidikanModel->getHariBebasAbsenMap($tanggalHariIni, $tanggalHariIni);

        // Audit presensi yang belum diinput pada hari aktif belajar (Senin-Sabtu)
        $allKelasKelewat = $this->absensiModel->getAllKelasTanggalKelewat();

        return view('admin/dashboard', [
            'title'                      => 'Dashboard Administrator',
            'totalGuru'                  => $totalGuru,
            'totalKelas'                 => $totalKelas,
            'totalSiswa'                 => $totalSiswa,
            'totalUser'                  => $totalUser,
            'rekapGlobal'                => $rekapGlobal,
            'riwayatPembinaan'           => $riwayatPembinaan,
            'topSiswaAlpa'               => $topSiswaAlpa,
            'statusPresensiKelasHariIni' => $statusPresensiKelasHariIni,
            'agendaHariIni'              => $agendaHariIni,
            'allKelasKelewat'            => $allKelasKelewat,
            'tanggalHariIni'             => $tanggalHariIni,
        ]);
    }

    // ==========================================
    // 1. MASTER GURU
    // ==========================================
    public function guru()
    {
        $guruList = $this->guruModel->getGuruWithJadwal();
        return view('admin/guru', [
            'title'    => 'Kelola Master Guru & Jadwal Mengajar',
            'guruList' => $guruList,
        ]);
    }

    public function simpanGuru()
    {
        $id = $this->request->getPost('id');
        $nip = $this->request->getPost('nip');

        $rules = [
            'nama_guru' => 'required|min_length[3]',
            'no_hp'     => 'permit_empty',
        ];

        if (! empty($nip)) {
            $rules['nip'] = 'trim|is_unique[guru.nip,id,' . ($id ?: 0) . ']';
        }

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'nip'                => !empty($nip) ? $nip : null,
            'nuptk'              => trim((string)$this->request->getPost('nuptk')) ?: null,
            'nama_guru'          => $this->request->getPost('nama_guru'),
            'jenis_kelamin'      => in_array($this->request->getPost('jenis_kelamin'), ['L', 'P'], true) ? $this->request->getPost('jenis_kelamin') : null,
            'no_hp'              => $this->request->getPost('no_hp'),
            'email'              => trim((string)$this->request->getPost('email')) ?: null,
            'status_kepegawaian' => trim((string)$this->request->getPost('status_kepegawaian')) ?: null,
            'status'             => $this->request->getPost('status') === 'Nonaktif' ? 'Nonaktif' : 'Aktif',
        ];

        if (! empty($id)) {
            $this->guruModel->update($id, $data);
            $guruId = (int)$id;
            $msg = 'Data guru berhasil diperbarui!';
        } else {
            $guruId = (int)$this->guruModel->insert($data);
            $msg = 'Data guru berhasil ditambahkan!';
        }

        // Simpan sinkronisasi jadwal mengajar (Hari x Shift)
        $jadwalRaw = $this->request->getPost('jadwal') ?: [];
        $jadwalList = [];
        foreach ($jadwalRaw as $j) {
            $parts = explode(':', $j);
            if (count($parts) === 2) {
                $jadwalList[] = [
                    'hari'  => trim($parts[0]),
                    'shift' => trim($parts[1]),
                ];
            }
        }
        $this->guruJadwalModel->syncJadwal($guruId, $jadwalList);

        // Sinkronisasi otomatis akun login Guru (Role standar: 'guru', Username & Password: No. HP)
        $noHp = trim($this->request->getPost('no_hp') ?? '');
        if (! empty($noHp)) {
            $existingUser = $this->userModel
                ->whereIn('role', ['guru', 'walas', 'guru_piket'])
                ->where('ref_id', $guruId)
                ->first();
            if ($existingUser) {
                $this->userModel->update($existingUser['id'], [
                    'username'       => $noHp,
                    'password_hash'  => password_hash($noHp, PASSWORD_BCRYPT),
                    'is_first_login' => 0,
                ]);
            } else {
                if (! $this->userModel->where('username', $noHp)->first()) {
                    $this->userModel->insert([
                        'username'       => $noHp,
                        'password_hash'  => password_hash($noHp, PASSWORD_BCRYPT),
                        'role'           => 'guru',
                        'is_first_login' => 0,
                        'ref_id'         => $guruId,
                    ]);
                }
            }
        }

        return redirect()->to('/admin/guru')->with('success', $msg);
    }

    public function hapusGuru($id)
    {
        $this->guruModel->delete($id);
        return redirect()->to('/admin/guru')->with('success', 'Data guru berhasil dihapus.');
    }

    // ==========================================
    // 2. MASTER KELAS
    // ==========================================
    public function kelas()
    {
        $kelasList   = $this->kelasModel->getKelasWithWalas();
        $guruList    = $this->guruModel->orderBy('nama_guru', 'ASC')->findAll();
        $jurusanList = (new \App\Models\JurusanModel())->where('status', 'Aktif')->orderBy('kode_jurusan', 'ASC')->findAll();

        return view('admin/kelas', [
            'title'       => 'Kelola Master Kelas & Rombel',
            'kelasList'   => $kelasList,
            'guruList'    => $guruList,
            'jurusanList' => $jurusanList,
        ]);
    }

    public function simpanKelas()
    {
        $id = $this->request->getPost('id');

        $rules = [
            'nama_kelas' => 'required',
            'shift'      => 'required|in_list[Pagi,Siang]',
            'walas_id'   => 'permit_empty',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $walasId   = !empty($this->request->getPost('walas_id')) ? (int)$this->request->getPost('walas_id') : null;
        $shift     = $this->request->getPost('shift');
        $jurusanId = !empty($this->request->getPost('jurusan_id')) ? (int)$this->request->getPost('jurusan_id') : null;
        $tingkat   = $this->request->getPost('tingkat') ?: null;
        $fase      = $this->request->getPost('fase') ?: ($tingkat === 'X' ? 'E' : (in_array($tingkat, ['XI', 'XII'], true) ? 'F' : null));
        $taAktif   = (new \App\Models\TahunAjaranModel())->getActive();
        $taId      = $taAktif ? (int)$taAktif['id'] : null;

        $data = [
            'nama_kelas'      => trim((string)$this->request->getPost('nama_kelas')),
            'jurusan_id'      => $jurusanId,
            'tingkat'         => in_array($tingkat, ['X', 'XI', 'XII'], true) ? $tingkat : null,
            'fase'            => in_array($fase, ['E', 'F'], true) ? $fase : null,
            'tahun_ajaran_id' => $taId,
            'shift'           => in_array($shift, ['Pagi', 'Siang'], true) ? $shift : 'Pagi',
            'walas_id'        => $walasId,
            'status'          => $this->request->getPost('status') === 'Nonaktif' ? 'Nonaktif' : 'Aktif',
        ];

        if (! empty($id)) {
            $this->kelasModel->update($id, $data);
            $kelasId = (int)$id;
            $msg = 'Data kelas berhasil diperbarui!';
        } else {
            $kelasId = (int)$this->kelasModel->insert($data);
            $msg = 'Data kelas berhasil ditambahkan!';
        }

        // Sinkronisasi penyematan Wali Kelas di guru_penugasan
        $penugasanModel = new \App\Models\GuruPenugasanModel();
        $penugasanModel->where('jenis_penugasan', 'walas')
            ->where('kelas_id', $kelasId)
            ->where('tahun_ajaran_id', $taId)
            ->delete();
        if ($walasId) {
            $penugasanModel->insert([
                'tahun_ajaran_id' => $taId,
                'guru_id'         => $walasId,
                'jenis_penugasan' => 'walas',
                'kelas_id'        => $kelasId,
                'is_active'       => 1,
            ]);
        }

        return redirect()->to('/admin/kelas')->with('success', $msg);
    }

    public function hapusKelas($id)
    {
        $this->kelasModel->delete($id);
        return redirect()->to('/admin/kelas')->with('success', 'Data kelas berhasil dihapus.');
    }

    // ==========================================
    // 3. MASTER SISWA
    // ==========================================
    public function siswa()
    {
        $kelasId   = $this->request->getGet('kelas_id');
        $status    = $this->request->getGet('status');
        $kelasList = $this->kelasModel->orderBy('nama_kelas', 'ASC')->findAll();
        $siswaList = $this->siswaModel->getSiswaWithKelas($kelasId ? (int)$kelasId : null, $status);

        return view('admin/siswa', [
            'title'           => 'Kelola Master Siswa',
            'kelasList'       => $kelasList,
            'siswaList'       => $siswaList,
            'selectedKelasId' => $kelasId,
            'selectedStatus'  => $status,
        ]);
    }

    /**
     * Export Data Master Siswa ke Excel (.xlsx) mengikuti filter Kelas & Status
     */
    public function exportMasterSiswaExcel()
    {
        $kelasId   = $this->request->getGet('kelas_id');
        $status    = $this->request->getGet('status');
        $siswaList = $this->siswaModel->getSiswaWithKelas($kelasId ? (int) $kelasId : null, $status);

        $labelParts = [];
        if ($kelasId) {
            $k = $this->kelasModel->find((int) $kelasId);
            $labelParts[] = $k ? $k['nama_kelas'] : 'Kelas_' . $kelasId;
        } else {
            $labelParts[] = 'Semua Kelas';
        }
        if (! empty($status)) {
            $labelParts[] = 'Status ' . $status;
        }

        $this->exportService->exportMasterSiswa($siswaList, implode(' - ', $labelParts));
    }

    public function simpanSiswa()
    {
        $id         = (int)$this->request->getPost('id');
        $nis        = trim((string)$this->request->getPost('nis')) ?: null;
        $nisn       = trim((string)$this->request->getPost('nisn')) ?: null;
        $status     = $this->request->getPost('status') ?: 'Aktif';
        $tahunMasukRaw = trim((string)$this->request->getPost('tahun_masuk'));
        $tahunMasuk = $tahunMasukRaw !== '' ? (int)$tahunMasukRaw : null;

        // Validasi: NIS & NISN opsional (unik jika diisi) agar siswa lama tanpa NIS tetap bisa diedit/simpan
        $rules = [
            'nama_siswa'    => 'required|trim',
            'jenis_kelamin' => 'required|in_list[L,P]',
            'kelas_id'      => 'required|is_natural_no_zero',
            'status'        => 'permit_empty|in_list[Aktif,Nonaktif]',
        ];
        if (! empty($nis)) {
            $rules['nis'] = 'trim|is_unique[siswa.nis,id,' . ($id ?: 0) . ']';
        }
        if (! empty($nisn)) {
            $rules['nisn'] = 'trim|is_unique[siswa.nisn,id,' . ($id ?: 0) . ']';
        }
        if ($tahunMasuk !== null) {
            $rules['tahun_masuk'] = 'integer|greater_than_equal_to[2015]|less_than_equal_to[2100]';
        }

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // Upload foto siswa jika ada (opsional)
        $fotoName = null;
        if ($id > 0) {
            $lama = $this->siswaModel->find($id);
            $fotoName = $lama['foto'] ?? null;
        }
        $fileFoto = $this->request->getFile('foto');
        if ($fileFoto && $fileFoto->isValid() && ! $fileFoto->hasMoved()) {
            $uploadDir = FCPATH . 'uploads/siswa/';
            if (! is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $fotoName = $fileFoto->getRandomName();
            $fileFoto->move($uploadDir, $fotoName);
        }

        $data = [
            'nis'           => $nis,
            'nisn'          => $nisn,
            'nama_siswa'    => trim((string)$this->request->getPost('nama_siswa')),
            'jenis_kelamin' => $this->request->getPost('jenis_kelamin') === 'P' ? 'P' : 'L',
            'tahun_masuk'   => $tahunMasuk,
            'email'         => trim((string)$this->request->getPost('email')) ?: null,
            'no_hp_siswa'   => trim((string)$this->request->getPost('no_hp_siswa')) ?: null,
            'nama_ortu'     => trim((string)$this->request->getPost('nama_ortu')) ?: null,
            'no_wa_ortu'    => trim((string)$this->request->getPost('no_wa_ortu')) ?: null,
            'foto'          => $fotoName,
            'is_pj_kelas'   => $this->request->getPost('is_pj_kelas') ? 1 : 0,
            'kelas_id'      => (int)$this->request->getPost('kelas_id'),
            'status'        => in_array($status, ['Aktif', 'Nonaktif'], true) ? $status : 'Aktif',
        ];

        if ($id > 0) {
            $this->siswaModel->update($id, $data);
            $siswaId = $id;
            $msg = 'Data siswa berhasil diperbarui!';
        } else {
            $siswaId = (int)$this->siswaModel->insert($data);
            $msg = 'Data siswa berhasil ditambahkan!';
        }

        // Sinkronisasi ke tabel histori rombel_siswa (Tahun Ajaran Aktif)
        (new \App\Models\RombelSiswaModel())->syncSiswaRombel(
            $siswaId,
            (int)$data['kelas_id'],
            null,
            $data['status'] === 'Nonaktif' ? 'Mutasi' : 'Aktif'
        );

        // Sinkronisasi akun login Murid (Role standar: 'murid', Username & Password: NIS)
        $loginKey = $nis ?: $nisn;
        if (! empty($loginKey)) {
            $existingUser = $this->userModel->where('username', $loginKey)->first();
            if ($existingUser) {
                $this->userModel->update($existingUser['id'], [
                    'ref_id' => (int)$data['kelas_id'],
                ]);
            } else {
                $this->userModel->insert([
                    'username'       => $loginKey,
                    'password_hash'  => password_hash($loginKey, PASSWORD_BCRYPT),
                    'role'           => 'murid',
                    'is_first_login' => 0,
                    'ref_id'         => (int)$data['kelas_id'],
                ]);
            }
        }

        return redirect()->to('/admin/siswa')->with('success', $msg);
    }

    /**
     * Toggle Cepat Status Siswa (Aktif <-> Nonaktif)
     */
    public function toggleStatusSiswa($id)
    {
        $siswa = $this->siswaModel->find($id);
        if (! $siswa) {
            return redirect()->back()->with('error', 'Siswa tidak ditemukan.');
        }

        $newStatus = ($siswa['status'] === 'Aktif') ? 'Nonaktif' : 'Aktif';
        $this->siswaModel->update($id, [
            'status' => $newStatus,
        ]);

        $pesan = ($newStatus === 'Nonaktif')
            ? "Siswa {$siswa['nama_siswa']} berhasil di-nonaktifkan (tidak akan muncul di daftar presensi murid/kelas)."
            : "Siswa {$siswa['nama_siswa']} berhasil di-aktifkan kembali.";

        return redirect()->back()->with('success', $pesan);
    }

    /**
     * Nyatakan Siswa Keluar / Pindah / Mengundurkan Diri (Status Nonaktif + Berkas Surat Pendukung) oleh Admin
     */
    public function nonaktifkanSiswa()
    {
        $siswaId = (int)$this->request->getPost('siswa_id');
        $siswa   = $this->siswaModel->find($siswaId);

        if (! $siswa) {
            return redirect()->back()->with('error', 'Data siswa tidak ditemukan.');
        }

        $alasan    = $this->request->getPost('alasan_nonaktif') ?: 'pindah_sekolah';
        $tanggal   = $this->request->getPost('tanggal_nonaktif') ?: date('Y-m-d');
        $catatan   = trim($this->request->getPost('catatan_nonaktif') ?: '');
        $fileSurat = $this->request->getFile('file_surat');

        $fileName = $siswa['file_surat_nonaktif'] ?? null;
        if ($fileSurat && $fileSurat->isValid() && ! $fileSurat->hasMoved()) {
            $ext = strtolower($fileSurat->getClientExtension());
            if (! in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
                return redirect()->back()->withInput()->with('error', 'Format berkas surat pendukung harus PDF, JPG, atau PNG.');
            }
            if ($fileSurat->getSizeByUnit('mb') > 4) {
                return redirect()->back()->withInput()->with('error', 'Ukuran berkas surat maksimal 4MB.');
            }

            $uploadPath = FCPATH . 'uploads/mutasi/';
            if (! is_dir($uploadPath)) {
                mkdir($uploadPath, 0755, true);
            }

            $fileName = 'mutasi_' . $siswa['id'] . '_' . date('Ymd_His') . '.' . $ext;
            $fileSurat->move($uploadPath, $fileName);
        }

        $this->siswaModel->update($siswa['id'], [
            'status'              => 'Nonaktif',
            'alasan_nonaktif'     => $alasan,
            'tanggal_nonaktif'    => $tanggal,
            'catatan_nonaktif'    => $catatan,
            'file_surat_nonaktif' => $fileName,
        ]);

        $alasanText = ucwords(str_replace('_', ' ', $alasan));
        return redirect()->back()->with('success', "Siswa \"{$siswa['nama_siswa']}\" berhasil dinyatakan {$alasanText} (Status: Nonaktif).");
    }

    public function hapusSiswa($id)
    {
        $this->siswaModel->delete($id);
        return redirect()->to('/admin/siswa')->with('success', 'Data siswa berhasil dihapus.');
    }

    /**
     * Auto-detect jenis kelamin seluruh siswa atau kelas tertentu berdasarkan nama siswa
     */
    public function autoDetectGender()
    {
        $kelasId = $this->request->getPost('kelas_id');
        $res = $this->siswaModel->autoDetectGender($kelasId ? (int)$kelasId : null);

        return redirect()->back()->with('success', "Auto-Detect Gender Berhasil! Sebanyak {$res['total']} siswa berhasil diidentifikasi (Laki-laki: {$res['l']}, Perempuan: {$res['p']}).");
    }

    /**
     * Simpan massal perubahan jenis kelamin siswa
     */
    public function simpanGenderBatch()
    {
        $genderData = $this->request->getPost('gender');
        if (is_array($genderData)) {
            $updated = 0;
            foreach ($genderData as $sId => $g) {
                if (in_array($g, ['L', 'P'], true)) {
                    $this->siswaModel->update((int)$sId, ['jenis_kelamin' => $g]);
                    $updated++;
                }
            }
            return redirect()->back()->with('success', "Berhasil memperbarui data jenis kelamin untuk {$updated} siswa.");
        }
        return redirect()->back()->with('error', 'Tidak ada data jenis kelamin yang dikirim.');
    }

    // ==========================================
    // 4. PENGGUNA & RESET PASSWORD
    // ==========================================
    public function users()
    {
        $users     = $this->userModel->orderBy('role', 'ASC')->findAll();
        $guruList  = $this->guruModel->orderBy('nama_guru', 'ASC')->findAll();
        $kelasList = $this->kelasModel->orderBy('nama_kelas', 'ASC')->findAll();

        return view('admin/users', [
            'title'     => 'Kelola Akun Pengguna',
            'users'     => $users,
            'guruList'  => $guruList,
            'kelasList' => $kelasList,
        ]);
    }

    public function simpanUser()
    {
        $id = $this->request->getPost('id');
        $username = $this->request->getPost('username');

        $rules = [
            'username' => 'required|trim|is_unique[users.username,id,' . ($id ?: 0) . ']',
            'role'     => 'required|in_list[admin,guru,murid,walas,pj_kelas,guru_piket]',
        ];

        if (empty($id)) {
            $rules['password'] = 'required|min_length[6]';
        }

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $role  = $this->request->getPost('role');
        $refId = null;

        if (in_array($role, ['guru', 'walas', 'guru_piket'], true)) {
            $refId = $this->request->getPost('ref_id_guru') ?: null;
        } elseif (in_array($role, ['murid', 'pj_kelas'], true)) {
            $refId = $this->request->getPost('ref_id_kelas') ?: null;
        }

        $data = [
            'username' => $username,
            'role'     => $role,
            'ref_id'   => $refId,
        ];

        if (! empty($this->request->getPost('password'))) {
            $data['password_hash'] = password_hash($this->request->getPost('password'), PASSWORD_BCRYPT);
            $data['is_first_login'] = ($role === 'walas') ? 1 : 0;
        }

        if (! empty($id)) {
            $this->userModel->update($id, $data);
            $msg = 'Akun pengguna berhasil diperbarui!';
        } else {
            $this->userModel->insert($data);
            $msg = 'Akun pengguna baru berhasil dibuat!';
        }

        return redirect()->to('/admin/users')->with('success', $msg);
    }

    public function resetPassword($id)
    {
        $user = $this->userModel->find($id);
        if (! $user) {
            return redirect()->back()->with('error', 'User tidak ditemukan.');
        }

        if ($user['role'] === 'admin') {
            $defaultPassword = 'admin123';
        } elseif ($user['role'] === 'walas' || $user['role'] === 'guru_piket') {
            $guru = $this->guruModel->find($user['ref_id']);
            $defaultPassword = (!empty($guru) && !empty($guru['no_hp'])) ? $guru['no_hp'] : $user['username'];
        } else {
            // pj_kelas / murid: default password adalah NISN
            $defaultPassword = $user['username'];
        }

        $this->userModel->update($id, [
            'password_hash'  => password_hash($defaultPassword, PASSWORD_BCRYPT),
            'is_first_login' => 0,
        ]);

        return redirect()->to('/admin/users')->with('success', 'Password user "' . $user['username'] . '" berhasil direset ke: ' . $defaultPassword);
    }

    public function hapusUser($id)
    {
        if ((int)$id === (int)$this->session->get('user_id')) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $this->userModel->delete($id);
        return redirect()->to('/admin/users')->with('success', 'Akun pengguna berhasil dihapus.');
    }

    // ==========================================
    // 5. IMPORT EXCEL & TEMPLATES
    // ==========================================

    /**
     * Download Template Excel Siswa
     */
    public function downloadTemplateSiswa()
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Siswa');

        // Header Styling (Mendukung NIS & NISN)
        $sheet->setCellValue('A1', 'NIS');
        $sheet->setCellValue('B1', 'NISN');
        $sheet->setCellValue('C1', 'Nama Siswa');
        $sheet->setCellValue('D1', 'Nama Kelas');
        $sheet->setCellValue('E1', 'Jenis Kelamin (L/P)');
        $sheet->setCellValue('F1', 'Tahun Masuk');

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '065F46']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
        ];
        $sheet->getStyle('A1:F1')->applyFromArray($headerStyle);

        // Contoh Data (NIS & NISN format STRING agar 0 di depan tidak hilang)
        $sheet->setCellValueExplicit('A2', '20260001', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('B2', '0061234509', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        $sheet->setCellValue('C2', 'Ahmad Dani Pratama');
        $sheet->setCellValue('D2', 'XII AK 1');
        $sheet->setCellValue('E2', 'L');
        $sheet->setCellValue('F2', date('Y'));

        $sheet->setCellValueExplicit('A3', '20260002', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('B3', '0061234510', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        $sheet->setCellValue('C3', 'Bella Nur Safitri');
        $sheet->setCellValue('D3', 'XII AK 1');
        $sheet->setCellValue('E3', 'P');
        $sheet->setCellValue('F3', date('Y'));

        foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $fileName = 'Template_Import_Siswa.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');
        $writer->save('php://output');
        exit;
    }

    /**
     * Proses Import / Upsert Siswa dari Excel (.xlsx, .xls, .csv)
     * Mendukung:
     * - Template baru (NIS, NISN, Nama Siswa, Nama Kelas, L/P, Tahun Masuk)
     * - Template lama (NISN, Nama Siswa, Nama Kelas, L/P)
     * - File hasil Export Excel SI-Absensi / LMS (header otomatis terdeteksi di baris 1..10)
     * Pencocokan Upsert: NIS -> NISN -> Nama Siswa + Kelas (TIDAK menghapus data / riwayat absensi).
     */
    public function importSiswa()
    {
        $file = $this->request->getFile('file_excel');

        if (! $file || ! $file->isValid()) {
            return redirect()->back()->with('error', 'Silakan pilih berkas Excel yang valid.');
        }

        $ext = strtolower($file->getClientExtension());
        if (! in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            return redirect()->back()->with('error', 'Format berkas harus .xlsx, .xls, atau .csv');
        }

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getTempName());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);

            // 1. Deteksi baris header & peta kolom secara dinamis (baris 1..10)
            $headerRowIdx = 1;
            $colMap = [];
            foreach ($rows as $rIdx => $rData) {
                if ($rIdx > 10) {
                    break;
                }
                $foundMap = [];
                foreach ($rData as $colLetter => $val) {
                    $h = strtolower(trim(preg_replace('/\s+/', ' ', (string) ($val ?? ''))));
                    if ($h === '') {
                        continue;
                    }
                    if ($h === 'nis') {
                        $foundMap['nis'] = $colLetter;
                    } elseif ($h === 'nisn') {
                        $foundMap['nisn'] = $colLetter;
                    } elseif (in_array($h, ['nama siswa', 'nama lengkap siswa', 'nama_siswa', 'nama'], true)) {
                        $foundMap['nama_siswa'] = $colLetter;
                    } elseif (in_array($h, ['nama kelas', 'kelas', 'nama_kelas', 'rombel'], true)) {
                        $foundMap['nama_kelas'] = $colLetter;
                    } elseif (str_contains($h, 'kelamin') || in_array($h, ['l/p', 'jk', 'gender', 'jenis_kelamin'], true)) {
                        $foundMap['jenis_kelamin'] = $colLetter;
                    } elseif (in_array($h, ['tahun masuk', 'tahun_masuk', 'angkatan'], true)) {
                        $foundMap['tahun_masuk'] = $colLetter;
                    } elseif ($h === 'status') {
                        $foundMap['status'] = $colLetter;
                    } elseif ($h === 'email') {
                        $foundMap['email'] = $colLetter;
                    } elseif (in_array($h, ['no. hp siswa', 'no hp siswa', 'no_hp_siswa', 'hp siswa'], true)) {
                        $foundMap['no_hp_siswa'] = $colLetter;
                    } elseif (in_array($h, ['nama orang tua', 'nama ortu', 'nama_ortu'], true)) {
                        $foundMap['nama_ortu'] = $colLetter;
                    } elseif (in_array($h, ['no. wa ortu', 'no wa ortu', 'no_wa_ortu', 'wa ortu'], true)) {
                        $foundMap['no_wa_ortu'] = $colLetter;
                    }
                }
                if (isset($foundMap['nama_siswa']) && (isset($foundMap['nama_kelas']) || isset($foundMap['nis']) || isset($foundMap['nisn']))) {
                    $headerRowIdx = (int) $rIdx;
                    $colMap = $foundMap;
                    break;
                }
            }

            // Fallback ke format template lama (A=NISN, B=Nama, C=Kelas, D=L/P) jika header tidak dikenali
            if (empty($colMap)) {
                $headerRowIdx = 1;
                $colMap = [
                    'nisn'          => 'A',
                    'nama_siswa'    => 'B',
                    'nama_kelas'    => 'C',
                    'jenis_kelamin' => 'D',
                ];
            }

            $imported = 0;
            $updated  = 0;
            $skipped  = 0;

            // Cache kelas untuk efisiensi
            $kelasList = $this->kelasModel->findAll();
            $kelasMap = [];
            foreach ($kelasList as $k) {
                $kelasMap[strtoupper(trim($k['nama_kelas']))] = (int)$k['id'];
            }

            $rombelModel = new \App\Models\RombelSiswaModel();

            foreach ($rows as $idx => $row) {
                if ((int) $idx <= $headerRowIdx) {
                    continue;
                }

                $nis        = isset($colMap['nis']) ? trim((string) ($row[$colMap['nis']] ?? '')) : '';
                $nisn       = isset($colMap['nisn']) ? trim((string) ($row[$colMap['nisn']] ?? '')) : '';
                $namaSiswa  = isset($colMap['nama_siswa']) ? trim((string) ($row[$colMap['nama_siswa']] ?? '')) : '';
                $namaKelas  = isset($colMap['nama_kelas']) ? trim((string) ($row[$colMap['nama_kelas']] ?? '')) : '';
                $rawGender  = isset($colMap['jenis_kelamin']) ? strtoupper(trim((string) ($row[$colMap['jenis_kelamin']] ?? ''))) : '';
                $rawTahun   = isset($colMap['tahun_masuk']) ? trim((string) ($row[$colMap['tahun_masuk']] ?? '')) : '';
                $rawStatus  = isset($colMap['status']) ? trim((string) ($row[$colMap['status']] ?? '')) : '';

                $nis  = ($nis !== '' && $nis !== '-') ? $nis : null;
                $nisn = ($nisn !== '' && $nisn !== '-') ? $nisn : null;

                if (empty($namaSiswa) || (empty($nis) && empty($nisn) && empty($namaKelas))) {
                    $skipped++;
                    continue;
                }

                // Normalisasi Jenis Kelamin (L/P)
                if (in_array($rawGender, ['L', 'LAKI-LAKI', 'LAKI - LAKI', 'PRIA', 'M', 'MALE'], true) || str_starts_with($rawGender, 'LAK')) {
                    $gender = 'L';
                } elseif (in_array($rawGender, ['P', 'PEREMPUAN', 'WANITA', 'F', 'FEMALE'], true) || str_starts_with($rawGender, 'PER')) {
                    $gender = 'P';
                } else {
                    $gender = $this->siswaModel->guessGenderByName($namaSiswa);
                }

                // Cari ID Kelas atau buat jika belum ada
                $normalizedKelas = strtoupper($namaKelas);
                if (! empty($namaKelas) && isset($kelasMap[$normalizedKelas])) {
                    $kelasId = $kelasMap[$normalizedKelas];
                } elseif (! empty($namaKelas)) {
                    $newKelasId = $this->kelasModel->insert([
                        'nama_kelas' => $namaKelas,
                        'shift'      => 'Pagi',
                        'walas_id'   => null,
                    ]);
                    $kelasMap[$normalizedKelas] = (int)$newKelasId;
                    $kelasId = (int)$newKelasId;
                } else {
                    $skipped++;
                    continue;
                }

                // Pencocokan Upsert cerdas: NIS -> NISN -> Nama Siswa + Kelas
                $existing = null;
                if ($nis !== null) {
                    $existing = $this->siswaModel->where('nis', $nis)->first();
                }
                if (! $existing && $nisn !== null) {
                    $existing = $this->siswaModel->where('nisn', $nisn)->first();
                }
                if (! $existing) {
                    $existing = $this->siswaModel
                        ->where('kelas_id', $kelasId)
                        ->where('nama_siswa', $namaSiswa)
                        ->first();
                }

                $statusVal = in_array(ucfirst(strtolower($rawStatus)), ['Aktif', 'Nonaktif'], true)
                    ? ucfirst(strtolower($rawStatus))
                    : ($existing['status'] ?? 'Aktif');

                $tahunVal = (is_numeric($rawTahun) && (int)$rawTahun >= 2015 && (int)$rawTahun <= 2100)
                    ? (int)$rawTahun
                    : ($existing['tahun_masuk'] ?? null);

                $payload = [
                    'nis'           => $nis ?? ($existing['nis'] ?? null),
                    'nisn'          => $nisn ?? ($existing['nisn'] ?? null),
                    'nama_siswa'    => $namaSiswa,
                    'kelas_id'      => $kelasId,
                    'jenis_kelamin' => (! empty($rawGender) || empty($existing['jenis_kelamin'])) ? $gender : $existing['jenis_kelamin'],
                    'tahun_masuk'   => $tahunVal,
                    'status'        => $statusVal,
                ];

                foreach (['email', 'no_hp_siswa', 'nama_ortu', 'no_wa_ortu'] as $optField) {
                    if (isset($colMap[$optField])) {
                        $v = trim((string) ($row[$colMap[$optField]] ?? ''));
                        if ($v !== '' && $v !== '-') {
                            $payload[$optField] = $v;
                        }
                    }
                }

                if ($existing) {
                    $this->siswaModel->update($existing['id'], $payload);
                    $siswaId = (int)$existing['id'];
                    $updated++;
                } else {
                    $siswaId = (int)$this->siswaModel->insert($payload);
                    $imported++;
                }

                // Sinkronkan ke rombel_siswa
                try {
                    $rombelModel->syncSiswaRombel($siswaId, $kelasId, null, $statusVal === 'Nonaktif' ? 'Mutasi' : 'Aktif');
                } catch (\Throwable $e) {
                    // Abaikan jika tabel belum dimigrasi
                }

                // Sinkronkan akun login Murid (prioritas NIS, fallback NISN)
                $loginKey = $payload['nis'] ?: $payload['nisn'];
                if (! empty($loginKey)) {
                    $existingUser = $this->userModel->where('username', $loginKey)->first();
                    if ($existingUser) {
                        $this->userModel->update($existingUser['id'], [
                            'ref_id' => $kelasId,
                        ]);
                    } else {
                        $this->userModel->insert([
                            'username'       => $loginKey,
                            'password_hash'  => password_hash($loginKey, PASSWORD_BCRYPT),
                            'role'           => 'murid',
                            'is_first_login' => 0,
                            'ref_id'         => $kelasId,
                        ]);
                    }
                }
            }

            return redirect()->to('/admin/siswa')->with('success', "Proses import selesai! {$imported} siswa baru ditambahkan, {$updated} siswa diperbarui. Akun login seluruh murid otomatis aktif (Username & Password: NISN).");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memproses berkas: ' . $e->getMessage());
        }
    }

    /**
     * Download Template Excel Guru / Walas
     */
    public function downloadTemplateGuru()
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Guru');

        // Header Styling
        $sheet->setCellValue('A1', 'NIP');
        $sheet->setCellValue('B1', 'Nama Guru');
        $sheet->setCellValue('C1', 'No HP');

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '10B981']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
        ];
        $sheet->getStyle('A1:C1')->applyFromArray($headerStyle);

        // Contoh Data
        $sheet->setCellValueExplicit('A2', '198901012015011001', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        $sheet->setCellValue('B2', 'Bambang Sugiharto, S.Kom');
        $sheet->setCellValueExplicit('C2', '081234567890', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);

        $sheet->setCellValueExplicit('A3', '199105152019022002', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        $sheet->setCellValue('B3', 'Endang Tri Wahyuni, M.Pd');
        $sheet->setCellValueExplicit('C3', '081298765432', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);

        foreach (['A', 'B', 'C'] as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $fileName = 'Template_Import_Guru.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');
        $writer->save('php://output');
        exit;
    }

    /**
     * Proses Import Guru dari Excel (.xlsx, .xls, .csv) & Otomatis Buat Akun Walas
     */
    public function importGuru()
    {
        $file = $this->request->getFile('file_excel');

        if (! $file || ! $file->isValid()) {
            return redirect()->back()->with('error', 'Silakan pilih berkas Excel yang valid.');
        }

        $ext = strtolower($file->getClientExtension());
        if (! in_array($ext, ['xlsx', 'xls', 'csv'])) {
            return redirect()->back()->with('error', 'Format berkas harus .xlsx, .xls, atau .csv');
        }

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getTempName());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);

            $imported = 0;
            $updated  = 0;
            $skipped  = 0;

            foreach ($rows as $idx => $row) {
                if ($idx === 1) continue; // Skip header

                $nip      = trim($row['A'] ?? '');
                $namaGuru = trim($row['B'] ?? '');
                $noHp     = trim($row['C'] ?? '');

                if (empty($namaGuru)) {
                    $skipped++;
                    continue;
                }

                $dataGuru = [
                    'nip'       => !empty($nip) ? $nip : null,
                    'nama_guru' => $namaGuru,
                    'no_hp'     => !empty($noHp) ? $noHp : null,
                ];

                // Cek guru berdasarkan NIP jika ada
                $existingGuru = null;
                if (! empty($nip)) {
                    $existingGuru = $this->guruModel->where('nip', $nip)->first();
                }

                if ($existingGuru) {
                    $this->guruModel->update($existingGuru['id'], $dataGuru);
                    $guruId = $existingGuru['id'];
                    $updated++;
                } else {
                    $guruId = $this->guruModel->insert($dataGuru);
                    $imported++;
                }

                // Otomatis buatkan akun Walas (Username & Password: No. HP)
                if (! empty($noHp)) {
                    $existingUser = $this->userModel->where('ref_id', $guruId)->where('role', 'walas')->first();
                    if ($existingUser) {
                        $this->userModel->update($existingUser['id'], [
                            'username'       => $noHp,
                            'password_hash'  => password_hash($noHp, PASSWORD_BCRYPT),
                            'is_first_login' => 0,
                        ]);
                    } else {
                        if (! $this->userModel->where('username', $noHp)->first()) {
                            $this->userModel->insert([
                                'username'       => $noHp,
                                'password_hash'  => password_hash($noHp, PASSWORD_BCRYPT),
                                'role'           => 'walas',
                                'is_first_login' => 0,
                                'ref_id'         => $guruId,
                            ]);
                        }
                    }
                }
            }

            return redirect()->to('/admin/guru')->with('success', "Proses import guru selesai! {$imported} guru baru ditambahkan, {$updated} diperbarui. Akun login walas otomatis aktif (Username & Password: No. HP).");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memproses berkas: ' . $e->getMessage());
        }
    }

    // ==========================================
    // 6. REKAP LAPORAN HIERARKIS (DRILL-DOWN)
    // ==========================================

    /**
     * Level 1: Rekapitulasi Presensi per Kelas Sekolah
     */
    public function rekapLaporan()
    {
        $periode  = $this->request->getGet('periode') ?: 'all'; // all, hari, minggu, bulan, semester, tahun
        $bulan    = (int)($this->request->getGet('bulan') ?: date('n'));
        $tahun    = (int)($this->request->getGet('tahun') ?: date('Y'));
        $semester = $this->request->getGet('semester') ?: (date('n') >= 7 ? 'ganjil' : 'genap');
        $tanggal  = $this->request->getGet('tanggal') ?: date('Y-m-d');

        [$startDate, $endDate, $labelPeriode] = $this->absensiModel->resolveDateFilter($periode, $bulan, $tahun, $semester, $tanggal);
        $rekapGlobal = $this->absensiModel->getRekapGlobal($startDate, $endDate);

        return view('admin/rekap_laporan', [
            'title'        => 'Rekapitulasi Presensi Global Sekolah',
            'rekapGlobal'  => $rekapGlobal,
            'periode'      => $periode,
            'bulan'        => $bulan,
            'tahun'        => $tahun,
            'semester'     => $semester,
            'tanggal'      => $tanggal,
            'labelPeriode' => $labelPeriode,
        ]);
    }

    /**
     * Level 2: Drill-down Rekap Presensi per Kelas (Daftar Siswa di Kelas Ini)
     */
    public function laporanKelas($kelasId)
    {
        $kelas = $this->kelasModel->select('kelas.*, guru.nama_guru, guru.nip')
                                  ->join('guru', 'guru.id = kelas.walas_id', 'left')
                                  ->find($kelasId);

        if (! $kelas) {
            return redirect()->to('/admin/laporan')->with('error', 'Kelas tidak ditemukan.');
        }

        $periode  = $this->request->getGet('periode') ?: 'all';
        $bulan    = (int)($this->request->getGet('bulan') ?: date('n'));
        $tahun    = (int)($this->request->getGet('tahun') ?: date('Y'));
        $semester = $this->request->getGet('semester') ?: (date('n') >= 7 ? 'ganjil' : 'genap');
        $tanggal  = $this->request->getGet('tanggal') ?: date('Y-m-d');

        [$startDate, $endDate, $labelPeriode] = $this->absensiModel->resolveDateFilter($periode, $bulan, $tahun, $semester, $tanggal);
        $rekapSiswa = $this->absensiModel->getRekapKelas((int)$kelasId, $startDate, $endDate);
        $allKelas   = $this->kelasModel->orderBy('nama_kelas', 'ASC')->findAll();

        return view('admin/laporan_kelas', [
            'title'        => 'Laporan Presensi Kelas ' . $kelas['nama_kelas'],
            'kelas'        => $kelas,
            'allKelas'     => $allKelas,
            'rekapSiswa'   => $rekapSiswa,
            'periode'      => $periode,
            'bulan'        => $bulan,
            'tahun'        => $tahun,
            'semester'     => $semester,
            'tanggal'      => $tanggal,
            'labelPeriode' => $labelPeriode,
        ]);
    }

    /**
     * Level 3: Drill-down Track Record Ketidakhadiran Siswa (Tanggal, Status S/I/A, Keterangan)
     */
    public function laporanSiswa($siswaId)
    {
        $siswa = $this->siswaModel->select('siswa.*, kelas.nama_kelas, kelas.id as kelas_id, guru.nama_guru as nama_walas')
                                  ->join('kelas', 'kelas.id = siswa.kelas_id', 'inner')
                                  ->join('guru', 'guru.id = kelas.walas_id', 'left')
                                  ->find($siswaId);

        if (! $siswa) {
            return redirect()->to('/admin/laporan')->with('error', 'Siswa tidak ditemukan.');
        }

        // Statistik Kehadiran
        $stats = $this->absensiModel->getStatistikSiswa((int)$siswaId);

        // Track record ketidakhadiran (S, I, A) beserta tanggal dan keterangan
        $trackRecord = $this->absensiModel->getTrackRecordSiswa((int)$siswaId);

        // Riwayat tindakan pembinaan siswa ini
        $riwayatPembinaan = $this->pembinaanModel->where('siswa_id', $siswaId)
                                                ->orderBy('tanggal_tindakan', 'DESC')
                                                ->findAll();

        return view('admin/laporan_siswa', [
            'title'            => 'Track Record Kehadiran - ' . $siswa['nama_siswa'],
            'siswa'            => $siswa,
            'stats'            => $stats,
            'trackRecord'      => $trackRecord,
            'riwayatPembinaan' => $riwayatPembinaan,
        ]);
    }

    // ==========================================
    // 6. PENUGASAN GURU PIKET
    // ==========================================
    public function penugasanPiket()
    {
        $guruList = $this->guruModel->orderBy('nama_guru', 'ASC')->findAll();
        $penugasanGrouped = $this->piketPetugasModel->getAllGrouped();

        return view('admin/penugasan_piket', [
            'title'            => 'Pengaturan Penugasan Guru Piket',
            'guruList'         => $guruList,
            'penugasanGrouped' => $penugasanGrouped,
            'hariList'         => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'],
            'shiftList'        => ['Pagi', 'Siang'],
        ]);
    }

    public function simpanPenugasanPiket()
    {
        $hari    = $this->request->getPost('hari');
        $shift   = $this->request->getPost('shift');
        $guruIds = $this->request->getPost('guru_ids') ?: [];

        if (! in_array($hari, ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']) || ! in_array($shift, ['Pagi', 'Siang'])) {
            return redirect()->back()->with('error', 'Hari atau shift tidak valid.');
        }

        $this->piketPetugasModel->syncPetugas($hari, $shift, $guruIds);

        return redirect()->to('/admin/penugasan-piket')->with('success', "Penugasan guru piket untuk {$hari} Shift {$shift} berhasil diperbarui!");
    }

    // ==========================================
    // 7. PENGATURAN JADWAL MENGAJAR GURU (HARI & SHIFT)
    // ==========================================
    public function jadwalGuru()
    {
        $hariList  = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $shiftList = ['Pagi', 'Siang'];

        $namaHariIni = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Senin',
        ];
        $defaultHari = $namaHariIni[(int)date('N')] ?? 'Senin';

        $selectedHari  = $this->request->getGet('hari') ?: $defaultHari;
        $selectedShift = $this->request->getGet('shift') ?: 'Pagi';

        if (! in_array($selectedHari, $hariList)) {
            $selectedHari = 'Senin';
        }
        if (! in_array($selectedShift, $shiftList)) {
            $selectedShift = 'Pagi';
        }

        $guruList = $this->guruModel->orderBy('nama_guru', 'ASC')->findAll();
        
        // Ambil ID guru yang saat ini terjadwal pada hari & shift terpilih
        $assignedGuru = $this->guruJadwalModel->where('hari', $selectedHari)
                                             ->where('shift', $selectedShift)
                                             ->findColumn('guru_id') ?: [];

        // Ambil matriks jadwal lengkap untuk ringkasan
        $matrixJadwal = $this->guruJadwalModel->getJadwalMatrix();

        return view('admin/jadwal_guru', [
            'title'          => 'Pengaturan Jadwal Mengajar Guru',
            'hariList'       => $hariList,
            'shiftList'      => $shiftList,
            'selectedHari'   => $selectedHari,
            'selectedShift'  => $selectedShift,
            'guruList'       => $guruList,
            'assignedGuruIds'=> array_map('intval', $assignedGuru),
            'matrixJadwal'   => $matrixJadwal,
        ]);
    }

    public function simpanJadwalGuru()
    {
        $hari    = $this->request->getPost('hari');
        $shift   = $this->request->getPost('shift');
        $guruIds = $this->request->getPost('guru_ids') ?: [];

        $hariList  = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $shiftList = ['Pagi', 'Siang'];

        if (! in_array($hari, $hariList) || ! in_array($shift, $shiftList)) {
            return redirect()->back()->with('error', 'Hari atau shift tidak valid.');
        }

        $this->guruJadwalModel->syncJadwalByHariAndShift($hari, $shift, $guruIds);
        $count = count($guruIds);

        return redirect()->to("/admin/jadwal-guru?hari={$hari}&shift={$shift}")
                         ->with('success', "Jadwal mengajar untuk hari {$hari} (Shift {$shift}) berhasil diperbarui! Sebanyak {$count} guru ditugaskan.");
    }

    // ==========================================
    // 8. MONITORING PERSENTASE KEHADIRAN GURU & SISWA
    // ==========================================
    public function monitoring()
    {
        $periode  = $this->request->getGet('periode') ?: 'all'; // all, hari, minggu, bulan, semester, tahun
        $bulan    = (int)($this->request->getGet('bulan') ?: date('n'));
        $tahun    = (int)($this->request->getGet('tahun') ?: date('Y'));
        $semester = $this->request->getGet('semester') ?: (date('n') >= 7 ? 'ganjil' : 'genap');
        $tanggal  = $this->request->getGet('tanggal') ?: date('Y-m-d');

        [$startDate, $endDate, $labelPeriode] = $this->absensiModel->resolveDateFilter($periode, $bulan, $tahun, $semester, $tanggal);

        // Statistik Guru
        $statGuru       = $this->absensiGuruModel->getStatistikKehadiranRange($startDate, $endDate);
        $performaGuru   = $this->absensiGuruModel->getPerformaPerGuru($startDate, $endDate);

        // Statistik Siswa
        $statSiswa      = $this->absensiModel->getStatistikKehadiranSiswaRange($startDate, $endDate);
        $performaKelas  = $this->absensiModel->getPerformaPerKelas($startDate, $endDate);

        return view('admin/monitoring', [
            'title'         => 'Monitoring Persentase Kehadiran Guru & Siswa',
            'periode'       => $periode,
            'bulan'         => $bulan,
            'tahun'         => $tahun,
            'semester'      => $semester,
            'tanggal'       => $tanggal,
            'labelPeriode'  => $labelPeriode,
            'statGuru'      => $statGuru,
            'performaGuru'  => $performaGuru,
            'statSiswa'     => $statSiswa,
            'performaKelas' => $performaKelas,
        ]);
    }

    // ==========================================
    // 8. EXPORT LAPORAN EXCEL (.XLSX)
    // ==========================================

    /**
     * Download Excel Rekapitulasi Global Presensi Seluruh Kelas
     */
    public function exportGlobalExcel()
    {
        $periode  = $this->request->getGet('periode') ?: 'all';
        $bulan    = (int)($this->request->getGet('bulan') ?: date('n'));
        $tahun    = (int)($this->request->getGet('tahun') ?: date('Y'));
        $semester = $this->request->getGet('semester') ?: (date('n') >= 7 ? 'ganjil' : 'genap');
        $tanggal  = $this->request->getGet('tanggal') ?: date('Y-m-d');

        [$startDate, $endDate, $labelPeriode] = $this->absensiModel->resolveDateFilter($periode, $bulan, $tahun, $semester, $tanggal);
        $rekapGlobal = $this->absensiModel->getRekapGlobal($startDate, $endDate);
        $this->exportService->exportGlobalPresensi($rekapGlobal, $labelPeriode);
    }

    /**
     * Download Excel Rekap Presensi per Rombel Kelas
     */
    public function exportKelasExcel($kelasId)
    {
        $kelas = $this->kelasModel->select('kelas.*, guru.nama_guru, guru.nip')
                                  ->join('guru', 'guru.id = kelas.walas_id', 'left')
                                  ->find($kelasId);

        if (! $kelas) {
            return redirect()->back()->with('error', 'Kelas tidak ditemukan.');
        }

        $periode  = $this->request->getGet('periode') ?: 'all';
        $bulan    = (int)($this->request->getGet('bulan') ?: date('n'));
        $tahun    = (int)($this->request->getGet('tahun') ?: date('Y'));
        $semester = $this->request->getGet('semester') ?: (date('n') >= 7 ? 'ganjil' : 'genap');
        $tanggal  = $this->request->getGet('tanggal') ?: date('Y-m-d');

        [$startDate, $endDate, $labelPeriode] = $this->absensiModel->resolveDateFilter($periode, $bulan, $tahun, $semester, $tanggal);
        $rekapSiswa = $this->absensiModel->getRekapKelas((int)$kelasId, $startDate, $endDate);
        $this->exportService->exportKelasPresensi($kelas, $rekapSiswa, $labelPeriode);
    }

    /**
     * Download Excel Track Record Individual Siswa
     */
    public function exportSiswaExcel($siswaId)
    {
        $siswa = $this->siswaModel->select('siswa.*, kelas.nama_kelas, kelas.id as kelas_id, guru.nama_guru as nama_walas')
                                  ->join('kelas', 'kelas.id = siswa.kelas_id', 'inner')
                                  ->join('guru', 'guru.id = kelas.walas_id', 'left')
                                  ->find($siswaId);

        if (! $siswa) {
            return redirect()->back()->with('error', 'Siswa tidak ditemukan.');
        }

        $stats            = $this->absensiModel->getStatistikSiswa((int)$siswaId);
        $trackRecord      = $this->absensiModel->getTrackRecordSiswa((int)$siswaId);
        $riwayatPembinaan = $this->pembinaanModel->where('siswa_id', $siswaId)
                                                ->orderBy('tanggal_tindakan', 'DESC')
                                                ->findAll();

        $this->exportService->exportSiswaTrackRecord($siswa, $stats, $trackRecord, $riwayatPembinaan);
    }

    /**
     * Download Excel Laporan Penindakan & Keterlambatan Siswa (Multi-Sheet)
     */
    public function exportPenindakanExcel()
    {
        $pembinaanList = $this->pembinaanModel->getRiwayatPembinaan();
        $terlambatList = $this->keterlambatanSiswaModel->getRekapPeriode(null, null);

        $this->exportService->exportPenindakanSiswa($pembinaanList, $terlambatList);
    }

    /**
     * Download Excel Monitoring Presensi Guru
     */
    public function exportGuruExcel()
    {
        $periode  = $this->request->getGet('periode') ?: 'all';
        $bulan    = (int)($this->request->getGet('bulan') ?: date('n'));
        $tahun    = (int)($this->request->getGet('tahun') ?: date('Y'));
        $semester = $this->request->getGet('semester') ?: (date('n') >= 7 ? 'ganjil' : 'genap');
        $tanggal  = $this->request->getGet('tanggal') ?: date('Y-m-d');

        [$startDate, $endDate, $labelPeriode] = $this->absensiModel->resolveDateFilter($periode, $bulan, $tahun, $semester, $tanggal);

        $performaGuru = $this->absensiGuruModel->getPerformaPerGuru($startDate, $endDate);
        $this->exportService->exportPresensiGuru($performaGuru, $labelPeriode);
    }

    /**
     * Download Excel Monitoring Presensi Siswa
     */
    public function exportSiswaMonitoringExcel()
    {
        $periode  = $this->request->getGet('periode') ?: 'all';
        $bulan    = (int)($this->request->getGet('bulan') ?: date('n'));
        $tahun    = (int)($this->request->getGet('tahun') ?: date('Y'));
        $semester = $this->request->getGet('semester') ?: (date('n') >= 7 ? 'ganjil' : 'genap');
        $tanggal  = $this->request->getGet('tanggal') ?: date('Y-m-d');

        [$startDate, $endDate, $labelPeriode] = $this->absensiModel->resolveDateFilter($periode, $bulan, $tahun, $semester, $tanggal);

        $statSiswa     = $this->absensiModel->getStatistikKehadiranSiswaRange($startDate, $endDate);
        $performaKelas = $this->absensiModel->getPerformaPerKelas($startDate, $endDate);

        $this->exportService->exportSiswaMonitoringExcel($statSiswa, $performaKelas, $labelPeriode);
    }

    // ==========================================
    // 7. RIWAYAT PEMBINAAN SISWA (ANAK BERMASALAH)
    // ==========================================
    public function pembinaan()
    {
        $kelasId       = $this->request->getGet('kelas_id') ? (int)$this->request->getGet('kelas_id') : null;
        $jenisTindakan = $this->request->getGet('jenis_tindakan') ?: null;
        $keyword       = $this->request->getGet('q') ?: null;

        // Ambil riwayat tindakan pembinaan yang telah difilter & tandai duplikat
        $riwayatRaw       = $this->pembinaanModel->getFilteredPembinaan($kelasId, $jenisTindakan, $keyword);
        $dupInfo          = $this->pembinaanModel->tandaiDuplikat($riwayatRaw);
        $riwayatPembinaan = $dupInfo['rows'];
        $totalDuplikat    = $dupInfo['total_duplikat'];

        // Ambil radar anak yang bermasalah:
        // 1. Siswa dengan akumulasi Alpa >= 3
        $db = \Config\Database::connect();
        $whereKelas = $kelasId ? "WHERE s.kelas_id = " . (int)$kelasId : "";
        
        $siswaAlpaBermasalah = $db->query("
            SELECT s.id as siswa_id, s.nisn, s.nama_siswa, k.id as kelas_id, k.nama_kelas, g.nama_guru as nama_walas,
                   COUNT(a.id) as total_alpa,
                   (SELECT COUNT(*) FROM pembinaan p WHERE p.siswa_id = s.id) as total_pembinaan
            FROM siswa s
            JOIN kelas k ON k.id = s.kelas_id
            LEFT JOIN guru g ON g.id = k.walas_id
            JOIN absensi a ON a.siswa_id = s.id AND a.status = 'A'
            $whereKelas
            GROUP BY s.id, s.nisn, s.nama_siswa, k.id, k.nama_kelas, g.nama_guru
            HAVING COUNT(a.id) >= 3
            ORDER BY total_alpa DESC
        ")->getResultArray();

        // 2. Siswa yang sering terlambat >= 3 kali
        $siswaTerlambatBermasalah = $db->query("
            SELECT s.id as siswa_id, s.nisn, s.nama_siswa, k.id as kelas_id, k.nama_kelas, g.nama_guru as nama_walas,
                   COUNT(ks.id) as total_terlambat,
                   SUM(ks.menit_terlambat) as total_menit,
                   (SELECT COUNT(*) FROM pembinaan p WHERE p.siswa_id = s.id) as total_pembinaan
            FROM siswa s
            JOIN kelas k ON k.id = s.kelas_id
            LEFT JOIN guru g ON g.id = k.walas_id
            JOIN keterlambatan_siswa ks ON ks.siswa_id = s.id
            $whereKelas
            GROUP BY s.id, s.nisn, s.nama_siswa, k.id, k.nama_kelas, g.nama_guru
            HAVING COUNT(ks.id) >= 3
            ORDER BY total_terlambat DESC
        ")->getResultArray();

        // Daftar kelas untuk dropdown filter dan form
        $kelasList = $this->kelasModel->orderBy('nama_kelas', 'ASC')->findAll();

        // Daftar seluruh siswa aktif untuk modal input pembinaan
        $siswaList = $this->siswaModel->select('siswa.id, siswa.nama_siswa, siswa.nisn, kelas.nama_kelas, kelas.walas_id')
                                      ->join('kelas', 'kelas.id = siswa.kelas_id')
                                      ->where('siswa.status', 'Aktif')
                                      ->orderBy('kelas.nama_kelas', 'ASC')
                                      ->orderBy('siswa.nama_siswa', 'ASC')
                                      ->findAll();

        // Daftar guru untuk pilihan pembina
        $guruList = $this->guruModel->orderBy('nama_guru', 'ASC')->findAll();

        return view('admin/pembinaan', [
            'title'                    => 'Data Riwayat Pembinaan Siswa Bermasalah',
            'riwayatPembinaan'         => $riwayatPembinaan,
            'totalDuplikat'            => $totalDuplikat,
            'siswaAlpaBermasalah'      => $siswaAlpaBermasalah,
            'siswaTerlambatBermasalah' => $siswaTerlambatBermasalah,
            'kelasList'                => $kelasList,
            'siswaList'                => $siswaList,
            'guruList'                 => $guruList,
            'selectedKelas'            => $kelasId,
            'selectedJenis'            => $jenisTindakan,
            'keyword'                  => $keyword,
        ]);
    }

    /**
     * Simpan Tindakan Pembinaan oleh Admin / Kesiswaan
     */
    public function simpanPembinaan()
    {
        $rules = [
            'siswa_id'          => 'required|is_not_unique[siswa.id]',
            'tanggal_tindakan'  => 'required|valid_date',
            'jenis_tindakan'    => 'required|min_length[3]',
            'catatan_pembinaan' => 'required|min_length[5]',
            'file_bukti'        => [
                'rules'  => 'permit_empty|uploaded[file_bukti]|max_size[file_bukti,2048]|ext_in[file_bukti,jpg,jpeg,png,pdf]',
                'errors' => [
                    'max_size' => 'Ukuran berkas bukti maksimal 2MB.',
                    'ext_in'   => 'Format berkas bukti harus JPG, JPEG, PNG, atau PDF.',
                ],
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $siswaId        = (int)$this->request->getPost('siswa_id');
        $tanggal        = (string)$this->request->getPost('tanggal_tindakan');
        $jenisTindakan  = trim((string)$this->request->getPost('jenis_tindakan'));
        $walasId        = $this->request->getPost('walas_id') ? (int)$this->request->getPost('walas_id') : null;

        // Proteksi anti-dobel: tolak jika siswa + tanggal + jenis tindakan sama sudah tercatat
        if ($this->pembinaanModel->isDuplikat($siswaId, $tanggal, $jenisTindakan)) {
            return redirect()->back()->withInput()->with('error', 'Catatan pembinaan dengan jenis tindakan dan tanggal yang sama untuk siswa ini sudah tercatat sebelumnya (mencegah data dobel).');
        }

        // Upload berkas bukti
        $fileBukti = $this->request->getFile('file_bukti');
        $namaFileBukti = null;

        if ($fileBukti && $fileBukti->isValid() && ! $fileBukti->hasMoved()) {
            $namaFileBukti = $fileBukti->getRandomName();
            $fileBukti->move(FCPATH . 'uploads/pembinaan', $namaFileBukti);
        }

        $data = [
            'tanggal_tindakan'  => $tanggal,
            'siswa_id'          => $siswaId,
            'walas_id'          => $walasId,
            'jenis_tindakan'    => $jenisTindakan,
            'catatan_pembinaan' => trim($this->request->getPost('catatan_pembinaan')),
            'file_bukti'        => $namaFileBukti,
        ];

        $this->pembinaanModel->insert($data);

        $redirectTo = $this->request->getPost('redirect_to') ?: '/admin/pembinaan';
        return redirect()->to($redirectTo)->with('success', 'Catatan pembinaan siswa berhasil disimpan!');
    }

    /**
     * Hapus Data Tindakan Pembinaan
     */
    public function hapusPembinaan($id)
    {
        $pembinaan = $this->pembinaanModel->find((int)$id);
        if ($pembinaan) {
            if (! empty($pembinaan['file_bukti'])) {
                $stillUsed = $this->pembinaanModel->where('file_bukti', $pembinaan['file_bukti'])
                    ->where('id !=', (int)$id)
                    ->countAllResults();
                if ($stillUsed === 0) {
                    $filePath = FCPATH . 'uploads/pembinaan/' . $pembinaan['file_bukti'];
                    if (is_file($filePath)) {
                        @unlink($filePath);
                    }
                }
            }
            $this->pembinaanModel->delete((int)$id);
            return redirect()->back()->with('success', 'Catatan pembinaan berhasil dihapus.');
        }

        return redirect()->back()->with('error', 'Data pembinaan tidak ditemukan.');
    }

    /**
     * Bersihkan seluruh catatan pembinaan yang dobel (menyisakan 1 catatan terbaik per grup)
     */
    public function bersihkanDuplikatPembinaan()
    {
        $kelasId = $this->request->getPost('kelas_id') ? (int)$this->request->getPost('kelas_id') : null;
        $result  = $this->pembinaanModel->bersihkanDuplikat($kelasId, false);

        if ($result['deleted'] > 0) {
            return redirect()->back()->with('success', "Berhasil membersihkan {$result['deleted']} catatan pembinaan dobel dari {$result['groups']} grup duplikat (1 catatan terbaik di tiap grup tetap dipertahankan).");
        }

        return redirect()->back()->with('info', 'Tidak ditemukan catatan pembinaan yang dobel.');
    }

    // ==========================================
    // 8. PENGATURAN JAM MASUK & KETERLAMBATAN GURU
    // ==========================================
    public function keterlambatanGuru()
    {
        $startDate = $this->request->getGet('start_date') ?: date('Y-m-01');
        $endDate   = $this->request->getGet('end_date') ?: date('Y-m-d');
        $guruId    = $this->request->getGet('guru_id') ? (int)$this->request->getGet('guru_id') : null;
        $shift     = $this->request->getGet('shift') ?: null;

        $jamMasukPagi  = $this->pengaturanModel->getSetting('jam_masuk_pagi', '06:30');
        $jamMasukSiang = $this->pengaturanModel->getSetting('jam_masuk_siang', '12:30');
        $toleransi     = (int)$this->pengaturanModel->getSetting('toleransi_menit', '0');

        $keterlambatanList = $this->absensiGuruModel->getKeterlambatanList($startDate, $endDate, $guruId, $shift);
        $guruList          = $this->guruModel->orderBy('nama_guru', 'ASC')->findAll();

        // Hitung statistik ringkas
        $totalTerlambat = count($keterlambatanList);
        $totalMenit = array_sum(array_column($keterlambatanList, 'menit_terlambat'));
        $rataMenit = $totalTerlambat > 0 ? round($totalMenit / $totalTerlambat, 1) : 0;

        return view('admin/keterlambatan_guru', [
            'title'             => 'Catatan Keterlambatan Guru',
            'startDate'         => $startDate,
            'endDate'           => $endDate,
            'guruId'            => $guruId,
            'shift'             => $shift,
            'jamMasukPagi'      => $jamMasukPagi,
            'jamMasukSiang'     => $jamMasukSiang,
            'toleransi'         => $toleransi,
            'keterlambatanList' => $keterlambatanList,
            'guruList'          => $guruList,
            'totalTerlambat'    => $totalTerlambat,
            'totalMenit'        => $totalMenit,
            'rataMenit'         => $rataMenit,
        ]);
    }

    public function simpanPengaturanJam()
    {
        $jamPagi   = $this->request->getPost('jam_masuk_pagi') ?: '06:30';
        $jamSiang  = $this->request->getPost('jam_masuk_siang') ?: '12:30';
        $toleransi = (int)($this->request->getPost('toleransi_menit') ?? 0);

        $this->pengaturanModel->setSetting('jam_masuk_pagi', $jamPagi, 'Standar batas jam masuk kedatangan guru shift pagi');
        $this->pengaturanModel->setSetting('jam_masuk_siang', $jamSiang, 'Standar batas jam masuk kedatangan guru shift siang');
        $this->pengaturanModel->setSetting('toleransi_menit', (string)$toleransi, 'Toleransi keterlambatan dalam menit');

        return redirect()->to('/admin/keterlambatan-guru')->with('success', "Pengaturan jam kedatangan berhasil disimpan! (Pagi: {$jamPagi}, Siang: {$jamSiang})");
    }

    public function exportKeterlambatanGuruExcel()
    {
        $startDate = $this->request->getGet('start_date') ?: date('Y-m-01');
        $endDate   = $this->request->getGet('end_date') ?: date('Y-m-d');
        $guruId    = $this->request->getGet('guru_id') ? (int)$this->request->getGet('guru_id') : null;
        $shift     = $this->request->getGet('shift') ?: null;

        $keterlambatanList = $this->absensiGuruModel->getKeterlambatanList($startDate, $endDate, $guruId, $shift);

        return $this->exportService->exportKeterlambatanGuruExcel($keterlambatanList, $startDate, $endDate);
    }

    // ==========================================
    // 8B. LAPORAN KETERLAMBATAN SISWA GLOBAL (ADMIN PUSAT)
    // ==========================================
    public function keterlambatanSiswa()
    {
        $startDate      = $this->request->getGet('start_date') ?: date('Y-m-01');
        $endDate        = $this->request->getGet('end_date') ?: date('Y-m-d');
        $kelasId        = $this->request->getGet('kelas_id') ? (int)$this->request->getGet('kelas_id') : null;
        $statusDisiplin = $this->request->getGet('status_disiplin') ?: null;
        $search         = $this->request->getGet('q') ? trim($this->request->getGet('q')) : null;
        $shift          = $this->request->getGet('shift') ?: null;

        // 1. Data Ringkasan Statistik KPI
        $stats = $this->keterlambatanSiswaModel->getStatistikKeterlambatanGlobal($startDate, $endDate, $kelasId);

        // 2. Tab 1: Rekap Seluruh Siswa Lintas Kelas
        $rekapSiswa = $this->keterlambatanSiswaModel->getRekapKeterlambatanGlobal($startDate, $endDate, $kelasId, $statusDisiplin, $search);

        // 3. Tab 2: Rekap Per Rombel / Analitik Ranking Kelas
        $rekapKelas = $this->keterlambatanSiswaModel->getRekapKeterlambatanPerKelas($startDate, $endDate);

        // 4. Tab 3: Log Riwayat Piket Sekolah Terpadu
        $builderLog = $this->keterlambatanSiswaModel
            ->select('keterlambatan_siswa.*, siswa.nama_siswa, siswa.nisn, kelas.nama_kelas, users.username as pencatat')
            ->join('siswa', 'siswa.id = keterlambatan_siswa.siswa_id')
            ->join('kelas', 'kelas.id = siswa.kelas_id', 'left')
            ->join('users', 'users.id = keterlambatan_siswa.dicatat_oleh', 'left')
            ->where('keterlambatan_siswa.tanggal >=', $startDate)
            ->where('keterlambatan_siswa.tanggal <=', $endDate);

        if ($kelasId) {
            $builderLog->where('siswa.kelas_id', $kelasId);
        }
        if ($shift) {
            $builderLog->where('keterlambatan_siswa.shift', $shift);
        }
        if ($search) {
            $builderLog->groupStart()
                       ->like('siswa.nama_siswa', $search)
                       ->orLike('siswa.nisn', $search)
                       ->groupEnd();
        }

        $logTerlambat = $builderLog->orderBy('keterlambatan_siswa.tanggal', 'DESC')
                                   ->orderBy('keterlambatan_siswa.jam_masuk', 'DESC')
                                   ->findAll();

        // 5. Data Referensi Dropdown
        $kelasList   = $this->kelasModel->orderBy('nama_kelas', 'ASC')->findAll();
        $daftarSiswa = $this->siswaModel->select('siswa.id, siswa.nama_siswa, siswa.nisn, kelas.nama_kelas')
                                        ->join('kelas', 'kelas.id = siswa.kelas_id', 'left')
                                        ->where('siswa.status', 'Aktif')
                                        ->orderBy('siswa.nama_siswa', 'ASC')
                                        ->findAll();

        return view('admin/keterlambatan_siswa', [
            'title'          => 'Laporan Keterlambatan Siswa',
            'startDate'      => $startDate,
            'endDate'        => $endDate,
            'kelasId'        => $kelasId,
            'statusDisiplin' => $statusDisiplin,
            'search'         => $search,
            'shift'          => $shift,
            'stats'          => $stats,
            'rekapSiswa'     => $rekapSiswa,
            'rekapKelas'     => $rekapKelas,
            'logTerlambat'   => $logTerlambat,
            'kelasList'      => $kelasList,
            'daftarSiswa'    => $daftarSiswa,
        ]);
    }

    public function exportKeterlambatanSiswaExcel()
    {
        $startDate      = $this->request->getGet('start_date') ?: date('Y-m-01');
        $endDate        = $this->request->getGet('end_date') ?: date('Y-m-d');
        $kelasId        = $this->request->getGet('kelas_id') ? (int)$this->request->getGet('kelas_id') : null;
        $statusDisiplin = $this->request->getGet('status_disiplin') ?: null;
        $search         = $this->request->getGet('q') ? trim($this->request->getGet('q')) : null;

        $stats      = $this->keterlambatanSiswaModel->getStatistikKeterlambatanGlobal($startDate, $endDate, $kelasId);
        $rekapSiswa = $this->keterlambatanSiswaModel->getRekapKeterlambatanGlobal($startDate, $endDate, $kelasId, $statusDisiplin, $search);
        $rekapKelas = $this->keterlambatanSiswaModel->getRekapKeterlambatanPerKelas($startDate, $endDate);

        $builderLog = $this->keterlambatanSiswaModel
            ->select('keterlambatan_siswa.*, siswa.nama_siswa, siswa.nisn, kelas.nama_kelas, users.username as pencatat')
            ->join('siswa', 'siswa.id = keterlambatan_siswa.siswa_id')
            ->join('kelas', 'kelas.id = siswa.kelas_id', 'left')
            ->join('users', 'users.id = keterlambatan_siswa.dicatat_oleh', 'left')
            ->where('keterlambatan_siswa.tanggal >=', $startDate)
            ->where('keterlambatan_siswa.tanggal <=', $endDate);

        if ($kelasId) {
            $builderLog->where('siswa.kelas_id', $kelasId);
        }
        $logTerlambat = $builderLog->orderBy('keterlambatan_siswa.tanggal', 'DESC')
                                   ->orderBy('keterlambatan_siswa.jam_masuk', 'DESC')
                                   ->findAll();

        $namaKelas = null;
        if ($kelasId) {
            $k = $this->kelasModel->find($kelasId);
            $namaKelas = $k['nama_kelas'] ?? null;
        }

        return $this->exportService->exportKeterlambatanSiswaGlobalExcel($stats, $rekapKelas, $rekapSiswa, $logTerlambat, $startDate, $endDate, $namaKelas);
    }

    // ==========================================
    // 9. KALENDER PENDIDIKAN & HARI LIBUR SEKOLAH
    // ==========================================
    public function kalenderPendidikan()
    {
        $agendaList = $this->kalenderPendidikanModel->getAllAgenda();
        $kelasList  = $this->kelasModel->orderBy('nama_kelas', 'ASC')->findAll();

        return view('admin/kalender_pendidikan', [
            'title'      => 'Kalender Pendidikan & Hari Libur Sekolah',
            'agendaList' => $agendaList,
            'kelasList'  => $kelasList,
        ]);
    }

    public function simpanKalenderPendidikan()
    {
        $id = $this->request->getPost('id');

        $rules = [
            'nama_agenda'    => 'required|min_length[3]',
            'tanggal_mulai'  => 'required|valid_date',
            'tanggal_selesai'=> 'required|valid_date',
            'tipe'           => 'required|in_list[libur,acara]',
            'keterangan_kbm' => 'required|in_list[bebas_absen,wajib_absen]',
            'target_tingkat' => 'required|in_list[semua,X,XI,XII]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $tanggalMulai   = $this->request->getPost('tanggal_mulai');
        $tanggalSelesai = $this->request->getPost('tanggal_selesai');

        if (strtotime($tanggalSelesai) < strtotime($tanggalMulai)) {
            return redirect()->back()->withInput()->with('error', 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
        }

        $targetKelasId = $this->request->getPost('target_kelas_id') ? (int)$this->request->getPost('target_kelas_id') : null;

        $data = [
            'nama_agenda'    => trim($this->request->getPost('nama_agenda')),
            'tanggal_mulai'  => $tanggalMulai,
            'tanggal_selesai'=> $tanggalSelesai,
            'tipe'           => $this->request->getPost('tipe'),
            'keterangan_kbm' => $this->request->getPost('keterangan_kbm'),
            'target_tingkat' => $this->request->getPost('target_tingkat'),
            'target_kelas_id'=> $targetKelasId,
            'keterangan'     => trim($this->request->getPost('keterangan') ?? ''),
        ];

        if (! empty($id)) {
            $this->kalenderPendidikanModel->update($id, $data);
            $msg = 'Agenda kalender pendidikan berhasil diperbarui!';
        } else {
            $this->kalenderPendidikanModel->insert($data);
            $msg = 'Agenda kalender pendidikan berhasil ditambahkan!';
        }

        // Jika agenda bertipe libur atau bebas absen, otomatis bersihkan presensi yang terlanjur terisi pada rentang tanggal tersebut
        if ($data['tipe'] === 'libur' || $data['keterangan_kbm'] === 'bebas_absen') {
            $deleted = $this->absensiModel->deletePresensiByDateRangeAndTarget(
                $tanggalMulai,
                $tanggalSelesai,
                $data['target_tingkat'],
                $targetKelasId
            );
            if ($deleted > 0) {
                $msg .= " Sebanyak {$deleted} data presensi yang terlanjur terisi pada rentang tanggal tersebut telah otomatis dibersihkan (status dikosongkan).";
            }
        }

        return redirect()->to('/admin/kalender-pendidikan')->with('success', $msg);
    }

    public function hapusKalenderPendidikan($id)
    {
        $this->kalenderPendidikanModel->delete($id);
        return redirect()->to('/admin/kalender-pendidikan')->with('success', 'Agenda kalender pendidikan berhasil dihapus.');
    }

    // ==========================================
    // 12. EVALUASI ROMBEL RAPAT AKHIR SEMESTER
    // ==========================================
    public function evaluasiSemester()
    {
        $kelasList = $this->kelasModel->getKelasWithWalas();
        $selectedKelasId = (int)($this->request->getGet('kelas_id') ?: ($kelasList[0]['id'] ?? 0));

        $selectedKelas = null;
        foreach ($kelasList as $k) {
            if ((int)$k['id'] === $selectedKelasId) {
                $selectedKelas = $k;
                break;
            }
        }
        if (! $selectedKelas && ! empty($kelasList)) {
            $selectedKelas = $kelasList[0];
            $selectedKelasId = (int)$selectedKelas['id'];
        }

        $semester     = $this->request->getGet('semester') ?: (date('n') >= 7 ? '1' : '2');
        $tahun        = $this->request->getGet('tahun') ?: date('Y');
        $minAlpa      = (int)($this->request->getGet('min_alpa') ?: 3);
        $minTerlambat = (int)($this->request->getGet('min_terlambat') ?: 3);
        $minKasus     = (int)($this->request->getGet('min_kasus') ?: 1);

        if ($semester === '1') {
            $startDate = $tahun . '-07-01';
            $endDate   = $tahun . '-12-31';
            $labelPeriode = "Semester 1 (Ganjil) {$tahun}";
        } else {
            $startDate = $tahun . '-01-01';
            $endDate   = $tahun . '-06-30';
            $labelPeriode = "Semester 2 (Genap) {$tahun}";
        }

        $dinamika         = [];
        $rekapSiswa       = [];
        $siswaBermasalah  = [];
        $riwayatPembinaan = [];

        if ($selectedKelasId > 0) {
            // 1. Dinamika Rombel Awal L/P vs Mutasi Keluar L/P vs Akhir Aktif L/P
            $dinamika = $this->siswaModel->getDinamikaSiswaKelas($selectedKelasId, $startDate, $endDate);

            // 2. Rekap Presensi Lengkap (H, S, I, A, Terlambat T, L/P)
            $rekapSiswa = $this->absensiModel->getRekapKelas($selectedKelasId, $startDate, $endDate);

            // 3. Riwayat Kasus Pembinaan Siswa di kelas terpilih
            $riwayatPembinaan = $this->pembinaanModel
                ->select('pembinaan.*, siswa.nama_siswa, siswa.nisn, guru.nama_guru as nama_walas')
                ->join('siswa', 'siswa.id = pembinaan.siswa_id')
                ->join('guru', 'guru.id = pembinaan.walas_id', 'left')
                ->where('siswa.kelas_id', $selectedKelasId)
                ->where('pembinaan.tanggal_tindakan >=', $startDate)
                ->where('pembinaan.tanggal_tindakan <=', $endDate)
                ->orderBy('pembinaan.tanggal_tindakan', 'DESC')
                ->findAll();

            $kasusPerSiswa = [];
            foreach ($riwayatPembinaan as $p) {
                $sId = (int)$p['siswa_id'];
                $kasusPerSiswa[$sId][] = $p;
            }

            // 4. Filter Siswa Bermasalah Berdasarkan Threshold Rapat
            foreach ($rekapSiswa as $item) {
                $sId        = (int)$item['siswa_id'];
                $alpa       = (int)($item['total_a'] ?? 0);
                $terlambat  = (int)($item['total_t'] ?? 0);
                $kasusList  = $kasusPerSiswa[$sId] ?? [];
                $totalKasus = count($kasusList);
                $hasSP      = $totalKasus >= $minKasus;

                if ($alpa >= $minAlpa || $terlambat >= $minTerlambat || $hasSP) {
                    $item['kasus_pembinaan'] = $kasusList;
                    $item['total_kasus_sp']  = $totalKasus;
                    $siswaBermasalah[] = $item;
                }
            }
        }

        return view('admin/evaluasi_semester', [
            'title'            => 'Rapat Evaluasi Akhir Semester Seluruh Rombel',
            'kelasList'        => $kelasList,
            'selectedKelasId'  => $selectedKelasId,
            'selectedKelas'    => $selectedKelas,
            'semester'         => $semester,
            'tahun'            => $tahun,
            'labelPeriode'     => $labelPeriode,
            'startDate'        => $startDate,
            'endDate'          => $endDate,
            'minAlpa'          => $minAlpa,
            'minTerlambat'     => $minTerlambat,
            'minKasus'         => $minKasus,
            'dinamika'         => $dinamika,
            'rekapSiswa'       => $rekapSiswa,
            'siswaBermasalah'  => $siswaBermasalah,
            'riwayatPembinaan' => $riwayatPembinaan,
        ]);
    }

    /**
     * Export Evaluasi Semester ke File Excel oleh Admin
     */
    public function exportEvaluasiSemesterExcel()
    {
        $selectedKelasId = (int)$this->request->getGet('kelas_id');
        $kelasList       = $this->kelasModel->getKelasWithWalas();

        $selectedKelas = null;
        foreach ($kelasList as $k) {
            if ((int)$k['id'] === $selectedKelasId) {
                $selectedKelas = $k;
                break;
            }
        }
        if (! $selectedKelas && ! empty($kelasList)) {
            $selectedKelas = $kelasList[0];
            $selectedKelasId = (int)$selectedKelas['id'];
        }

        if (! $selectedKelas) {
            return redirect()->back()->with('error', 'Silakan pilih kelas terlebih dahulu.');
        }

        $semester     = $this->request->getGet('semester') ?: (date('n') >= 7 ? '1' : '2');
        $tahun        = $this->request->getGet('tahun') ?: date('Y');
        $minAlpa      = (int)($this->request->getGet('min_alpa') ?: 3);
        $minTerlambat = (int)($this->request->getGet('min_terlambat') ?: 3);
        $minKasus     = (int)($this->request->getGet('min_kasus') ?: 1);

        if ($semester === '1') {
            $startDate = $tahun . '-07-01';
            $endDate   = $tahun . '-12-31';
            $labelPeriode = "Semester 1 (Ganjil)";
        } else {
            $startDate = $tahun . '-01-01';
            $endDate   = $tahun . '-06-30';
            $labelPeriode = "Semester 2 (Genap)";
        }

        $dinamika   = $this->siswaModel->getDinamikaSiswaKelas($selectedKelasId, $startDate, $endDate);
        $rekapSiswa = $this->absensiModel->getRekapKelas($selectedKelasId, $startDate, $endDate);

        $riwayatPembinaan = $this->pembinaanModel
            ->where('pembinaan.tanggal_tindakan >=', $startDate)
            ->where('pembinaan.tanggal_tindakan <=', $endDate)
            ->findAll();
        $kasusPerSiswa = [];
        foreach ($riwayatPembinaan as $p) {
            $sId = (int)$p['siswa_id'];
            $kasusPerSiswa[$sId][] = $p;
        }

        $siswaBermasalah = [];
        foreach ($rekapSiswa as $item) {
            $sId        = (int)$item['siswa_id'];
            $alpa       = (int)($item['total_a'] ?? 0);
            $terlambat  = (int)($item['total_t'] ?? 0);
            $kasusList  = $kasusPerSiswa[$sId] ?? [];
            $totalKasus = count($kasusList);
            $hasSP      = $totalKasus >= $minKasus;

            if ($alpa >= $minAlpa || $terlambat >= $minTerlambat || $hasSP) {
                $item['kasus_pembinaan'] = $kasusList;
                $item['total_kasus_sp']  = $totalKasus;
                $siswaBermasalah[] = $item;
            }
        }

        $tahunAjaran = $tahun . '/' . ((int)$tahun + 1);
        $this->exportService->exportEvaluasiSemester($selectedKelas, $dinamika, $rekapSiswa, $siswaBermasalah, $labelPeriode, $tahunAjaran);
    }
}


