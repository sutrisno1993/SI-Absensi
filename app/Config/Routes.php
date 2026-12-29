<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Landing page -> redirect ke login
$routes->get('/', 'AuthController::login');
$routes->get('login', 'AuthController::login');
$routes->get('logout', 'AuthController::logout');

// Auth Routes
$routes->group('auth', static function ($routes) {
    $routes->get('login', 'AuthController::login');
    $routes->post('login', 'AuthController::attemptLogin');
    $routes->get('logout', 'AuthController::logout');
    $routes->get('ganti-password', 'AuthController::gantiPassword', ['filter' => 'auth']);
    $routes->post('update-password', 'AuthController::updatePassword', ['filter' => 'auth']);
});

// Admin Route Group (Filter: auth, role:admin)
$routes->group('admin', ['filter' => ['auth', 'role:admin']], static function ($routes) {
    $routes->get('/', 'AdminController::index');
    
    // Master Guru & Import
    $routes->get('guru', 'AdminController::guru');
    $routes->post('guru/simpan', 'AdminController::simpanGuru');
    $routes->get('guru/hapus/(:num)', 'AdminController::hapusGuru/$1');
    $routes->get('guru/download-template', 'AdminController::downloadTemplateGuru');
    $routes->post('guru/import', 'AdminController::importGuru');
    
    // Master Kelas
    $routes->get('kelas', 'AdminController::kelas');
    $routes->post('kelas/simpan', 'AdminController::simpanKelas');
    $routes->get('kelas/hapus/(:num)', 'AdminController::hapusKelas/$1');
    
    // Master Siswa & Import
    $routes->get('siswa', 'AdminController::siswa');
    $routes->post('siswa/simpan', 'AdminController::simpanSiswa');
    $routes->post('siswa/toggle-status/(:num)', 'AdminController::toggleStatusSiswa/$1');
    $routes->get('siswa/hapus/(:num)', 'AdminController::hapusSiswa/$1');
    $routes->get('siswa/download-template', 'AdminController::downloadTemplateSiswa');
    $routes->get('siswa/export-excel', 'AdminController::exportMasterSiswaExcel');
    $routes->post('siswa/import', 'AdminController::importSiswa');
    $routes->post('siswa/import/confirm', 'AdminController::confirmImportSiswa');
    $routes->post('siswa/import/cancel', 'AdminController::cancelImportSiswa');
    $routes->get('siswa/import/report/(:segment)/(:alpha)', 'AdminController::downloadImportSiswaReport/$1/$2');

    // Integrasi & Sinkronisasi LMS
    $routes->get('lms-sync', 'LmsSyncController::index');
    $routes->post('lms-sync/pull-master', 'LmsSyncController::pullMaster');
    $routes->post('lms-sync/retry-failed', 'LmsSyncController::retryFailed');
    $routes->post('lms-sync/retry/(:num)', 'LmsSyncController::retryOne/$1');
    $routes->post('lms-sync/sync-historical', 'LmsSyncController::syncHistorical');
    $routes->post('siswa/auto-detect-gender', 'AdminController::autoDetectGender');
    $routes->post('siswa/simpan-gender-batch', 'AdminController::simpanGenderBatch');
    
    // Pengguna / User & Reset Password
    $routes->get('users', 'AdminController::users');
    $routes->post('users/simpan', 'AdminController::simpanUser');
    $routes->get('users/reset-password/(:num)', 'AdminController::resetPassword/$1');
    $routes->get('users/hapus/(:num)', 'AdminController::hapusUser/$1');

    // Laporan Presensi Hierarkis (Drill-Down) & Export Excel
    $routes->get('laporan', 'AdminController::rekapLaporan');
    $routes->get('laporan/export-global-excel', 'AdminController::exportGlobalExcel');
    $routes->get('laporan/export-penindakan-excel', 'AdminController::exportPenindakanExcel');
    $routes->get('laporan/kelas/(:num)', 'AdminController::laporanKelas/$1');
    $routes->get('laporan/export-kelas-excel/(:num)', 'AdminController::exportKelasExcel/$1');
    $routes->get('laporan/siswa/(:num)', 'AdminController::laporanSiswa/$1');
    $routes->get('laporan/export-siswa-excel/(:num)', 'AdminController::exportSiswaExcel/$1');

    // Penugasan Guru Piket
    $routes->get('penugasan-piket', 'AdminController::penugasanPiket');
    $routes->post('penugasan-piket/simpan', 'AdminController::simpanPenugasanPiket');

    // Jadwal Mengajar Guru (Hari & Shift)
    $routes->get('jadwal-guru', 'AdminController::jadwalGuru');
    $routes->post('jadwal-guru/simpan', 'AdminController::simpanJadwalGuru');

    // Monitoring Persentase Kehadiran Guru & Siswa
    $routes->get('monitoring', 'AdminController::monitoring');
    $routes->get('monitoring/export-guru-excel', 'AdminController::exportGuruExcel');
    $routes->get('monitoring/export-siswa-excel', 'AdminController::exportSiswaMonitoringExcel');

    // Riwayat Pembinaan Siswa (Anak Bermasalah)
    $routes->get('pembinaan', 'AdminController::pembinaan');
    $routes->post('pembinaan/simpan', 'AdminController::simpanPembinaan');
    $routes->get('pembinaan/hapus/(:num)', 'AdminController::hapusPembinaan/$1');
    $routes->post('pembinaan/hapus/(:num)', 'AdminController::hapusPembinaan/$1');
    $routes->post('pembinaan/bersihkan-duplikat', 'AdminController::bersihkanDuplikatPembinaan');

    // Catatan Keterlambatan Guru & Pengaturan Jam Masuk
    $routes->get('keterlambatan-guru', 'AdminController::keterlambatanGuru');
    $routes->post('keterlambatan-guru/pengaturan', 'AdminController::simpanPengaturanJam');
    $routes->get('keterlambatan-guru/export-excel', 'AdminController::exportKeterlambatanGuruExcel');

    // Laporan Keterlambatan Siswa Global (Multi-Rombel)
    $routes->get('keterlambatan-siswa', 'AdminController::keterlambatanSiswa');
    $routes->get('keterlambatan-siswa/export-excel', 'AdminController::exportKeterlambatanSiswaExcel');

    // Kalender Pendidikan & Hari Libur Sekolah
    $routes->get('kalender-pendidikan', 'AdminController::kalenderPendidikan');
    $routes->post('kalender-pendidikan/simpan', 'AdminController::simpanKalenderPendidikan');
    $routes->get('kalender-pendidikan/hapus/(:num)', 'AdminController::hapusKalenderPendidikan/$1');

    // Evaluasi Rombel Rapat Akhir Semester (Dinamika L/P, Mutasi Berkas, Pelanggaran & Pembinaan)
    $routes->get('evaluasi-semester', 'AdminController::evaluasiSemester');
    $routes->get('evaluasi-semester/export-excel', 'AdminController::exportEvaluasiSemesterExcel');
    $routes->post('siswa/nonaktifkan', 'AdminController::nonaktifkanSiswa');

    // Data Master LMS Fase 1 (Tahun Ajaran, Jurusan, Mapel, Plotting Guru-Kelas-Mapel, Penyematan Jabatan)
    $routes->get('tahun-ajaran', 'MasterLmsController::tahunAjaran');
    $routes->post('tahun-ajaran/simpan', 'MasterLmsController::simpanTahunAjaran');
    $routes->post('tahun-ajaran/aktifkan/(:num)', 'MasterLmsController::aktifkanTahunAjaran/$1');
    $routes->get('tahun-ajaran/hapus/(:num)', 'MasterLmsController::hapusTahunAjaran/$1');

    $routes->get('jurusan', 'MasterLmsController::jurusan');
    $routes->post('jurusan/simpan', 'MasterLmsController::simpanJurusan');
    $routes->get('jurusan/hapus/(:num)', 'MasterLmsController::hapusJurusan/$1');

    $routes->get('mapel', 'MasterLmsController::mapel');
    $routes->post('mapel/simpan', 'MasterLmsController::simpanMapel');
    $routes->get('mapel/hapus/(:num)', 'MasterLmsController::hapusMapel/$1');

    $routes->get('struktur-mapel', 'MasterLmsController::strukturMapel');
    $routes->post('struktur-mapel/simpan', 'MasterLmsController::simpanStrukturMapel');
    $routes->post('struktur-mapel/update-jp/(:num)', 'MasterLmsController::updateJpStruktur/$1');
    $routes->get('struktur-mapel/hapus/(:num)', 'MasterLmsController::hapusStrukturMapel/$1');

    $routes->get('plotting', 'MasterLmsController::plotting');
    $routes->post('plotting/simpan', 'MasterLmsController::simpanPlotting');
    $routes->post('plotting/simpan-batch', 'MasterLmsController::simpanPlottingBatch');
    $routes->get('plotting/hapus/(:num)', 'MasterLmsController::hapusPlotting/$1');

    $routes->get('penugasan-guru', 'MasterLmsController::penugasanGuru');
    $routes->post('penugasan-guru/simpan', 'MasterLmsController::simpanPenugasanGuru');
    $routes->get('penugasan-guru/hapus/(:num)', 'MasterLmsController::hapusPenugasanGuru/$1');

    // Integrasi API Bridge SI-Absensi <-> LMS (Sinkron Master & Kirim Ulang Outbox)
    $routes->get('lms-sync', 'LmsSyncController::index');
    $routes->post('lms-sync/pull-master', 'LmsSyncController::pullMaster');
    $routes->post('lms-sync/retry-failed', 'LmsSyncController::retryFailed');
    $routes->post('lms-sync/retry/(:num)', 'LmsSyncController::retryOne/$1');
});

