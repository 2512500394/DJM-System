<?php
/**
 * Utility / helper functions for DJM System
 */

// ─── Formatting ───────────────────────────────────────────────────────────────

/**
 * Format a numeric amount into Indonesian Rupiah string.
 * e.g. 35000 → "Rp 35.000"
 */
function formatRupiah($amount): string {
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

/**
 * Format a date string into Indonesian long-format date.
 * e.g. "2026-11-23" → "23 November 2026"
 */
function formatDate($date): string {
    if (empty($date)) return '-';
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
        4 => 'April',   5 => 'Mei',       6 => 'Juni',
        7 => 'Juli',    8 => 'Agustus',   9 => 'September',
        10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $ts = strtotime($date);
    if ($ts === false) return $date;
    $d = (int)date('j', $ts);
    $m = (int)date('n', $ts);
    $y = date('Y', $ts);
    return "$d {$bulan[$m]} $y";
}

/**
 * Return an HTML badge for a given status string.
 */
function getStatusBadge($status): string {
    $map = [
        'lunas'       => ['class' => 'badge-lunas',       'label' => 'Lunas'],
        'cicilan'     => ['class' => 'badge-cicilan',     'label' => 'Cicilan'],
        'belum_lunas' => ['class' => 'badge-belum-lunas', 'label' => 'Belum Lunas'],
        'aktif'       => ['class' => 'badge bg-success text-white', 'label' => 'Aktif'],
        'nonaktif'    => ['class' => 'badge bg-secondary text-white', 'label' => 'Nonaktif'],
        'draft'       => ['class' => 'badge bg-warning text-dark',  'label' => 'Draft'],
        'terkirim'    => ['class' => 'badge bg-info text-white',    'label' => 'Terkirim'],
        'pending'     => ['class' => 'badge bg-warning text-dark',  'label' => 'Pending'],
        'sukses'      => ['class' => 'badge bg-success text-white', 'label' => 'Sukses'],
        'gagal'       => ['class' => 'badge bg-danger text-white',  'label' => 'Gagal'],
        'expired'     => ['class' => 'badge bg-secondary text-white','label' => 'Expired'],
    ];
    $s = $map[$status] ?? ['class' => 'badge bg-secondary text-white', 'label' => ucfirst($status)];
    return '<span class="badge ' . $s['class'] . '">' . htmlspecialchars($s['label']) . '</span>';
}

// ─── Sanitization ─────────────────────────────────────────────────────────────

/**
 * Sanitize user input: trim + htmlspecialchars.
 */
function sanitize($input): string {
    return htmlspecialchars(trim((string)$input), ENT_QUOTES, 'UTF-8');
}

// ─── Flash Messages ───────────────────────────────────────────────────────────

/**
 * Store a flash message in session.
 * @param string $type  'success' | 'danger' | 'warning' | 'info'
 */
function flashMessage(string $type, string $message): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Retrieve and clear the flash message from session.
 * Returns null if none exists.
 */
function getFlashMessage(): ?array {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (!isset($_SESSION['flash'])) return null;
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Render flash message as Bootstrap alert HTML if any exists.
 */
function renderFlash(): void {
    $flash = getFlashMessage();
    if ($flash) {
        $type = htmlspecialchars($flash['type'] ?? 'info');
        $msg  = htmlspecialchars($flash['message'] ?? '');
        echo "<div class='alert alert-{$type} alert-dismissible fade show' role='alert'>
            {$msg}
            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
        </div>";
    }
}

/**
 * Calculate pagination offsets.
 * Returns [$offset, $totalPages, $page]
 */
function paginate(int $total, int $perPage = 10, int $currentPage = 1): array {
    $totalPages = max(1, (int)ceil($total / max(1, $perPage)));
    $page = max(1, min($currentPage, $totalPages));
    $offset = ($page - 1) * $perPage;
    return [$offset, $totalPages, $page];
}

// ─── Auto-number Generators ───────────────────────────────────────────────────

/**
 * Generate the next invoice number: INV-YYYY-XXXX
 */
function generateInvoiceNumber(PDO $pdo): string {
    $year = date('Y');
    $stmt = $pdo->prepare(
        "SELECT nomor_invoice FROM invoice
         WHERE nomor_invoice LIKE :prefix
         ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute([':prefix' => "INV-$year-%"]);
    $last = $stmt->fetchColumn();
    $seq = 1;
    if ($last) {
        $parts = explode('-', $last);
        $seq = (int)end($parts) + 1;
    }
    return sprintf("INV-%s-%04d", $year, $seq);
}

/**
 * Generate the next voucher number with a given prefix.
 * prefix examples: VKM (kas masuk), VKK (kas keluar)
 * Pattern: PREFIX-YYYY-XXXX
 */
function generateVoucherNumber(PDO $pdo, string $prefix): string {
    $year  = date('Y');
    $table = match($prefix) {
        'VKK' => 'voucher_kas_keluar',
        default => 'voucher_kas_masuk',
    };
    $stmt = $pdo->prepare(
        "SELECT nomor_voucher FROM `$table`
         WHERE nomor_voucher LIKE :prefix
         ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute([':prefix' => "$prefix-$year-%"]);
    $last = $stmt->fetchColumn();
    $seq  = 1;
    if ($last) {
        $parts = explode('-', $last);
        $seq   = (int)end($parts) + 1;
    }
    return sprintf("%s-%s-%04d", $prefix, $year, $seq);
}

/**
 * Generate the next mutasi stock number: MUT-XXXX (global sequence).
 */
function generateMutasiNumber(PDO $pdo): string {
    $stmt = $pdo->query(
        "SELECT nomor_mutasi FROM mutasi_stok ORDER BY id DESC LIMIT 1"
    );
    $last = $stmt->fetchColumn();
    $seq  = 1;
    if ($last) {
        $parts = explode('-', $last);
        $seq   = (int)end($parts) + 1;
    }
    return sprintf("MUT-%04d", $seq);
}

/**
 * Generate the next surat jalan number: SJ-YYYY-XXXX
 */
function generateSJNumber(PDO $pdo): string {
    $year = date('Y');
    $stmt = $pdo->prepare(
        "SELECT nomor_sj FROM surat_jalan
         WHERE nomor_sj LIKE :prefix
         ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute([':prefix' => "SJ-$year-%"]);
    $last = $stmt->fetchColumn();
    $seq  = 1;
    if ($last) {
        $parts = explode('-', $last);
        $seq   = (int)end($parts) + 1;
    }
    return sprintf("SJ-%s-%04d", $year, $seq);
}

/**
 * Generate the next biaya operasional number: BOP-YYYY-XXXX
 */
function generateBOPNumber(PDO $pdo): string {
    $year = date('Y');
    $stmt = $pdo->prepare(
        "SELECT nomor_transaksi FROM biaya_operasional
         WHERE nomor_transaksi LIKE :prefix
         ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute([':prefix' => "BOP-$year-%"]);
    $last = $stmt->fetchColumn();
    $seq  = 1;
    if ($last) {
        $parts = explode('-', $last);
        $seq   = (int)end($parts) + 1;
    }
    return sprintf("BOP-%s-%04d", $year, $seq);
}

// ─── Invoice Status ───────────────────────────────────────────────────────────

/**
 * Recalculate and update the status of an invoice based on payments.
 */
function updateInvoiceStatus(PDO $pdo, int $invoice_id): void {
    // Sum all voucher kas masuk linked to this invoice
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(jumlah), 0) FROM voucher_kas_masuk WHERE invoice_id = ?"
    );
    $stmt->execute([$invoice_id]);
    $paid = (float)$stmt->fetchColumn();

    // Also sum online payments that are 'sukses'
    $stmt2 = $pdo->prepare(
        "SELECT COALESCE(SUM(jumlah), 0) FROM pembayaran_online
         WHERE invoice_id = ? AND status = 'sukses'"
    );
    $stmt2->execute([$invoice_id]);
    $paid += (float)$stmt2->fetchColumn();

    // Fetch invoice total
    $stmt3 = $pdo->prepare("SELECT total FROM invoice WHERE id = ?");
    $stmt3->execute([$invoice_id]);
    $total = (float)$stmt3->fetchColumn();

    if ($total <= 0) return;

    if ($paid <= 0) {
        $status = 'belum_lunas';
    } elseif ($paid >= $total) {
        $status = 'lunas';
        $paid   = $total; // cap at total
    } else {
        $status = 'cicilan';
    }

    $sisa = $total - $paid;

    $upd = $pdo->prepare(
        "UPDATE invoice SET total_terbayar = ?, sisa_tagihan = ?, status_bayar = ?,
                            updated_at = CURRENT_TIMESTAMP
         WHERE id = ?"
    );
    $upd->execute([$paid, $sisa, $status, $invoice_id]);
}
