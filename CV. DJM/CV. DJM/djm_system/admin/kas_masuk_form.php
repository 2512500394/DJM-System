<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
$pdo = getDB();

$pageTitle = 'Tambah Voucher Kas Masuk';
$errors    = [];
$success   = '';

// View-only mode
$viewId = (int)($_GET['view'] ?? 0);
if ($viewId) {
    $stmt = $pdo->prepare("SELECT vkm.*, p.nama_toko, i.nomor_invoice
        FROM voucher_kas_masuk vkm
        LEFT JOIN pelanggan p ON vkm.pelanggan_id=p.id
        LEFT JOIN invoice   i ON vkm.invoice_id=i.id
        WHERE vkm.id=?");
    $stmt->execute([$viewId]);
    $viewRow = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$viewRow) { header('Location: /djm_system/admin/kas_masuk.php'); exit; }
    $pageTitle = 'Detail Voucher Kas Masuk';
}

// Pre-fill via ?invoice_id=X
$preInvoiceId = (int)($_GET['invoice_id'] ?? 0);
$preInvoice   = null;
if ($preInvoiceId) {
    $si = $pdo->prepare("SELECT i.*, p.nama_toko FROM invoice i JOIN pelanggan p ON i.pelanggan_id=p.id WHERE i.id=?");
    $si->execute([$preInvoiceId]);
    $preInvoice = $si->fetch(PDO::FETCH_ASSOC);
}

// Pelanggan list
$pelangganList = $pdo->query("SELECT id, nama_toko FROM pelanggan WHERE status='aktif' ORDER BY nama_toko")->fetchAll(PDO::FETCH_ASSOC);

// Auto-generate voucher number
$nomorVoucher = generateVoucherNumber($pdo, 'VKM');

// POST handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$viewId) {
    $invoiceId   = (int)($_POST['invoice_id'] ?? 0);
    $pelangganId = (int)($_POST['pelanggan_id'] ?? 0);
    $tanggal     = trim($_POST['tanggal'] ?? '');
    $jumlah      = (float)str_replace(['.', ','], ['', '.'], $_POST['jumlah'] ?? 0);
    $keterangan  = trim($_POST['keterangan'] ?? '');
    $catatan     = trim($_POST['catatan'] ?? '');

    if (!$invoiceId)        $errors[] = 'Invoice wajib dipilih.';
    if (!$pelangganId)      $errors[] = 'Pelanggan wajib dipilih.';
    if (!$tanggal)          $errors[] = 'Tanggal wajib diisi.';
    if ($jumlah <= 0)       $errors[] = 'Jumlah harus lebih dari 0.';

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Lock invoice row
            $invStmt = $pdo->prepare("SELECT * FROM invoice WHERE id=? FOR UPDATE");
            $invStmt->execute([$invoiceId]);
            $inv = $invStmt->fetch(PDO::FETCH_ASSOC);

            if (!$inv) {
                $errors[] = 'Invoice tidak ditemukan.';
                $pdo->rollBack();
            } else {
                $sisaTagihan = (float)$inv['sisa_tagihan'];
                if ($jumlah > $sisaTagihan + 0.01) {
                    $errors[] = 'Jumlah pembayaran melebihi sisa tagihan (' . formatRupiah($sisaTagihan) . ').';
                    $pdo->rollBack();
                } else {
                    $ins = $pdo->prepare("INSERT INTO voucher_kas_masuk
                        (nomor_voucher, tanggal, pelanggan_id, invoice_id, jumlah, keterangan, catatan, created_by)
                        VALUES (?,?,?,?,?,?,?,?)");
                    $ins->execute([
                        $nomorVoucher, $tanggal, $pelangganId, $invoiceId,
                        $jumlah, $keterangan, $catatan, getUserId()
                    ]);

                    updateInvoiceStatus($pdo, $invoiceId);
                    $pdo->commit();

                    flashMessage('success', "Voucher kas masuk <strong>$nomorVoucher</strong> berhasil disimpan.");
                    header('Location: /djm_system/admin/kas_masuk.php');
                    exit;
                }
            }
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Terjadi kesalahan: ' . $e->getMessage();
        }
    }

    // Re-generate safe number if error
    $nomorVoucher = generateVoucherNumber($pdo, 'VKM');
}

require_once __DIR__ . '/../includes/header_admin.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0 fw-semibold">
            <i class="bi bi-<?= $viewId ? 'eye' : 'plus-circle' ?> text-primary me-2"></i><?= $pageTitle ?>
        </h4>
    </div>
    <a href="/djm_system/admin/kas_masuk.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $e): ?><li><?= $e ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($viewId && $viewRow): ?>
