# Dokumentasi Perubahan Database & Evolusi LMS (Production Changelog)

Dokumen ini mencatat **setiap perubahan struktur database, migrasi, dan fitur** selama proses evolusi aplikasi **SI-Absensi → LMS Profesional** agar deployment ke server production selalu aman, terukur, dan **zero data loss**.

---

## Fase 1 — Fondasi Data Master LMS & Sistem Penyematan Jabatan
- **Tanggal**: 2026-12-06
- **File Migrasi CI4**: `app/Database/Migrations/2026-12-06-202000_CreateLmsMasterPhase1.php`
- **File SQL Production**: `sql_production/fase_1_master_lms.sql` *(Idempotent & Non-Destructive)*

### 1. Tabel Baru
| Tabel | Fungsi |
| :--- | :--- |
| `tahun_ajaran` | Master Tahun Ajaran & Semester (`kode_ta`, `semester`, `tanggal_mulai`, `tanggal_selesai`, `is_active`). |
| `jurusan` | Master Jurusan / Kompetensi Keahlian (`kode_jurusan`, `nama_jurusan`, `kaprog_guru_id`, `status`). |
| `rombel_siswa` | Histori keanggotaan rombel siswa per Tahun Ajaran (mendukung kenaikan kelas tanpa merusak riwayat). |
| `guru_penugasan` | Penyematan jabatan dinamis untuk guru (`walas`, `guru_piket`, `kaprog`, `bk`, `kurikulum`, `kepsek`). |
| `kelas_mapel` | Struktur kurikulum fixed per kelas: daftar mata pelajaran dan jumlah **JP/minggu** tetap per kelas & TA. |

### 2. Upgrade Tabel Existing (Semua Kolom Baru Bersifat Non-Destructive)
| Tabel | Perubahan Kolom | Dampak ke Data Lama |
| :--- | :--- | :--- |
| `users` | `role` diperluas menjadi `ENUM('admin','guru','murid','walas','pj_kelas','guru_piket')`. | **Aman.** Akun lama (`walas`, `guru_piket`, `pj_kelas`) tetap bisa login dan otomatis dipetakan ke hak akses baru. |
| `kelas` | Tambah `jurusan_id`, `tingkat`, `fase`, `tahun_ajaran_id`, `status`. | **Aman.** Otomatis di-backfill dari pola `nama_kelas` existing (`X`→`E`, `XI/XII`→`F`, `TKJ`/`OTKP`/`AK`). |
| `guru` | Tambah `nuptk`, `jenis_kelamin`, `email`, `status_kepegawaian`, `foto`, `status`. | **Aman.** Seluruh kolom nullable / default `Aktif`. |
| `siswa` | Tambah `nis` (unique, nullable di DB), `email`, `no_hp_siswa`, `nama_ortu`, `no_wa_ortu`, `foto`, `tahun_masuk`, `is_pj_kelas`. Kolom `nisn` diubah menjadi `NULL` (opsional). | **Aman.** Siswa lama tanpa `nis` tidak error; validasi form baru mewajibkan `nis`, `nama_siswa`, `tahun_masuk`, `jenis_kelamin`. Login murid menggunakan `nis` dengan fallback otomatis ke `nisn`. |
| `mapel` | Tambah `jurusan_id`, `tingkat`, `fase`, `kkm`, `status`. | **Aman.** Mapel lama tetap tampil sebagai mapel aktif. |
| `guru_kelas_mapel` | Tambah `tahun_ajaran_id`, `jam_per_minggu`. | **Aman.** Otomatis terhubung ke tahun ajaran aktif. |

### 3. Perubahan Perilaku Aplikasi (Fase 1)
1. **3 Role Utama + Penyematan Jabatan**:
   - Akun baru menggunakan `admin`, `guru`, atau `murid`.
   - Saat guru login, sistem otomatis mendeteksi penyematan **Wali Kelas** (dari `kelas.walas_id` / `guru_penugasan`) dan **Guru Piket** (dari `piket_petugas` / `guru_penugasan`).
   - Menu sidebar tampil dinamis sesuai jabatan yang disematkan.
2. **Plotting Guru–Kelas–Mapel Eksklusif oleh Admin**:
   - Admin mengelola plotting pengajar di menu **Master Plotting Mengajar**.
   - Guru di halaman LMS langsung memilih kelas & mapel sesuai hasil plotting Admin.

