# Panduan Integrasi SI-Absensi ↔ LMS (Jakarta & Bekasi)

Dokumen ini berisi langkah praktis agar **SI-Absensi** tetap dipakai seperti biasa, namun master data mengikuti **LMS** dan hasil absensi otomatis masuk ke **LMS**.

---

## 1. Pemisahan Konfigurasi Cabang (Jakarta vs Bekasi)

Aplikasi SI-Absensi Jakarta dan Bekasi harus mengarah ke endpoint & token LMS cabangnya masing-masing di file `.env`:

| Cabang | `lms.branch` | `lms.baseUrl` | `lms.apiToken` |
|---|---|---|---|
| **Jakarta** | `JAKARTA` | `https://jakarta.<domain-lms>/api/v1` | Token API LMS Jakarta |
| **Bekasi** | `BEKASI` | `https://bekasi.<domain-lms>/api/v1` | Token API LMS Bekasi |

> [!CAUTION]
> Pastikan token dan URL **Jakarta** dan **Bekasi** tidak tertukar agar data siswa/absensi tidak masuk ke database cabang yang salah.

---

## 2. Langkah Bereskan Data Siswa & NIS/NISN (Khususnya Bekasi)

Di SI-Absensi Bekasi, masih ada NIS/NISN siswa yang acak atau belum selesai saat import awal. Karena **Master Data Utama ada di LMS**, maka NIS/NISN di SI-Absensi harus disesuaikan dengan LMS sebelum kirim/import absensi.

### Cara Pencocokan Otomatis (Biar Tidak Cek Satu-Satu):
1. **Backup** database `SI-Absensi` (export `.sql` dulu).
2. Jalankan proses pencocokan (matching) antara tabel `siswa` di SI-Absensi dengan data resmi `students` dari LMS (per cabang):
   - **Tahap 1 (Otomatis - Cocok Pasti):** Cocokkan `nisn` yang sama persis.
   - **Tahap 2 (Otomatis - Cocok Nama + Kelas):** Untuk yang `nisn`-nya masih acak/kosong, cocokkan berdasarkan **Nama Siswa + Nama Kelas** (abaikan huruf besar/kecil dan spasi ganda). Jika ketemu 1 kandidat pasti di LMS → perbarui `siswa.nisn` di SI-Absensi mengikuti `students.nisn` dari LMS.
   - **Tahap 3 (Daftar Selisih untuk Cek Manual):** Siswa yang tidak ketemu atau namanya mirip lebih dari 1 akan keluar sebagai file daftar selisih (CSV), misalnya:
     - Siswa ada di SI-Absensi tapi sudah keluar/lulus di LMS → ubah status di SI-Absensi jadi `Nonaktif` (riwayat absen lamanya tetap aman).
     - Siswa ada di LMS tapi belum ada di SI-Absensi → ditambahkan otomatis saat tarik master dari LMS.
     - Salah ketik nama (typo) → perbaiki manual dari daftar selisih yang jumlahnya sudah sedikit.

---

## 3. Langkah Export & Sinkronisasi Berkelanjutan

### Fase 1: Export Database SI-Absensi ke LMS (Migrasi Awal)
Lakukan **terpisah** untuk **Jakarta** dulu, lalu **Bekasi**:
1. Selesaikan Langkah 2 (bersihkan `nisn` SI-Absensi agar cocok dengan LMS).
2. Export tabel `siswa`, `kelas`, `absensi`, dan `keterlambatan_siswa` dari DB SI-Absensi (atau langsung pakai command import di LMS).
3. Di LMS, jalankan import dalam mode `--dry-run` dulu → pastikan siswa yang gagal cocok = `0` (atau hanya siswa nonaktif yang memang tidak ada di LMS).
4. Jalankan import asli agar seluruh riwayat absensi lama masuk ke `student_daily_attendances` LMS.

### Fase 2: Operasional Harian Otomatis (Setelah Migrasi)
1. **Tarik Master dari LMS (Admin SI-Absensi):**
   - Tombol **"Sinkron Master dari LMS"** menarik daftar kelas, guru, dan siswa aktif terbaru dari LMS (`GET /api/v1/master-attendance`) menggunakan `nisn` sebagai kunci.
   - Dipakai saat ada siswa baru, siswa pindah/keluar, atau kenaikan kelas tahun ajaran baru.
2. **Kirim Absen Otomatis ke LMS (Real-time):**
   - Setiap **Walas** (`WalasController::simpanAbsen`), **PJ Kelas** (`PjKelasController::simpan`), atau **Guru Piket** (`PiketController::simpanSiswaTerlambat`) klik Simpan, SI-Absensi otomatis mengirim data absen tersebut ke LMS (`POST /api/v1/sync-attendance`).
   - Jika server LMS sedang gangguan/putus, absen di SI-Absensi tetap tersimpan dan bisa dikirim ulang lewat tombol **"Kirim Ulang ke LMS"**.

---

## 4. Urutan Eksekusi yang Disarankan

1. **Bekasi & Jakarta:** Backup DB masing-masing cabang.
2. **Jakarta dulu (datanya biasanya lebih rapi):** Cocokkan `nisn` → `--dry-run` import riwayat → import asli → tes kirim absen.
3. **Bekasi berikutnya:** Jalankan script pencocokan Nama+Kelas untuk membereskan NISN yang acak → cek daftar selisih manual → `--dry-run` import → import asli → tes kirim absen.
4. Aktifkan pengiriman otomatis & tombol sinkron master di SI-Absensi.
