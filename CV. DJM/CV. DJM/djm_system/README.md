# SISTEM INFORMASI PENJUALAN DAN PENGOLAHAN LAPORAN
## CV. DADI JAYA MANDIRI (DJM SYSTEM)

Aplikasi web konvensional berbasis **PHP Native** dan **MySQL/MariaDB** yang dirancang khusus untuk operasional bisnis penjualan bahan kain dan tekstil pada **CV. Dadi Jaya Mandiri**. Sistem ini mengelola persediaan kain, mutasi stok gudang, penerimaan dan pengeluaran kas, biaya operasional, pembuatan invoice penjualan, penerbitan surat jalan, portal pembayaran pelanggan, serta laporan keuangan dan aset stok.

Proyek ini dibangun berdasarkan dokumen **System Design Specification (SDS)** dan **Software Requirements Specification (SRS)** untuk tugas mata kuliah Analisis dan Perancangan Sistem Informasi (APSI).

---

## 1. TEKNOLOGI YANG DIGUNAKAN

Aplikasi dibangun tanpa framework eksternal berat (tanpa Composer, tanpa npm, tanpa Laravel/React) agar mudah dipelajari, didemonstrasikan, dan dipahami oleh dosen maupun mahasiswa:

- **Bahasa Pemrograman Backend:** PHP Native (versi 7.4 / 8.0 / 8.1 / 8.2 / 8.3 / 8.5)
- **Basis Data:** MySQL / MariaDB (Database Engine: InnoDB dengan Foreign Key Constraints)
- **Driver Database:** PHP Data Objects (PDO) dengan Prepared Statements & Database Transactions
- **Desain UI / Frontend:** HTML5, CSS3, Bootstrap 5.3 (via CDN), Bootstrap Icons 1.11 (via CDN)
- **Visualisasi Grafik:** Chart.js 4.x (via CDN)
- **Font Tipografi:** Google Fonts *Inter*
- **Lingkungan Eksekusi Lokal:** XAMPP (Apache Web Server & MySQL)

---

## 2. PANDUAN INSTALASI & MENJALANKAN DI XAMPP

Ikuti langkah-langkah mudah berikut untuk menjalankan aplikasi di komputer lokal:

### Langkah 1: Siapkan XAMPP
1. Pastikan software **XAMPP** sudah terinstal di komputer Windows Anda (biasanya di `C:\xampp`).
2. Buka **XAMPP Control Panel**.
3. Klik tombol **Start** pada modul **Apache** dan **MySQL** hingga indikator berwarna hijau.

### Langkah 2: Salin Folder Proyek ke htdocs
1. Salin atau letakkan folder `djm_system` ke dalam direktori web root XAMPP:
   ```
   C:\xampp\htdocs\djm_system
   ```

### Langkah 3: Impor Basis Data (MySQL)
1. Buka browser web favorit Anda (Chrome, Edge, Firefox).
2. Akses phpMyAdmin melalui URL:
   ```
   http://localhost/phpmyadmin/
   ```
3. Klik menu **Databases (Basis data)** di bagian atas.
4. Masukkan nama database: `djm_system`, pilih collation `utf8mb4_unicode_ci`, lalu klik **Create (Buat)**.
5. Pilih database `djm_system` yang baru dibuat di panel kiri.
6. Klik tab menu **Import (Impor)** di bagian atas.
7. Klik tombol **Choose File (Pilih File)** dan arahkan ke file SQL di dalam folder proyek:
   ```
   C:\xampp\htdocs\djm_system\database\djm_system.sql
   ```
8. Gulir ke bawah dan klik tombol **Go (Kirim)**. Tunggu beberapa detik hingga muncul pesan sukses (*Import has been successfully finished*).

*(Catatan: Kata sandi akun demo di database SQL sudah otomatis terenkripsi bcrypt dan siap langsung digunakan. Namun, file `setup.php` juga disediakan jika Anda ingin mereset password sewaktu-waktu via browser: `http://localhost/djm_system/setup.php`)*.

### Langkah 4: Buka Website di Browser
1. Akses aplikasi melalui URL berikut:
   ```
   http://localhost/djm_system/
   ```
2. Anda akan otomatis diarahkan ke halaman login.

---

## 3. AKUN PENGGUNA UNTUK DEMO & PENGUJIAN

