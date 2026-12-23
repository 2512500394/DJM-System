# CATATAN KETERTELUSURAN SDS & VERIFIKASI PROTOTIPE
## SISTEM INFORMASI PENJUALAN DAN PENGOLAHAN LAPORAN CV. DADI JAYA MANDIRI

Dokumen ini disusun khusus sebagai bahan rujukan dan pengisian laporan tugas besar mata kuliah APSI menggunakan berkas acuan `Template_SDS_APSI_2026`, khususnya untuk melengkapi:
- **Bab 7 — Prototipe Sistem**
- **Bab 8 — Validasi dan Ketertelusuran (Traceability Matrix)**

---

## 1. MATRIKS KETERTELUSURAN KEBUTUHAN FUNGSIONAL (FR TRACEABILITY MATRIX)

| Kode FR | Deskripsi Kebutuhan Fungsional | Use Case Terkait | Berkas Implementasi Utama | Status Implementasi | Catatan Verifikasi |
|---|---|---|---|---|---|
| **FR-01** | Sistem mampu mengelola data persediaan bahan kain tekstil dan mutasi keluar/masuk barang gudang. | UC-01, UC-03 | `admin/barang.php`<br>`admin/barang_form.php`<br>`admin/stok.php`<br>`admin/stok_form.php`<br>`warehouse/stok.php` | Terpenuhi Penuh (100%) | CRUD master kain, mutasi stok in/out dengan validasi pencegahan stok minus dan transaksi database ACID. |
| **FR-02** | Sistem mampu menerbitkan dan mengelola dokumen surat jalan pengiriman kain ke pelanggan. | UC-02 | `admin/surat_jalan.php`<br>`admin/surat_jalan_form.php`<br>`admin/surat_jalan_print.php`<br>`warehouse/surat_jalan.php` | Terpenuhi Penuh (100%) | Penomoran otomatis `SJ-YYYY-XXXX`, integrasi referensi invoice, multi-item kain, layout cetak A4 dengan 3 kolom tanda tangan resmi. |
| **FR-03** | Sistem mampu membuat faktur invoice penjualan bahan kain dan mengelola data toko pelanggan rekanan. | UC-04, UC-05, UC-09 | `admin/pelanggan.php`<br>`admin/pelanggan_form.php`<br>`admin/invoice.php`<br>`admin/invoice_form.php`<br>`admin/invoice_detail.php`<br>`admin/invoice_print.php` | Terpenuhi Penuh (100%) | Form invoice dinamis multi-baris kain, pengecekan stok realtime, pemotongan stok otomatis saat invoice terbit, update status tagihan otomatis. |
| **FR-04** | Sistem mampu mencatat penerimaan kas, pengeluaran kas non-operasional, dan biaya operasional rutin toko. | UC-06, UC-07, UC-08, UC-09 | `admin/kas_masuk.php`<br>`admin/kas_masuk_form.php`<br>`admin/kas_keluar.php`<br>`admin/kas_keluar_form.php`<br>`admin/biaya_operasional.php`<br>`admin/biaya_operasional_form.php` | Terpenuhi Penuh (100%) | Pencatatan VKM (pelunasan faktur), VKK (pengeluaran kas), dan BOP (beban operasional gaji/listrik) terhubung langsung ke mutasi kas. |
| **FR-05** | Sistem mampu menyediakan portal penagihan dan pembayaran untuk pelanggan toko serta menyajikan laporan bisnis terpadu. | UC-10, UC-11, UC-12, UC-13, UC-14, UC-15, UC-16 | `customer/dashboard.php`<br>`customer/tagihan.php`<br>`customer/pembayaran.php`<br>`admin/laporan_keuangan_bahan.php`<br>`admin/laporan_kas.php`<br>`admin/laporan_stok.php` | Terpenuhi Penuh (100%) | Portal penagihan khusus pelanggan dengan data terisolasi, simulasi payment gateway 4 kanal, laporan keuangan kain, arus kas, dan nilai persediaan + ekspor CSV. |

