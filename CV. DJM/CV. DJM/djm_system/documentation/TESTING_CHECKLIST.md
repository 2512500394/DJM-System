# CHECKLIST PENGUJIAN SISTEM (TESTING CHECKLIST)
## SISTEM INFORMASI PENJUALAN DAN PENGOLAHAN LAPORAN CV. DADI JAYA MANDIRI

Checklist ini digunakan untuk memverifikasi fungsionalitas aplikasi web secara menyeluruh sebelum demonstrasi atau penilaian sidang tugas kuliah APSI.

---

## 1. MODUL AUTENTIKASI & KEAMANAN SESI
- [x] Login menggunakan akun Administrator (`admin` / `Admin123!`) berhasil dan diarahkan ke `/admin/dashboard.php`.
- [x] Login menggunakan akun Kepala Gudang (`gudang` / `Gudang123!`) berhasil dan diarahkan ke `/warehouse/dashboard.php`.
- [x] Login menggunakan akun Pelanggan (`sici` / `Sici123!`) berhasil dan diarahkan ke `/customer/dashboard.php`.
- [x] Percobaan login dengan password salah menampilkan pesan peringatan error yang jelas.
- [x] Percobaan akses langsung ke `/admin/dashboard.php` tanpa login otomatis dicegat dan diarahkan ke `/auth/login.php`.
- [x] Percobaan akses halaman Admin oleh akun Pelanggan langsung diblokir dan menampilkan halaman 403 Akses Ditolak (`/auth/unauthorized.php`).
- [x] Percobaan akses halaman Admin oleh akun Kepala Gudang langsung diblokir jika membuka menu keuangan atau kelola user.
- [x] Klik tombol Keluar (Logout) menghancurkan sesi browser dan mengarahkan kembali ke form login.

---

## 2. MODUL PERSADAAN & DATA BARANG (UC-03)
- [x] Membuka halaman Data Barang menampilkan tabel katalog kain beserta kode, warna, satuan, harga, dan sisa stok.
- [x] Pencarian data kain berdasarkan nama atau kode kain berfungsi dengan benar.
- [x] Filter jenis kain (Katun, Drill, Linen, Rayon, dll) menyaring daftar produk dengan benar.
- [x] Form Tambah Barang dapat menyimpan produk kain baru dengan validasi field wajib.
- [x] Sistem menolak penambahan barang dengan kode kain yang sudah ada (duplikat).
- [x] Form Edit Barang dapat memperbarui nama, harga, dan keterangan barang.
- [x] Penghapusan kain yang sudah pernah masuk transaksi faktur dicegah secara aman (diubah menjadi nonaktif, bukan hard delete).

---

## 3. MODUL MUTASI STOK GUDANG (UC-01)
- [x] Tabel mutasi stok menampilkan riwayat barang masuk dan keluar secara kronologis.
- [x] Form input Stok Masuk menambahkan angka stok pada tabel barang terkait secara akurat.
- [x] Form input Stok Keluar memotong angka stok pada tabel barang terkait secara akurat.
- [x] Validasi stok keluar mencegah kuantitas mutasi melebihi stok yang tersedia di gudang (mencegah stok minus).
- [x] Mutasi stok otomatis mencatat nama petugas/user yang sedang login sebagai pembuat transaksi.

---

## 4. MODUL MASTER PELANGGAN (UC-04)
- [x] Daftar pelanggan menampilkan seluruh toko rekanan yang terdaftar.
- [x] Form tambah pelanggan dapat menyimpan data toko, PIC, kontak WhatsApp, dan alamat pengiriman.
- [x] Pembuatan akun login otomatis (opsi switch buat akun) berhasil membuat user baru di tabel `users` dengan enkripsi password.
- [x] Edit data pelanggan dapat memperbarui alamat dan kontak toko rekanan.

---

## 5. MODUL FAKTUR PENJUALAN (UC-05 & UC-09)
- [x] Form pembuatan faktur menampilkan nomor faktur otomatis berurutan (`INV-2026-XXXX`).
- [x] Memilih pelanggan otomatis memuat alamat pengiriman toko pada formulir faktur.
- [x] Fitur Tambah Baris Kain memungkinkan pemesanan lebih dari satu varian kain dalam satu faktur.
- [x] Memilih bahan kain otomatis memuat informasi satuan, harga satuan, dan batas stok tersedia di gudang.
- [x] Perubahan kuantitas langsung menghitung subtotal per baris dan Grand Total faktur secara realtime via JavaScript.
- [x] Validasi server-side membatalkan penyimpanan faktur jika ada salah satu item kain yang kuantitasnya melebihi stok fisik.
- [x] Transaksi database (ACID) berhasil menyimpan invoice, invoice_detail, memotong stok barang, dan mencatat riwayat mutasi stok keluar secara konsisten.
- [x] Faktur yang baru dibuat otomatis berstatus awal `Belum Lunas` dengan sisa tagihan sama dengan total nilai faktur.
- [x] Halaman Rincian Faktur (`invoice_detail.php`) menampilkan rincian barang, status bayar, dan riwayat cicilan yang masuk.
- [x] Fitur Cetak Faktur (`invoice_print.php`) menampilkan layout faktur resmi A4 yang siap dicetak bersih.

---