Tersedia akun demonstrasi bawaan untuk menguji masing-masing peran pengguna:

| Peran (Role) | Username | Kata Sandi | Nama Pengguna / Usaha | Hak Akses Utama (Sesuai Use Case) |
|---|---|---|---|---|
| **Admin** | `admin` | `Admin123!` | Administrator CV. DJM | Akses penuh seluruh menu: Barang, Pelanggan, Invoice, Kas Masuk/Keluar, Biaya Ops, Semua Laporan, & Kelola Akun |
| **Owner / Pimpinan** | `owner` | `Owner123!` | Bapak H. Dadi (Owner) | Dashboard Ringkasan Eksekutif, Laporan Keuangan Bahan, Laporan Kas Masuk/Keluar, Laporan Nilai Stok, & Manajemen Akun |
| **Kepala Gudang** | `gudang` | `Gudang123!` | Kepala Gudang | Dashboard Gudang, Mutasi Stok Masuk/Keluar, dan Surat Jalan (tanpa akses data keuangan) |
| **Pelanggan 1** | `sici` | `Sici123!` | Sici Busana (Siti Rahayu) | Portal Pelanggan: Tagihan Faktur Toko Sendiri, Rincian Kain, Simulasi Bayar Online, Riwayat Bayar, Profil Toko |
| **Pelanggan 2** | `melati` | `Melati123!` | Toko Kain Melati (Ahmad Fauzi) | Portal Pelanggan untuk melihat tagihan & pembayaran toko Melati |
| **Pelanggan 3** | `nusantara` | `Nusantara123!` | Toko Textile Nusantara | Portal Pelanggan untuk melihat tagihan & pembayaran toko Nusantara |

---

## 4. STRUKTUR DIREKTORI PROYEK

```
djm_system/
├── assets/
│   ├── css/
│   │   └── style.css              # Custom styling (palette, sidebar 240px, print rules, cards)
│   └── js/
│       └── app.js                 # Helper JS (auto dismiss alerts, rupiah format, konfirmasi)
├── config/
│   └── database.php               # Koneksi PDO singleton ke MySQL djm_system
├── database/
│   └── djm_system.sql             # Skema DDL 12 tabel InnoDB & DML data sampel tekstil
├── includes/
│   ├── auth.php                   # Autentikasi sesi & otorisasi peran (requireRole)
│   ├── functions.php              # Format Rupiah, tanggal Indo, penomoran otomatis, update status
│   ├── header_admin.php           # Template header admin & topbar
│   ├── sidebar_admin.php          # Navigasi sidebar admin (fixed 240px)
│   ├── header_owner.php           # Template header owner / pimpinan
│   ├── sidebar_owner.php          # Navigasi sidebar owner (eksekutif & laporan)
│   ├── header_gudang.php          # Template header kepala gudang
│   ├── sidebar_gudang.php         # Navigasi sidebar gudang
│   ├── header_customer.php        # Template navbar atas portal pelanggan
│   └── footer.php                 # Penutup HTML & pemanggilan library JS
├── admin/                         # Modul Panel Administrator (13 menu)
│   ├── ...                        # Seluruh operasional transaksi dan laporan
├── owner/                         # Modul Portal Pimpinan / Owner
│   ├── dashboard.php              # UC-12: Ringkasan eksekutif omzet, kas, piutang, aset stok & chart
│   ├── laporan_keuangan_bahan.php # UC-13: Laporan keuangan penjualan bahan kain & ekspor CSV
│   ├── laporan_kas.php            # UC-14: Laporan arus kas masuk/keluar & running balance
│   ├── laporan_stok.php           # UC-15: Laporan valuasi nilai aset persediaan stok kain
│   ├── pengguna.php               # UC-16: Manajemen akun pengguna sistem (Admin, Owner, Gudang, Toko)
│   ├── pengguna_form.php          # UC-16: Form tambah & edit akun pengguna
│   └── profile.php                # Pengaturan profil pimpinan & ganti password
├── warehouse/                     # Modul Portal Kepala Gudang
│   ├── dashboard.php              # UC-12: Statistik stok kain, mutasi harian, pengiriman hari ini
│   ├── stok.php                   # UC-01: Daftar mutasi stok masuk/keluar
│   ├── stok_form.php              # UC-01: Input stok barang masuk/keluar
│   └── surat_jalan.php            # UC-02: Monitoring & verifikasi pengiriman barang
├── customer/                      # Modul Portal Toko Pelanggan
│   ├── dashboard.php              # UC-12: Tagihan aktif, sisa hutang, dan total terbayar
│   ├── tagihan.php                # UC-11: Daftar faktur khusus milik toko yang login
│   ├── tagihan_detail.php         # UC-11: Rincian pesanan kain & sisa tagihan toko
│   ├── pembayaran.php             # UC-10: Simulasi payment gateway (VA, QRIS, Transfer, e-Wallet)
│   ├── pembayaran_sukses.php      # Konfirmasi bukti pembayaran berhasil
│   ├── pembayaran_gagal.php       # Notifikasi simulasi pembayaran gagal (10% simulasi)
│   ├── riwayat.php                # UC-11: Riwayat pembayaran toko (offline & online)
│   ├── profile.php                # UC-16: Edit profil toko & ganti password pelanggan
│   └── api_invoice.php            # Endpoint JSON rincian invoice milik pelanggan
├── auth/                          # Modul Autentikasi
│   ├── login.php                  # Halaman login modern & validasi kata sandi bcrypt
│   ├── logout.php                 # Hapus session & redirect login
│   └── unauthorized.php           # Halaman 403 Akses Ditolak jika peran tidak berhak
├── documentation/                 # Berkas Dokumentasi Tugas Kuliah APSI
│   ├── README_IMPLEMENTATION.md   # Catatan arsitektur & implementasi teknis
│   ├── UI_SCREEN_MAPPING.md       # Pemetaan layar UI-01 s/d UI-30 terhadap Use Case
│   ├── DATABASE_DESIGN.md         # Desain skema data, tabel, relasi, & kamus data
│   ├── TESTING_CHECKLIST.md       # Checklist pengujian fungsional & verifikasi
│   └── SDS_IMPLEMENTATION_NOTES.md# Matriks ketertelusuran FR, NFR, Use Case
├── index.php                      # File index pengarah sesuai sesi & peran pengguna
├── setup.php                      # Skrip bantuan generator hash password lokal
└── README.md                      # Dokumentasi utama proyek ini
```

