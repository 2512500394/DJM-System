# DESAIN DATA & BASIS DATA RELASIONAL
## SISTEM INFORMASI PENJUALAN DAN PENGOLAHAN LAPORAN CV. DADI JAYA MANDIRI

Dokumen ini mendokumentasikan spesifikasi teknis basis data relasional MySQL/MariaDB yang diimplementasikan pada database `djm_system` untuk melengkapi **Bab 4 — Desain Data** laporan SDS APSI 2026.

---

## 1. IKHTISAR BASIS DATA

- **Nama Database:** `djm_system`
- **Tipe Engine:** `InnoDB` (ACID Compliant)
- **Karakter Set:** `utf8mb4`
- **Collation:** `utf8mb4_unicode_ci`
- **Jumlah Tabel:** 12 Tabel Relasional
- **Lokasi Berkas SQL:** `database/djm_system.sql`

---

## 2. DAFTAR DAN STRUKTUR TABEL

### Tabel 1: `users`
Menyimpan kredensial dan hak akses seluruh aktor pengguna sistem (Admin, Kepala Gudang, dan Pelanggan).
- `id` INT AUTO_INCREMENT (PK)
- `name` VARCHAR(100) NOT NULL: Nama lengkap pengguna.
- `username` VARCHAR(50) NOT NULL UNIQUE: Nama login unik pengguna.
- `email` VARCHAR(100) NOT NULL UNIQUE: Alamat surat elektronik.
- `phone` VARCHAR(20) DEFAULT NULL: Nomor telepon pengguna.
- `password` VARCHAR(255) NOT NULL: Hash kata sandi terenkripsi bcrypt.
- `role` ENUM('admin','kepala_gudang','pelanggan') NOT NULL DEFAULT 'pelanggan': Peran otoritas.
- `status` ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif': Status keaktifan akun.
- `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
- `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

### Tabel 2: `pelanggan`
Menyimpan profil toko mitra dan pembeli kain grosir/eceran.
- `id` INT AUTO_INCREMENT (PK)
- `user_id` INT DEFAULT NULL (FK -> `users.id` ON DELETE SET NULL): Tautan ke akun login pelanggan.
- `kode_pelanggan` VARCHAR(20) NOT NULL UNIQUE: Kode unik pelanggan (contoh: `PLG-001`).
- `nama_toko` VARCHAR(100) NOT NULL: Nama toko/usaha rekanan.
- `contact_person` VARCHAR(100) DEFAULT NULL: Nama pemilik / PIC pemesan.
- `phone` VARCHAR(20) DEFAULT NULL: Nomor kontak / WhatsApp aktif.
- `email` VARCHAR(100) DEFAULT NULL: Email toko rekanan.
- `alamat` TEXT DEFAULT NULL: Alamat pengiriman kain lengkap.
- `kota` VARCHAR(50) DEFAULT NULL: Kota domisili toko.
- `notes` TEXT DEFAULT NULL: Catatan operasional pengiriman.
- `status` ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif': Status keaktifan pelanggan.
- `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
- `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

### Tabel 3: `barang`
Menyimpan katalog persediaan produk bahan kain tekstil.
- `id` INT AUTO_INCREMENT (PK)
- `kode_kain` VARCHAR(20) NOT NULL UNIQUE: Kode seri kain (contoh: `KT-001`, `DR-001`, `LN-001`).
- `nama_kain` VARCHAR(100) NOT NULL: Nama produk kain tekstil.
- `jenis_kain` VARCHAR(50) DEFAULT NULL: Jenis serat kain (Katun, Drill, Linen, Rayon, Satin, Denim, dll).
- `warna` VARCHAR(50) DEFAULT NULL: Varian warna kain (Hitam, Putih, Navy, Cream, Merah, dll).
- `satuan` ENUM('meter','yard','roll') NOT NULL DEFAULT 'meter': Satuan takar penjualan kain.
- `harga_satuan` DECIMAL(15,2) NOT NULL DEFAULT 0.00: Harga per satuan dalam Rupiah.
- `stok_saat_ini` DECIMAL(10,2) NOT NULL DEFAULT 0.00: Sisa kuantitas stok fisik kain di gudang.
- `deskripsi` TEXT DEFAULT NULL: Spesifikasi teknis kain (gramasi, lebar kain, dll).
- `status` ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif': Status ketersediaan kain.
- `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
- `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