<!-- VIEW MODE -->
<div class="card shadow-sm">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="small text-muted">Nomor Voucher</label>
                <p class="fw-semibold text-primary"><?= htmlspecialchars($viewRow['nomor_voucher']) ?></p>
            </div>
            <div class="col-md-6">
                <label class="small text-muted">Tanggal</label>
                <p><?= formatDate($viewRow['tanggal']) ?></p>
            </div>
            <div class="col-md-6">
                <label class="small text-muted">Pelanggan</label>
                <p><?= htmlspecialchars($viewRow['nama_toko'] ?? '—') ?></p>
            </div>
            <div class="col-md-6">
                <label class="small text-muted">Invoice</label>
                <p><?= htmlspecialchars($viewRow['nomor_invoice'] ?? '—') ?></p>
            </div>
            <div class="col-md-6">
                <label class="small text-muted">Jumlah</label>
                <p class="fw-semibold text-success fs-5"><?= formatRupiah($viewRow['jumlah']) ?></p>
            </div>
            <div class="col-md-6">
                <label class="small text-muted">Keterangan</label>
                <p><?= htmlspecialchars($viewRow['keterangan'] ?? '—') ?></p>
            </div>
            <div class="col-md-12">
                <label class="small text-muted">Catatan</label>
                <p><?= htmlspecialchars($viewRow['catatan'] ?? '—') ?></p>
            </div>
        </div>
        <div class="mt-3">
            <a href="/djm_system/admin/kas_masuk_print.php?id=<?= $viewId ?>" class="btn btn-primary" target="_blank">
                <i class="bi bi-printer me-1"></i>Cetak Voucher
            </a>
        </div>
    </div>
</div>

