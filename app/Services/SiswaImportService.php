<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;

class SiswaImportService
{
    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    /**
     * Normalisasi nama untuk pencocokan: lowercase, trim, rapikan spasi ganda.
     */
    public static function normalizeName(?string $value): string
    {
        $v = trim((string) ($value ?? ''));
        $v = preg_replace('/\s+/u', ' ', $v) ?? $v;
        return mb_strtolower($v, 'UTF-8');
    }

    /**
     * Normalisasi nama kelas: uppercase, trim, rapikan spasi ganda.
     */
    public static function normalizeKelas(?string $value): string
    {
        $v = trim((string) ($value ?? ''));
        $v = preg_replace('/\s+/u', ' ', $v) ?? $v;
        return mb_strtoupper($v, 'UTF-8');
    }

    /**
     * Normalisasi NIS / NISN sebagai teks murni (mempertahankan angka 0 di depan).
     */
    public static function normalizeIdentifier(?string $value): ?string
    {
        $v = trim((string) ($value ?? ''));
        // Hilangkan karakter non-breaking space / zero-width / apostrof pembuka Excel
        $v = ltrim($v, "'");
        $v = preg_replace('/[\x{00A0}\x{200B}-\x{200D}\x{FEFF}]/u', '', $v) ?? $v;
        $v = trim($v);

        if ($v === '' || $v === '-') {
            return null;
        }

        return $v;
    }

    /**
     * Normalisasi Jenis Kelamin dari file. Jika kosong / tidak valid, kembalikan null (JANGAN ditebak).
     */
    public static function normalizeGender(?string $value): ?string
    {
        $raw = strtoupper(trim((string) ($value ?? '')));
        if ($raw === '' || $raw === '-') {
            return null;
        }

        if (in_array($raw, ['L', 'LAKI-LAKI', 'LAKI - LAKI', 'PRIA', 'M', 'MALE'], true) || str_starts_with($raw, 'LAK')) {
            return 'L';
        }

        if (in_array($raw, ['P', 'PEREMPUAN', 'WANITA', 'F', 'FEMALE'], true) || str_starts_with($raw, 'PER')) {
            return 'P';
        }

        return null;
    }

    /**
     * Baca nilai sel PhpSpreadsheet dengan aman agar leading zero tetap terjaga.
     */
    protected function readCellAsString(Cell $cell): string
    {
        $dataType = $cell->getDataType();
        if ($dataType === DataType::TYPE_STRING || $dataType === DataType::TYPE_INLINE) {
            return trim((string) $cell->getValue());
        }

        $formatted = trim((string) $cell->getFormattedValue());
        if ($formatted !== '') {
            return $formatted;
        }

        return trim((string) ($cell->getValue() ?? ''));
    }