## 6. MODUL SURAT JALAN (UC-02)
- [x] Penomoran surat jalan otomatis berurutan (`SJ-2026-XXXX`).
- [x] Surat jalan dapat dihubungkan ke faktur penjualan terkait (*referensi invoice*).
- [x] Input baris kain pengiriman dapat menampung catatan nomor roll atau kondisi kain.
- [x] Dokumen Cetak Surat Jalan (`surat_jalan_print.php`) memuat kop resmi perusahaan dan 3 kolom tanda tangan (Gudang, Sopir, Penerima Toko).
- [x] Kepala gudang dapat memperbarui status surat jalan dari `Draft` menjadi `Terkirim`.

---

## 7. MODUL KEUANGAN & KAS (UC-06, UC-07, UC-08)
- [x] **Voucher Kas Masuk (UC-08):**
  - [x] Form penerimaan kas otomatis menampilkan total faktur, total terbayar sebelumnya, dan sisa tagihan.
  - [x] Validasi mencegah pembayaran dengan nominal Rp 0 atau melebihi sisa tagihan faktur.
  - [x] Pembayaran sebagian otomatis mengubah status faktur menjadi `Cicilan` (UC-09).
  - [x] Pembayaran penuh otomatis mengubah status faktur menjadi `Lunas` dan sisa tagihan menjadi Rp 0 (UC-09).
  - [x] Dokumen Voucher Kas Masuk dapat dicetak format kuitansi resmi.
- [x] **Voucher Kas Keluar (UC-06):**
  - [x] Form kas keluar dapat menyimpan data penerima dana eksternal, keterangan, dan nominal uang keluar.
  - [x] Total pengeluaran kas keluar terakumulasi pada footer tabel dan laporan keuangan.
  - [x] Dokumen Voucher Kas Keluar dapat dicetak format resmi.
- [x] **Biaya Operasional (UC-07):**
  - [x] Form biaya operasional dapat mengklasifikasikan pos beban (Gaji, Listrik, Air, Internet, BBM, dll).
  - [x] Beban operasional berhasil dicatat dan terintegrasi ke dalam laporan arus kas.

---

## 8. MODUL PORTAL PELANGGAN (UC-10, UC-11, UC-16)
- [x] **Isolasi Data Pelanggan:** Akun toko yang login hanya dapat melihat faktur dan riwayat milik tokonya sendiri.
- [x] **Dashboard Pelanggan (UC-12):** Menampilkan metrik faktur aktif, sisa hutang toko, dan total dana yang pernah dibayarkan.
- [x] **Daftar Tagihan (UC-11):** Menampilkan tabel faktur dengan filter tab status (`Belum Lunas`, `Cicilan`, `Lunas`).
- [x] **Simulasi Pembayaran (UC-10):**
  - [x] Menampilkan pilihan kanal pembayaran: Virtual Account, QRIS, Transfer Bank, dan E-Wallet.
  - [x] Pelanggan dapat menginput nominal pembayaran penuh atau sebagian (cicilan).
  - [x] Transaksi pembayaran sukses (90%) mencatat nomor transaksi `PAY-...`, memotong saldo sisa faktur, dan memperbarui status faktur.
  - [x] Transaksi pembayaran gagal (10% simulasi) menampilkan notifikasi gagal dan tidak mengurangi saldo faktur pelanggan.
- [x] **Riwayat Pembayaran:** Menampilkan seluruh pembayaran baik yang dicatat offline oleh kasir admin maupun via portal online.
- [x] **Profil Toko (UC-16):** Pelanggan dapat memperbarui alamat toko dan mengganti kata sandi login secara mandiri.

---

## 9. MODUL LAPORAN BISNIS (UC-13, UC-14, UC-15)
- [x] **Laporan Keuangan Bahan (UC-13):**
  - [x] Filter rentang tanggal awal dan akhir menyaring faktur secara tepat.
  - [x] Menampilkan ringkasan total omzet, kas masuk, sisa piutang, dan volume kain terjual.
  - [x] Menyajikan tabel breakdown omzet dan volume terjual untuk masing-masing varian kain.
  - [x] Tombol Unduh CSV menghasilkan berkas `.csv` yang dapat dibuka di Microsoft Excel.
- [x] **Laporan Kas Masuk & Keluar (UC-14):**
  - [x] Menggabungkan data dari 4 tabel: voucher kas masuk, pembayaran online sukses, voucher kas keluar, dan biaya operasional.
  - [x] Perhitungan saldo berjalan (*running balance*) akurat secara kronologis.
  - [x] Menampilkan laba bersih kas (Net Cash Flow) periode bersangkutan.
  - [x] Tombol Cetak dan Ekspor CSV berfungsi dengan baik.
- [x] **Laporan Nilai Stok Kain (UC-15):**
  - [x] Menghitung valuasi aset stok (`stok_saat_ini * harga_satuan`) untuk seluruh jenis kain.
  - [x] Memberikan penanda warna khusus (*warning*) pada baris kain dengan stok di bawah batas aman (< 20 meter/yard).
  - [x] Fitur filter jenis kain, cetak dokumen, dan ekspor CSV berfungsi dengan baik.

---

## 10. MODUL MANAJEMEN PENGGUNA (UC-16)
- [x] Daftar pengguna menampilkan seluruh akun sistem beserta perannya.
- [x] Form tambah pengguna dapat mendaftarkan akun baru dengan peran Admin, Gudang, atau Pelanggan.
- [x] Pengguna tidak dapat menonaktifkan atau menghapus akun miliknya sendiri yang sedang login.
- [x] Fitur ganti password memverifikasi kesesuaian password lama dan mengenkripsi password baru menggunakan bcrypt.\n