<?php else: ?>
<!-- CREATE MODE -->
<div class="card shadow-sm">
    <div class="card-body">
        <form method="POST" id="kasForm">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-500">Nomor Voucher</label>
                    <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($nomorVoucher) ?>" readonly>
                    <input type="hidden" name="nomor_voucher" value="<?= htmlspecialchars($nomorVoucher) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-500">Tanggal <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal" class="form-control" value="<?= htmlspecialchars($_POST['tanggal'] ?? date('Y-m-d')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-500">Pelanggan <span class="text-danger">*</span></label>
                    <select name="pelanggan_id" id="pelangganSelect" class="form-select" required>
                        <option value="">— Pilih Pelanggan —</option>
                        <?php foreach ($pelangganList as $p): ?>
                            <option value="<?= $p['id'] ?>"
                                <?= (($_POST['pelanggan_id'] ?? $preInvoice['pelanggan_id'] ?? 0) == $p['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['nama_toko']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-500">Invoice <span class="text-danger">*</span></label>
                    <select name="invoice_id" id="invoiceSelect" class="form-select" required>
                        <option value="">— Pilih Invoice —</option>
                        <?php if ($preInvoice): ?>
                            <option value="<?= $preInvoice['id'] ?>" selected><?= htmlspecialchars($preInvoice['nomor_invoice']) ?></option>
                        <?php endif; ?>
                    </select>
                </div>

                <!-- Invoice info (readonly) -->
                <div class="col-md-4">
                    <label class="form-label fw-500">Total Invoice</label>
                    <input type="text" id="totalInvoice" class="form-control bg-light" readonly
                           value="<?= $preInvoice ? formatRupiah($preInvoice['total']) : '' ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-500">Total Terbayar</label>
                    <input type="text" id="totalTerbayar" class="form-control bg-light" readonly
                           value="<?= $preInvoice ? formatRupiah($preInvoice['total_terbayar']) : '' ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-500">Sisa Tagihan</label>
                    <input type="text" id="sisaTagihanDisplay" class="form-control bg-light fw-semibold text-danger" readonly
                           value="<?= $preInvoice ? formatRupiah($preInvoice['sisa_tagihan']) : '' ?>">
                    <input type="hidden" id="sisaTagihanVal" value="<?= $preInvoice ? $preInvoice['sisa_tagihan'] : 0 ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-500">Jumlah Pembayaran <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">Rp</span>
                        <input type="number" name="jumlah" id="jumlahInput" class="form-control"
                               min="1" step="1"
                               value="<?= htmlspecialchars($_POST['jumlah'] ?? '') ?>"
                               placeholder="0" required>
                    </div>
                    <div id="jumlahHelp" class="form-text text-muted"></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-500">Keterangan</label>
                    <input type="text" name="keterangan" id="keteranganInput" class="form-control"
                           value="<?= htmlspecialchars($_POST['keterangan'] ?? 'Pembayaran Invoice') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label fw-500">Catatan</label>
                    <textarea name="catatan" class="form-control" rows="3"><?= htmlspecialchars($_POST['catatan'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Voucher</button>
                <a href="/djm_system/admin/kas_masuk.php" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
(function(){
    const pelSelect   = document.getElementById('pelangganSelect');
    const invSelect   = document.getElementById('invoiceSelect');
    const totalInv    = document.getElementById('totalInvoice');
    const totalTerbayar = document.getElementById('totalTerbayar');
    const sisaDisplay = document.getElementById('sisaTagihanDisplay');
    const sisaVal     = document.getElementById('sisaTagihanVal');
    const jumlahInput = document.getElementById('jumlahInput');
    const keteranganInput = document.getElementById('keteranganInput');

    function formatRp(num){ return 'Rp ' + Number(num).toLocaleString('id-ID'); }

    function loadInvoices(pelId, selectedInvId=0){
        if (!pelId){ invSelect.innerHTML = '<option value="">— Pilih Invoice —</option>'; clearInfo(); return; }
        fetch('/djm_system/admin/api_invoices.php?pelanggan_id=' + pelId + '&status=belum_lunas,cicilan')
            .then(r=>r.json()).then(data=>{
                invSelect.innerHTML = '<option value="">— Pilih Invoice —</option>';
                data.forEach(inv=>{
                    const opt = document.createElement('option');
                    opt.value = inv.id;
                    opt.textContent = inv.nomor_invoice + ' (Sisa: ' + formatRp(inv.sisa_tagihan) + ')';
                    opt.dataset.total = inv.total;
                    opt.dataset.terbayar = inv.total_terbayar;
                    opt.dataset.sisa = inv.sisa_tagihan;
                    opt.dataset.nomor = inv.nomor_invoice;
                    if (inv.id == selectedInvId) opt.selected = true;
                    invSelect.appendChild(opt);
                });
                if (selectedInvId) updateInfo();
            }).catch(()=>{ invSelect.innerHTML = '<option value="">— Pilih Invoice —</option>'; });
    }

    function clearInfo(){
        if(totalInv) totalInv.value='';
        if(totalTerbayar) totalTerbayar.value='';
        if(sisaDisplay) sisaDisplay.value='';
        if(sisaVal) sisaVal.value=0;
        if(jumlahInput){ jumlahInput.max=''; jumlahInput.value=''; }
    }

    function updateInfo(){
        const opt = invSelect.options[invSelect.selectedIndex];
        if (!opt || !opt.value){ clearInfo(); return; }
        const total   = parseFloat(opt.dataset.total  || 0);
        const terbayar= parseFloat(opt.dataset.terbayar || 0);
        const sisa    = parseFloat(opt.dataset.sisa   || 0);
        const nomor   = opt.dataset.nomor || '';
        if(totalInv)    totalInv.value    = formatRp(total);
        if(totalTerbayar) totalTerbayar.value = formatRp(terbayar);
        if(sisaDisplay) sisaDisplay.value  = formatRp(sisa);
        if(sisaVal)     sisaVal.value      = sisa;
        if(jumlahInput){ jumlahInput.max = sisa; jumlahInput.value = sisa; }
        if(keteranganInput && nomor) keteranganInput.value = 'Pembayaran Invoice ' + nomor;
    }

    if(pelSelect) pelSelect.addEventListener('change', ()=>loadInvoices(pelSelect.value));
    if(invSelect) invSelect.addEventListener('change', updateInfo);

    // Validate max on submit
    const form = document.getElementById('kasForm');
    if(form) form.addEventListener('submit', e=>{
        const sisa = parseFloat(sisaVal ? sisaVal.value : 0);
        const jml  = parseFloat(jumlahInput ? jumlahInput.value : 0);
        if(jml > sisa + 0.01){
            e.preventDefault();
            alert('Jumlah pembayaran melebihi sisa tagihan!');
        }
    });

    // Pre-load if pelanggan already selected
    if(pelSelect && pelSelect.value){
        loadInvoices(pelSelect.value, <?= $preInvoice ? $preInvoice['id'] : ($_POST['invoice_id'] ?? 0) ?>);
    }
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