---

## 5. FITUR UTAMA & IMPLEMENTASI USE CASE (UC-01 s.d UC-16)

Aplikasi telah mengimplementasikan seluruh 16 Use Case yang didefinisikan dalam dokumen SDS:

1. **UC-01 Entry Stok Barang Masuk/Keluar:** Pengelolaan mutasi stok kain dengan pengecekan ketersediaan stok fisik di gudang. Mencegah stok minus dan mencatat referensi mutasi.
2. **UC-02 Entry Surat Jalan:** Penerbitan dokumen pengantar barang resmi CV. Dadi Jaya Mandiri dilengkapi nomor seri, tujuan alamat toko, dan 3 kolom tanda tangan (Gudang, Sopir, Penerima).
3. **UC-03 Manage Data Barang:** CRUD data kain tekstil mencakup kode kain unik (contoh: `KT-001`), nama kain, jenis bahan (Katun, Drill, Linen, Rayon, Denim), warna, satuan (`meter`, `yard`, `roll`), dan harga satuan.
4. **UC-04 Manage Data Pelanggan:** CRUD data toko mitra rekanan beserta PIC, telepon WhatsApp, alamat pengiriman, dan pembuatan akun login pelanggan secara terintegrasi.
5. **UC-05 Entry Invoice Penjualan:** Pembuatan faktur multi-item kain secara dinamis dengan pengecekan stok otomatis, perhitungan subtotal realtime, dan transaksi database (ACID) yang otomatis memotong stok barang.
6. **UC-06 Entry Voucher Kas Keluar:** Pencatatan pengeluaran kas perusahaan untuk pembelian bahan kain dari supplier atau biaya eksternal, lengkap dengan bukti cetak voucher kas.
7. **UC-07 Entry Biaya Operasional:** Pembukuan beban rutin bulanan (gaji karyawan, listrik PLN, air PDAM, internet kantor, transportasi/BBM, pajak, dll).
8. **UC-08 Entry Voucher Kas Masuk:** Pencatatan pelunasan pembayaran faktur dari pelanggan yang otomatis menghitung sisa tagihan dan memperbarui status faktur.
9. **UC-09 Update Status Tagihan (Otomatis):** Algoritma sistem yang secara otomatis mengubah status faktur menjadi `belum_lunas`, `cicilan`, atau `lunas` setiap kali pembayaran kas atau online berhasil dilakukan.
10. **UC-10 Payment Tagihan (Simulasi Online):** Portal pembayaran tagihan untuk pelanggan dengan opsi Virtual Account, QRIS, Transfer Bank, dan E-Wallet tanpa perlu integrasi gateway perbankan nyata yang rumit.
11. **UC-11 View Tagihan dan Riwayat Bayar:** Tampilan khusus pelanggan untuk memantau faktur toko sendiri dan melihat riwayat pembayaran yang pernah dilakukan.
12. **UC-12 View Dashboard Ringkasan:** Dashboard berbasis peran:
    - *Admin:* Omzet bulanan, total kas masuk/keluar, sisa piutang, nilai persediaan, chart tren penjualan, faktur jatuh tempo, dan peringatan stok menipis.
    - *Owner:* Ringkasan eksekutif pimpinan (omzet, kas masuk, pengeluaran & biaya ops, piutang, nilai aset stok, grafik tren 6 bulan, komposisi arus kas, dan top pelanggan).
    - *Gudang:* Total stok fisik, daftar stok menipis, mutasi terkini, dan surat jalan hari ini.
    - *Pelanggan:* Total tagihan aktif, sisa tagihan toko, dan riwayat pembayaran terbaru.