### Tabel 4: `mutasi_stok`
Mencatat kartu stok riwayat keluar-masuknya kain secara detail.
- `id` INT AUTO_INCREMENT (PK)
- `nomor_mutasi` VARCHAR(30) NOT NULL UNIQUE: Nomor seri mutasi (contoh: `MUT-0001`).
- `tanggal` DATE NOT NULL: Tanggal pergerakan fisik barang.
- `barang_id` INT NOT NULL (FK -> `barang.id` ON DELETE RESTRICT): Referensi kain.
- `jenis_mutasi` ENUM('masuk','keluar') NOT NULL: Arah arus barang.
- `quantity` DECIMAL(10,2) NOT NULL: Jumlah kuantitas kain yang berpindah.
- `satuan` VARCHAR(20) NOT NULL: Satuan takar kain.
- `keterangan` TEXT DEFAULT NULL: Alasan mutasi (Pembelian, Faktur, Retur, dll).
- `referensi_id` INT DEFAULT NULL: ID dokumen acuan (ID faktur, dll).
- `referensi_type` VARCHAR(50) DEFAULT NULL: Jenis dokumen acuan (`invoice`, `manual`).
- `created_by` INT NOT NULL (FK -> `users.id`): Petugas gudang / admin pencatat.
- `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP

### Tabel 5: `invoice`
Menyimpan header data faktur transaksi penjualan bahan kain.
- `id` INT AUTO_INCREMENT (PK)
- `nomor_invoice` VARCHAR(30) NOT NULL UNIQUE: Nomor faktur resmi (contoh: `INV-2026-0001`).
- `tanggal` DATE NOT NULL: Tanggal transaksi faktur diterbitkan.
- `pelanggan_id` INT NOT NULL (FK -> `pelanggan.id` ON DELETE RESTRICT): Toko pembeli.
- `subtotal` DECIMAL(15,2) NOT NULL: Total nilai barang sebelum diskon.
- `diskon` DECIMAL(15,2) NOT NULL DEFAULT 0.00: Potongan harga.
- `total` DECIMAL(15,2) NOT NULL: Grand total kewajiban pembayaran faktur.
- `total_terbayar` DECIMAL(15,2) NOT NULL DEFAULT 0.00: Akumulasi dana yang sudah disetorkan.
- `sisa_tagihan` DECIMAL(15,2) NOT NULL: Sisa hutang piutang yang belum dilunasi.
- `status_bayar` ENUM('belum_lunas','cicilan','lunas') NOT NULL DEFAULT 'belum_lunas': Status tagihan.
- `catatan` TEXT DEFAULT NULL: Catatan termin penagihan.
- `created_by` INT NOT NULL (FK -> `users.id`): Petugas admin penerbit faktur.
- `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
- `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

### Tabel 6: `invoice_detail`
Menyimpan rincian item kain yang tercantum di dalam masing-masing faktur.
- `id` INT AUTO_INCREMENT (PK)
- `invoice_id` INT NOT NULL (FK -> `invoice.id` ON DELETE CASCADE): Tautan ke header faktur.
- `barang_id` INT NOT NULL (FK -> `barang.id` ON DELETE RESTRICT): Kain yang dibeli.
- `quantity` DECIMAL(10,2) NOT NULL: Panjang/volume kain yang dibeli.
- `satuan` VARCHAR(20) NOT NULL: Satuan (meter/yard/roll).
- `harga_satuan` DECIMAL(15,2) NOT NULL: Harga per unit saat transaksi.
- `subtotal` DECIMAL(15,2) NOT NULL: Hasil kali `quantity * harga_satuan`.

### Tabel 7: `surat_jalan`
Menyimpan data dokumen pengantar pengiriman bahan kain fisik ke alamat toko pelanggan.
- `id` INT AUTO_INCREMENT (PK)
- `nomor_sj` VARCHAR(30) NOT NULL UNIQUE: Nomor surat jalan (contoh: `SJ-2026-0001`).
- `tanggal` DATE NOT NULL: Tanggal pengiriman barang.
- `invoice_id` INT DEFAULT NULL (FK -> `invoice.id` ON DELETE SET NULL): Referensi faktur penjualan.
- `pelanggan_id` INT NOT NULL (FK -> `pelanggan.id` ON DELETE RESTRICT): Pelanggan tujuan.
- `alamat_pengiriman` TEXT NOT NULL: Alamat fisik tujuan drop barang.
- `catatan` TEXT DEFAULT NULL: Instruksi sopir pengiriman.
- `status` ENUM('draft','terkirim') NOT NULL DEFAULT 'draft': Status pengantaran.
- `created_by` INT NOT NULL (FK -> `users.id`): Petugas pembuat surat jalan.
- `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
- `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

### Tabel 8: `surat_jalan_detail`
Menyimpan rincian jenis dan kuantitas kain yang dimuat ke dalam kendaraan ekspedisi.
- `id` INT AUTO_INCREMENT (PK)
- `surat_jalan_id` INT NOT NULL (FK -> `surat_jalan.id` ON DELETE CASCADE): ID Surat jalan.
- `barang_id` INT NOT NULL (FK -> `barang.id` ON DELETE RESTRICT): Kain yang dikirim.
- `quantity` DECIMAL(10,2) NOT NULL: Kuantitas fisik barang.
- `satuan` VARCHAR(20) NOT NULL: Satuan barang.
- `keterangan` TEXT DEFAULT NULL: Nomor roll / catatan kondisi kain.

### Tabel 9: `voucher_kas_masuk`
Mencatat penerimaan uang kas masuk (pembayaran tunai/faktur langsung ke kasir toko).
- `id` INT AUTO_INCREMENT (PK)
- `nomor_voucher` VARCHAR(30) NOT NULL UNIQUE: Nomor kuitansi (contoh: `VKM-2026-0001`).
- `tanggal` DATE NOT NULL: Tanggal dana disetorkan.
- `pelanggan_id` INT DEFAULT NULL (FK -> `pelanggan.id` ON DELETE SET NULL): Penyetor dana.
- `invoice_id` INT DEFAULT NULL (FK -> `invoice.id` ON DELETE SET NULL): Faktur yang dilunasi.
- `jumlah` DECIMAL(15,2) NOT NULL: Nominal uang diterima dalam Rupiah.
- `keterangan` TEXT DEFAULT NULL: Uraian penerimaan kas.
- `catatan` TEXT DEFAULT NULL: Catatan kwitansi kasir.
- `created_by` INT NOT NULL (FK -> `users.id`): Petugas kasir penerima.
- `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP

