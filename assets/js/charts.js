(function () {
    'use strict';

    if (!window.LC_DASHBOARD_DATA) {
        return;
    }

    var data = window.LC_DASHBOARD_DATA;

    function setupCanvas(canvas, height) {
        var dpr = window.devicePixelRatio || 1;
        var rect = canvas.parentElement.getBoundingClientRect();
        var width = Math.max(260, Math.floor(rect.width));
        canvas.width = Math.floor(width * dpr);
        canvas.height = Math.floor(height * dpr);
        canvas.style.width = width + 'px';
        canvas.style.height = height + 'px';
        var ctx = canvas.getContext('2d');
        ctx.scale(dpr, dpr);
        return { ctx: ctx, width: width, height: height };
    }

    function formatShortRp(val) {
        if (val >= 1000000) return 'Rp' + (val / 1000000).toFixed(1).replace(/\.0$/, '') + 'jt';
        if (val >= 1000) return 'Rp' + Math.round(val / 1000) + 'rb';
        return 'Rp' + Math.round(val);
    }

    function drawBarChart(canvasId, labels, values, options) {
        var canvas = document.getElementById(canvasId);
        if (!canvas || !labels || labels.length === 0) return;

        var h = options.height || 230;
        var setup = setupCanvas(canvas, h);
        var ctx = setup.ctx;
        var W = setup.width;
        var H = setup.height;

        var padTop = 20;
        var padRight = 14;
        var padBottom = 34;
        var padLeft = options.isCurrency ? 62 : 38;
        var chartW = W - padLeft - padRight;
        var chartH = H - padTop - padBottom;

        var maxVal = Math.max.apply(null, values);
        if (maxVal <= 0) maxVal = 1;
        var magnitude = Math.pow(10, Math.floor(Math.log10(maxVal)));
        var niceMax = Math.ceil(maxVal / magnitude) * magnitude;
        if (niceMax < maxVal) niceMax = maxVal;

        ctx.clearRect(0, 0, W, H);
        ctx.font = '11px Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';

        // Horizontal gridlines & Y labels
        var ticks = 4;
        for (var i = 0; i <= ticks; i++) {
            var yVal = (niceMax / ticks) * i;
            var yPos = padTop + chartH - (chartH * i) / ticks;

            ctx.strokeStyle = '#E2E8F0';
            ctx.lineWidth = 1;
            ctx.beginPath();
            ctx.moveTo(padLeft, yPos);
            ctx.lineTo(W - padRight, yPos);
            ctx.stroke();

            ctx.fillStyle = '#64748B';
            ctx.textAlign = 'right';
            ctx.textBaseline = 'middle';
            var labelText = options.isCurrency ? formatShortRp(yVal) : String(Math.round(yVal));
            ctx.fillText(labelText, padLeft - 8, yPos);
        }

        // Bars
        var n = labels.length;
        var slotW = chartW / n;
        var barW = Math.min(34, Math.max(8, slotW * 0.56));
        var labelStep = n > 14 ? Math.ceil(n / 10) : 1;

        for (var j = 0; j < n; j++) {
            var v = values[j];
            var barH = (v / niceMax) * chartH;
            var x = padLeft + j * slotW + (slotW - barW) / 2;
            var y = padTop + chartH - barH;

            ctx.fillStyle = options.color || '#2563EB';
            var r = Math.min(4, barW / 2, barH);
            ctx.beginPath();
            if (barH > 0) {
                ctx.moveTo(x, padTop + chartH);
                ctx.lineTo(x, y + r);
                ctx.quadraticCurveTo(x, y, x + r, y);
                ctx.lineTo(x + barW - r, y);
                ctx.quadraticCurveTo(x + barW, y, x + barW, y + r);
                ctx.lineTo(x + barW, padTop + chartH);
                ctx.closePath();
                ctx.fill();
            }

            if (j % labelStep === 0 || j === n - 1) {
                ctx.fillStyle = '#64748B';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'top';
                ctx.fillText(labels[j], x + barW / 2, padTop + chartH + 8);
            }
        }
    }

    function drawDonutChart(canvasId, items) {
        var canvas = document.getElementById(canvasId);
        if (!canvas || !items || items.length === 0) return;

        var total = items.reduce(function (sum, it) { return sum + (it.value || 0); }, 0);
        if (total <= 0) return;

        var setup = setupCanvas(canvas, 230);
        var ctx = setup.ctx;
        var W = setup.width;
        var H = setup.height;

        ctx.clearRect(0, 0, W, H);

        var isCompact = W < 320;
        var cx = isCompact ? W / 2 : Math.min(115, W * 0.34);
        var cy = isCompact ? 86 : H / 2;
        var outerR = isCompact ? 62 : 76;
        var innerR = outerR * 0.62;

        var startAngle = -Math.PI / 2;
        items.forEach(function (it) {
            if (!it.value) return;
            var sliceAngle = (it.value / total) * Math.PI * 2;
            ctx.beginPath();
            ctx.arc(cx, cy, outerR, startAngle, startAngle + sliceAngle);
            ctx.arc(cx, cy, innerR, startAngle + sliceAngle, startAngle, true);
            ctx.closePath();
            ctx.fillStyle = it.color;
            ctx.fill();
            startAngle += sliceAngle;
        });

        // Center total text
        ctx.fillStyle = '#0F172A';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.font = '700 20px Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
        ctx.fillText(String(total), cx, cy - 6);
        ctx.fillStyle = '#64748B';
        ctx.font = '500 11px Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
        ctx.fillText('Transaksi', cx, cy + 12);

        // Legend
        var legX = isCompact ? 16 : cx + outerR + 28;
        var legY = isCompact ? 168 : (H / 2) - ((items.length * 32) / 2) + 8;

        items.forEach(function (it, idx) {
            var y = legY + idx * (isCompact ? 20 : 32);
            var pct = Math.round((it.value / total) * 100);

            ctx.fillStyle = it.color;
            ctx.beginPath();
            ctx.arc(legX + 5, y + 5, 5, 0, Math.PI * 2);
            ctx.fill();

            ctx.fillStyle = '#0F172A';
            ctx.textAlign = 'left';
            ctx.textBaseline = 'middle';
            ctx.font = '500 12px Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
            ctx.fillText(it.label, legX + 18, y + 5);

            ctx.fillStyle = '#64748B';
            ctx.font = '600 12px Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
            ctx.fillText(it.value + ' (' + pct + '%)', legX + 112, y + 5);
        });
    }

    function renderAll() {
        drawBarChart('revenueChart', data.labels, data.revenue, {
            color: '#2563EB',
            isCurrency: true,
            height: 230
        });
        drawBarChart('countChart', data.labels, data.counts, {
            color: '#0D9488',
            isCurrency: false,
            height: 190
        });
        drawDonutChart('statusChart', data.status);
    }

    renderAll();

    var resizeTimer = null;
    window.addEventListener('resize', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(renderAll, 120);
    });
})();