13. **UC-13 View Laporan Keuangan Bahan:** Dapat diakses oleh **Admin** dan **Owner**. Rekapitulasi penjualan kain, omzet per produk, volume kain terjual, dilengkapi filter tanggal, cetak ramah printer, dan ekspor berkas CSV.
14. **UC-14 View Laporan Kas Masuk/Keluar:** Dapat diakses oleh **Admin** dan **Owner**. Laporan arus kas terintegrasi yang menggabungkan seluruh kas masuk (voucher kas & pembayaran online) dan kas keluar (voucher kas keluar & biaya operasional) dengan perhitungan saldo berjalan (*running balance*).
15. **UC-15 View Laporan Nilai Stok Barang:** Dapat diakses oleh **Admin** dan **Owner**. Valuasi total nilai aset kain di gudang berdasarkan kuantitas stok dikalikan harga satuan barang dengan fitur filter jenis kain dan ekspor CSV.
16. **UC-16 Manage Akun Pengguna:** Dapat diakses oleh **Admin** dan **Owner**. Pengelolaan profil pengguna sistem, penambahan user sistem baru, penggantian kata sandi dengan verifikasi enkripsi bcrypt, dan aktivasi/deaktivasi akun.

---

## 6. PANDUAN PENYELESAIAN MASALAH (TROUBLESHOOTING)

- **Masalah Apache tidak bisa Start (Port Conflict):**
  - Penyebab: Port 80 atau 443 sedang dipakai oleh aplikasi lain seperti Skype, VMware, atau IIS.
  - Solusi: Di XAMPP Control Panel, klik tombol **Config** pada Apache -> buka `httpd.conf` -> ganti `Listen 80` menjadi `Listen 8080`. Setelah itu akses URL melalui `http://localhost:8080/djm_system/`.
- **Masalah MySQL tidak bisa Start:**
  - Penyebab: Port 3306 bentrok dengan instalasi MySQL mandiri.
  - Solusi: Pastikan service MySQL bawaan Windows dihentikan melalui `services.msc` atau ganti port MySQL XAMPP ke 3307 pada `my.ini`.
- **Pesan "Database connection failed":**
  - Pastikan modul MySQL pada XAMPP sudah menyala (berwarna hijau).
  - Buka file `config/database.php` dan pastikan konfigurasi host adalah `localhost`, user `root`, dan password kosong `''` sesuai konfigurasi default XAMPP.
- **Login Gagal / Password Salah:**
  - Pastikan database `djm_system.sql` sudah terimpor sempurna di phpMyAdmin.
  - Gunakan kredensial persis seperti tercantum di tabel akun demo di atas (huruf besar/kecil berpengaruh, contoh: `Admin123!`).

---
Dibuat dengan dedikasi untuk mendukung kelengkapan tugas mata kuliah **Analisis dan Perancangan Sistem Informasi (APSI)**.\n