### 4. Prosedur Deploy ke Production (Fase 1)
1. **Backup database production** terlebih dahulu (`mysqldump` / Export phpMyAdmin).
2. Jalankan file **`sql_production/fase_1_master_lms.sql`** melalui phpMyAdmin (tab Import / SQL) atau MySQL CLI **SEBELUM** menarik kode baru.
3. Jalankan `git pull origin main` di server production.
4. Pastikan folder upload berikut tersedia dan writable (`chmod 755` / `775`):
   - `public/uploads/siswa/`
   - `public/uploads/lkpd/`
   - `public/uploads/pembinaan/`
   - `public/uploads/mutasi/`
5. Urutan setup awal oleh Admin setelah deploy:
   - Cek **Tahun Ajaran Aktif** (`/admin/tahun-ajaran`)
   - Cek **Data Jurusan** (`/admin/jurusan`) & **Data Kelas** (`/admin/kelas`)
   - Isi **Mata Pelajaran** (`/admin/mapel`)
   - Atur **Struktur Mapel & JP Fixed per Kelas** (`/admin/struktur-mapel`)
   - Lakukan **Plotting Guru Mengajar** (`/admin/plotting`) agar kelas & mapel muncul di akun LMS Guru.

---

## Patch 1.1 — Deteksi & Hapus Pembinaan Dobel (Admin & Wali Kelas)
- **Tanggal**: 2026-12-29
- **Perubahan Database**: **TIDAK ADA** (0 migrasi SQL).
- **Ringkasan Perubahan**:
  - Deteksi otomatis catatan pembinaan dobel berdasarkan `(siswa_id, tanggal_tindakan, jenis_tindakan)`.
  - Penanda badge **`Dobel (Nx)`** + tombol **Bersihkan Duplikat** (menyisakan 1 catatan terbaik: prioritas catatan Admin → punya berkas bukti → catatan terpanjang → ID terbaru).
  - Tombol **Hapus** satuan untuk Wali Kelas di tabel Riwayat & Modal Detail Pembinaan (catatan buatan Admin tetap terkunci & tidak bisa dihapus Walas).
  - Validasi anti-dobel di server & proteksi anti *double-click* pada tombol simpan pembinaan.

---

## Patch 1.2 — Hardening Production Fase 1 (Tindak Lanjut Celah Runtime)
- **Tanggal**: 2026-12-29
- **Perubahan Database**: Opsional jalankan ulang **`sql_production/fase_1_master_lms.sql`** (100% *idempotent*) jika sebelumnya sudah ada data `guru_kelas_mapel` agar otomatis ter-backfill ke tabel `kelas_mapel`.
- **Perbaikan Celah**:
  1. **`Admin → Akun Pengguna` (`admin/users.php` & `AdminController::simpanUser`)**: Ditambahkan dukungan penuh untuk role baru **`guru`** dan **`murid`** (badge, relasi nama guru/kelas, dan opsi dropdown tambah akun) sambil tetap kompatibel dengan role lama (`walas`, `guru_piket`, `pj_kelas`).
  2. **Pesan Info Plotting Kosong di LMS (`app/Views/lms/index.php`)**: Jika seorang guru belum di-plotting Admin pada TA aktif, modal *Mulai Pertemuan KBM* kini menampilkan pemberitahuan yang jelas agar guru menghubungi Admin.
  3. **Backfill `kelas_mapel` di SQL Production (`sql_production/fase_1_master_lms.sql`)**: Menambahkan query `INSERT IGNORE INTO kelas_mapel` dari `guru_kelas_mapel` existing agar data mapel yang pernah diinput guru sebelum Fase 1 otomatis masuk ke Struktur Mapel & Plotting.

### Checklist Verifikasi Pasca-Deploy Production
- [ ] Login **Admin** → cek menu *Akun Pengguna*, *Tahun Ajaran*, *Jurusan*, *Kelas*, *Struktur Mapel & JP*, *Plotting Guru Mengajar*, dan *Riwayat Pembinaan*.
- [ ] Login **Guru (Walas)** → pastikan menu *LMS*, *Wali Kelas*, dan *Piket* muncul sesuai penyematan.
- [ ] Login **Murid (NISN lama / NIS baru)** → pastikan login berjalan lancar tanpa error kolom `nis`.
- [ ] Uji hapus pembinaan dobel di Admin & Walas.