    /**
     * Parse file Excel/CSV menjadi daftar baris terstruktur.
     *
     * @return array{header_row: int, col_map: array<string,string>, rows: array<int, array<string, mixed>>}
     */
    public function parseSpreadsheet(string $filePath): array
    {
        if (! is_file($filePath)) {
            throw new \RuntimeException('Berkas import tidak ditemukan atau sudah kedaluwarsa.');
        }

        $spreadsheet = IOFactory::load($filePath);
        $sheet       = $spreadsheet->getActiveSheet();
        $highestRow  = (int) $sheet->getHighestDataRow();
        $highestCol  = $sheet->getHighestDataColumn();
        $colLetters  = $this->buildColumnRange('A', $highestCol);

        // 1. Deteksi baris header pada baris 1..10
        $headerRowIdx = 1;
        $colMap       = [];
        $maxScanRow   = min(10, $highestRow);

        for ($r = 1; $r <= $maxScanRow; $r++) {
            $foundMap = [];
            foreach ($colLetters as $colLetter) {
                $val = $this->readCellAsString($sheet->getCell($colLetter . $r));
                $h   = strtolower(trim(preg_replace('/\s+/', ' ', $val) ?? $val));
                if ($h === '') {
                    continue;
                }

                if (in_array($h, ['id siswa', 'id_siswa'], true)) {
                    $foundMap['id_siswa'] = $colLetter;
                } elseif ($h === 'nis') {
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
                }
            }

            if (isset($foundMap['nama_siswa']) && (isset($foundMap['nama_kelas']) || isset($foundMap['nis']) || isset($foundMap['nisn']))) {
                $headerRowIdx = $r;
                $colMap       = $foundMap;
                break;
            }
        }

        // Fallback format lama: A=NISN, B=Nama Siswa, C=Nama Kelas, D=Jenis Kelamin (L/P)
        if (empty($colMap)) {
            $headerRowIdx = 1;
            $colMap       = [
                'nisn'          => 'A',
                'nama_siswa'    => 'B',
                'nama_kelas'    => 'C',
                'jenis_kelamin' => 'D',
            ];
        }

        $parsedRows = [];
        for ($r = $headerRowIdx + 1; $r <= $highestRow; $r++) {
            $rawNis   = isset($colMap['nis']) ? $this->readCellAsString($sheet->getCell($colMap['nis'] . $r)) : '';
            $rawNisn  = isset($colMap['nisn']) ? $this->readCellAsString($sheet->getCell($colMap['nisn'] . $r)) : '';
            $rawNama  = isset($colMap['nama_siswa']) ? $this->readCellAsString($sheet->getCell($colMap['nama_siswa'] . $r)) : '';
            $rawKelas = isset($colMap['nama_kelas']) ? $this->readCellAsString($sheet->getCell($colMap['nama_kelas'] . $r)) : '';
            $rawJk    = isset($colMap['jenis_kelamin']) ? $this->readCellAsString($sheet->getCell($colMap['jenis_kelamin'] . $r)) : '';
            $rawTahun = isset($colMap['tahun_masuk']) ? $this->readCellAsString($sheet->getCell($colMap['tahun_masuk'] . $r)) : '';

            $nis   = self::normalizeIdentifier($rawNis);
            $nisn  = self::normalizeIdentifier($rawNisn);
            $nama  = trim(preg_replace('/\s+/u', ' ', $rawNama) ?? $rawNama);
            $kelas = trim(preg_replace('/\s+/u', ' ', $rawKelas) ?? $rawKelas);
            $jk    = self::normalizeGender($rawJk);
            $tahun = (is_numeric($rawTahun) && (int) $rawTahun >= 2000 && (int) $rawTahun <= 2100) ? (int) $rawTahun : null;

            // Lewati baris yang sepenuhnya kosong
            if ($nis === null && $nisn === null && $nama === '' && $kelas === '') {
                continue;
            }

            $parsedRows[] = [
                'row_number'    => $r,
                'nis'           => $nis,
                'nisn'          => $nisn,
                'nama_siswa'    => $nama,
                'nama_kelas'    => $kelas,
                'jenis_kelamin' => $jk,
                'tahun_masuk'   => $tahun,
            ];
        }

        $spreadsheet->disconnectWorksheets();

        return [
            'header_row' => $headerRowIdx,
            'col_map'    => $colMap,
            'rows'       => $parsedRows,
        ];
    }

    /**
     * Mode Preview (Dry-Run): Menganalisis file tanpa menulis ke database.
     *
     * @return array<string, mixed>
     */
    public function previewFile(string $filePath): array
    {
        $parsed = $this->parseSpreadsheet($filePath);
        return $this->analyzeRows($parsed['rows'], $parsed['col_map'], $parsed['header_row']);
    }