---

## 2. MATRIKS KETERTELUSURAN KEBUTUHAN NON-FUNGSIONAL (NFR TRACEABILITY)

| Kode NFR | Deskripsi Kebutuhan Non-Fungsional | Kategori | Bukti Implementasi pada Sistem |
|---|---|---|---|
| **NFR-01** | **Keamanan (Security):** Sistem harus melindungi hak akses antarmuka dan basis data dari pihak tidak berwenang. | Keamanan | - Seluruh query menggunakan PDO Prepared Statements (pencegahan SQL Injection).<br>- Password dienkripsi dengan algoritma bcrypt (`password_hash`).<br>- Verifikasi sesi dan hak akses peran (`requireRole`) pada setiap halaman.<br>- Sanitasi output elemen dengan `htmlspecialchars` (pencegahan XSS).<br>- Isolasi query pelanggan dengan `WHERE pelanggan_id = ?`. |
| **NFR-02** | **Kinerja & Kecepatan (Performance):** Sistem harus merespons pemuatan data transaksi secara responsif pada lingkungan lokal. | Kinerja | - Penggunaan PHP Native yang ringan tanpa overhead framework berat.<br>- Pemasangan indeks basis data (*indexing*) pada kolom foreign key (`pelanggan_id`, `barang_id`, `invoice_id`, `tanggal`, `status_bayar`).<br>- CSS & JS Framework menggunakan CDN berkinerja tinggi. |
| **NFR-03** | **Kemudahan Penggunaan (Usability):** Antarmuka harus bersih, profesional, intuitif, dan mudah dipahami oleh dosen penguji maupun staf toko. | Usability | - Tata letak konsisten dengan sidebar navigasi tetap 240px dan warna terstandar (#2563EB, #0F172A, #F8FAFC).<br>- Penanda badge status yang jelas dan kontras warna yang nyaman dibaca.<br>- Dialog konfirmasi tindakan destruktif (*confirm dialog*) dan notifikasi pesan flash otomatis hilang dalam 5 detik. |
| **NFR-04** | **Keandalan & Integritas Data (Reliability):** Sistem harus mencegah inkonsistensi data persediaan kain dan pembukuan keuangan. | Integritas | - Penerapan Database Transactions (`beginTransaction`, `commit`, `rollBack`) pada proses penerbitan faktur dan pencatatan penerimaan kas.<br>- Pengecekan stok terkunci (*row-locking*) untuk mencegah stok bernilai negatif.<br>- Rekalkulasi otomatis status tagihan (`updateInvoiceStatus`) berbasis data pembayaran riil. |

---

## 3. STATUS DETAIL IMPLEMENTASI 16 USE CASE (UC-01 s.d UC-16)

| Use Case ID | Nama Use Case | Aktor | Status | Tipe Implementasi | Berkas Utama |
|---|---|---|---|---|---|
| **UC-01** | Entry Stok Barang Masuk/Keluar | Admin, Gudang | Selesai | Nyata (Functional) | `admin/stok.php`, `warehouse/stok.php` |
| **UC-02** | Entry Surat Jalan | Admin, Gudang | Selesai | Nyata (Functional) | `admin/surat_jalan.php`, `surat_jalan_form.php` |
| **UC-03** | Manage Data Barang | Admin | Selesai | Nyata (Functional) | `admin/barang.php`, `barang_form.php` |
| **UC-04** | Manage Data Pelanggan | Admin | Selesai | Nyata (Functional) | `admin/pelanggan.php`, `pelanggan_form.php` |
| **UC-05** | Entry Invoice Penjualan | Admin | Selesai | Nyata (Functional) | `admin/invoice.php`, `invoice_form.php`, `invoice_detail.php` |
| **UC-06** | Entry Voucher Kas Keluar | Admin | Selesai | Nyata (Functional) | `admin/kas_keluar.php`, `kas_keluar_form.php` |
| **UC-07** | Entry Biaya Operasional | Admin | Selesai | Nyata (Functional) | `admin/biaya_operasional.php`, `biaya_operasional_form.php` |
| **UC-08** | Entry Voucher Kas Masuk | Admin | Selesai | Nyata (Functional) | `admin/kas_masuk.php`, `kas_masuk_form.php` |
| **UC-09** | Update Status Tagihan | Sistem (Otomatis) | Selesai | Nyata (Functional) | `includes/functions.php` (`updateInvoiceStatus`) |
| **UC-10** | Payment Tagihan (Online) | Pelanggan | Selesai | Simulasi Terkendali (Simulated) | `customer/pembayaran.php`, `pembayaran_sukses.php` |
| **UC-11** | View Tagihan & Riwayat Bayar | Pelanggan | Selesai | Nyata (Functional) | `customer/tagihan.php`, `customer/riwayat.php` |
| **UC-12** | View Dashboard Ringkasan | Admin, Owner, Gudang, Pelanggan | Selesai | Nyata (Functional) | `admin/dashboard.php`, `owner/dashboard.php`, `warehouse/dashboard.php`, `customer/dashboard.php` |
| **UC-13** | View Laporan Keuangan Bahan | Admin, Owner | Selesai | Nyata (Functional) | `admin/laporan_keuangan_bahan.php`, `owner/laporan_keuangan_bahan.php` |
| **UC-14** | View Laporan Kas Masuk/Keluar | Admin, Owner | Selesai | Nyata (Functional) | `admin/laporan_kas.php`, `owner/laporan_kas.php` |
| **UC-15** | View Laporan Nilai Stok | Admin, Owner, Gudang | Selesai | Nyata (Functional) | `admin/laporan_stok.php`, `owner/laporan_stok.php` |
| **UC-16** | Manage Akun Pengguna | Admin, Owner, Pelanggan | Selesai | Nyata (Functional) | `admin/pengguna.php`, `owner/pengguna.php`, `customer/profile.php` |

---

## 4. PENJELASAN KHUSUS UNTUK LAPORAN BAB 7 (PROTOTIPE)

Dalam penulisan laporan Bab 7 SDS, mahasiswa dapat menjelaskan batasan prototipe sebagai berikut:

1. **Fitur yang Diimplementasikan Penuh (Fully Functional):**
   - Seluruh operasi basis data (CRUD barang, pelanggan, mutasi stok, faktur, surat jalan, kas masuk, kas keluar, biaya operasional, dan akun).
   - Pengurangan stok barang otomatis saat faktur disimpan.
   - Pengecekan validasi stok agar tidak minus.
   - Perhitungan otomatis status faktur (Belum Lunas -> Cicilan -> Lunas).
   - Cetak dokumen resmi format A4 (Invoice, Surat Jalan, Voucher Kas).
   - Seluruh laporan bisnis (Laporan Keuangan Kain, Arus Kas Masuk/Keluar, dan Valuasi Stok Persediaan) beserta tombol ekspor CSV.
2. **Fitur yang Disimulasikan (Simulated):**
   - **Payment Gateway:** Menggunakan simulasi lokal 4 metode pembayaran (Virtual Account, QRIS, Transfer Bank, dan E-Wallet) dengan probabilitas 90% sukses dan 10% gagal untuk mendemonstrasikan penanganan status transaksi tanpa memerlukan API key perbankan nyata.
3. **Fitur yang Disederhanakan / Tidak Terhubung Layanan Luar:**
   - Tidak menggunakan layanan SMTP pengiriman email nyata (verifikasi akun dan reset password dikelola langsung oleh admin sistem).
   - Tidak menggunakan layanan hosting cloud berbayar (dirancang optimal untuk lingkungan XAMPP lokal di komputer Windows).\n