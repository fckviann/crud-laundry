(function () {
    'use strict';

    // Mobile sidebar drawer
    var sidebar = document.getElementById('lcSidebar');
    var backdrop = document.getElementById('lcBackdrop');
    var menuToggle = document.getElementById('lcMenuToggle');

    function closeDrawer() {
        if (sidebar) sidebar.classList.remove('is-open');
        if (backdrop) backdrop.classList.remove('is-open');
    }

    if (menuToggle && sidebar && backdrop) {
        menuToggle.addEventListener('click', function () {
            sidebar.classList.toggle('is-open');
            backdrop.classList.toggle('is-open');
        });
        backdrop.addEventListener('click', closeDrawer);
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeDrawer();
        });
    }

    // Dismissible flash alerts
    document.querySelectorAll('.lc-alert-close').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var alertEl = btn.closest('.lc-alert');
            if (alertEl) alertEl.remove();
        });
    });

    // Confirmation dialogs for destructive actions
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var msg = form.getAttribute('data-confirm') || 'Lanjutkan tindakan ini?';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });

    // Client-side form validation helper (paired with strict server-side validation)
    document.querySelectorAll('form[data-validate="true"]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var firstInvalid = null;
            form.querySelectorAll('[required]').forEach(function (field) {
                var val = (field.value || '').trim();
                var invalid = val === '';
                if (!invalid && field.type === 'number') {
                    var num = parseFloat(val);
                    var min = field.getAttribute('min') ? parseFloat(field.getAttribute('min')) : null;
                    if (isNaN(num) || (min !== null && num < min) || num <= 0) {
                        invalid = true;
                    }
                }
                field.classList.toggle('is-invalid', invalid);
                if (invalid && !firstInvalid) {
                    firstInvalid = field;
                }
            });

            // Date range check on transaction form
            var tglMasuk = form.querySelector('#tanggal_masuk');
            var tglSelesai = form.querySelector('#tanggal_selesai');
            if (tglMasuk && tglSelesai && tglMasuk.value && tglSelesai.value) {
                if (tglSelesai.value < tglMasuk.value) {
                    tglSelesai.classList.add('is-invalid');
                    if (!firstInvalid) firstInvalid = tglSelesai;
                }
            }

            if (firstInvalid) {
                e.preventDefault();
                firstInvalid.focus();
            }
        });
    });

    // Auto price calculation preview on transaksi/create.php
    var trxForm = document.getElementById('trxForm');
    if (trxForm) {
        var serviceSelect = document.getElementById('id_layanan');
        var weightInput = document.getElementById('berat');
        var outService = document.getElementById('calcServiceName');
        var outPrice = document.getElementById('calcPricePerKg');
        var outWeight = document.getElementById('calcWeight');
        var outTotal = document.getElementById('calcTotal');

        function formatRupiah(amount) {
            var rounded = Math.round(amount * 100) / 100;
            var hasDec = Math.abs(rounded - Math.trunc(rounded)) > 0.001;
            var formatted = new Intl.NumberFormat('id-ID', {
                minimumFractionDigits: hasDec ? 2 : 0,
                maximumFractionDigits: hasDec ? 2 : 0
            }).format(rounded);
            return 'Rp' + formatted;
        }

        function updatePreview() {
            var opt = serviceSelect && serviceSelect.options[serviceSelect.selectedIndex];
            var price = opt ? parseFloat(opt.getAttribute('data-price') || '0') : 0;
            var name = opt && opt.value ? (opt.getAttribute('data-name') || opt.textContent) : '-';
            var weight = weightInput ? parseFloat((weightInput.value || '0').replace(',', '.')) : 0;
            if (isNaN(weight) || weight < 0) weight = 0;

            // Integer-scaled calculation in JS to mirror server decimal math
            var priceCents = Math.round(price * 100);
            var weightHundredths = Math.round(weight * 100);
            var total = Math.round((priceCents * weightHundredths) / 100) / 100;

            if (outService) outService.textContent = name;
            if (outPrice) outPrice.textContent = formatRupiah(price);
            if (outWeight) outWeight.textContent = (weight > 0 ? weight.toString().replace('.', ',') : '0') + ' kg';
            if (outTotal) outTotal.textContent = formatRupiah(total);
        }

        if (serviceSelect) serviceSelect.addEventListener('change', updatePreview);
        if (weightInput) weightInput.addEventListener('input', updatePreview);
        updatePreview();
    }

    // Report period toggle (Harian / Mingguan / Bulanan)
    var reportPeriod = document.getElementById('periode');
    if (reportPeriod) {
        var dateWrap = document.getElementById('dateFieldWrap');
        var monthWrap = document.getElementById('monthFieldWrap');
        var dateLabel = dateWrap ? dateWrap.querySelector('label') : null;

        function toggleReportInputs() {
            var val = reportPeriod.value;
            if (val === 'bulanan') {
                if (dateWrap) dateWrap.style.display = 'none';
                if (monthWrap) monthWrap.style.display = '';
            } else {
                if (dateWrap) dateWrap.style.display = '';
                if (monthWrap) monthWrap.style.display = 'none';
                if (dateLabel) {
                    dateLabel.textContent = val === 'mingguan' ? 'Pilih Tanggal dalam Minggu' : 'Pilih Tanggal';
                }
            }
        }

        reportPeriod.addEventListener('change', toggleReportInputs);
        toggleReportInputs();
    }
})();