// Guru Piket Route Group (Filter: auth, role:admin,guru,walas,guru_piket)
$routes->group('piket', ['filter' => ['auth', 'role:admin,guru,walas,guru_piket']], static function ($routes) {
    $routes->get('/', 'PiketController::index');
    $routes->get('guru-absen', 'PiketController::guruAbsen');
    $routes->post('guru-absen/simpan', 'PiketController::simpanAbsensiGuru');
    $routes->get('siswa-terlambat', 'PiketController::siswaTerlambat');
    $routes->post('siswa-terlambat/simpan', 'PiketController::simpanSiswaTerlambat');
    $routes->get('siswa-terlambat/hapus/(:num)', 'PiketController::hapusSiswaTerlambat/$1');
    $routes->get('rekap', 'PiketController::rekap');
    $routes->get('rekap/export-excel', 'PiketController::exportRekapPiketExcel');
    $routes->get('export-rekap-excel', 'PiketController::exportRekapPiketExcel');
});

// Walas Route Group (Filter: auth, role:walas, force_change_pwd)
$routes->group('walas', ['filter' => ['auth', 'role:walas', 'force_change_pwd']], static function ($routes) {
    $routes->get('/', 'WalasController::index');
    $routes->get('absen', 'WalasController::absen');
    $routes->post('absen/simpan', 'WalasController::simpanAbsen');
    $routes->post('absen/hapus', 'WalasController::hapusPresensiTanggal');
    $routes->get('rekap', 'WalasController::rekap');
    $routes->get('rekap/export-excel', 'WalasController::exportRekapExcel');
    $routes->get('export-rekap-excel', 'WalasController::exportRekapExcel');
    $routes->post('pembinaan/simpan', 'WalasController::simpanPembinaan');
    $routes->post('pembinaan/hapus/(:num)', 'WalasController::hapusPembinaan/$1');
    $routes->post('pembinaan/bersihkan-duplikat', 'WalasController::bersihkanDuplikatPembinaan');
    $routes->post('tandai-libur', 'WalasController::tandaiLiburAcara');
    $routes->post('batalkan-libur', 'WalasController::batalkanTandaiLibur');
    
    // Laporan Keterlambatan Kelas Siswa
    $routes->get('keterlambatan', 'WalasController::keterlambatan');
    $routes->get('keterlambatan/export-excel', 'WalasController::exportKeterlambatanExcel');

    // Evaluasi Rombel Rapat Akhir Semester
    $routes->get('evaluasi-semester', 'WalasController::evaluasiSemester');
    $routes->get('evaluasi-semester/export-excel', 'WalasController::exportEvaluasiSemesterExcel');

    // Manajemen Siswa Kelas (Tambah, Edit, Aktif / Nonaktifkan)
    $routes->get('siswa', 'WalasController::siswa');
    $routes->get('siswa/export-excel', 'WalasController::exportSiswaKelasExcel');
    $routes->post('siswa/simpan', 'WalasController::simpanSiswa');
    $routes->post('siswa/toggle-status/(:num)', 'WalasController::toggleStatusSiswa/$1');
    $routes->post('siswa/nonaktifkan', 'WalasController::nonaktifkanSiswa');
    $routes->post('siswa/auto-detect-gender', 'WalasController::autoDetectGender');
    $routes->post('siswa/simpan-gender-batch', 'WalasController::simpanGenderBatch');

    // Manajemen Akun Khusus Perwakilan Kelas
    $routes->get('akun-siswa', 'WalasController::akunSiswa');
    $routes->post('akun-siswa/generate', 'WalasController::generateAkunKelas');
    $routes->post('akun-siswa/reset-kelas', 'WalasController::resetPasswordAkunKelas');
    $routes->post('akun-siswa/reset/(:num)', 'WalasController::resetPasswordSiswa/$1');
    $routes->post('akun-siswa/reset-semua', 'WalasController::resetSemuaPassword');
});