    /**
     * Analisis inti terhadap baris hasil parsing (tanpa menulis DB).
     *
     * @param array<int, array<string, mixed>> $rows
     * @param array<string, string>            $colMap
     *
     * @return array<string, mixed>
     */
    public function analyzeRows(array $rows, array $colMap = [], int $headerRow = 1): array
    {
        // 1. Muat master kelas dari DB
        $kelasRows = $this->db->table('kelas')->select('id, nama_kelas')->get()->getResultArray();
        $kelasByNorm = [];
        $kelasNameById = [];
        foreach ($kelasRows as $k) {
            $kid = (int) $k['id'];
            $kelasByNorm[self::normalizeKelas($k['nama_kelas'])] = $kid;
            $kelasNameById[$kid] = $k['nama_kelas'];
        }

        // 2. Muat seluruh siswa dari DB ke indeks memori (efisien & konsisten)
        $siswaRows = $this->db->table('siswa')->get()->getResultArray();
        $siswaById = [];
        $siswaByNis = [];
        $siswaByNisn = [];
        $siswaByNameKelas = []; // key: kelasId|normName => list of siswa IDs

        foreach ($siswaRows as $s) {
            $sid = (int) $s['id'];
            $siswaById[$sid] = $s;

            $dbNis = self::normalizeIdentifier($s['nis'] ?? null);
            if ($dbNis !== null) {
                $siswaByNis[$dbNis][] = $sid;
            }

            $dbNisn = self::normalizeIdentifier($s['nisn'] ?? null);
            if ($dbNisn !== null) {
                $siswaByNisn[$dbNisn][] = $sid;
            }

            $kid = (int) ($s['kelas_id'] ?? 0);
            $normName = self::normalizeName($s['nama_siswa'] ?? '');
            if ($kid > 0 && $normName !== '') {
                $siswaByNameKelas[$kid . '|' . $normName][] = $sid;
            }
        }

        // 3. Deteksi NIS & NISN ganda di dalam file itu sendiri
        $fileNisRows = [];
        $fileNisnRows = [];
        foreach ($rows as $row) {
            if ($row['nis'] !== null) {
                $fileNisRows[$row['nis']][] = $row['row_number'];
            }
            if ($row['nisn'] !== null) {
                $fileNisnRows[$row['nisn']][] = $row['row_number'];
            }
        }

        $terupdate      = [];
        $sudahCocok     = [];
        $tidakDitemukan = [];
        $konflik        = [];
        $warnings       = [];

        // Cek juga jika 2 baris berbeda di file menargetkan siswa_id yang sama
        $matchedTargetRows = []; // siswa_id => list of row_numbers
        $candidates = [];

        foreach ($rows as $row) {
            $rowNum = (int) $row['row_number'];
            $nis    = $row['nis'];
            $nisn   = $row['nisn'];
            $nama   = (string) $row['nama_siswa'];
            $kelas  = (string) $row['nama_kelas'];
            $jk     = $row['jenis_kelamin'];
            $tahun  = $row['tahun_masuk'];

            // A. Cek duplikat NIS / NISN di dalam file sendiri
            $fileDupReasons = [];
            if ($nis !== null && count($fileNisRows[$nis]) > 1) {
                $fileDupReasons[] = 'NIS "' . $nis . '" ganda di dalam file (baris ' . implode(', ', $fileNisRows[$nis]) . ')';
            }
            if ($nisn !== null && count($fileNisnRows[$nisn]) > 1) {
                $fileDupReasons[] = 'NISN "' . $nisn . '" ganda di dalam file (baris ' . implode(', ', $fileNisnRows[$nisn]) . ')';
            }
            if (! empty($fileDupReasons)) {
                $konflik[] = [
                    'row_number' => $rowNum,
                    'nis'        => $nis,
                    'nisn'       => $nisn,
                    'nama_siswa' => $nama,
                    'nama_kelas' => $kelas,
                    'reason'     => implode('; ', $fileDupReasons),
                ];
                continue;
            }

            // B. Validasi Nama Kelas (Aturan #5: kelas tidak ada di sistem = error baris, JANGAN buat kelas baru)
            $fileKelasId = null;
            if ($kelas !== '') {
                $normKelas = self::normalizeKelas($kelas);
                if (! isset($kelasByNorm[$normKelas])) {
                    $konflik[] = [
                        'row_number' => $rowNum,
                        'nis'        => $nis,
                        'nisn'       => $nisn,
                        'nama_siswa' => $nama,
                        'nama_kelas' => $kelas,
                        'reason'     => 'Kelas tidak dikenal: "' . $kelas . '" tidak terdaftar di sistem.',
                    ];
                    continue;
                }
                $fileKelasId = $kelasByNorm[$normKelas];
            }

            // C. Pencocokan berurutan: NIS -> NISN -> Nama + Kelas
            $matchedId = null;
            $matchedBy = null;
            $matchError = null;

            // 1) Cocok lewat NIS
            if ($nis !== null && isset($siswaByNis[$nis])) {
                if (count($siswaByNis[$nis]) > 1) {
                    $matchError = 'NIS "' . $nis . '" dimiliki lebih dari satu siswa di sistem.';
                } else {
                    $matchedId = $siswaByNis[$nis][0];
                    $matchedBy = 'NIS';
                }
            }

            // 2) Cocok lewat NISN (jika belum cocok lewat NIS)
            if ($matchedId === null && $matchError === null && $nisn !== null && isset($siswaByNisn[$nisn])) {
                if (count($siswaByNisn[$nisn]) > 1) {
                    $matchError = 'NISN "' . $nisn . '" dimiliki lebih dari satu siswa di sistem.';
                } else {
                    $matchedId = $siswaByNisn[$nisn][0];
                    $matchedBy = 'NISN';
                }
            }

            // 3) Cocok lewat Nama + Kelas (tidak peka huruf besar/kecil & spasi ganda)
            if ($matchedId === null && $matchError === null && $nama !== '' && $fileKelasId !== null) {
                $nkKey = $fileKelasId . '|' . self::normalizeName($nama);
                if (isset($siswaByNameKelas[$nkKey])) {
                    if (count($siswaByNameKelas[$nkKey]) > 1) {
                        $matchError = 'Ditemukan lebih dari satu siswa bernama "' . $nama . '" di kelas "' . $kelas . '".';
                    } else {
                        $matchedId = $siswaByNameKelas[$nkKey][0];
                        $matchedBy = 'Nama+Kelas';
                    }
                }
            }

            if ($matchError !== null) {
                $konflik[] = [
                    'row_number' => $rowNum,
                    'nis'        => $nis,
                    'nisn'       => $nisn,
                    'nama_siswa' => $nama,
                    'nama_kelas' => $kelas,
                    'reason'     => $matchError,
                ];
                continue;
            }

            // Aturan #2: Tidak ditemukan -> JANGAN buat data baru
            if ($matchedId === null) {
                $tidakDitemukan[] = [
                    'row_number' => $rowNum,
                    'nis'        => $nis,
                    'nisn'       => $nisn,
                    'nama_siswa' => $nama,
                    'nama_kelas' => $kelas,
                    'reason'     => 'Siswa tidak ditemukan di sistem (NIS, NISN, dan Nama+Kelas tidak cocok).',
                ];
                continue;
            }

            // D. Cek konflik kepemilikan NIS / NISN di sistem (Aturan #6)
            $ownershipConflicts = [];
            if ($nis !== null && isset($siswaByNis[$nis])) {
                foreach ($siswaByNis[$nis] as $ownerId) {
                    if ($ownerId !== $matchedId) {
                        $owner = $siswaById[$ownerId];
                        $ownerKelas = $kelasNameById[(int) ($owner['kelas_id'] ?? 0)] ?? '-';
                        $ownershipConflicts[] = 'NIS "' . $nis . '" sudah digunakan oleh siswa lain: ' . ($owner['nama_siswa'] ?? '-') . ' (' . $ownerKelas . ', ID #' . $ownerId . ')';
                        break;
                    }
                }
            }

            // Validasi format NISN (10 digit angka) sebelum cek kepemilikan / simpan
            $rowWarnings = [];
            $validNisnFromFile = null;
            if ($nisn === null) {
                $rowWarnings[] = 'NISN di file kosong; NISN lama di sistem dipertahankan.';
            } elseif (! preg_match('/^\d{10}$/', $nisn)) {
                $rowWarnings[] = 'NISN "' . $nisn . '" tidak 10 digit angka; NISN lama di sistem dipertahankan.';
            } else {
                $validNisnFromFile = $nisn;
                if (isset($siswaByNisn[$validNisnFromFile])) {
                    foreach ($siswaByNisn[$validNisnFromFile] as $ownerId) {
                        if ($ownerId !== $matchedId) {
                            $owner = $siswaById[$ownerId];
                            $ownerKelas = $kelasNameById[(int) ($owner['kelas_id'] ?? 0)] ?? '-';
                            $ownershipConflicts[] = 'NISN "' . $validNisnFromFile . '" sudah digunakan oleh siswa lain: ' . ($owner['nama_siswa'] ?? '-') . ' (' . $ownerKelas . ', ID #' . $ownerId . ')';
                            break;
                        }
                    }
                }
            }

            // Cek jika Nama+Kelas di file justru cocok dengan siswa LAIN di sistem (indikasi salah tempel NIS/NISN antar siswa)
            if (($matchedBy === 'NIS' || $matchedBy === 'NISN') && $nama !== '' && $fileKelasId !== null) {
                $nkKey = $fileKelasId . '|' . self::normalizeName($nama);
                if (isset($siswaByNameKelas[$nkKey])) {
                    foreach ($siswaByNameKelas[$nkKey] as $otherId) {
                        if ($otherId !== $matchedId) {
                            $matchedStudent = $siswaById[$matchedId];
                            $otherStudent   = $siswaById[$otherId];
                            $ownershipConflicts[] = sprintf(
                                '%s cocok dengan %s (ID #%d), tetapi Nama+Kelas cocok dengan siswa lain: %s (ID #%d)',
                                $matchedBy,
                                $matchedStudent['nama_siswa'] ?? '-',
                                $matchedId,
                                $otherStudent['nama_siswa'] ?? '-',
                                $otherId
                            );
                            break;
                        }
                    }
                }
            }

            if (! empty($ownershipConflicts)) {
                $konflik[] = [
                    'row_number' => $rowNum,
                    'nis'        => $nis,
                    'nisn'       => $nisn,
                    'nama_siswa' => $nama,
                    'nama_kelas' => $kelas,
                    'reason'     => implode('; ', $ownershipConflicts),
                ];
                continue;
            }

            $matchedTargetRows[$matchedId][] = $rowNum;
            $candidates[] = [
                'row'             => $row,
                'matched_id'      => $matchedId,
                'matched_by'      => $matchedBy,
                'file_kelas_id'   => $fileKelasId,
                'valid_nisn'      => $validNisnFromFile,
                'row_warnings'    => $rowWarnings,
            ];
        }

        // 4. Evaluasi kandidat: deteksi jika 2+ baris menargetkan siswa_id yang sama, lalu hitung diff update
        foreach ($candidates as $cand) {
            $row         = $cand['row'];
            $rowNum      = (int) $row['row_number'];
            $matchedId   = (int) $cand['matched_id'];
            $matchedBy   = (string) $cand['matched_by'];
            $fileKelasId = $cand['file_kelas_id'];
            $validNisn   = $cand['valid_nisn'];
            $rowWarnings = $cand['row_warnings'];

            if (count($matchedTargetRows[$matchedId]) > 1) {
                $konflik[] = [
                    'row_number' => $rowNum,
                    'nis'        => $row['nis'],
                    'nisn'       => $row['nisn'],
                    'nama_siswa' => $row['nama_siswa'],
                    'nama_kelas' => $row['nama_kelas'],
                    'reason'     => 'Lebih dari satu baris file mengarah ke siswa yang sama (ID #' . $matchedId . ', baris ' . implode(', ', $matchedTargetRows[$matchedId]) . ').',
                ];
                continue;
            }

            $existing = $siswaById[$matchedId];
            $dbNis    = self::normalizeIdentifier($existing['nis'] ?? null);
            $dbNisn   = self::normalizeIdentifier($existing['nisn'] ?? null);
            $dbNama   = trim((string) ($existing['nama_siswa'] ?? ''));
            $dbKelasId = (int) ($existing['kelas_id'] ?? 0);
            $dbKelasName = $kelasNameById[$dbKelasId] ?? '-';
            $dbJk     = trim((string) ($existing['jenis_kelamin'] ?? ''));
            $dbTahun  = ! empty($existing['tahun_masuk']) ? (int) $existing['tahun_masuk'] : null;

            $updatePayload = [];
            $changes = [];

            // Aturan #4: Yang diperbarui dari file hanya NIS dan NISN.
            // Nama, kelas, jenis kelamin, dan tahun masuk TIDAK ditimpa kecuali di sistem masih kosong.
            if ($row['nis'] !== null && $row['nis'] !== $dbNis) {
                $updatePayload['nis'] = $row['nis'];
                $changes[] = 'NIS: ' . ($dbNis ?? '(kosong)') . ' -> ' . $row['nis'];
            }

            if ($validNisn !== null && $validNisn !== $dbNisn) {
                $updatePayload['nisn'] = $validNisn;
                $changes[] = 'NISN: ' . ($dbNisn ?? '(kosong)') . ' -> ' . $validNisn;
            }

            if ($dbNama === '' && $row['nama_siswa'] !== '') {
                $updatePayload['nama_siswa'] = $row['nama_siswa'];
                $changes[] = 'Nama: (kosong) -> ' . $row['nama_siswa'];
            }

            if ($dbKelasId <= 0 && $fileKelasId !== null) {
                $updatePayload['kelas_id'] = $fileKelasId;
                $changes[] = 'Kelas: (kosong) -> ' . ($kelasNameById[$fileKelasId] ?? $row['nama_kelas']);
            }

            if ($dbJk === '' && $row['jenis_kelamin'] !== null) {
                $updatePayload['jenis_kelamin'] = $row['jenis_kelamin'];
                $changes[] = 'JK: (kosong) -> ' . $row['jenis_kelamin'];
            }

            if ($dbTahun === null && $row['tahun_masuk'] !== null) {
                $updatePayload['tahun_masuk'] = $row['tahun_masuk'];
                $changes[] = 'Tahun Masuk: (kosong) -> ' . $row['tahun_masuk'];
            }

            foreach ($rowWarnings as $w) {
                $warnings[] = [
                    'row_number' => $rowNum,
                    'siswa_id'   => $matchedId,
                    'nama_siswa' => $dbNama !== '' ? $dbNama : $row['nama_siswa'],
                    'nama_kelas' => $dbKelasName,
                    'message'    => $w,
                ];
            }

            if (! empty($updatePayload)) {
                $terupdate[] = [
                    'row_number'     => $rowNum,
                    'siswa_id'       => $matchedId,
                    'nama_siswa'     => $dbNama !== '' ? $dbNama : $row['nama_siswa'],
                    'nama_kelas'     => $dbKelasName,
                    'matched_by'     => $matchedBy,
                    'nis_lama'       => $dbNis,
                    'nis_baru'       => $updatePayload['nis'] ?? $dbNis,
                    'nisn_lama'      => $dbNisn,
                    'nisn_baru'      => $updatePayload['nisn'] ?? $dbNisn,
                    'changes'        => $changes,
                    'warnings'       => $rowWarnings,
                    'update_payload' => $updatePayload,
                    'kelas_id'       => $updatePayload['kelas_id'] ?? $dbKelasId,
                ];
            } else {
                $sudahCocok[] = [
                    'row_number' => $rowNum,
                    'siswa_id'   => $matchedId,
                    'nama_siswa' => $dbNama !== '' ? $dbNama : $row['nama_siswa'],
                    'nama_kelas' => $dbKelasName,
                    'matched_by' => $matchedBy,
                    'nis'        => $dbNis,
                    'nisn'       => $dbNisn,
                    'warnings'   => $rowWarnings,
                ];
            }
        }

        return [
            'header_row' => $headerRow,
            'col_map'    => $colMap,
            'summary'    => [
                'total_rows'      => count($rows),
                'terupdate'       => count($terupdate),
                'sudah_cocok'     => count($sudahCocok),
                'tidak_ditemukan' => count($tidakDitemukan),
                'konflik'         => count($konflik),
                'warnings'        => count($warnings),
            ],
            'terupdate'       => $terupdate,
            'sudah_cocok'     => $sudahCocok,
            'tidak_ditemukan' => $tidakDitemukan,
            'konflik'         => $konflik,
            'warnings'        => $warnings,
        ];
    }

