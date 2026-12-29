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
2. Jalankan file **`sql_production/fase_1_master_lms.sql`** melalui phpMyAdmin (tab Import / SQL) atau MySQL CLI.
3. Jalankan `git pull origin main` di server production.
4. Verifikasi login Admin, Guru (Walas/Piket/Non-Walas), dan Murid (NIS / fallback NISN).