// PJ Kelas / Murid Route Group (Filter: auth, role:pj_kelas,murid)
$routes->group('pj', ['filter' => ['auth', 'role:pj_kelas,murid']], static function ($routes) {
    $routes->get('/', 'PjKelasController::index');
    $routes->get('absen', 'PjKelasController::index');
    $routes->post('simpan', 'PjKelasController::simpan');
    $routes->post('absen/hapus', 'PjKelasController::kosongkanAbsen');
    $routes->post('kosongkan', 'PjKelasController::kosongkanAbsen');
    $routes->post('upload-foto', 'PjKelasController::uploadFoto');
    $routes->get('rekap', 'PjKelasController::rekap');
});

// Halaman Publik Live Presensi Orang Tua Murid (Tanpa Login)
$routes->get('live-presensi/(:segment)', 'LivePresensiController::show/$1');

// Fitur KBM LMS & Asesmen Live Guru (Filter: auth, role:guru,walas,guru_piket,admin)
$routes->group('lms', ['filter' => ['auth', 'role:guru,walas,guru_piket,admin']], static function ($routes) {
    $routes->get('/', 'LmsController::index');
    $routes->get('mapel-by-kelas/(:num)', 'LmsController::getMapelByKelas/$1');
    $routes->post('mapel/tambah', 'LmsController::tambahMapel');
    $routes->post('sesi/buat', 'LmsController::buatSesi');
    $routes->get('sesi/(:num)', 'LmsController::detailSesi/$1');
    $routes->post('sesi/(:num)/presensi', 'LmsController::simpanPresensi/$1');
    $routes->post('sesi/(:num)/selesaikan', 'LmsController::selesaikanSesi/$1');
    $routes->post('sesi/(:num)/asesmen', 'LmsController::simpanAsesmen/$1');
    $routes->get('asesmen/(:num)', 'LmsController::detailAsesmen/$1');
    $routes->post('asesmen/(:num)/soal', 'LmsController::tambahSoal/$1');
    $routes->post('asesmen/(:num)/import-json', 'LmsController::importSoalJson/$1');
    $routes->get('asesmen/(:num)/live-scores', 'LmsController::getLiveScores/$1');
    $routes->get('asesmen/(:num)/koreksi-essay/(:num)', 'LmsController::nilaiEssay/$1/$2');
    $routes->post('asesmen/(:num)/koreksi-essay/(:num)', 'LmsController::simpanNilaiEssay/$1/$2');

    // LKPD Kelompok Guru
    $routes->post('sesi/(:num)/lkpd', 'LmsController::simpanLkpd/$1');
    $routes->get('lkpd/(:num)', 'LmsController::detailLkpd/$1');
    $routes->post('lkpd/(:num)/bagi-acak', 'LmsController::bagiKelompokOtomatis/$1');
    $routes->post('lkpd/(:num)/tambah-kelompok', 'LmsController::tambahKelompokManual/$1');
    $routes->post('lkpd/(:num)/nilai', 'LmsController::simpanNilaiLkpd/$1');
    $routes->post('lkpd/(:num)/toggle-status', 'LmsController::toggleStatusLkpd/$1');
    $routes->get('lkpd/(:num)/hapus', 'LmsController::hapusLkpd/$1');
});

// Akses Siswa Mengerjakan Kuis Live (Publik / Tanpa Password)
$routes->get('live-quiz/(:segment)', 'LmsController::liveQuiz/$1');
$routes->get('live-quiz/(:segment)/kerjakan', 'LmsController::kerjakanQuiz/$1');
$routes->post('live-quiz/(:segment)/submit', 'LmsController::submitQuiz/$1');
$routes->get('live-quiz/(:segment)/selesai', 'LmsController::selesaiQuiz/$1');

// Akses Siswa Pengerjaan LKPD Kelompok (Publik / Tanpa Password)
$routes->get('live-lkpd/(:segment)', 'LmsController::liveLkpd/$1');
$routes->post('live-lkpd/(:segment)/gabung', 'LmsController::gabungKelompokLkpd/$1');
$routes->post('live-lkpd/(:segment)/submit', 'LmsController::submitLkpdJawaban/$1');

