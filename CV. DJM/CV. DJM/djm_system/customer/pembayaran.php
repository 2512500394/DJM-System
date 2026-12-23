<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('pelanggan');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = getDB();
$userId = getUserId();

$stmtP = $pdo->prepare('SELECT id, nama_toko FROM pelanggan WHERE user_id = ? AND status="aktif"');
$stmtP->execute([$userId]);
$pelanggan = $stmtP->fetch();

if (!$pelanggan) die('Akses ditolak.');
$pelanggan_id = (int)$pelanggan['id'];
$pageTitle = 'Simulasi Pembayaran Tagihan';

$invoice_id = isset($_GET['invoice_id']) ? (int)$_GET['invoice_id'] : 0;

// Fetch unpaid invoices for select dropdown
$stmtInvs = $pdo->prepare('SELECT id, nomor_invoice, total, total_terbayar, sisa_tagihan FROM invoice WHERE pelanggan_id = ? AND status_bayar != "lunas" ORDER BY id DESC');
$stmtInvs->execute([$pelanggan_id]);
$unpaidInvoices = $stmtInvs->fetchAll();

$currentInvoice = null;
if ($invoice_id > 0) {
    $stmtCur = $pdo->prepare('SELECT * FROM invoice WHERE id = ? AND pelanggan_id = ? AND status_bayar != "lunas"');
    $stmtCur->execute([$invoice_id, $pelanggan_id]);
    $currentInvoice = $stmtCur->fetch();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $invId = (int)($_POST['invoice_id'] ?? 0);
    $jumlah = (float)($_POST['jumlah'] ?? 0);
    $metode = $_POST['metode_pembayaran'] ?? 'virtual_account';
    $catatan = trim($_POST['catatan'] ?? '');

    // Validate ownership
    $stmtVal = $pdo->prepare('SELECT * FROM invoice WHERE id = ? AND pelanggan_id = ? AND status_bayar != "lunas"');
    $stmtVal->execute([$invId, $pelanggan_id]);
    $inv = $stmtVal->fetch();

    if (!$inv) {
        $errors[] = 'Faktur tidak valid atau sudah lunas.';
    } elseif ($jumlah <= 0) {
        $errors[] = 'Jumlah pembayaran harus lebih besar dari Rp 0.';
    } elseif ($jumlah > $inv['sisa_tagihan']) {
        $errors[] = 'Jumlah pembayaran (' . formatRupiah($jumlah) . ') melebihi sisa tagihan (' . formatRupiah($inv['sisa_tagihan']) . ').';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $nomor_bayar = 'PAY-' . date('Ymd') . '-' . sprintf('%04d', rand(1000, 9999));
            $kode_virtual = '8277' . sprintf('%010d', rand(1000000000, 9999999999));

            // SIMULATION RULE: 90% chance success, 10% chance failure
            $isSuccess = (rand(1, 10) <= 9);
            $status = $isSuccess ? 'sukses' : 'gagal';

            $stmtPay = $pdo->prepare('INSERT INTO pembayaran_online (nomor_pembayaran, invoice_id, pelanggan_id, jumlah, metode_pembayaran, status, kode_virtual, catatan) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmtPay->execute([$nomor_bayar, $invId, $pelanggan_id, $jumlah, $metode, $status, $kode_virtual, $catatan]);
            $payId = (int)$pdo->lastInsertId();

            if ($isSuccess) {
                // Update invoice status & total_terbayar
                updateInvoiceStatus($pdo, $invId);
                $pdo->commit();
                header("Location: /djm_system/customer/pembayaran_sukses.php?id=$payId");
                exit;
            } else {
                $pdo->commit();
                header("Location: /djm_system/customer/pembayaran_gagal.php?id=$payId");
                exit;
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Gagal memproses simulasi: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header_customer.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Simulasi Pembayaran Online Tagihan</h4>
        <p class="text-muted small mb-0">Portal pelunasan tagihan kain secara langsung (Simulasi Gateway)</p>
    </div>
    <a href="/djm_system/customer/tagihan.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Tagihan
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

<div class="row g-4 justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm p-4">
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Pilih Faktur yang Ingin Dibayar <span class="text-danger">*</span></label>
                    <select name="invoice_id" id="invSelect" class="form-select form-select-lg fs-6" onchange="onInvoiceChange()" required>
                        <option value="">-- Pilih Faktur Tagihan --</option>
                        <?php foreach ($unpaidInvoices as $u): ?>
                            <option value="<?= $u['id'] ?>"
                                    data-sisa="<?= $u['sisa_tagihan'] ?>"
                                    data-total="<?= $u['total'] ?>"
                                    <?= ($currentInvoice && $currentInvoice['id'] == $u['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($u['nomor_invoice']) ?> | Sisa Tagihan: <?= formatRupiah($u['sisa_tagihan']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="card bg-light border-0 p-3 mb-4 rounded-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small">Total Nilai Faktur:</span>
                        <strong id="dispTotal"><?= $currentInvoice ? formatRupiah($currentInvoice['total']) : 'Rp 0' ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small">Sisa Tagihan Belum Lunas:</span>
                        <strong class="text-danger fs-5" id="dispSisa"><?= $currentInvoice ? formatRupiah($currentInvoice['sisa_tagihan']) : 'Rp 0' ?></strong>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-bold">Nominal Pembayaran (Rp) <span class="text-danger">*</span></label>
                    <div class="input-group input-group-lg">
                        <span class="input-group-text bg-white fw-bold">Rp</span>
                        <input type="number" step="1000" min="1000" name="jumlah" id="inputJumlah" class="form-control fw-bold text-primary"
                               value="<?= $currentInvoice ? (int)$currentInvoice['sisa_tagihan'] : '' ?>" placeholder="0" required>
                    </div>
                    <div class="form-text small text-muted">Bisa dibayar lunas penuh atau dicicil sebagian.</div>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-bold">Pilih Kanal / Metode Pembayaran <span class="text-danger">*</span></label>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="card p-3 border cursor-pointer h-100">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="metode_pembayaran" value="virtual_account" checked>
                                    <span class="fw-bold d-block text-dark"><i class="bi bi-credit-card-2-front text-primary me-1"></i> Virtual Account</span>
                                    <span class="small text-muted">BCA, BNI, Mandiri VA otomatis</span>
                                </div>
                            </label>
                        </div>
                        <div class="col-md-6">
                            <label class="card p-3 border cursor-pointer h-100">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="metode_pembayaran" value="qris">
                                    <span class="fw-bold d-block text-dark"><i class="bi bi-qr-code-scan text-danger me-1"></i> QRIS Realtime</span>
                                    <span class="small text-muted">Scan QR dari semua m-Banking / e-Wallet</span>
                                </div>
                            </label>
                        </div>
                        <div class="col-md-6">
                            <label class="card p-3 border cursor-pointer h-100">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="metode_pembayaran" value="transfer_bank">
                                    <span class="fw-bold d-block text-dark"><i class="bi bi-bank text-success me-1"></i> Transfer Bank Manual</span>
                                    <span class="small text-muted">Bank BCA 123-456-7890 a.n CV DJM</span>
                                </div>
                            </label>
                        </div>
                        <div class="col-md-6">
                            <label class="card p-3 border cursor-pointer h-100">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="metode_pembayaran" value="e_wallet">
                                    <span class="fw-bold d-block text-dark"><i class="bi bi-wallet2 text-info me-1"></i> E-Wallet</span>
                                    <span class="small text-muted">GoPay, OVO, ShopeePay, Dana</span>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-bold">Catatan Pembayaran (Opsional)</label>
                    <input type="text" name="catatan" class="form-control" placeholder="Contoh: Pembayaran cicilan tahap 1">
                </div>

                <button type="submit" class="btn btn-primary w-100 py-3 fw-bold fs-6">
                    <i class="bi bi-shield-check me-1"></i> Konfirmasi & Proses Pembayaran
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function onInvoiceChange() {
    const sel = document.getElementById('invSelect');
    const opt = sel.options[sel.selectedIndex];
    const sisa = parseFloat(opt.getAttribute('data-sisa') || 0);
    const total = parseFloat(opt.getAttribute('data-total') || 0);

    document.getElementById('dispTotal').textContent = 'Rp ' + total.toLocaleString('id-ID');
    document.getElementById('dispSisa').textContent = 'Rp ' + sisa.toLocaleString('id-ID');
    document.getElementById('inputJumlah').value = sisa;
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
