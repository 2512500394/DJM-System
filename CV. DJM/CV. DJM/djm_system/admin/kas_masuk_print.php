<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: /djm_system/admin/kas_masuk.php'); exit; }

$stmt = $pdo->prepare("SELECT vkm.*, p.nama_toko, p.alamat, p.phone as pelanggan_phone,
        i.nomor_invoice
        FROM voucher_kas_masuk vkm
        LEFT JOIN pelanggan p ON vkm.pelanggan_id=p.id
        LEFT JOIN invoice   i ON vkm.invoice_id=i.id
        WHERE vkm.id=?");
$stmt->execute([$id]);
$v = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$v) { header('Location: /djm_system/admin/kas_masuk.php'); exit; }

// Convert number to words (Indonesian)
function terbilang(float $angka): string {
    $angka = (int)round($angka);
    $satuan = ['','satu','dua','tiga','empat','lima','enam','tujuh','delapan','sembilan','sepuluh',
               'sebelas','dua belas','tiga belas','empat belas','lima belas','enam belas',
               'tujuh belas','delapan belas','sembilan belas'];
    if ($angka < 20) return $satuan[$angka] ?? '';
    if ($angka < 100) return $satuan[(int)($angka/10)*10%100 ? 0 : 1]. 'puluh ' . $satuan[$angka%10];
    if ($angka < 100) {
        $s = $satuan[(int)($angka/10)] . ' puluh';
        if ($angka%10) $s .= ' ' . $satuan[$angka%10];
        return trim($s);
    }
    // Recursive for larger
    $ribuan   = (int)($angka / 1000000000);
    $jutaan   = (int)(($angka % 1000000000) / 1000000);
    $ribuan2  = (int)(($angka % 1000000) / 1000);
    $sisanya  = $angka % 1000;

    function ratusan(int $n, array $sat): string {
        if ($n == 0) return '';
        $r = (int)($n/100);
        $p = (int)(($n%100)/10);
        $s = $n%10;
        $str = '';
        if ($r==1) $str='seratus '; elseif ($r>1) $str=$sat[$r].' ratus ';
        if ($n%100 < 20) {
            $str .= $sat[$n%100];
        } else {
            $str .= ($p==1?$sat[10]:$sat[$p].' puluh').' '.$sat[$s];
        }
        return trim($str);
    }

    $sat = ['','satu','dua','tiga','empat','lima','enam','tujuh','delapan','sembilan','sepuluh',
            'sebelas','dua belas','tiga belas','empat belas','lima belas','enam belas',
            'tujuh belas','delapan belas','sembilan belas'];

    $result = '';
    if ($ribuan)  $result .= ($ribuan==1 ? 'satu' : ratusan($ribuan,$sat)) . ' miliar ';
    if ($jutaan)  $result .= ($jutaan==1 ? 'satu' : ratusan($jutaan,$sat)) . ' juta ';
    if ($ribuan2) $result .= ($ribuan2==1 ? 'seribu' : ratusan($ribuan2,$sat) . ' ribu') . ' ';
    if ($sisanya) $result .= ratusan($sisanya, $sat);
    return ucfirst(trim($result ?: 'nol')) . ' Rupiah';
}

$terbilangStr = terbilang((float)$v['jumlah']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Voucher Kas Masuk - <?= htmlspecialchars($v['nomor_voucher']) ?></title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 12pt; margin: 0; padding: 20px; color: #000; }
        .voucher-wrapper { max-width: 700px; margin: 0 auto; border: 2px solid #000; padding: 30px; }
        .company-header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 12px; margin-bottom: 20px; }
        .company-name { font-size: 18pt; font-weight: bold; }
        .company-info { font-size: 9pt; }
        .voucher-title { text-align: center; font-size: 15pt; font-weight: bold; letter-spacing: 2px; margin: 15px 0; text-transform: uppercase; }
        .voucher-number { text-align: center; font-size: 10pt; color: #333; margin-bottom: 20px; }
        table.info-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table.info-table td { padding: 5px 8px; vertical-align: top; }
        table.info-table td:first-child { width: 180px; font-weight: 500; }
        .amount-box { border: 1px solid #000; padding: 10px 15px; margin: 20px 0; background: #f8f8f8; }
        .amount-box .label { font-size: 9pt; color: #555; }
        .amount-box .amount { font-size: 16pt; font-weight: bold; }
        .terbilang { font-style: italic; font-size: 10pt; }
        .signatures { display: flex; justify-content: space-around; margin-top: 50px; text-align: center; }
        .signatures .sig-box { width: 160px; }
        .signatures .sig-line { border-top: 1px solid #000; margin-top: 60px; padding-top: 5px; font-size: 10pt; }
        .print-btn { text-align: center; margin-bottom: 20px; }
        @media print {
            .print-btn { display: none; }
            body { padding: 0; }
        }
    </style>
</head>
<body>
<div class="print-btn">
    <button onclick="window.print()" style="padding:8px 20px;font-size:12pt;cursor:pointer;">&#128438; Cetak</button>
    <button onclick="window.close()" style="padding:8px 20px;font-size:12pt;cursor:pointer;margin-left:10px;">✕ Tutup</button>
</div>

<div class="voucher-wrapper">
    <div class="company-header">
        <div class="company-name">CV. DJM</div>
        <div class="company-info">
            Jl. Contoh No. 123, Kota, Indonesia<br>
            Telp: (021) 1234567 | Email: info@djm.co.id
        </div>
    </div>

    <div class="voucher-title">Voucher Penerimaan Kas</div>
    <div class="voucher-number">No: <?= htmlspecialchars($v['nomor_voucher']) ?></div>

    <table class="info-table">
        <tr>
            <td>Tanggal</td>
            <td>: <?= formatDate($v['tanggal']) ?></td>
        </tr>
        <tr>
            <td>Diterima dari</td>
            <td>: <?= htmlspecialchars($v['nama_toko'] ?? '—') ?></td>
        </tr>
        <?php if ($v['nomor_invoice']): ?>
        <tr>
            <td>No. Invoice</td>
            <td>: <?= htmlspecialchars($v['nomor_invoice']) ?></td>
        </tr>
        <?php endif; ?>
        <tr>
            <td>Keterangan</td>
            <td>: <?= htmlspecialchars($v['keterangan'] ?? '—') ?></td>
        </tr>
        <?php if ($v['catatan']): ?>
        <tr>
            <td>Catatan</td>
            <td>: <?= htmlspecialchars($v['catatan']) ?></td>
        </tr>
        <?php endif; ?>
    </table>

    <div class="amount-box">
        <div class="label">Jumlah Diterima:</div>
        <div class="amount"><?= formatRupiah($v['jumlah']) ?></div>
        <div class="terbilang"># <?= htmlspecialchars($terbilangStr) ?> #</div>
    </div>

    <div class="signatures">
        <div class="sig-box">
            <div class="sig-line">Penerima</div>
        </div>
        <div class="sig-box">
            <div class="sig-line">Kasir</div>
        </div>
        <div class="sig-box">
            <div class="sig-line">Pimpinan</div>
        </div>
    </div>
</div>

<script>window.onload = function(){ window.print(); };</script>
</body>
</html>
