/* ==========================================================================
   Warung Taman Joni - Core UI helpers
   ========================================================================== */
(function () {
    'use strict';

    var iconPaths = {
        'check-circle': '<circle cx="12" cy="12" r="9.5"/><path d="m7.5 12.5 3 3 6-6.5"/>',
        'alert': '<circle cx="12" cy="12" r="9.5"/><path d="M12 7.5V13"/><path d="M12 16.5h.01"/>',
        'info': '<circle cx="12" cy="12" r="9.5"/><path d="M12 16.5V11"/><path d="M12 7.5h.01"/>',
        'x': '<path d="M18 6 6 18M6 6l12 12"/>',
        'trash': '<path d="M3.5 6.5h17"/><path d="M8 6.5V4.5a1.5 1.5 0 0 1 1.5-1.5h5A1.5 1.5 0 0 1 16 4.5v2"/><path d="M18.5 6.5 17.4 20a2 2 0 0 1-2 1.8H8.6a2 2 0 0 1-2-1.8L5.5 6.5"/>',
        'edit': '<path d="M12 20.5h9"/><path d="M16.6 3.9a2.1 2.1 0 0 1 3 3L7.3 19.2l-4 1 1-4z"/>',
        'plus': '<path d="M12 5v14M5 12h14"/>',
        'minus': '<path d="M5 12h14"/>',
        'search': '<circle cx="11" cy="11" r="7"/><path d="m20.5 20.5-4.1-4.1"/>',
        'printer': '<path d="M6.5 8V2.5h11V8"/><path d="M6.5 18H5a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-1.5"/><rect x="6.5" y="14" width="11" height="7.5" rx="1"/>',
        'download': '<path d="M21 15.5v3.5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-3.5"/><path d="m7.5 10.5 4.5 4.5 4.5-4.5"/><path d="M12 2.5V15"/>',
        'star': '<path d="m12 2.8 2.9 5.9 6.5.9-4.7 4.6 1.1 6.5-5.8-3.1-5.8 3.1 1.1-6.5L2.6 9.6l6.5-.9z"/>',
        'arrow-right': '<path d="M4 12h16"/><path d="m14.5 6.5 5.5 5.5-5.5 5.5"/>',
        'receipt': '<path d="M14 2.5H6a2 2 0 0 0-2 2v17l2.7-1.8L9.4 21l2.6-1.7L14.6 21l2.7-1.8 2.7 1.8v-17a2 2 0 0 0-2-2h-2z"/><path d="M14 2.5v5h5"/>',
        'cart': '<circle cx="9" cy="20.5" r="1.4"/><circle cx="18" cy="20.5" r="1.4"/><path d="M2 3h3l2.4 12.2a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 2-1.6L21.7 7H6"/>',
        'calendar': '<rect x="3" y="4.5" width="18" height="16.5" rx="2.5"/><path d="M16 2.5v4M8 2.5v4M3 9.5h18"/>',
        'image': '<rect x="3" y="3" width="18" height="18" rx="2.5"/><circle cx="8.5" cy="8.5" r="1.8"/><path d="m21 15-5-5L5 21"/>',
        'package': '<path d="m12 2.5 9 4.7v9.6l-9 4.7-9-4.7V7.2z"/><path d="m3.3 7.3 8.7 4.5 8.7-4.5"/><path d="M12 21.5v-9.7"/>'
    };

    function ico(name, size) {
        size = size || 18;
        var path = iconPaths[name] || iconPaths.info;
        return '<svg width="' + size + '" height="' + size + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + path + '</svg>';
    }

    function escapeHtml(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatNumber(value) {
        value = Number(value) || 0;
        return Math.round(value).toLocaleString('id-ID');
    }

    function formatRupiah(value) {
        return 'Rp' + formatNumber(value);
    }

    function formatRupiahShort(value) {
        value = Number(value) || 0;
        if (value >= 1000000000) {
            return 'Rp' + (value / 1000000000).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + 'M';
        }
        if (value >= 1000000) {
            return 'Rp' + (value / 1000000).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + 'jt';
        }
        if (value >= 1000) {
            return Math.round(value / 1000).toLocaleString('id-ID') + 'K';
        }
        return 'Rp' + formatNumber(value);
    }

    function formatDateTime(value, long) {
        if (!value) return '-';
        var parts = String(value).split(' ');
        var dateParts = (parts[0] || '').split('-');
        var time = (parts[1] || '').slice(0, 5);
        if (dateParts.length !== 3) return value;
        var months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        if (long) {
            return Number(dateParts[2]) + ' ' + months[Number(dateParts[1]) - 1] + ' ' + dateParts[0] + ' · ' + time;
        }
        return dateParts[2] + '/' + dateParts[1] + '/' + dateParts[0] + ' ' + time;
    }

    function dateOnly(value) {
        if (!value) return '-';
        var parts = String(value).split(' ')[0].split('-');
        if (parts.length !== 3) return value;
        return parts[2] + '/' + parts[1] + '/' + parts[0];
    }

    function todayISO() {
        var d = new Date();
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }

    function debounce(fn, wait) {
        var timer = null;
        return function () {
            var args = arguments;
            var ctx = this;
            clearTimeout(timer);
            timer = setTimeout(function () { fn.apply(ctx, args); }, wait || 250);
        };
    }

    function api(action, options) {
        options = options || {};
        var method = (options.method || (options.body ? 'POST' : 'GET')).toUpperCase();
        var url = 'api.php?action=' + encodeURIComponent(action);
        if (options.query) {
            Object.keys(options.query).forEach(function (key) {
                var value = options.query[key];
                if (value !== undefined && value !== null && value !== '') {
                    url += '&' + encodeURIComponent(key) + '=' + encodeURIComponent(value);
                }
            });
        }

        var fetchOpts = {
            method: method,
            credentials: 'same-origin',
            headers: { 'X-CSRF-Token': window.APP.csrf }
        };

        if (options.body instanceof FormData) {
            fetchOpts.body = options.body;
        } else if (options.body) {
            fetchOpts.headers['Content-Type'] = 'application/json';
            fetchOpts.body = JSON.stringify(options.body);
        }

        return fetch(url, fetchOpts).then(function (response) {
            return response.json().catch(function () {
                throw new Error('Respons server tidak valid.');
            }).then(function (payload) {
                if (response.status === 401) {
                    window.location.href = 'login.php';
                    throw new Error('Sesi login berakhir.');
                }
                if (!response.ok || !payload.ok) {
                    throw new Error(payload.message || 'Terjadi kesalahan pada server.');
                }
                return payload;
            });
        });
    }

    function toast(message, type, duration) {
        type = type || 'success';
        duration = duration || 3400;
        var stack = document.getElementById('toastStack');
        if (!stack) return;
        var icon = type === 'error' ? 'alert' : (type === 'info' ? 'info' : 'check-circle');
        var el = document.createElement('div');
        el.className = 'toast is-' + type;
        el.innerHTML = '<span class="toast-icon">' + ico(icon, 18) + '</span><span>' + escapeHtml(message) + '</span>';
        stack.appendChild(el);
        setTimeout(function () {
            el.classList.add('is-leaving');
            setTimeout(function () { el.remove(); }, 220);
        }, duration);
    }

    var modalMountHandler = null;
    var modalCloseHandler = null;

    function showModal(options) {
        options = options || {};
        var root = document.getElementById('modalRoot');
        if (!root) return null;
        var sizeClass = options.size ? ' modal-' + options.size : '';
        var footer = options.footer === false ? '' :
            '<div class="modal-foot">' + (options.footer || '<button type="button" class="btn btn-outline" data-modal-close>Batal</button>') + '</div>';

        root.innerHTML =
            '<div class="modal-card' + sizeClass + '" role="dialog" aria-modal="true" aria-labelledby="modalTitle">' +
                '<div class="modal-head">' +
                    '<div>' +
                        '<h2 class="modal-title" id="modalTitle">' + (options.title || '') + '</h2>' +
                        (options.subtitle ? '<p class="modal-sub">' + options.subtitle + '</p>' : '') +
                    '</div>' +
                    '<button type="button" class="icon-btn modal-close" data-modal-close aria-label="Tutup">' + ico('x', 19) + '</button>' +
                '</div>' +
                '<div class="modal-body">' + (options.body || '') + '</div>' +
                footer +
            '</div>';

        root.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        root.onclick = function (event) {
            if (event.target === root || event.target.closest('[data-modal-close]')) {
                closeModal();
            }
        };
        var dialog = root.querySelector('.modal-card');
        var focusTarget = dialog.querySelector('input:not([type="hidden"]), select, textarea, button.btn-primary');
        if (focusTarget) {
            setTimeout(function () { focusTarget.focus(); }, 40);
        }
        if (typeof options.onMount === 'function') {
            options.onMount(dialog);
        }
        modalMountHandler = options.onMount || null;
        modalCloseHandler = typeof options.onClose === 'function' ? options.onClose : null;
        return dialog;
    }

    function closeModal() {
        var root = document.getElementById('modalRoot');
        if (!root) return;
        var closeHandler = modalCloseHandler;
        root.classList.remove('is-open');
        root.innerHTML = '';
        document.body.style.overflow = '';
        modalMountHandler = null;
        modalCloseHandler = null;
        if (closeHandler) closeHandler();
    }

    function confirmDialog(options) {
        options = options || {};
        return new Promise(function (resolve) {
            var dialog = showModal({
                title: '',
                body:
                    '<div class="confirm-body">' +
                        '<div class="confirm-icon">' + ico('alert', 25) + '</div>' +
                        '<h3>' + escapeHtml(options.title || 'Konfirmasi') + '</h3>' +
                        '<p>' + escapeHtml(options.message || 'Apakah Anda yakin?') + '</p>' +
                    '</div>',
                footer:
                    '<button type="button" class="btn btn-outline" data-confirm-cancel>Batal</button>' +
                    '<button type="button" class="btn btn-primary" data-confirm-ok>' + escapeHtml(options.confirmText || 'Ya, lanjutkan') + '</button>',
                size: 'sm',
                onMount: function (card) {
                    card.querySelector('[data-confirm-ok]').addEventListener('click', function () {
                        closeModal();
                        resolve(true);
                    });
                    card.querySelector('[data-confirm-cancel]').addEventListener('click', function () {
                        closeModal();
                        resolve(false);
                    });
                }
            });
            if (dialog) {
                var root = document.getElementById('modalRoot');
                var previousOnClick = root.onclick;
                root.onclick = function (e) {
                    if (e.target === root) {
                        closeModal();
                        resolve(false);
                    } else {
                        previousOnClick(e);
                    }
                };
                root.addEventListener('click', function handler(e) {
                    if (e.target.closest('[data-modal-close]')) {
                        root.removeEventListener('click', handler);
                        resolve(false);
                    }
                });
            }
        });
    }

    function setButtonLoading(button, loading, loadingText) {
        if (!button) return;
        if (loading) {
            button.dataset.originalHtml = button.innerHTML;
            button.disabled = true;
            button.classList.add('is-loading');
            button.innerHTML = '<span class="spinner"></span><span>' + escapeHtml(loadingText || 'Memproses...') + '</span>';
        } else {
            button.disabled = false;
            button.classList.remove('is-loading');
            if (button.dataset.originalHtml) {
                button.innerHTML = button.dataset.originalHtml;
                delete button.dataset.originalHtml;
            }
        }
    }

    function initSidebar() {
        var toggle = document.getElementById('sidebarToggle');
        var backdrop = document.getElementById('sidebarBackdrop');
        var sidebar = document.getElementById('sidebar');
        if (!toggle) return;
        toggle.addEventListener('click', function () {
            document.body.classList.toggle('nav-open');
        });
        if (backdrop) {
            backdrop.addEventListener('click', function () {
                document.body.classList.remove('nav-open');
            });
        }
        if (sidebar) {
            sidebar.querySelectorAll('a.nav-link').forEach(function (link) {
                link.addEventListener('click', function () {
                    document.body.classList.remove('nav-open');
                });
            });
        }
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                document.body.classList.remove('nav-open');
            }
        });
    }

    function initClock() {
        var live = document.getElementById('liveClock');
        var pos = document.getElementById('posClock');
        if (!live && !pos) return;
        var months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        function tick() {
            var d = new Date();
            var hh = String(d.getHours()).padStart(2, '0');
            var mm = String(d.getMinutes()).padStart(2, '0');
            var ss = String(d.getSeconds()).padStart(2, '0');
            if (live) {
                live.textContent = d.getDate() + ' ' + months[d.getMonth()] + ' ' + d.getFullYear() + ', ' + hh + ':' + mm + ' WIB';
            }
            if (pos) {
                pos.textContent = hh + ':' + mm + ' WIB';
            }
            if (ss === '00') {
                /* keep ticking; no refresh needed */
            }
        }
        tick();
        setInterval(tick, 1000);
    }

    function initLogout() {
        document.querySelectorAll('[data-logout]').forEach(function (button) {
            button.addEventListener('click', function () {
                button.disabled = true;
                api('logout', { method: 'POST' }).then(function () {
                    window.location.href = 'login.php';
                }).catch(function (error) {
                    toast(error.message, 'error');
                    button.disabled = false;
                });
            });
        });
    }

    function niceMax(value) {
        if (!value || value <= 0) return 100000;
        var rawStep = value / 4;
        var exp = Math.pow(10, Math.floor(Math.log10(rawStep)));
        var fraction = rawStep / exp;
        var nice;
        if (fraction <= 1) nice = 1;
        else if (fraction <= 1.5) nice = 1.5;
        else if (fraction <= 2) nice = 2;
        else if (fraction <= 2.5) nice = 2.5;
        else if (fraction <= 3) nice = 3;
        else if (fraction <= 4) nice = 4;
        else if (fraction <= 5) nice = 5;
        else if (fraction <= 6) nice = 6;
        else if (fraction <= 8) nice = 8;
        else nice = 10;
        return nice * exp * 4;
    }

    var charts = [];

    function drawSalesChart(canvas, tooltip, labels, values, options) {
        if (!canvas) return;
        options = options || {};
        labels = labels || [];
        values = (values || []).map(function (v) { return Number(v) || 0; });

        function render() {
            var rect = canvas.parentElement.getBoundingClientRect();
            var width = Math.max(240, rect.width);
            var height = Math.max(160, rect.height);
            var dpr = window.devicePixelRatio || 1;
            canvas.width = Math.round(width * dpr);
            canvas.height = Math.round(height * dpr);
            canvas.style.width = width + 'px';
            canvas.style.height = height + 'px';
            var ctx = canvas.getContext('2d');
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            ctx.clearRect(0, 0, width, height);

            var pad = { top: 14, right: 14, bottom: 28, left: 50 };
            var plotW = width - pad.left - pad.right;
            var plotH = height - pad.top - pad.bottom;
            var count = Math.max(labels.length, 1);
            var maxValue = niceMax(Math.max.apply(null, values.concat([1])));
            var step = count > 1 ? plotW / (count - 1) : 0;

            function xAt(i) {
                return count === 1 ? pad.left + plotW / 2 : pad.left + step * i;
            }
            function yAt(v) {
                return pad.top + plotH - (v / maxValue) * plotH;
            }

            ctx.save();
            ctx.strokeStyle = '#ead9bd';
            ctx.lineWidth = 1;
            ctx.setLineDash([3, 4]);
            ctx.fillStyle = '#a58c76';
            ctx.font = '9.5px Poppins, sans-serif';
            ctx.textAlign = 'right';
            ctx.textBaseline = 'middle';
            for (var g = 0; g <= 4; g++) {
                var value = maxValue * (1 - g / 4);
                var y = pad.top + (plotH / 4) * g;
                ctx.beginPath();
                ctx.moveTo(pad.left, y);
                ctx.lineTo(width - pad.right, y);
                ctx.stroke();
                var label = value >= 1000000
                    ? (value / 1000000).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + 'jt'
                    : (value >= 1000 ? Math.round(value / 1000).toLocaleString('id-ID') + 'K' : Math.round(value).toLocaleString('id-ID'));
                if (value === 0) label = '0';
                ctx.fillText(label, pad.left - 9, y);
            }
            ctx.restore();

            if (!values.length) {
                ctx.fillStyle = '#a58c76';
                ctx.font = '11px Poppins, sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText('Belum ada data penjualan', width / 2, pad.top + plotH / 2);
                return;
            }

            var points = values.map(function (v, i) {
                return { x: xAt(i), y: yAt(v) };
            });

            // area
            var gradient = ctx.createLinearGradient(0, pad.top, 0, pad.top + plotH);
            gradient.addColorStop(0, 'rgba(124, 36, 41, 0.20)');
            gradient.addColorStop(0.65, 'rgba(124, 36, 41, 0.06)');
            gradient.addColorStop(1, 'rgba(124, 36, 41, 0)');
            ctx.beginPath();
            ctx.moveTo(points[0].x, pad.top + plotH);
            ctx.lineTo(points[0].x, points[0].y);
            for (var i = 1; i < points.length; i++) {
                var prev = points[i - 1];
                var curr = points[i];
                var midX = (prev.x + curr.x) / 2;
                var midY = (prev.y + curr.y) / 2;
                ctx.quadraticCurveTo(prev.x, prev.y, midX, midY);
                if (i === points.length - 1) {
                    ctx.quadraticCurveTo(curr.x, curr.y, curr.x, curr.y);
                }
            }
            ctx.lineTo(points[points.length - 1].x, pad.top + plotH);
            ctx.closePath();
            ctx.fillStyle = gradient;
            ctx.fill();

            // line
            ctx.beginPath();
            ctx.moveTo(points[0].x, points[0].y);
            for (var j = 1; j < points.length; j++) {
                var p0 = points[j - 1];
                var p1 = points[j];
                var mx = (p0.x + p1.x) / 2;
                var my = (p0.y + p1.y) / 2;
                ctx.quadraticCurveTo(p0.x, p0.y, mx, my);
                if (j === points.length - 1) {
                    ctx.quadraticCurveTo(p1.x, p1.y, p1.x, p1.y);
                }
            }
            ctx.strokeStyle = '#7c2429';
            ctx.lineWidth = 2.2;
            ctx.lineJoin = 'round';
            ctx.lineCap = 'round';
            ctx.stroke();

            // points
            points.forEach(function (point, index) {
                ctx.beginPath();
                ctx.arc(point.x, point.y, 3.1, 0, Math.PI * 2);
                ctx.fillStyle = '#fffaf1';
                ctx.fill();
                ctx.strokeStyle = '#7c2429';
                ctx.lineWidth = 1.7;
                ctx.stroke();
            });

            // x labels
            ctx.fillStyle = '#a58c76';
            ctx.font = '9.5px Poppins, sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'top';
            var labelEvery = Math.ceil(count / Math.max(1, Math.floor(plotW / 52)));
            labels.forEach(function (label, index) {
                if (index % labelEvery !== 0 && index !== labels.length - 1) return;
                ctx.fillText(label, points[index] ? points[index].x : xAt(index), pad.top + plotH + 9);
            });

            canvas._chartMeta = {
                points: points,
                labels: labels,
                dates: options.dates || [],
                values: values,
                counts: options.counts || []
            };
        }

        render();
        var existing = charts.find(function (c) { return c.canvas === canvas; });
        if (!existing) {
            charts.push({ canvas: canvas, render: render });
        } else {
            existing.render = render;
        }

        if (tooltip) {
            canvas.onmousemove = function (event) {
                var meta = canvas._chartMeta;
                if (!meta) return;
                var rect = canvas.getBoundingClientRect();
                var x = event.clientX - rect.left;
                var nearest = 0;
                var best = Infinity;
                meta.points.forEach(function (point, index) {
                    var distance = Math.abs(point.x - x);
                    if (distance < best) {
                        best = distance;
                        nearest = index;
                    }
                });
                var point = meta.points[nearest];
                if (!point) return;
                var dateLabel = meta.dates[nearest] ? dateOnly(meta.dates[nearest]) : '';
                var count = meta.counts[nearest] ? meta.counts[nearest] + ' transaksi' : '';
                tooltip.innerHTML = '<strong>Rp' + formatNumber(meta.values[nearest]) + '</strong><span>' + escapeHtml(meta.labels[nearest]) + (dateLabel ? ' · ' + escapeHtml(dateLabel) : '') + (count ? ' · ' + escapeHtml(count) : '') + '</span>';
                tooltip.style.left = Math.min(Math.max(point.x, 55), rect.width - 55) + 'px';
                tooltip.style.top = Math.max(point.y, 38) + 'px';
                tooltip.classList.add('is-visible');
            };
            canvas.onmouseleave = function () {
                tooltip.classList.remove('is-visible');
            };
        }
    }

    window.addEventListener('resize', debounce(function () {
        charts.forEach(function (chart) {
            if (chart.canvas && chart.canvas.isConnected) {
                chart.render();
            }
        });
    }, 120));

    function openReceipt(data, options) {
        options = options || {};
        var tx = data.transaction;
        var store = data.store || {};
        var logo = store.logo || 'assets/img/logo-mark-chef-maroon.png';
        var itemsHtml = data.items.map(function (item) {
            return '<div class="receipt-item">' +
                '<span class="receipt-item-name">' + escapeHtml(item.product_name) + '<span class="receipt-item-qty">× ' + item.qty + '</span>' +
                    (item.note ? '<span class="receipt-item-note">Catatan: ' + escapeHtml(item.note) + '</span>' : '') +
                '</span>' +
                '<span class="receipt-item-total">Rp' + formatNumber(item.subtotal) + '</span>' +
            '</div>';
        }).join('');

        var body =
            (options.success ? '<div class="payment-success">' +
                '<span class="payment-success-icon">' + ico('check-circle', 20) + '</span>' +
                '<div><strong>Transaksi berhasil!</strong><small>Pembayaran telah diterima dan transaksi tersimpan.</small></div>' +
            '</div>' : '') +
            '<div class="receipt-paper" id="receiptPaper">' +
                '<div class="receipt-brand">' +
                    '<img src="' + escapeHtml(logo) + '" alt="Logo">' +
                    '<div class="receipt-store-name">' + escapeHtml(store.name || 'Warung Taman Joni') + '</div>' +
                '</div>' +
                '<div class="receipt-meta">' +
                    '<div class="receipt-meta-row"><span>No. Transaksi</span><strong>' + escapeHtml(tx.invoice) + '</strong></div>' +
                    '<div class="receipt-meta-row"><span>Tanggal</span><strong>' + formatDateTime(tx.created_at, true) + '</strong></div>' +
                    '<div class="receipt-meta-row"><span>Kasir</span><strong>' + escapeHtml(data.cashier || 'Kasir') + '</strong></div>' +
                    '<div class="receipt-meta-row"><span>Metode</span><strong>' + escapeHtml(tx.method) + '</strong></div>' +
                '</div>' +
                '<div class="receipt-items">' + itemsHtml + '</div>' +
                '<div class="receipt-totals">' +
                    '<div class="receipt-total-row"><span>Subtotal</span><span>Rp' + formatNumber(tx.subtotal) + '</span></div>' +
                    '<div class="receipt-total-row"><span>Pajak (' + (Number(data.tax_percent) || 0) + '%)</span><span>Rp' + formatNumber(tx.tax) + '</span></div>' +
                    '<div class="receipt-total-row grand"><span>Total</span><span>Rp' + formatNumber(tx.total) + '</span></div>' +
                    '<div class="receipt-total-row"><span>Dibayar</span><span>Rp' + formatNumber(tx.paid) + '</span></div>' +
                    '<div class="receipt-total-row"><span>Kembalian</span><span>Rp' + formatNumber(tx.change_amount) + '</span></div>' +
                '</div>' +
                '<div class="receipt-foot">' + escapeHtml(store.receipt_footer || 'Terima kasih telah berkunjung!') + '</div>' +
            '</div>';

        var closeLabel = options.closeLabel || 'Selesai';
        var footer =
            '<button type="button" class="btn btn-outline" data-receipt-print>' + ico('printer', 17) + ' Cetak Struk</button>' +
            '<button type="button" class="btn btn-primary" data-receipt-close>' + ico('check', 17) + ' ' + escapeHtml(closeLabel) + '</button>';

        var card = showModal({
            title: options.title || 'Struk Pembayaran',
            subtitle: options.subtitle || ('Transaksi ' + escapeHtml(tx.invoice)),
            body: body,
            footer: footer,
            size: 'sm',
            onClose: options.onClose,
            onMount: function (element) {
                var printBtn = element.querySelector('[data-receipt-print]');
                if (printBtn) {
                    printBtn.addEventListener('click', function () {
                        window.open('print_receipt.php?id=' + encodeURIComponent(tx.id) + '&print=1', '_blank', 'width=420,height=680');
                    });
                }
                var closeBtn = element.querySelector('[data-receipt-close]');
                if (closeBtn) {
                    closeBtn.addEventListener('click', function () {
                        closeModal();
                    });
                }
            }
        });

        return card;
    }

    function openOrderTicket(data, options) {
        options = options || {};
        var tx = data.transaction;
        var store = data.store || {};
        var totalQty = 0;
        var itemsHtml = data.items.map(function (item) {
            totalQty += Number(item.qty) || 0;
            return '<div class="order-item">' +
                '<span class="order-item-info">' +
                    '<span class="order-item-name">' + escapeHtml(item.product_name) + '</span>' +
                    (item.note ? '<span class="order-item-note">Catatan: ' + escapeHtml(item.note) + '</span>' : '') +
                '</span>' +
                '<span class="order-qty">' + (Number(item.qty) || 0) + '×</span>' +
            '</div>';
        }).join('');

        var body =
            '<div class="order-paper" id="orderPaper">' +
                '<div class="order-head">' +
                    '<span class="order-kicker">New Order</span>' +
                    '<div class="order-store">' + escapeHtml(store.name || 'Warung Taman Joni') + '</div>' +
                    '<div class="order-invoice">' + escapeHtml(tx.invoice) + '</div>' +
                '</div>' +
                '<div class="order-meta">' +
                    '<span>' + escapeHtml(formatDateTime(tx.created_at, true)) + '</span>' +
                    '<span>Kasir: ' + escapeHtml(data.cashier || 'Kasir') + '</span>' +
                '</div>' +
                '<div class="order-items">' + itemsHtml + '</div>' +
                '<div class="order-summary"><span>Total item</span><strong>' + totalQty + ' porsi</strong></div>' +
            '</div>';

        var footer =
            '<button type="button" class="btn btn-outline" data-order-skip>Tidak Perlu</button>' +
            '<button type="button" class="btn btn-primary" data-order-print>' + ico('printer', 17) + ' Cetak Pesanan</button>';

        var card = showModal({
            title: options.title || 'Pesanan Baru',
            body: body,
            footer: footer,
            size: 'sm',
            onClose: options.onClose,
            onMount: function (element) {
                var printBtn = element.querySelector('[data-order-print]');
                if (printBtn) {
                    printBtn.addEventListener('click', function () {
                        var win = window.open('print_order.php?id=' + encodeURIComponent(tx.id) + '&print=1', '_blank', 'width=420,height=680');
                        if (!win) {
                            toast('Jendela cetak diblokir. Izinkan pop-up lalu coba lagi.', 'error');
                            return;
                        }
                        closeModal();
                    });
                }
                var skipBtn = element.querySelector('[data-order-skip]');
                if (skipBtn) {
                    skipBtn.addEventListener('click', function () {
                        closeModal();
                    });
                }
            }
        });

        return card;
    }

    document.addEventListener('DOMContentLoaded', function () {
        initSidebar();
        initClock();
        initLogout();
    });

    window.WTJ = {
        ico: ico,
        escapeHtml: escapeHtml,
        formatNumber: formatNumber,
        formatRupiah: formatRupiah,
        formatRupiahShort: formatRupiahShort,
        formatDateTime: formatDateTime,
        dateOnly: dateOnly,
        todayISO: todayISO,
        debounce: debounce,
        api: api,
        toast: toast,
        showModal: showModal,
        closeModal: closeModal,
        confirmDialog: confirmDialog,
        setButtonLoading: setButtonLoading,
        drawSalesChart: drawSalesChart,
        openReceipt: openReceipt,
        openOrderTicket: openOrderTicket
    };
})();
