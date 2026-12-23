# CATATAN TEKNIS IMPLEMENTASI SISTEM
## SISTEM INFORMASI PENJUALAN DAN PENGOLAHAN LAPORAN CV. DADI JAYA MANDIRI

Dokumen ini berisi penjelasan teknis mendalam mengenai implementasi arsitektur perangkat lunak, pola perancangan database, mekanisme keamanan, dan konfigurasi lingkungan untuk aplikasi web CV. Dadi Jaya Mandiri.

---

## 1. IKHTISAR TEKNIS SISTEM

- **Nama Aplikasi:** Sistem Informasi Penjualan dan Pengolahan Laporan pada CV. Dadi Jaya Mandiri
- **Platform:** Web Application (Conventional Client-Server)
- **Tipe Arsitektur:** Procedural MVC-like Architecture dengan pemisahan direktori fungsional (`config`, `includes`, `admin`, `warehouse`, `customer`, `auth`).
- **Target Deployment:** Local Web Environment menggunakan Apache 2.4+ dan MySQL 5.7+ / MariaDB 10.4+ pada XAMPP Windows.

---

## 2. DETAIL TEKNOLOGI & VERSI

1. **PHP:** Versi 7.4.x s.d 8.5.x
   - PDO MySQL Extension (`pdo_mysql`) diaktifkan untuk eksekusi query terproteksi.
   - Menggunakan mode error handling `PDO::ERRMODE_EXCEPTION`.
   - Emulasi prepared statements dimatikan (`PDO::ATTR_EMULATE_PREPARES => false`) guna menjamin eksekusi query nyata pada database engine dan mencegah SQL Injection secara absolut.
2. **MySQL / MariaDB:**
   - Storage Engine: `InnoDB` (mendukung ACID Transactions dan Foreign Key Referential Integrity).
   - Karakter Encoding: `utf8mb4` dengan Collation `utf8mb4_unicode_ci` untuk mendukung karakter teks lengkap dan simbol mata uang.
3. **Bootstrap:** Versi 5.3.2 (CSS & JS Bundle) via CDN.
4. **Bootstrap Icons:** Versi 1.11.3 via CDN.
5. **Chart.js:** Versi 4.x via CDN untuk visualisasi grafik batang penjualan bulanan pada Dashboard Admin.
6. **Font:** Inter via Google Fonts CDN.

---

## 3. ARSITEKTUR KEAMANAN & AUTENTIKASI

### A. Autentikasi Sesi (Session Authentication)
- Setiap request ke halaman yang terproteksi diverifikasi menggunakan fungsi `requireLogin()` pada `includes/auth.php`.
- Sesi PHP menyimpan atribut utama:
  - `$_SESSION['user_id']`: ID integer unik pengguna.
  - `$_SESSION['user_name']`: Nama lengkap tampilan pengguna.
  - `$_SESSION['user_role']`: Peran pengguna (`admin`, `kepala_gudang`, `pelanggan`).
- Jika sesi belum aktif atau kadaluarsa, pengguna langsung diarahkan (*redirect*) ke `/djm_system/auth/login.php`.

### B. Otorisasi Berbasis Peran (Role-Based Access Control / RBAC)
- Setiap modul membatasi hak akses pada baris pertama kode:
  - Modul Admin: `requireRole('admin');`
  - Modul Gudang: `requireRole(['admin', 'kepala_gudang']);`
  - Modul Pelanggan: `requireRole('pelanggan');`
- Jika peran tidak sesuai, sistem akan memblokir dan mengarahkan pengguna ke halaman `auth/unauthorized.php` (HTTP 403 Forbidden).

### C. Keamanan Data Pelanggan (Data Isolation)
- Pada seluruh query di dalam modul pelanggan (`customer/`), sistem **wajib** membatasi cakupan data menggunakan klausa `WHERE pelanggan_id = ?` yang diperoleh dari `user_id` sesi aktif.
- Pelanggan toko dilarang keras dan tidak memiliki kemampuan untuk melihat, mengakses, atau membayar faktur milik toko rekanan lain.