### Tabel 10: `voucher_kas_keluar`
Mencatat pengeluaran uang kas perusahaan (pembelian bahan baku kain, bayar supplier, dll).
- `id` INT AUTO_INCREMENT (PK)
- `nomor_voucher` VARCHAR(30) NOT NULL UNIQUE: Nomor voucher kas keluar (contoh: `VKK-2026-0001`).
- `tanggal` DATE NOT NULL: Tanggal kas dikeluarkan.
- `penerima` VARCHAR(100) NOT NULL: Pihak eksternal yang menerima uang (supplier/vendor).
- `jumlah` DECIMAL(15,2) NOT NULL: Nominal uang kas keluar dalam Rupiah.
- `keterangan` TEXT DEFAULT NULL: Alasan keperluan pengeluaran dana.
- `catatan` TEXT DEFAULT NULL: Nomor nota supplier / referensi eksternal.
- `created_by` INT NOT NULL (FK -> `users.id`): Petugas admin pengeluar kas.
- `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP

### Tabel 11: `biaya_operasional`
Mencatat biaya beban rutin operasional toko bulanan.
- `id` INT AUTO_INCREMENT (PK)
- `nomor_transaksi` VARCHAR(30) NOT NULL UNIQUE: Nomor transaksi beban (contoh: `BOP-2026-0001`).
- `tanggal` DATE NOT NULL: Tanggal pembayaran biaya operasional.
- `kategori` ENUM('gaji','listrik','air','internet','transportasi','uang_makan','pajak','operasional_toko','lainnya') NOT NULL: Pos akun biaya.
- `deskripsi` VARCHAR(200) DEFAULT NULL: Uraian spesifik biaya operasional.
- `jumlah` DECIMAL(15,2) NOT NULL: Nominal biaya beban dalam Rupiah.
- `catatan` TEXT DEFAULT NULL: Bukti struk/pembayaran.
- `created_by` INT NOT NULL (FK -> `users.id`): Petugas pencatat.
- `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP

### Tabel 12: `pembayaran_online`
Mencatat simulasi transaksi pembayaran online faktur yang dilakukan toko mitra melalui portal pelanggan.
- `id` INT AUTO_INCREMENT (PK)
- `nomor_pembayaran` VARCHAR(30) NOT NULL UNIQUE: Nomor transaksi bayar (`PAY-YYYYMMDD-XXXX`).
- `invoice_id` INT NOT NULL (FK -> `invoice.id` ON DELETE CASCADE): Faktur yang dibayar.
- `pelanggan_id` INT NOT NULL (FK -> `pelanggan.id` ON DELETE CASCADE): Toko yang membayar.
- `jumlah` DECIMAL(15,2) NOT NULL: Nominal yang dibayarkan.
- `metode_pembayaran` ENUM('transfer_bank','virtual_account','qris','e_wallet') NOT NULL: Kanal pembayaran.
- `status` ENUM('pending','sukses','gagal','expired') NOT NULL DEFAULT 'pending': Status gateway.
- `kode_virtual` VARCHAR(50) DEFAULT NULL: Nomor rekening virtual akun hasil generate.
- `catatan` TEXT DEFAULT NULL: Catatan pembayaran pelanggan.
- `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
- `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

---

## 3. RELASI ENTITAS (ENTITY RELATIONSHIP SUMMARY)

