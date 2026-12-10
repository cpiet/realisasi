# Spesifikasi API & Fitur Teknis SIMRAN

Dokumen ini mendokumentasikan rute URL, endpoint kontroler, filter middleware, dan parameter teknis yang digunakan di dalam aplikasi **SIMRAN**.

---

## 1. Daftar Rute Aplikasi (`app/Config/Routes.php`)

### Rute Publik & Pengunjung
| Method | Rute | Handler | Deskripsi |
| :--- | :--- | :--- | :--- |
| `GET` | `/` | `Dashboard::index` | Halaman utama dashboard monitoring |
| `GET` | `/set-year/(:num)` | `Dashboard::switchYear/$1` | Endpoint untuk mengganti tahun anggaran aktif dan redirect kembali |
| `GET` | `/activities` | `Activities::index` | Halaman daftar kegiatan dan serapan |
| `GET` | `/activities/(:segment)` | `Activities::detail/$1` | Halaman detail kegiatan |
| `GET` | `/activities/(:segment)/uraian` | `ActivityDescriptions::index/$1` | Daftar uraian sub-kegiatan |
| `GET` | `/sbm` | `Sbm::index` | Katalog referensi Standar Biaya Masukan (SBM) |
| `GET` | `/sbm/(:segment)` | `Sbm::item/$1` | Rincian item tabel tarif SBM tertentu |
| `GET` | `/sbm/search` | `Sbm::search` | Endpoint AJAX pencarian cepat tarif SBM |
| `GET` | `/akun` | `AccountCodes::index` | Kamus Kode Akun Belanja BAS (Modul RKAKL TA 2027 Divhumas Polri) |
| `GET` | `/akun/(:segment)` | `AccountCodes::detail/$1` | Halaman detail spesifik kode akun, batasan, kesalahan & contoh kasus |
| `GET` | `/akun/api/search` | `AccountCodes::apiSearch` | Endpoint AJAX live search dan autocomplete akun |

### Rute Autentikasi (`Auth`)
| Method | Rute | Handler | Deskripsi |
| :--- | :--- | :--- | :--- |
| `GET` | `/login` | `Auth::login` | Tampilan formulir login (Username & PIN) |
| `POST` | `/login` | `Auth::attemptLogin` | Pemrosesan autentikasi login username & password |
| `POST` | `/login/pin` | `Auth::attemptPinLogin` | Pemrosesan autentikasi login dengan PIN 6 digit |
| `GET` | `/logout` | `Auth::logout` | Penghapusan sesi pengguna |

### Rute Khusus Administrator (`admin/*`)
*Seluruh rute dalam grup ini dilindungi oleh filter `auth` dan `role:admin,superadmin`.*

