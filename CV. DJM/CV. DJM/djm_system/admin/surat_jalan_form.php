<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin', 'kepala_gudang']);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$pageTitle = 'Buat Surat Jalan';

$pelangganList = $pdo->query('SELECT id, kode_pelanggan, nama_toko, contact_person, alamat FROM pelanggan WHERE status="aktif" ORDER BY nama_toko ASC')->fetchAll();
$barangList = $pdo->query('SELECT id, kode_kain, nama_kain, jenis_kain, warna, satuan, stok_saat_ini FROM barang WHERE status="aktif" ORDER BY nama_kain ASC')->fetchAll();

// Active invoices for selection
$invoiceList = $pdo->query('SELECT i.id, i.nomor_invoice, i.pelanggan_id, p.nama_toko FROM invoice i JOIN pelanggan p ON i.pelanggan_id = p.id ORDER BY i.id DESC LIMIT 50')->fetchAll();

$errors = [];
$nomor_sj = generateSJNumber($pdo);
$tanggal = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pelanggan_id = (int)($_POST['pelanggan_id'] ?? 0);
    $invoice_id = !empty($_POST['invoice_id']) ? (int)$_POST['invoice_id'] : null;
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
    $alamat = trim($_POST['alamat_pengiriman'] ?? '');
    $catatan = trim($_POST['catatan'] ?? '');
    $status = $_POST['status'] ?? 'terkirim';

    $barang_ids = $_POST['barang_id'] ?? [];
    $quantities = $_POST['quantity'] ?? [];
    $keterangans = $_POST['keterangan'] ?? [];

    if ($pelanggan_id <= 0) $errors[] = 'Silakan pilih pelanggan tujuan pengiriman.';
    if (empty($alamat)) $errors[] = 'Alamat pengiriman wajib diisi.';
    if (empty($barang_ids)) $errors[] = 'Minimal harus memasukkan satu item kain.';

    $validItems = [];
    foreach ($barang_ids as $idx => $bid) {
        $bid = (int)$bid;
        $qty = (float)($quantities[$idx] ?? 0);
        $ket = trim($keterangans[$idx] ?? '');

        if ($bid <= 0 || $qty <= 0) continue;

        $stmtB = $pdo->prepare('SELECT id, kode_kain, nama_kain, satuan FROM barang WHERE id = ?');
        $stmtB->execute([$bid]);
        $binfo = $stmtB->fetch();

        if ($binfo) {
            $validItems[] = [
                'barang_id' => $bid,
                'quantity' => $qty,
                'satuan' => $binfo['satuan'],
                'keterangan' => $ket
            ];
        }
    }

    if (empty($validItems) && empty($errors)) {
        $errors[] = 'Tidak ada baris kain yang valid.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stmtSJ = $pdo->prepare('INSERT INTO surat_jalan (nomor_sj, tanggal, invoice_id, pelanggan_id, alamat_pengiriman, catatan, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmtSJ->execute([$nomor_sj, $tanggal, $invoice_id, $pelanggan_id, $alamat, $catatan, $status, getUserId()]);
            $sj_id = (int)$pdo->lastInsertId();

            $stmtSJD = $pdo->prepare('INSERT INTO surat_jalan_detail (surat_jalan_id, barang_id, quantity, satuan, keterangan) VALUES (?, ?, ?, ?, ?)');
            foreach ($validItems as $it) {
                $stmtSJD->execute([$sj_id, $it['barang_id'], $it['quantity'], $it['satuan'], $it['keterangan']]);
            }

            $pdo->commit();
            flashMessage('success', "Surat Jalan $nomor_sj berhasil diterbitkan!");
            header("Location: /djm_system/admin/surat_jalan_print.php?id=$sj_id");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Gagal menyimpan Surat Jalan: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header_admin.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">Entry Surat Jalan Pengiriman</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="/djm_system/admin/surat_jalan.php">Surat Jalan</a></li>
                <li class="breadcrumb-item active">Buat Baru</li>
            </ol>
        </nav>
    </div>
    <a href="/djm_system/admin/surat_jalan.php" class="btn btn-outline-secondary">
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

<form method="POST">
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <h6 class="fw-bold text-primary mb-3"><i class="bi bi-truck me-2"></i>Informasi Pengiriman</h6>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Nomor Surat Jalan</label>
                    <input type="text" class="form-control bg-light fw-bold text-primary" value="<?= $nomor_sj ?>" readonly>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Tanggal Pengiriman <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal" class="form-control" value="<?= htmlspecialchars($tanggal) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Pilih Pelanggan / Toko <span class="text-danger">*</span></label>
                    <select name="pelanggan_id" id="pelangganSelect" class="form-select" onchange="onPelangganChange()" required>
                        <option value="">-- Pilih Toko Pelanggan --</option>
                        <?php foreach ($pelangganList as $p): ?>
                            <option value="<?= $p['id'] ?>" data-alamat="<?= htmlspecialchars($p['alamat']) ?>">
                                <?= htmlspecialchars($p['kode_pelanggan']) ?> - <?= htmlspecialchars($p['nama_toko']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Referensi Invoice (Opsional)</label>
                    <select name="invoice_id" class="form-select">
                        <option value="">-- Tanpa Referensi Invoice --</option>
                        <?php foreach ($invoiceList as $inv): ?>
                            <option value="<?= $inv['id'] ?>"><?= htmlspecialchars($inv['nomor_invoice']) ?> (<?= htmlspecialchars($inv['nama_toko']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Status Surat Jalan</label>
                    <select name="status" class="form-select">
                        <option value="terkirim" selected>Terkirim</option>
                        <option value="draft">Draft (Belum Kirim)</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-bold">Alamat Lengkap Pengiriman <span class="text-danger">*</span></label>
                    <textarea name="alamat_pengiriman" id="alamatInput" class="form-control" rows="2" placeholder="Masukkan alamat tujuan barang dikirim..." required></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-bold">Catatan Pengemudi / Ekspedisi</label>
                    <input type="text" name="catatan" class="form-control" placeholder="Contoh: Titip di pos satpam, hubungi sebelum antar, dsb.">
                </div>
            </div>
        </div>
    </div>

    <!-- Items table -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold text-primary mb-0"><i class="bi bi-box me-2"></i>Item Kain yang Dikirim</h6>
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="addRow()">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Item Kain
                </button>
            </div>

            <table class="table table-bordered align-middle mb-0" id="itemsTable">
                <thead class="table-light">
                    <tr>
                        <th style="min-width: 250px;">Pilih Kain</th>
                        <th style="width: 140px;">Banyaknya (Qty)</th>
                        <th style="width: 120px;">Satuan</th>
                        <th>Keterangan / Roll / Seri</th>
                        <th style="width: 50px;"></th>
                    </tr>
                </thead>
                <tbody id="itemsBody">
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mb-5">
        <a href="/djm_system/admin/surat_jalan.php" class="btn btn-light border px-4">Batal</a>
        <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold">
            <i class="bi bi-truck me-1"></i> Simpan & Terbitkan Surat Jalan
        </button>
    </div>
</form>

<template id="barangTemplate">
    <option value="">-- Pilih Kain --</option>
    <?php foreach ($barangList as $b): ?>
        <option value="<?= $b['id'] ?>" data-satuan="<?= htmlspecialchars($b['satuan']) ?>">
            <?= htmlspecialchars($b['kode_kain']) ?> - <?= htmlspecialchars($b['nama_kain']) ?> (<?= htmlspecialchars($b['warna']) ?>)
        </option>
    <?php endforeach; ?>
</template>

<script>
function onPelangganChange() {
    const sel = document.getElementById('pelangganSelect');
    const opt = sel.options[sel.selectedIndex];
    document.getElementById('alamatInput').value = opt.getAttribute('data-alamat') || '';
}

function addRow() {
    const body = document.getElementById('itemsBody');
    const tpl = document.getElementById('barangTemplate').innerHTML;
    const row = document.createElement('tr');
    row.innerHTML = `
        <td>
            <select name="barang_id[]" class="form-select form-select-sm" onchange="onBarangChange(this)" required>
                ${tpl}
            </select>
        </td>
        <td>
            <input type="number" step="0.01" min="0.1" name="quantity[]" class="form-control form-control-sm text-center" value="1" required>
        </td>
        <td class="text-center">
            <span class="satuan-display text-muted small">-</span>
        </td>
        <td>
            <input type="text" name="keterangan[]" class="form-control form-control-sm" placeholder="Contoh: Roll 1-2, utuh tanpa cacat">
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-outline-danger p-1" onclick="this.closest('tr').remove()" title="Hapus">
                <i class="bi bi-x-lg"></i>
            </button>
        </td>
    `;
    body.appendChild(row);
}

function onBarangChange(sel) {
    const row = sel.closest('tr');
    const opt = sel.options[sel.selectedIndex];
    row.querySelector('.satuan-display').textContent = opt.getAttribute('data-satuan') || '-';
}

document.addEventListener('DOMContentLoaded', function() {
    addRow();
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