### D. Enkripsi Kata Sandi (Password Hashing)
- Kata sandi disimpan menggunakan algoritma standar industri PHP `password_hash($plain, PASSWORD_DEFAULT)` yang memanfaatkan enkripsi **bcrypt** dengan salt acak bawaan.
- Pencocokan password saat login menggunakan `password_verify($input, $stored_hash)` tanpa pernah mendeskripsikan password ke bentuk teks polos (*plaintext*).

### E. Pencegahan SQL Injection & XSS
- **SQL Injection:** Seluruh parameter query input dari form (GET maupun POST) diikat menggunakan PDO Prepared Statements dengan parameter placeholder (`?` atau `:param`).
- **Cross-Site Scripting (XSS):** Semua output dinamis yang dicetak ke elemen HTML disanitasi menggunakan `htmlspecialchars($var, ENT_QUOTES, 'UTF-8')`.

---

## 4. INTEGRITAS TRANSAKSI BASIS DATA (DATABASE TRANSACTIONS)

Aplikasi menerapkan transaksi basis data (`beginTransaction()`, `commit()`, `rollBack()`) pada workflow bisnis kritis untuk menjamin prinsip **Atomicity, Consistency, Isolation, and Durability (ACID)**:

### 1. Workflow Pembuatan Faktur Penjualan (UC-05)
```
BEGIN TRANSACTION;
1. Validasi keberadaan pelanggan dan item pesanan kain.
2. Pengecekan stok terkini masing-masing kain (stok_saat_ini >= quantity).
   -> Jika stok kurang, lempar Exception dan batalkan transaksi.
3. INSERT INTO invoice (...);
4. Ambil invoice_id = lastInsertId().
5. Looping setiap item kain:
   a. INSERT INTO invoice_detail (...);
   b. UPDATE barang SET stok_saat_ini = stok_saat_ini - quantity WHERE id = ?;
   c. INSERT INTO mutasi_stok (jenis_mutasi = 'keluar', referensi_id = invoice_id, ...);
COMMIT;
```
*Hasil:* Tidak akan pernah terjadi kondisi faktur tersimpan namun stok gagal berkurang, atau stok berkurang namun faktur gagal tercatat.

### 2. Workflow Pelunasan Faktur & Update Status (UC-08 & UC-09)
```
BEGIN TRANSACTION;
1. Validasi faktur dan nominal pembayaran.
2. INSERT INTO voucher_kas_masuk (...);
3. Hitung akumulasi pembayaran faktur:
   total_terbayar = SUM(voucher_kas_masuk) + SUM(pembayaran_online_sukses);
   sisa_tagihan = total_invoice - total_terbayar;
4. Tentukan status_bayar:
   - Jika total_terbayar <= 0 -> 'belum_lunas'
   - Jika total_terbayar >= total_invoice -> 'lunas' (sisa_tagihan = 0)
   - Jika 0 < total_terbayar < total_invoice -> 'cicilan'
5. UPDATE invoice SET total_terbayar=?, sisa_tagihan=?, status_bayar=? WHERE id=?;
COMMIT;
```

---

## 5. SIMULASI FITUR EKSTERNAL

Sesuai dengan spesifikasi tugas kuliah agar aplikasi dapat dijalankan secara mandiri di komputer lokal tanpa biaya langganan API berbayar:

1. **Simulasi Payment Gateway (UC-10):**
   - Menghasilkan nomor pembayaran virtual otomatis (`PAY-YYYYMMDD-XXXX`).
   - Menyediakan simulasi 4 kanal pembayaran populer di Indonesia: Virtual Account, QRIS, Transfer Bank, dan E-Wallet.
   - Menggunakan mekanisme simulasi probabilistik: 90% transaksi berhasil (*sukses*) dan 10% transaksi disimulasikan gagal (*gagal*) untuk mendemonstrasikan penanganan error di depan penguji/dosen.
2. **Pencetakan Dokumen Fisik:**
   - Dokumen faktur, surat jalan, dan voucher kas dirancang dengan CSS cetak khusus (`@media print`) yang ramah kertas ukuran A4 tanpa elemen navigasi atau tombol yang mengganggu.\n