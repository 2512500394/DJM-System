/**
 * DJM System - Main Application JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {
    // Auto-dismiss alert after 5 seconds
    const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) {
                bsAlert.close();
            }
        }, 5000);
    });

    // Mobile sidebar toggle
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function () {
            sidebar.classList.toggle('show');
        });
    }

    // Number formatting helper
    window.formatRupiah = function (num) {
        return 'Rp ' + Number(num).toLocaleString('id-ID');
    };

    // Print button handler
    const printBtns = document.querySelectorAll('.btn-print');
    printBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            window.print();
        });
    });

    // Confirmation on destructive actions
    const deleteBtns = document.querySelectorAll('.confirm-delete');
    deleteBtns.forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            const msg = this.getAttribute('data-confirm') || 'Apakah Anda yakin ingin menghapus data ini?';
            if (!confirm(msg)) {
                e.preventDefault();
            }
        });
    });
});