    /**
     * Eksekusi simpan perubahan hasil import dalam SATU transaksi database.
     * Jika terjadi error fatal di tengah, rollback semuanya dan lempar exception jelas.
     *
     * @param callable|null $beforeEachUpdate Hook opsional untuk pengujian rollback transaksi.
     *
     * @return array<string, mixed> Laporan akhir hasil commit.
     */
    public function commitFile(string $filePath, ?callable $beforeEachUpdate = null): array
    {
        $report = $this->previewFile($filePath);

        if (empty($report['terupdate'])) {
            $report['committed'] = true;
            $report['committed_at'] = date('Y-m-d H:i:s');
            return $report;
        }

        $hasUsersTable = $this->tableExists('users');
        $now = date('Y-m-d H:i:s');

        $this->db->transBegin();

        try {
            foreach ($report['terupdate'] as $index => $item) {
                if ($beforeEachUpdate !== null) {
                    $beforeEachUpdate($item, $index);
                }

                $payload = $item['update_payload'];
                $payload['updated_at'] = $now;

                $ok = $this->db->table('siswa')
                    ->where('id', (int) $item['siswa_id'])
                    ->update($payload);

                if ($ok === false) {
                    $dbError = $this->db->error();
                    throw new \RuntimeException(
                        'Gagal memperbarui siswa ID #' . $item['siswa_id'] . ' (' . $item['nama_siswa'] . '): ' . ($dbError['message'] ?? 'Kesalahan database.')
                    );
                }

                // Opsi A: Sinkronkan akun login murid secara aman (jika tabel users tersedia)
                if ($hasUsersTable) {
                    $this->syncMuridUserSafely($item);
                }
            }

            if ($this->db->transStatus() === false) {
                $dbError = $this->db->error();
                throw new \RuntimeException('Transaksi database gagal: ' . ($dbError['message'] ?? 'Status transaksi false.'));
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw new \RuntimeException('Import dibatalkan (seluruh perubahan di-rollback): ' . $e->getMessage(), 0, $e);
        }

        $report['committed'] = true;
        $report['committed_at'] = $now;

        return $report;
    }

    /**
     * Sinkronisasi akun login murid secara aman tanpa menggagalkan update siswa jika username bentrok.
     *
     * @param array<string, mixed> $item
     */
    protected function syncMuridUserSafely(array $item): void
    {
        $newLogin = $item['nis_baru'] ?: $item['nisn_baru'];
        if (empty($newLogin)) {
            return;
        }

        $existingNew = $this->db->table('users')
            ->where('username', $newLogin)
            ->get()
            ->getRowArray();

        if ($existingNew) {
            // Jika sudah ada dan rolenya murid/siswa, perbarui ref_id saja; jika role lain, biarkan aman
            if (in_array(strtolower((string) ($existingNew['role'] ?? '')), ['murid', 'siswa'], true)) {
                $this->db->table('users')
                    ->where('id', (int) $existingNew['id'])
                    ->update(['ref_id' => (int) ($item['kelas_id'] ?? 0) ?: null]);
            }
            return;
        }

        // Cek apakah ada akun murid lama dengan username NIS lama atau NISN lama
        $oldCandidates = array_values(array_filter(array_unique([
            $item['nis_lama'] ?? null,
            $item['nisn_lama'] ?? null,
        ])));

        if (! empty($oldCandidates)) {
            $oldUser = $this->db->table('users')
                ->whereIn('username', $oldCandidates)
                ->whereIn('role', ['murid', 'siswa'])
                ->get()
                ->getRowArray();

            if ($oldUser) {
                $this->db->table('users')
                    ->where('id', (int) $oldUser['id'])
                    ->update([
                        'username' => $newLogin,
                        'ref_id'   => (int) ($item['kelas_id'] ?? 0) ?: null,
                    ]);
                return;
            }
        }

        // Buat akun murid baru jika belum ada sama sekali
        $this->db->table('users')->insert([
            'username'       => $newLogin,
            'password_hash'  => password_hash($newLogin, PASSWORD_BCRYPT),
            'role'           => 'murid',
            'is_first_login' => 0,
            'ref_id'         => (int) ($item['kelas_id'] ?? 0) ?: null,
        ]);
    }

    /**
     * Cek keberadaan tabel secara aman (lintas driver MySQL / SQLite).
     */
    protected function tableExists(string $table): bool
    {
        try {
            return $this->db->tableExists($table);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Bangun daftar huruf kolom Excel dari $start sampai $end (mendukung > Z seperti AA, AB).
     *
     * @return array<int, string>
     */
    protected function buildColumnRange(string $start, string $end): array
    {
        $cols = [];
        $current = strtoupper($start);
        $target  = strtoupper($end);

        for ($i = 0; $i < 100; $i++) {
            $cols[] = $current;
            if ($current === $target) {
                break;
            }
            $current++;
        }

        return $cols;
    }
}
