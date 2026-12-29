# Implementation Guide untuk SI-ABSEN (CI4): Push Status Siswa (DO/Keluar) & Pembinaan ke LMS

Dokumen ini adalah panduan lengkap yang bisa langsung diberikan ke AI/developer di repository **SI-ABSEN (`presensi.smk11maret.id`, CodeIgniter 4)** agar dapat mengirim perubahan **Status Siswa (DO / Mengundurkan Diri / Pindah / Lulus / Aktif)** dan **Catatan Pembinaan** ke **LMS (`bks.smk11maret.id`, Laravel 12)**.

> **Status di Sisi LMS:** Kedua endpoint penerima sudah aktif di LMS (`routes/api.php` → `App\Http\Controllers\Api\AttendanceSyncController`), menggunakan autentikasi Bearer Token (`lms.apiToken` di SI-ABSEN = `SITAB_API_KEY` di `.env` LMS) dan isolasi cabang (`lms.branch` di SI-ABSEN = `LMS_BRANCH` di `.env` LMS).

---

## 1. Konfigurasi `.env` SI-ABSEN (Sudah Dipakai)

```ini
lms.enabled = true
lms.branch = 'BEKASI'
lms.baseUrl = 'https://bks.smk11maret.id'
lms.apiToken = 'token_rahasia_sitab_11maret'
lms.timeout = 5
```

Semua request ke LMS wajib mengirim header:
- `Authorization: Bearer <lms.apiToken>`
- `Accept: application/json`
- `Content-Type: application/json`

---

## 2. Endpoint 1: Push Perubahan Status Siswa (DO / Mengundurkan Diri / Pindah / Aktif)

- **URL:** `POST {lms.baseUrl}/api/v1/sync-student-status`
- **Kapan dipanggil:** Setiap kali admin/operator/walas di SI-ABSEN mengubah status siswa menjadi Mengundurkan Diri, DO, Pindah Keluar, Lulus, atau mengaktifkan kembali (`AKTIF`) — sebaiknya masuk ke **outbox retry** yang sama dengan sinkronisasi absensi agar aman bila koneksi timeout.
- **Pencocokan di LMS:** Otomatis berurutan `nis` → `nisn` → `nama_siswa + nama_kelas`.
- **Mapping `status_siswa` yang diterima LMS:**
  - `AKTIF` / `ACTIVE` → `AKTIF` (membersihkan `tanggal_keluar` & `alasan_keluar`)
  - `DO` / `DROP_OUT` / `DROPOUT` → `DO`
  - `MENGUNDURKAN_DIRI` / `RESIGN` / `KELUAR` → `MENGUNDURKAN_DIRI`
  - `PINDAH` / `PINDAH_KELUAR` / `MUTASI` → `PINDAH_KELUAR`
  - `LULUS` / `ALUMNI` → `LULUS`

### Contoh Payload JSON
```json
{
  "branch": "BEKASI",
  "records": [
    {
      "nis": "262710073",
      "nisn": "0101022866",
      "nama_siswa": "Aad Adriyan",
      "nama_kelas": "X TBSM 1",
      "status_siswa": "MENGUNDURKAN_DIRI",
      "tanggal_keluar": "2026-12-29",
      "alasan_keluar": "Mengundurkan diri / pindah domisili"
    }
  ]
}
```

### Contoh Respons Sukses (`200 OK`)
```json
{
  "status": "SUCCESS",
  "branch": "BEKASI",
  "summary": {
    "total": 1,
    "synced": 1,
    "unmatched": 0
  },
  "unmatched": []
}
```

---

## 3. Endpoint 2: Push Catatan Pembinaan / Kasus Siswa

- **URL:** `POST {lms.baseUrl}/api/v1/sync-pembinaan`
- **Kapan dipanggil:** Setiap kali guru/walas/BK/admin menyimpan atau memperbarui catatan pembinaan/pelanggaran siswa di SI-ABSEN (masukkan ke outbox retry).
- **Idempotensi (Anti-Duplikat saat Retry):**
  - Sertakan `external_ref` yang unik dari ID tabel pembinaan SI-ABSEN, misalnya `"SIABSEN-PEMBINAAN-{id}"`.
  - LMS menyimpan `external_ref` unik pada tabel `student_disciplines`, sehingga jika outbox mengirim ulang payload yang sama, data tidak akan terduplikasi (hanya update).

### Contoh Payload JSON
```json
{
  "branch": "BEKASI",
  "records": [
    {
      "external_ref": "SIABSEN-PEMBINAAN-45",
      "nis": "262710073",
      "nisn": "0101022866",
      "nama_siswa": "Aad Adriyan",
      "nama_kelas": "X TBSM 1",
      "kategori_kasus": "KEDISIPLINAN",
      "kasus_detail": "Terlambat 3x berturut-turut",
      "tipe_tindakan": "SP 1",
      "tanggal_tindakan": "2026-12-29",
      "keterangan": "Pemanggilan orang tua",
      "tindakan_lanjut": "Pantau kehadiran 1 minggu"
    }
  ]
}
```
*Catatan field wajib per item:* `tipe_tindakan` (string, max 150) dan `tanggal_tindakan` (`YYYY-MM-DD`).

### Contoh Respons Sukses (`200 OK`)
```json
{
  "status": "SUCCESS",
  "branch": "BEKASI",
  "summary": {
    "total": 1,
    "synced": 1,
    "unmatched": 0
  },
  "unmatched": []
}
```

---

## 4. Yang Perlu Dikerjakan di Repository SI-ABSEN (CI4)

1. Cek library/service sinkronisasi LMS yang sudah ada di SI-ABSEN (yang biasa memanggil `/api/v1/sync-attendance` dan `/api/v1/master-attendance`).
2. Tambahkan 2 method baru di service/bridge tersebut (menggunakan `lms.baseUrl`, `lms.apiToken`, `lms.branch`, `lms.timeout` yang sama):
   - `pushStudentStatus(array $records)` → `POST /api/v1/sync-student-status`
   - `pushPembinaan(array $records)` → `POST /api/v1/sync-pembinaan`
3. Sambungkan ke tabel/worker **outbox retry** yang sudah ada (atau tambahkan tipe baru `STUDENT_STATUS` dan `PEMBINAAN` di outbox log `/admin/lms-sync`):
   - Trigger `STUDENT_STATUS` saat status siswa diubah ke DO / Mengundurkan Diri / Pindah / Lulus / Aktif.
   - Trigger `PEMBINAAN` saat catatan pembinaan siswa dibuat/diubah di SI-ABSEN, dengan `external_ref = "SIABSEN-PEMBINAAN-{$id}"`.
4. Simpan log respons ke Riwayat Log Sinkronisasi LMS agar admin bisa melihat status `SYNCED` / `FAILED` dan tombol *Kirim Ulang yang Gagal* tetap berfungsi.
