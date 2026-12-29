<?php

namespace App\Models;

use CodeIgniter\Model;

class PembinaanModel extends Model
{
    protected $table            = 'pembinaan';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'tanggal_tindakan',
        'siswa_id',
        'walas_id',
        'jenis_tindakan',
        'catatan_pembinaan',
        'file_bukti',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Mengambil riwayat pembinaan per wali kelas atau per kelas
     */
    public function getRiwayatPembinaan(?int $walasId = null, ?int $kelasId = null): array
    {
        $builder = $this->select('
            pembinaan.*,
            s.nama_siswa,
            s.nisn,
            k.nama_kelas,
            g.nama_guru as nama_walas
        ')
        ->join('siswa s', 's.id = pembinaan.siswa_id', 'inner')
        ->join('kelas k', 'k.id = s.kelas_id', 'inner')
        ->join('guru g', 'g.id = pembinaan.walas_id', 'left');

        if ($walasId !== null) {
            $builder->where('pembinaan.walas_id', $walasId);
        }

        if ($kelasId !== null) {
            $builder->where('s.kelas_id', $kelasId);
        }

        return $builder->orderBy('pembinaan.tanggal_tindakan', 'DESC')->findAll();
    }

    /**
     * Mengambil riwayat pembinaan dengan filter komprehensif (Kelas, Jenis Tindakan, Keyword)
     */
    public function getFilteredPembinaan(?int $kelasId = null, ?string $jenisTindakan = null, ?string $keyword = null): array
    {
        $builder = $this->select('
            pembinaan.*,
            s.nama_siswa,
            s.nisn,
            k.id as kelas_id,
            k.nama_kelas,
            g.nama_guru as nama_walas
        ')
        ->join('siswa s', 's.id = pembinaan.siswa_id', 'inner')
        ->join('kelas k', 'k.id = s.kelas_id', 'inner')
        ->join('guru g', 'g.id = pembinaan.walas_id', 'left');

        if (!empty($kelasId)) {
            $builder->where('s.kelas_id', $kelasId);
        }

        if (!empty($jenisTindakan)) {
            $builder->where('pembinaan.jenis_tindakan', $jenisTindakan);
        }

        if (!empty($keyword)) {
            $builder->groupStart()
                    ->like('s.nama_siswa', $keyword)
                    ->orLike('s.nisn', $keyword)
                    ->orLike('pembinaan.catatan_pembinaan', $keyword)
                    ->groupEnd();
        }

        return $builder->orderBy('pembinaan.tanggal_tindakan', 'DESC')->findAll();
    }

    /**
     * Cek apakah kombinasi (siswa_id, tanggal_tindakan, jenis_tindakan) sudah tercatat (anti-dobel)
     */
    public function isDuplikat(int $siswaId, string $tanggal, string $jenisTindakan, ?int $excludeId = null): bool
    {
        $builder = $this->where('siswa_id', $siswaId)
            ->where('tanggal_tindakan', $tanggal)
            ->where('jenis_tindakan', $jenisTindakan);

        if ($excludeId !== null && $excludeId > 0) {
            $builder->where('id !=', $excludeId);
        }

        return $builder->countAllResults() > 0;
    }

    /**
     * Tandai baris pembinaan yang terdeteksi dobel (siswa_id + tanggal_tindakan + jenis_tindakan sama > 1)
     * Mengembalikan ['rows' => array, 'total_duplikat' => int, 'total_grup' => int]
     */
    public function tandaiDuplikat(array $rows): array
    {
        $counts = [];
        foreach ($rows as $r) {
            $key = ((int)($r['siswa_id'] ?? 0)) . '|' . trim((string)($r['tanggal_tindakan'] ?? '')) . '|' . mb_strtolower(trim((string)($r['jenis_tindakan'] ?? '')));
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }

        $totalGrup = 0;
        $totalDuplikat = 0;
        foreach ($counts as $c) {
            if ($c > 1) {
                $totalGrup++;
                $totalDuplikat += ($c - 1);
            }
        }

        foreach ($rows as &$r) {
            $key = ((int)($r['siswa_id'] ?? 0)) . '|' . trim((string)($r['tanggal_tindakan'] ?? '')) . '|' . mb_strtolower(trim((string)($r['jenis_tindakan'] ?? '')));
            $jml = $counts[$key] ?? 1;
            $r['jumlah_grup'] = $jml;
            $r['is_duplikat'] = ($jml > 1);
        }
        unset($r);

        return [
            'rows'           => $rows,
            'total_duplikat' => $totalDuplikat,
            'total_grup'     => $totalGrup,
        ];
    }

    /**
     * Bersihkan seluruh catatan pembinaan dobel (menyisakan 1 catatan terbaik per grup).
     * Prioritas yang dipertahankan: memiliki file_bukti > catatan terpanjang > ID terbesar.
     * Jika $hanyaMilikWalas = true, record buatan Admin (walas_id IS NULL) TIDAK akan dihapus.
     */
    public function bersihkanDuplikat(?int $kelasId = null, bool $hanyaMilikWalas = false): array
    {
        $builder = $this->select('pembinaan.*')
            ->join('siswa s', 's.id = pembinaan.siswa_id', 'inner');

        if ($kelasId !== null) {
            $builder->where('s.kelas_id', $kelasId);
        }

        $all = $builder->orderBy('pembinaan.id', 'DESC')->findAll();

        $groups = [];
        foreach ($all as $row) {
            $key = ((int)$row['siswa_id']) . '|' . trim((string)$row['tanggal_tindakan']) . '|' . mb_strtolower(trim((string)$row['jenis_tindakan']));
            $groups[$key][] = $row;
        }

        $deletedCount = 0;
        $cleanedGroups = 0;

        foreach ($groups as $items) {
            if (count($items) <= 1) {
                continue;
            }

            // Urutkan agar index 0 adalah catatan TERBAIK yang wajib dipertahankan:
            // 1. Jika hanyaMilikWalas, catatan Admin (walas_id NULL) selalu diutamakan untuk dipertahankan
            // 2. Yang memiliki file_bukti
            // 3. Catatan terpanjang
            // 4. ID terbesar (terbaru)
            usort($items, static function ($a, $b) {
                $aAdmin = empty($a['walas_id']) ? 1 : 0;
                $bAdmin = empty($b['walas_id']) ? 1 : 0;
                if ($aAdmin !== $bAdmin) {
                    return $bAdmin <=> $aAdmin;
                }

                $aFile = !empty($a['file_bukti']) ? 1 : 0;
                $bFile = !empty($b['file_bukti']) ? 1 : 0;
                if ($aFile !== $bFile) {
                    return $bFile <=> $aFile;
                }

                $aLen = mb_strlen(trim((string)($a['catatan_pembinaan'] ?? '')));
                $bLen = mb_strlen(trim((string)($b['catatan_pembinaan'] ?? '')));
                if ($aLen !== $bLen) {
                    return $bLen <=> $aLen;
                }

                return ((int)$b['id']) <=> ((int)$a['id']);
            });

            $keep = array_shift($items);
            $groupHadDeletion = false;

            foreach ($items as $dup) {
                // Lindungi catatan buatan Admin jika yang menjalankan adalah Wali Kelas
                if ($hanyaMilikWalas && empty($dup['walas_id'])) {
                    continue;
                }

                // Hapus file fisik hanya jika tidak dipakai oleh record lain
                if (! empty($dup['file_bukti']) && ($dup['file_bukti'] !== ($keep['file_bukti'] ?? null))) {
                    $stillUsed = $this->where('file_bukti', $dup['file_bukti'])
                        ->where('id !=', (int)$dup['id'])
                        ->countAllResults();
                    if ($stillUsed === 0) {
                        $path = FCPATH . 'uploads/pembinaan/' . $dup['file_bukti'];
                        if (is_file($path)) {
                            @unlink($path);
                        }
                    }
                }

                $this->delete((int)$dup['id']);
                $deletedCount++;
                $groupHadDeletion = true;
            }

            if ($groupHadDeletion) {
                $cleanedGroups++;
            }
        }

        return [
            'deleted' => $deletedCount,
            'groups'  => $cleanedGroups,
        ];
    }
}