```
[users] (1) <─────── (N) [pelanggan]               (via user_id)
[users] (1) <─────── (N) [invoice]                 (via created_by)
[users] (1) <─────── (N) [mutasi_stok]             (via created_by)
[users] (1) <─────── (N) [surat_jalan]             (via created_by)
[users] (1) <─────── (N) [voucher_kas_masuk]       (via created_by)
[users] (1) <─────── (N) [voucher_kas_keluar]      (via created_by)
[users] (1) <─────── (N) [biaya_operasional]       (via created_by)

[pelanggan] (1) <─── (N) [invoice]                 (via pelanggan_id)
[pelanggan] (1) <─── (N) [surat_jalan]             (via pelanggan_id)
[pelanggan] (1) <─── (N) [voucher_kas_masuk]       (via pelanggan_id)
[pelanggan] (1) <─── (N) [pembayaran_online]       (via pelanggan_id)

[invoice] (1) <───── (N) [invoice_detail]          (via invoice_id)
[invoice] (1) <───── (N) [voucher_kas_masuk]       (via invoice_id)
[invoice] (1) <───── (N) [pembayaran_online]       (via invoice_id)
[invoice] (1) <───── (0..1) [surat_jalan]          (via invoice_id)

[barang] (1) <────── (N) [invoice_detail]          (via barang_id)
[barang] (1) <────── (N) [surat_jalan_detail]      (via barang_id)
[barang] (1) <────── (N) [mutasi_stok]             (via barang_id)

[surat_jalan] (1) <─ (N) [surat_jalan_detail]      (via surat_jalan_id)
```

---

## 4. PEMETAAN USE CASE KE OPERASI TABEL BASIS DATA

| Use Case ID & Nama | Tabel Terlibat | Operasi Database Utama |
|---|---|---|
| **UC-01** Entry Stok Barang | `mutasi_stok`, `barang` | `INSERT INTO mutasi_stok`, `UPDATE barang SET stok_saat_ini` |
| **UC-02** Entry Surat Jalan | `surat_jalan`, `surat_jalan_detail`, `pelanggan`, `invoice` | `INSERT INTO surat_jalan`, `INSERT INTO surat_jalan_detail` |
| **UC-03** Manage Data Barang | `barang` | `SELECT`, `INSERT`, `UPDATE`, `UPDATE status="nonaktif"` |
| **UC-04** Manage Data Pelanggan | `pelanggan`, `users` | `SELECT`, `INSERT`, `UPDATE`, `UPDATE status="nonaktif"` |
| **UC-05** Entry Invoice Penjualan | `invoice`, `invoice_detail`, `barang`, `mutasi_stok` | `INSERT INTO invoice`, `INSERT INTO invoice_detail`, `UPDATE barang`, `INSERT INTO mutasi_stok` (Atomic Transaction) |
| **UC-06** Entry Voucher Kas Keluar | `voucher_kas_keluar` | `SELECT`, `INSERT INTO voucher_kas_keluar` |
| **UC-07** Entry Biaya Operasional | `biaya_operasional` | `SELECT`, `INSERT INTO biaya_operasional` |
| **UC-08** Entry Voucher Kas Masuk | `voucher_kas_masuk`, `invoice` | `INSERT INTO voucher_kas_masuk`, `UPDATE invoice` |
| **UC-09** Update Status Tagihan | `invoice`, `voucher_kas_masuk`, `pembayaran_online` | `SELECT SUM(jumlah)`, `UPDATE invoice SET status_bayar, total_terbayar, sisa_tagihan` |
| **UC-10** Payment Tagihan (Online) | `pembayaran_online`, `invoice` | `INSERT INTO pembayaran_online`, panggil `updateInvoiceStatus()` |
| **UC-11** View Tagihan & Riwayat | `invoice`, `invoice_detail`, `voucher_kas_masuk`, `pembayaran_online` | `SELECT ... WHERE pelanggan_id = ?` (Read-only isolasi per pelanggan) |
| **UC-12** View Dashboard Ringkasan | `invoice`, `voucher_kas_masuk`, `voucher_kas_keluar`, `biaya_operasional`, `barang`, `surat_jalan` | Aggregation queries (`SUM`, `COUNT`, `GROUP BY`) |
| **UC-13** Laporan Keuangan Bahan | `invoice`, `invoice_detail`, `barang`, `pelanggan` | Aggregation & Grouping query omzet per tanggal & per produk |
| **UC-14** Laporan Kas Masuk/Keluar | `voucher_kas_masuk`, `pembayaran_online`, `voucher_kas_keluar`, `biaya_operasional` | `UNION ALL` & kalkulasi saldo kas berjalan (*running balance*) |
| **UC-15** Laporan Nilai Stok | `barang` | `SELECT (stok_saat_ini * harga_satuan) AS total_nilai` |
| **UC-16** Manage Akun Pengguna | `users` | `SELECT`, `INSERT`, `UPDATE password`, `UPDATE status` |\n