| Method | Rute | Handler | Deskripsi |
| :--- | :--- | :--- | :--- |
| `GET` | `/admin/rpa` | `Admin\Rpa::index` | Tampilan matriks tabel RPA bulanan |
| `GET` | `/admin/rpa/detail/(:num)` | `Admin\Rpa::detail/$1` | Rincian RPA per kegiatan |
| `POST` | `/admin/rpa/import` | `Admin\Rpa::import` | Upload & eksekusi impor file Excel RPA |
| `GET` | `/admin/rkakl-archive` | `Admin\RkaklArchive::index` | Komparasi lintas tahun, pencarian multi-kata, & riwayat arsip RKAKL |
| `POST` | `/admin/rkakl-archive/inspect` | `Admin\RkaklArchive::inspect` | Deteksi otomatis tahun anggaran & pagu file ADK/PDF sebelum simpan |
| `POST` | `/admin/rkakl-archive/upload` | `Admin\RkaklArchive::upload` | Upload & parse ADK SAKTI (`.sXX`/`.zip`) atau PDF RKAKL lama |
| `POST` | `/admin/rkakl-archive/upload-manual` | `Admin\RkaklArchive::uploadManual` | Simpan ringkasan pagu 51/52/53 + lampiran PDF hasil scan |
| `POST` | `/admin/rkakl-archive/set-latest/(:num)` | `Admin\RkaklArchive::setLatest/$1` | Aktifkan kembali snapshot revisi lama (*rollback*) |
| `POST` | `/admin/rkakl-archive/delete/(:num)` | `Admin\RkaklArchive::delete/$1` | Hapus snapshot arsip tertentu |
| `GET` | `/admin/rkakl-archive/pdf/(:num)` | `Admin\RkaklArchive::downloadPdf/$1` | Unduh lampiran PDF arsip RKAKL |
| `GET` | `/admin/rkakl-archive/diff` | `Admin\RkaklArchive::diff` | Bandingkan selisih item antar revisi atau antar tahun |
| `GET` | `/admin/rkakl-archive/export-excel` | `Admin\RkaklArchive::exportExcel` | Ekspor hasil filter/pencarian arsip RKAKL ke `.xlsx` |
| `GET` | `/admin/ikpa` | `Admin\Ikpa::index` | Pengelolaan data dan grafik IKPA |
| `POST` | `/admin/ikpa/import-pdf` | `Admin\Ikpa::importPdf` | Ekstraksi dan simpan capaian IKPA dari PDF |
| `GET` | `/admin/realisasi` | `Admin\Realizations::index` | Pengelolaan data transaksi realisasi belanja |
| `GET` | `/admin/import` | `Admin\Imports::index` | Halaman upload berkas LRA / SP2D |
| `GET` | `/admin/users` | `Admin\Users::index` | Manajemen pengguna & setelan PIN 6 digit |
| `GET` | `/admin/pagu` | `Admin\Settings::paguDipa` | Konfigurasi Pagu DIPA (51/52/53) & target serapan triwulanan |
| `GET` | `/admin/settings` | `Admin\Settings::index` | Pengaturan tahun anggaran, identitas satker, & backup SQLite |
| `GET` | `/admin/settings/backup-rkakl` | `Admin\Settings::backupRkaklArchive` | Unduh backup database `rkakl_archive.sqlite` |
| `GET` | `/admin/settings/backup-all` | `Admin\Settings::backupAll` | Unduh ZIP backup lengkap (`simran`, `sbm`, & `rkakl_archive`) |

---

## 2. Filter Middleware (`app/Filters/`)

### `FiscalYearFilter`
- **Fungsi**: Membaca parameter query `?year=XXXX` atau nilai session `active_fiscal_year`.
- **Mekanisme**:
  ```php
  // Mencari tahun yang diminta pengguna, jika valid simpan ke session
  $year = $request->getGet('year');
  if ($year && is_numeric($year)) {
      session()->set('active_fiscal_year', (int)$year);
  }
  ```
- **Dampak**: Memastikan seluruh model dan controller secara konsisten mengeksekusi kueri `WHERE fiscal_year = ...` sesuai preferensi pengguna.

### `AuthFilter`
- Memeriksa apakah session `logged_in` bernilai `true`. Jika pengguna belum login dan mencoba mengakses rute terproteksi, mereka akan diarahkan ke `/login` dengan menyimpan URL target awal (*redirect back*).

---

## 3. Format Impor Berkas

### A. Template Berkas Excel RPA
Untuk proses impor data RPA, berkas Excel yang diunggah harus memiliki format standar penarikan dana bulanan dengan kolom:
- Kode Akun / Komponen Belanja
- Deskripsi Kegiatan / Output
- Alokasi Pagu Total
- Kolom Rencana Bulan: `Januari`, `Februari`, `Maret`, ..., `Desember`

### B. Berkas Laporan Capaian IKPA (PDF)
Aplikasi mendukung dokumen PDF resmi yang diunduh langsung dari aplikasi OM-SPAN / SAKTI Kementerian Keuangan. Parser secara otomatis mengekstrak tabel komponen nilai:
- Revisi DIPA
- Deviasi Halaman III DIPA
- Penyerapan Anggaran
- Belanja Kontraktual
- Penyelesaian Tagihan
- Pengelolaan UP dan TUP
- Dispensasi SPM

