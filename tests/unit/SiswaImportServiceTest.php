<?php

namespace Tests\Unit;

use App\Services\SiswaImportService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class SiswaImportServiceTest extends CIUnitTestCase
{
    private BaseConnection $testDb;
    private SiswaImportService $service;
    /** @var array<int, string> */
    private array $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->testDb = \Config\Database::connect('tests', false);
        $this->testDb->query('PRAGMA foreign_keys = ON');

        $prefix = $this->testDb->getPrefix();

        $this->testDb->query("DROP TABLE IF EXISTS {$prefix}absensi");
        $this->testDb->query("DROP TABLE IF EXISTS {$prefix}users");
        $this->testDb->query("DROP TABLE IF EXISTS {$prefix}siswa");
        $this->testDb->query("DROP TABLE IF EXISTS {$prefix}kelas");

        $this->testDb->query("
            CREATE TABLE {$prefix}kelas (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nama_kelas TEXT NOT NULL,
                shift TEXT DEFAULT 'Pagi',
                walas_id INTEGER NULL
            )
        ");

        $this->testDb->query("
            CREATE TABLE {$prefix}siswa (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nis TEXT NULL,
                nisn TEXT NULL,
                nama_siswa TEXT NOT NULL,
                jenis_kelamin TEXT NULL,
                tahun_masuk INTEGER NULL,
                kelas_id INTEGER NOT NULL,
                status TEXT DEFAULT 'Aktif',
                created_at TEXT NULL,
                updated_at TEXT NULL,
                FOREIGN KEY (kelas_id) REFERENCES {$prefix}kelas(id) ON DELETE CASCADE
            )
        ");

        $this->testDb->query("
            CREATE TABLE {$prefix}absensi (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                siswa_id INTEGER NOT NULL,
                tanggal TEXT NOT NULL,
                status TEXT NOT NULL,
                FOREIGN KEY (siswa_id) REFERENCES {$prefix}siswa(id) ON DELETE CASCADE
            )
        ");

        $this->testDb->query("
            CREATE TABLE {$prefix}users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL UNIQUE,
                password_hash TEXT NOT NULL,
                role TEXT NOT NULL,
                is_first_login INTEGER DEFAULT 0,
                ref_id INTEGER NULL
            )
        ");

        $this->service = new SiswaImportService($this->testDb);
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $this->tempFiles = [];

        parent::tearDown();
    }

    /**
     * Helper membuat file .xlsx sementara dengan kolom teks agar leading zero terjaga.
     *
     * @param array<int, string>             $headers
     * @param array<int, array<int, mixed>>  $rows
     */
    private function createExcelFile(array $headers, array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();

        foreach ($headers as $colIdx => $label) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
            $sheet->setCellValue($colLetter . '1', $label);
        }

        foreach ($rows as $rowIdx => $rowData) {
            $excelRow = $rowIdx + 2;
            foreach ($rowData as $colIdx => $value) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
                $sheet->setCellValueExplicit($colLetter . $excelRow, (string) $value, DataType::TYPE_STRING);
            }
        }

        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'test_siswa_import_' . bin2hex(random_bytes(6)) . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($path);
        $spreadsheet->disconnectWorksheets();

        $this->tempFiles[] = $path;
        return $path;
    }

    public function testMatchByNisUpdatesNisnAndPreservesOtherFields(): void
    {
        $this->testDb->table('kelas')->insert(['id' => 1, 'nama_kelas' => 'X TKJ 1']);
        $this->testDb->table('siswa')->insert([
            'id'            => 10,
            'nis'           => '24250001',
            'nisn'          => '9999999999',
            'nama_siswa'    => 'Budi Santoso Asli',
            'jenis_kelamin' => 'L',
            'tahun_masuk'   => 2024,
            'kelas_id'      => 1,
            'status'        => 'Aktif',
        ]);

        $file = $this->createExcelFile(
            ['NIS', 'NISN', 'Nama Siswa', 'Nama Kelas', 'Jenis Kelamin (L/P)', 'Tahun Masuk'],
            [
                ['24250001', '0102512826', 'Budi Berbeda Nama', 'X TKJ 1', 'P', '2026'],
            ]
        );

        $preview = $this->service->previewFile($file);
        $this->assertSame(1, $preview['summary']['terupdate']);
        $this->assertSame('NIS', $preview['terupdate'][0]['matched_by']);

        $result = $this->service->commitFile($file);
        $this->assertTrue($result['committed']);

        $siswa = $this->testDb->table('siswa')->where('id', 10)->get()->getRowArray();
        $this->assertSame('24250001', $siswa['nis']);
        $this->assertSame('0102512826', $siswa['nisn']);
        // Nama, JK, dan Tahun Masuk lama TIDAK ditimpa
        $this->assertSame('Budi Santoso Asli', $siswa['nama_siswa']);
        $this->assertSame('L', $siswa['jenis_kelamin']);
        $this->assertSame(2024, (int) $siswa['tahun_masuk']);
    }

    public function testMatchByNisnUpdatesNisAndSupportsLegacyFormat(): void
    {
        $this->testDb->table('kelas')->insert(['id' => 1, 'nama_kelas' => 'XI AK 1']);
        $this->testDb->table('siswa')->insert([
            'id'            => 20,
            'nis'           => null,
            'nisn'          => '0081234567',
            'nama_siswa'    => 'Siti Aminah',
            'jenis_kelamin' => 'P',
            'tahun_masuk'   => null,
            'kelas_id'      => 1,
            'status'        => 'Aktif',
        ]);

        // 1. Cocok lewat NISN pada format lengkap
        $file = $this->createExcelFile(
            ['NIS', 'NISN', 'Nama Siswa', 'Nama Kelas', 'Jenis Kelamin (L/P)', 'Tahun Masuk'],
            [
                ['24250099', '0081234567', 'Siti Aminah', 'XI AK 1', '', '2024'],
            ]
        );

        $result = $this->service->commitFile($file);
        $this->assertSame(1, $result['summary']['terupdate']);
        $this->assertSame('NISN', $result['terupdate'][0]['matched_by']);

        $siswa = $this->testDb->table('siswa')->where('id', 20)->get()->getRowArray();
        $this->assertSame('24250099', $siswa['nis']);
        $this->assertSame('0081234567', $siswa['nisn']);
        // Tahun masuk diisi karena sebelumnya kosong di sistem; JK tetap 'P' walau di file kosong
        $this->assertSame('P', $siswa['jenis_kelamin']);
        $this->assertSame(2024, (int) $siswa['tahun_masuk']);

        // 2. Format lama (NISN di kolom pertama, tanpa kolom NIS) tetap didukung -> Sudah Cocok
        $legacyFile = $this->createExcelFile(
            ['NISN', 'Nama Siswa', 'Nama Kelas', 'L/P'],
            [
                ['0081234567', 'Siti Aminah', 'XI AK 1', ''],
            ]
        );
        $legacyPreview = $this->service->previewFile($legacyFile);
        $this->assertSame(1, $legacyPreview['summary']['sudah_cocok']);
        $this->assertSame(0, $legacyPreview['summary']['terupdate']);
    }

    public function testMatchByNameAndKelasWithDummyNisnAndWhitespaceNormalization(): void
    {
        $this->testDb->table('kelas')->insert(['id' => 1, 'nama_kelas' => 'XII TKJ 2']);
        $this->testDb->table('siswa')->insert([
            'id'            => 30,
            'nis'           => null,
            'nisn'          => 'DUMMY001',
            'nama_siswa'    => 'Ahmad Dani Pratama',
            'jenis_kelamin' => 'L',
            'tahun_masuk'   => 2023,
            'kelas_id'      => 1,
            'status'        => 'Aktif',
        ]);

        // Nama berbeda huruf besar/kecil & spasi ganda
        $file = $this->createExcelFile(
            ['NIS', 'NISN', 'Nama Siswa', 'Nama Kelas', 'Jenis Kelamin (L/P)', 'Tahun Masuk'],
            [
                ['23240015', '0076543210', '  ahmad   DANI   pratama ', 'xii tkj 2', '', ''],
            ]
        );

        $result = $this->service->commitFile($file);
        $this->assertSame(1, $result['summary']['terupdate']);
        $this->assertSame('Nama+Kelas', $result['terupdate'][0]['matched_by']);

        $siswa = $this->testDb->table('siswa')->where('id', 30)->get()->getRowArray();
        $this->assertSame('23240015', $siswa['nis']);
        $this->assertSame('0076543210', $siswa['nisn']);
        $this->assertSame('Ahmad Dani Pratama', $siswa['nama_siswa']);
        $this->assertSame('L', $siswa['jenis_kelamin']);
        $this->assertSame(1, $this->testDb->table('siswa')->countAllResults());
    }

    public function testNotFoundDoesNotInsertAndUnknownClassIsConflict(): void
    {
        $this->testDb->table('kelas')->insert(['id' => 1, 'nama_kelas' => 'X AK 1']);
        $this->testDb->table('siswa')->insert([
            'id'            => 40,
            'nis'           => '25260001',
            'nisn'          => '0091111111',
            'nama_siswa'    => 'Siswa Lama',
            'jenis_kelamin' => 'L',
            'tahun_masuk'   => 2025,
            'kelas_id'      => 1,
            'status'        => 'Aktif',
        ]);

        $file = $this->createExcelFile(
            ['NIS', 'NISN', 'Nama Siswa', 'Nama Kelas', 'Jenis Kelamin (L/P)', 'Tahun Masuk'],
            [
                ['25269999', '0099999999', 'Siswa Baru Tidak Ada', 'X AK 1', 'P', '2025'],
                ['25268888', '0088888888', 'Siswa Kelas Asing', 'X KELAS GHOIB', 'L', '2025'],
            ]
        );

        $result = $this->service->commitFile($file);
        $this->assertSame(0, $result['summary']['terupdate']);
        $this->assertSame(1, $result['summary']['tidak_ditemukan']);
        $this->assertSame(1, $result['summary']['konflik']);

        $this->assertSame('Siswa Baru Tidak Ada', $result['tidak_ditemukan'][0]['nama_siswa']);
        $this->assertStringContainsString('Kelas tidak dikenal', $result['konflik'][0]['reason']);

        // Pastikan TIDAK ada siswa baru dan TIDAK ada kelas baru yang terbuat
        $this->assertSame(1, $this->testDb->table('siswa')->countAllResults());
        $this->assertSame(1, $this->testDb->table('kelas')->countAllResults());
    }

    public function testDuplicateNisInFileAndOwnershipConflictInSystem(): void
    {
        $this->testDb->table('kelas')->insert(['id' => 1, 'nama_kelas' => 'X TKJ 1']);
        $this->testDb->table('siswa')->insertBatch([
            [
                'id'            => 50,
                'nis'           => '25260010',
                'nisn'          => '0090000010',
                'nama_siswa'    => 'Siswa Satu',
                'jenis_kelamin' => 'L',
                'tahun_masuk'   => 2025,
                'kelas_id'      => 1,
                'status'        => 'Aktif',
            ],
            [
                'id'            => 51,
                'nis'           => '25260011',
                'nisn'          => '0090000011',
                'nama_siswa'    => 'Siswa Dua',
                'jenis_kelamin' => 'P',
                'tahun_masuk'   => 2025,
                'kelas_id'      => 1,
                'status'        => 'Aktif',
            ],
            [
                'id'            => 52,
                'nis'           => null,
                'nisn'          => 'DUMMY052',
                'nama_siswa'    => 'Siswa Tiga',
                'jenis_kelamin' => 'L',
                'tahun_masuk'   => 2025,
                'kelas_id'      => 1,
                'status'        => 'Aktif',
            ],
        ]);

        $file = $this->createExcelFile(
            ['NIS', 'NISN', 'Nama Siswa', 'Nama Kelas', 'Jenis Kelamin (L/P)', 'Tahun Masuk'],
            [
                // Baris 2 & 3: NIS ganda di dalam file sendiri
                ['25260010', '0090000099', 'Siswa Satu', 'X TKJ 1', 'L', '2025'],
                ['25260010', '0090000088', 'Siswa Dua', 'X TKJ 1', 'P', '2025'],
                // Baris 4: Cocok ke Siswa Tiga (Nama+Kelas), tapi mencoba memakai NISN milik Siswa Dua di sistem
                ['25260012', '0090000011', 'Siswa Tiga', 'X TKJ 1', 'L', '2025'],
            ]
        );

        $result = $this->service->commitFile($file);
        $this->assertSame(0, $result['summary']['terupdate']);
        $this->assertSame(3, $result['summary']['konflik']);

        // Pastikan ketiga siswa di DB tidak berubah sama sekali
        $s1 = $this->testDb->table('siswa')->where('id', 50)->get()->getRowArray();
        $s3 = $this->testDb->table('siswa')->where('id', 52)->get()->getRowArray();
        $this->assertSame('0090000010', $s1['nisn']);
        $this->assertNull($s3['nis']);
        $this->assertSame('DUMMY052', $s3['nisn']);
    }

    public function testLeadingZeroNisnPreservedAndInvalidNisnWarnsWithoutClearingOldValue(): void
    {
        $this->testDb->table('kelas')->insert(['id' => 1, 'nama_kelas' => 'XI TKJ 1']);
        $this->testDb->table('siswa')->insertBatch([
            [
                'id'            => 60,
                'nis'           => '24250060',
                'nisn'          => 'DUMMY60',
                'nama_siswa'    => 'Nadia Putri',
                'jenis_kelamin' => 'P',
                'tahun_masuk'   => 2024,
                'kelas_id'      => 1,
                'status'        => 'Aktif',
            ],
            [
                'id'            => 61,
                'nis'           => null,
                'nisn'          => '0102512826',
                'nama_siswa'    => 'Rizky Pratama',
                'jenis_kelamin' => 'L',
                'tahun_masuk'   => 2024,
                'kelas_id'      => 1,
                'status'        => 'Aktif',
            ],
        ]);

        $file = $this->createExcelFile(
            ['NIS', 'NISN', 'Nama Siswa', 'Nama Kelas', 'Jenis Kelamin (L/P)', 'Tahun Masuk'],
            [
                // NISN berawalan 0 tepat 10 digit -> tersimpan persis dengan 0 di depan
                ['24250060', '0102512827', 'Nadia Putri', 'XI TKJ 1', 'P', '2024'],
                // NISN tidak 10 digit -> peringatan, NISN lama '0102512826' TIDAK dikosongkan/ditimpa, NIS tetap terupdate
                ['24250061', '12345', 'Rizky Pratama', 'XI TKJ 1', 'L', '2024'],
            ]
        );

        $result = $this->service->commitFile($file);
        $this->assertSame(2, $result['summary']['terupdate']);
        $this->assertSame(1, $result['summary']['warnings']);

        $s60 = $this->testDb->table('siswa')->where('id', 60)->get()->getRowArray();
        $this->assertSame('0102512827', $s60['nisn']);
        $this->assertSame(10, strlen((string) $s60['nisn']));

        $s61 = $this->testDb->table('siswa')->where('id', 61)->get()->getRowArray();
        $this->assertSame('24250061', $s61['nis']);
        $this->assertSame('0102512826', $s61['nisn']); // NISN lama dipertahankan
    }

    public function testAttendanceHistoryRemainsIntactAfterUpdateAndTransactionRollsBackOnError(): void
    {
        $this->testDb->table('kelas')->insert(['id' => 1, 'nama_kelas' => 'XII AK 1']);
        $this->testDb->table('siswa')->insertBatch([
            [
                'id'            => 70,
                'nis'           => null,
                'nisn'          => 'DUMMY70',
                'nama_siswa'    => 'Dewi Lestari',
                'jenis_kelamin' => 'P',
                'tahun_masuk'   => 2023,
                'kelas_id'      => 1,
                'status'        => 'Aktif',
            ],
            [
                'id'            => 71,
                'nis'           => null,
                'nisn'          => 'DUMMY71',
                'nama_siswa'    => 'Eko Prasetyo',
                'jenis_kelamin' => 'L',
                'tahun_masuk'   => 2023,
                'kelas_id'      => 1,
                'status'        => 'Aktif',
            ],
        ]);

        // Riwayat presensi untuk Dewi Lestari (ID 70)
        $this->testDb->table('absensi')->insertBatch([
            ['siswa_id' => 70, 'tanggal' => '2026-10-01', 'status' => 'H'],
            ['siswa_id' => 70, 'tanggal' => '2026-10-02', 'status' => 'S'],
            ['siswa_id' => 70, 'tanggal' => '2026-10-03', 'status' => 'A'],
        ]);

        $file = $this->createExcelFile(
            ['NIS', 'NISN', 'Nama Siswa', 'Nama Kelas', 'Jenis Kelamin (L/P)', 'Tahun Masuk'],
            [
                ['23240070', '0061234570', 'Dewi Lestari', 'XII AK 1', 'P', '2023'],
                ['23240071', '0061234571', 'Eko Prasetyo', 'XII AK 1', 'L', '2023'],
            ]
        );

        // 1. Uji rollback transaksi penuh saat error terjadi di baris kedua
        $rollbackTriggered = false;
        try {
            $this->service->commitFile($file, function (array $item, int $idx) {
                if ($idx === 1) {
                    throw new \RuntimeException('Simulasi error fatal di tengah transaksi');
                }
            });
        } catch (\RuntimeException $e) {
            $rollbackTriggered = true;
            $this->assertStringContainsString('rollback', strtolower($e->getMessage()));
        }

        $this->assertTrue($rollbackTriggered);
        // Pastikan baris pertama (ID 70) ikut di-rollback (TIDAK setengah terupdate)
        $s70AfterRollback = $this->testDb->table('siswa')->where('id', 70)->get()->getRowArray();
        $this->assertNull($s70AfterRollback['nis']);
        $this->assertSame('DUMMY70', $s70AfterRollback['nisn']);

        // 2. Commit normal berhasil dan riwayat presensi tetap utuh terhubung ke ID 70
        $result = $this->service->commitFile($file);
        $this->assertSame(2, $result['summary']['terupdate']);

        $s70 = $this->testDb->table('siswa')->where('id', 70)->get()->getRowArray();
        $this->assertSame('23240070', $s70['nis']);
        $this->assertSame('0061234570', $s70['nisn']);

        $absensiCount = $this->testDb->table('absensi')->where('siswa_id', 70)->countAllResults();
        $this->assertSame(3, $absensiCount);
    }
}
