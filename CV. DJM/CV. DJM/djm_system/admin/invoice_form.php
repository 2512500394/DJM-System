<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$pageTitle = 'Buat Invoice Penjualan';

// Fetch active customers
$pelangganList = $pdo->query('SELECT id, kode_pelanggan, nama_toko, contact_person, alamat FROM pelanggan WHERE status="aktif" ORDER BY nama_toko ASC')->fetchAll();

// Fetch active fabric items
$barangList = $pdo->query('SELECT id, kode_kain, nama_kain, jenis_kain, warna, satuan, harga_satuan, stok_saat_ini FROM barang WHERE status="aktif" ORDER BY nama_kain ASC')->fetchAll();

$errors = [];
$nomor_invoice = generateInvoiceNumber($pdo);
$tanggal = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pelanggan_id = (int)($_POST['pelanggan_id'] ?? 0);
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
    $catatan = trim($_POST['catatan'] ?? '');
    $barang_ids = $_POST['barang_id'] ?? [];
    $quantities = $_POST['quantity'] ?? [];
    $prices = $_POST['harga_satuan'] ?? [];

    if ($pelanggan_id <= 0) $errors[] = 'Silakan pilih pelanggan.';
    if (empty($barang_ids)) $errors[] = 'Minimal harus menambahkan satu jenis kain.';

    // Validate items & stock
    $validItems = [];
    $subtotal = 0;

    foreach ($barang_ids as $idx => $bid) {
        $bid = (int)$bid;
        $qty = (float)($quantities[$idx] ?? 0);
        $price = (float)($prices[$idx] ?? 0);

        if ($bid <= 0 || $qty <= 0) continue;

        // Check stock in DB
        $stmtB = $pdo->prepare('SELECT * FROM barang WHERE id = ? FOR UPDATE');
        // We will lock during transaction, but check here
        $checkB = $pdo->prepare('SELECT id, kode_kain, nama_kain, satuan, harga_satuan, stok_saat_ini FROM barang WHERE id = ?');
        $checkB->execute([$bid]);
        $binfo = $checkB->fetch();

        if (!$binfo) {
            $errors[] = "Barang ID #$bid tidak valid.";
            continue;
        }

        if ($binfo['stok_saat_ini'] < $qty) {
            $errors[] = "Stok untuk {$binfo['nama_kain']} ({$binfo['kode_kain']}) tidak mencukupi! Tersedia: {$binfo['stok_saat_ini']} {$binfo['satuan']}, diminta: $qty {$binfo['satuan']}.";
        }

        $lineSubtotal = $qty * $price;
        $subtotal += $lineSubtotal;
        $validItems[] = [
            'barang_id' => $bid,
            'binfo' => $binfo,
            'quantity' => $qty,
            'satuan' => $binfo['satuan'],
            'harga_satuan' => $price,
            'subtotal' => $lineSubtotal
        ];
    }

    if (empty($validItems) && empty($errors)) {
        $errors[] = 'Tidak ada item kain yang valid untuk dimasukkan ke dalam invoice.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $total = $subtotal;
            $sisa = $total;

            $stmtInv = $pdo->prepare('INSERT INTO invoice (nomor_invoice, tanggal, pelanggan_id, subtotal, diskon, total, total_terbayar, sisa_tagihan, status_bayar, catatan, created_by) VALUES (?, ?, ?, ?, 0, ?, 0, ?, "belum_lunas", ?, ?)');
            $stmtInv->execute([$nomor_invoice, $tanggal, $pelanggan_id, $subtotal, $total, $sisa, $catatan, getUserId()]);
            $invoice_id = (int)$pdo->lastInsertId();

            $stmtDetail = $pdo->prepare('INSERT INTO invoice_detail (invoice_id, barang_id, quantity, satuan, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?, ?)');
            $stmtUpStok = $pdo->prepare('UPDATE barang SET stok_saat_ini = stok_saat_ini - ?, updated_at = NOW() WHERE id = ?');
            $stmtMutasi = $pdo->prepare('INSERT INTO mutasi_stok (nomor_mutasi, tanggal, barang_id, jenis_mutasi, quantity, satuan, keterangan, referensi_id, referensi_type, created_by) VALUES (?, ?, ?, "keluar", ?, ?, ?, ?, "invoice", ?)');

            foreach ($validItems as $item) {
                // 1. Insert detail
                $stmtDetail->execute([$invoice_id, $item['barang_id'], $item['quantity'], $item['satuan'], $item['harga_satuan'], $item['subtotal']]);
                // 2. Reduce stock
                $stmtUpStok->execute([$item['quantity'], $item['barang_id']]);
                // 3. Mutasi stok
                $mutasiNo = generateMutasiNumber($pdo);
                $ket = "Pengurangan stok untuk Invoice $nomor_invoice";
                $stmtMutasi->execute([$mutasiNo, $tanggal, $item['barang_id'], $item['quantity'], $item['satuan'], $ket, $invoice_id, getUserId()]);
            }

            $pdo->commit();
            flashMessage('success', "Invoice $nomor_invoice berhasil dibuat dan stok kain otomatis dikurangkan!");
            header("Location: /djm_system/admin/invoice_detail.php?id=$invoice_id");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Gagal menyimpan transaksi: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header_admin.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">Entry Invoice Penjualan</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="/djm_system/admin/invoice.php">Invoice</a></li>
                <li class="breadcrumb-item active">Buat Baru</li>
            </ol>
        </nav>
    </div>
    <a href="/djm_system/admin/invoice.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger py-2 px-3 small mb-3">
    <ul class="mb-0 ps-3">
        <?php foreach ($errors as $err): ?>
            <li><?= htmlspecialchars($err) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<form method="POST" id="invoiceForm">
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <h6 class="fw-bold text-primary mb-3"><i class="bi bi-receipt me-2"></i>Header Invoice</h6>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Nomor Invoice</label>
                    <input type="text" class="form-control bg-light fw-bold text-primary" value="<?= $nomor_invoice ?>" readonly>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Tanggal Transaksi <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal" class="form-control" value="<?= htmlspecialchars($tanggal) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Pilih Pelanggan / Toko <span class="text-danger">*</span></label>
                    <select name="pelanggan_id" id="pelangganSelect" class="form-select" onchange="onPelangganChange()" required>
                        <option value="">-- Pilih Toko Pelanggan --</option>
                        <?php foreach ($pelangganList as $p): ?>
                            <option value="<?= $p['id'] ?>" data-alamat="<?= htmlspecialchars($p['alamat']) ?>">
                                <?= htmlspecialchars($p['kode_pelanggan']) ?> - <?= htmlspecialchars($p['nama_toko']) ?> (<?= htmlspecialchars($p['contact_person']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Alamat Pengiriman</label>
                    <textarea id="alamatPreview" class="form-control bg-light small" rows="2" readonly placeholder="Alamat pelanggan otomatis muncul di sini..."></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Catatan Invoice</label>
                    <textarea name="catatan" class="form-control small" rows="2" placeholder="Catatan termin pembayaran, pengiriman, dll."></textarea>
                </div>
            </div>
        </div>
    </div>

    <!-- Items table -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold text-primary mb-0"><i class="bi bi-box-seam me-2"></i>Daftar Kain yang Dipesan</h6>
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="addRow()">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Baris Kain
                </button>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0" id="itemsTable">
                    <thead class="table-light">
                        <tr>
                            <th style="min-width: 250px;">Pilih Kain</th>
                            <th style="width: 120px;">Stok Tersedia</th>
                            <th style="width: 130px;">Jumlah (Qty)</th>
                            <th style="width: 100px;">Satuan</th>
                            <th style="width: 160px;">Harga Satuan (Rp)</th>
                            <th style="width: 170px;">Subtotal (Rp)</th>
                            <th style="width: 50px;"></th>
                        </tr>
                    </thead>
                    <tbody id="itemsBody">
                        <!-- Dynamic rows injected here -->
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <td colspan="5" class="text-end fw-bold">Total Pembelian:</td>
                            <td class="fw-bold text-primary fs-5" id="grandTotalDisplay">Rp 0</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mb-5">
        <a href="/djm_system/admin/invoice.php" class="btn btn-light border px-4">Batal</a>
        <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold">
            <i class="bi bi-check-circle me-1"></i> Simpan & Terbitkan Invoice
        </button>
    </div>
</form>

<!-- Template for Barang Options -->
<template id="barangOptionsTemplate">
    <option value="">-- Pilih Kain --</option>
    <?php foreach ($barangList as $b): ?>
        <option value="<?= $b['id'] ?>"
                data-stok="<?= $b['stok_saat_ini'] ?>"
                data-satuan="<?= htmlspecialchars($b['satuan']) ?>"
                data-harga="<?= $b['harga_satuan'] ?>">
            <?= htmlspecialchars($b['kode_kain']) ?> - <?= htmlspecialchars($b['nama_kain']) ?> (<?= htmlspecialchars($b['warna']) ?>)
        </option>
    <?php endforeach; ?>
</template>

<script>
function onPelangganChange() {
    const sel = document.getElementById('pelangganSelect');
    const opt = sel.options[sel.selectedIndex];
    document.getElementById('alamatPreview').value = opt.getAttribute('data-alamat') || '';
}

function addRow() {
    const body = document.getElementById('itemsBody');
    const tpl = document.getElementById('barangOptionsTemplate').innerHTML;
    const row = document.createElement('tr');
    row.innerHTML = `
        <td>
            <select name="barang_id[]" class="form-select form-select-sm barang-select" onchange="onBarangSelect(this)" required>
                ${tpl}
            </select>
        </td>
        <td class="text-center">
            <span class="stok-badge badge bg-light text-dark border">-</span>
        </td>
        <td>
            <input type="number" step="0.01" min="0.1" name="quantity[]" class="form-control form-control-sm text-center qty-input" value="1" oninput="calculateRow(this)" required>
        </td>
        <td class="text-center">
            <span class="satuan-display text-muted small">-</span>
        </td>
        <td>
            <input type="number" name="harga_satuan[]" class="form-control form-control-sm text-end harga-input" value="0" oninput="calculateRow(this)" required>
        </td>
        <td class="text-end fw-semibold subtotal-display">Rp 0</td>
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-outline-danger p-1" onclick="removeRow(this)" title="Hapus">
                <i class="bi bi-x-lg"></i>
            </button>
        </td>
    `;
    body.appendChild(row);
}

function onBarangSelect(sel) {
    const row = sel.closest('tr');
    const opt = sel.options[sel.selectedIndex];
    const stok = parseFloat(opt.getAttribute('data-stok') || 0);
    const satuan = opt.getAttribute('data-satuan') || '-';
    const harga = parseFloat(opt.getAttribute('data-harga') || 0);

    const stokBadge = row.querySelector('.stok-badge');
    stokBadge.textContent = stok + ' ' + satuan;
    if (stok <= 0) {
        stokBadge.className = 'stok-badge badge bg-danger text-white';
    } else if (stok < 20) {
        stokBadge.className = 'stok-badge badge bg-warning text-dark';
    } else {
        stokBadge.className = 'stok-badge badge bg-success text-white';
    }

    row.querySelector('.satuan-display').textContent = satuan;
    row.querySelector('.harga-input').value = harga;
    calculateRow(sel);
}

function calculateRow(el) {
    const row = el.closest('tr');
    const qty = parseFloat(row.querySelector('.qty-input').value || 0);
    const harga = parseFloat(row.querySelector('.harga-input').value || 0);
    const sub = qty * harga;
    row.querySelector('.subtotal-display').textContent = 'Rp ' + sub.toLocaleString('id-ID');
    calculateGrandTotal();
}

function calculateGrandTotal() {
    let grand = 0;
    document.querySelectorAll('#itemsBody tr').forEach(r => {
        const qty = parseFloat(r.querySelector('.qty-input')?.value || 0);
        const harga = parseFloat(r.querySelector('.harga-input')?.value || 0);
        grand += (qty * harga);
    });
    document.getElementById('grandTotalDisplay').textContent = 'Rp ' + grand.toLocaleString('id-ID');
}

function removeRow(btn) {
    const rows = document.querySelectorAll('#itemsBody tr');
    if (rows.length > 1) {
        btn.closest('tr').remove();
        calculateGrandTotal();
    } else {
        alert('Minimal satu jenis kain dalam invoice!');
    }
}

// Add initial row on load
document.addEventListener('DOMContentLoaded', function() {
    addRow();
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
