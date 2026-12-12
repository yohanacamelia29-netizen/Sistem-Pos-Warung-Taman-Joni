/* Transaksi Kasir */
(function () {
    'use strict';
    var W = window.WTJ;
    var grid = document.getElementById('productGrid');
    if (!grid) return;

    var state = {
        products: [],
        categories: [],
        cart: {},
        menuType: 'makanan',
        category: null,
        search: '',
        method: 'Tunai',
        taxPercent: Number(window.APP.settings.tax_percent) || 0,
        trackStock: !!window.APP.settings.track_stock,
        submitting: false
    };

    var searchInput = document.getElementById('productSearch');
    var typeTabs = document.getElementById('menuTypeTabs');
    var breadcrumb = document.getElementById('menuBreadcrumb');
    var cartItems = document.getElementById('cartItems');
    var cartEmpty = document.getElementById('cartEmpty');
    var clearBtn = document.getElementById('clearCartBtn');
    var subtotalEl = document.getElementById('cartSubtotal');
    var taxEl = document.getElementById('cartTax');
    var totalEl = document.getElementById('cartTotal');
    var changeEl = document.getElementById('cartChange');
    var paidInput = document.getElementById('paidInput');
    var processBtn = document.getElementById('processPaymentBtn');
    var methodsWrap = document.getElementById('paymentMethods');
    var quickCash = document.getElementById('quickCash');
    var taxLabel = document.getElementById('taxPercentLabel');
    var methodBadge = document.getElementById('paymentMethodBadge');

    var taxFormatted = (Number(state.taxPercent) % 1 === 0) ? String(Number(state.taxPercent)) : String(state.taxPercent).replace('.', ',');
    if (taxLabel) taxLabel.textContent = taxFormatted + '%';

    function syncMethodBadge() {
        if (methodBadge) methodBadge.textContent = state.method;
    }

    function loadProducts() {
        W.api('products', { query: { active: 1, all: 1 } }).then(function (payload) {
            var data = payload.data;
            state.products = data.items || [];
            state.categories = data.categories || [];

            if (!categoryById(state.category)) {
                state.category = null;
            }

            renderNavigation();
            renderProducts();
            reconcileCart();
        }).catch(function (error) {
            W.toast(error.message, 'error');
            grid.innerHTML = '<div class="product-empty">' + W.ico('alert', 30) + '<p>Gagal memuat menu</p><small>' + W.escapeHtml(error.message) + '</small></div>';
        });
    }

    function categoryById(id) {
        if (id === null || id === undefined) return null;
        return state.categories.find(function (category) {
            return String(category.id) === String(id);
        }) || null;
    }

    function currentCategory() {
        return categoryById(state.category);
    }

    function categoriesForType() {
        return state.categories.filter(function (category) {
            return category.menu_type === state.menuType;
        });
    }

    function clearSearch() {
        if (searchInput.value !== '') searchInput.value = '';
        state.search = '';
    }

    var categoryIconPaths = {
        rice: '<path d="M4 12h16a8 8 0 0 1-16 0z"/><path d="M8 8c0-2 1.5-3.5 4-3.5S16 6 16 8"/><path d="M5 20h14"/>',
        noodle: '<path d="M4 10h16"/><path d="M6 10c0 5 2 8 6 8s6-3 6-8"/><path d="M8 4 7 8M12 3v5M16 4l1 4"/>',
        vegetable: '<path d="M20 4C12 4 6 7 6 13a6 6 0 0 0 6 6c6 0 8-8 8-15z"/><path d="M4 21c3-6 7-9 12-11"/>',
        egg: '<ellipse cx="12" cy="13" rx="7" ry="8"/><circle cx="12" cy="12" r="3"/>',
        chicken: '<path d="M15 3a6 6 0 0 1 6 6c0 3-2 5-5 5l-4 4a3 3 0 0 1-4 2 3 3 0 0 1-2-4l4-4c0-3 2-5 5-5z"/><path d="M6 18l-2 2"/>',
        meat: '<path d="M5 13c0-5 3-9 8-9 4 0 7 3 7 7 0 5-3 8-8 8-4 0-7-2-7-6z"/><circle cx="10" cy="11" r="1.5"/>',
        squid: '<path d="M8 4h8l-1 8a4 4 0 0 1-8 0z"/><path d="M9 15v5M12 15v6M15 15v5"/><path d="M7 8 4 6M17 8l3-2"/>',
        shrimp: '<path d="M7 8c4-4 9-3 12 1 3 4 2 9-2 11-3 2-7 0-7-3 0-2 2-4 4-3"/><path d="M7 8 4 6M7 8l-3 3"/><path d="M17 11h.01"/>',
        fish: '<path d="M3 12c3-5 7-6 10-4 2 1 4 2 6 2 2 0 3-1 3-1s0 3-2 4c-2 1-4 0-6 1-3 2-7 1-11-2z"/><circle cx="7" cy="10" r="1"/>',
        tea: '<path d="M18 8h1a3 3 0 0 1 0 6h-1"/><path d="M3 8h15v5a6 6 0 0 1-6 6H9a6 6 0 0 1-6-6z"/><path d="M7 2.5v2.5M11 2.5v2.5M15 2.5v2.5"/>',
        orange: '<circle cx="12" cy="13" r="7"/><path d="M12 6c0-2 1-3 3-3"/><path d="M12 6c0-2-1-3-3-3"/>',
        coffee: '<path d="M18 8h1a3 3 0 0 1 0 6h-1"/><path d="M3 8h15v5a6 6 0 0 1-6 6H9a6 6 0 0 1-6-6z"/><path d="M7 2.5v2.5M11 2.5v2.5M15 2.5v2.5"/>',
        water: '<path d="M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11z"/>',
        beer: '<path d="M9 3h6v5H9z"/><path d="M7 8h10l-1 13H8z"/><path d="M10 12h4M10 16h4"/>',
        default: '<path d="M20.6 13.4 12.4 21.6a2 2 0 0 1-2.8 0L2.4 14.4a2 2 0 0 1-.6-1.4V4a2 2 0 0 1 2-2h9a2 2 0 0 1 1.4.6l6.4 6.4a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.4"/>'
    };

    function categoryIcon(name) {
        var key = String(name || '').toLowerCase();
        var type = 'default';
        if (key.indexOf('nasi') !== -1) type = 'rice';
        else if (key.indexOf('mie') !== -1 || key.indexOf('kwetiau') !== -1) type = 'noodle';
        else if (key.indexOf('sayur') !== -1 || key.indexOf('capcay') !== -1) type = 'vegetable';
        else if (key.indexOf('telur') !== -1 || key.indexOf('tahu') !== -1) type = 'egg';
        else if (key.indexOf('ayam') !== -1) type = 'chicken';
        else if (key.indexOf('babi') !== -1) type = 'meat';
        else if (key.indexOf('cumi') !== -1) type = 'squid';
        else if (key.indexOf('udang') !== -1) type = 'shrimp';
        else if (key.indexOf('ikan') !== -1) type = 'fish';
        else if (key.indexOf('teh') !== -1) type = 'tea';
        else if (key.indexOf('jeruk') !== -1) type = 'orange';
        else if (key.indexOf('kopi') !== -1) type = 'coffee';
        else if (key.indexOf('mineral') !== -1 || key.indexOf('air') !== -1) type = 'water';
        else if (key.indexOf('alkohol') !== -1 || key.indexOf('beer') !== -1) type = 'beer';
        else if (key.indexOf('minum') !== -1) type = 'tea';
        return '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + categoryIconPaths[type] + '</svg>';
    }

    function renderNavigation() {
        if (!typeTabs) return;
        typeTabs.querySelectorAll('[data-menu-type]').forEach(function (button) {
            var active = button.dataset.menuType === state.menuType;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        renderBreadcrumb();
    }

    function renderBreadcrumb() {
        if (!breadcrumb) return;
        var typeLabel = state.menuType === 'minuman' ? 'Minuman' : 'Makanan';
        var category = currentCategory();
        var html = '';
        var visible = false;

        if (state.search.trim() !== '') {
            visible = true;
            html = '<span class="menu-crumb-current">' + W.ico('search', 13) + ' Hasil pencarian &ldquo;' + W.escapeHtml(state.search.trim()) + '&rdquo;</span>' +
                '<button type="button" class="menu-crumb-clear" data-crumb-action="clear-search">Hapus pencarian</button>';
        } else if (category) {
            visible = true;
            html = '<button type="button" class="menu-crumb" data-crumb-action="type">' + W.escapeHtml(typeLabel) + '</button>' +
                '<span class="menu-crumb-sep" aria-hidden="true">&rsaquo;</span>' +
                '<span class="menu-crumb-current">' + W.escapeHtml(category.name) + '</span>';
        }

        breadcrumb.hidden = !visible;
        breadcrumb.innerHTML = html;
    }

    function productsForView() {
        var query = state.search.trim().toLowerCase();
        if (query) {
            return state.products.filter(function (product) {
                return (product.name + ' ' + (product.category_name || '') + ' ' + (product.subcategory || '')).toLowerCase().indexOf(query) !== -1;
            });
        }
        var category = currentCategory();
        if (!category) return [];
        return state.products.filter(function (product) {
            return String(product.category_id) === String(category.id);
        });
    }

    function renderProducts() {
        renderNavigation();
        grid.classList.remove('is-subcategories');

        if (!state.search.trim() && !currentCategory()) {
            renderCategories();
            return;
        }

        var items = productsForView();
        if (!items.length) {
            grid.innerHTML = '<div class="product-empty">' + W.ico('search', 30) +
                '<p>Menu tidak ditemukan</p><small>Coba kata kunci atau pilihan kategori lain.</small></div>';
            return;
        }
        var tones = ['pink', 'peach', 'yellow', 'sage'];
        grid.innerHTML = items.map(function (product, index) {
            var soldOut = state.trackStock && Number(product.stock) <= 0;
            var cartQty = state.cart[product.id] ? state.cart[product.id].qty : 0;
            var reachedStock = state.trackStock && cartQty >= Number(product.stock);
            var disabled = soldOut || reachedStock;
            var tone = tones[index % tones.length];
            var stockText = '';
            if (state.trackStock) {
                var lowStock = Number(product.stock) <= 10;
                stockText = '<span class="product-stock' + (lowStock ? ' is-low' : '') + (reachedStock ? ' is-limit' : '') + '">Stok ' + W.formatNumber(product.stock) + '</span>';
            }
            var ariaLabel = 'Tambah ' + product.name + ', ' + W.formatRupiah(product.price) + ', ke keranjang';
            return '<button type="button" class="product-card tone-' + tone + (disabled ? ' is-soldout' : '') + '" data-product-id="' + product.id + '" data-name="' + W.escapeHtml(product.name) + '" aria-label="' + W.escapeHtml(ariaLabel) + '"' + (disabled ? ' aria-disabled="true"' : '') + '>' +
                '<span class="product-accent" aria-hidden="true"></span>' +
                '<span class="product-card-head">' +
                    '<span class="product-category">' + W.escapeHtml(product.category_name || 'Menu') + '</span>' +
                    '<span class="product-add" aria-hidden="true">' + W.ico('plus', 15) + '</span>' +
                '</span>' +
                '<span class="product-info">' +
                    '<span class="product-name">' + W.escapeHtml(product.name) + '</span>' +
                    '<span class="product-price">' + W.formatRupiah(product.price) + '</span>' +
                '</span>' +
                '<span class="product-card-foot">' + stockText + '</span>' +
                (soldOut ? '<span class="product-soldout">Stok habis</span>' : '') +
            '</button>';
        }).join('');
    }

    function renderCategories() {
        var categories = categoriesForType();
        if (!categories.length) {
            grid.innerHTML = '<div class="product-empty">' + W.ico('info', 30) +
                '<p>Belum ada kategori</p><small>Tambahkan kategori melalui Kelola Menu.</small></div>';
            return;
        }
        var tones = ['pink', 'peach', 'yellow', 'sage'];
        grid.classList.add('is-subcategories');
        grid.innerHTML = categories.map(function (category, index) {
            var count = state.products.filter(function (product) {
                return String(product.category_id) === String(category.id);
            }).length;
            var tone = tones[index % tones.length];
            return '<button type="button" class="subcategory-card category-card tone-' + tone + '" data-category-card="' + category.id + '">' +
                '<span class="subcategory-icon" aria-hidden="true">' + categoryIcon(category.name) + '</span>' +
                '<span class="subcategory-body">' +
                    '<span class="subcategory-name">' + W.escapeHtml(category.name) + '</span>' +
                    '<span class="subcategory-count">' + W.formatNumber(count) + ' menu</span>' +
                '</span>' +
                '<span class="subcategory-arrow" aria-hidden="true">' + W.ico('arrow-right', 16) + '</span>' +
            '</button>';
        }).join('');
    }

    function getProduct(id) {
        return state.products.find(function (p) { return String(p.id) === String(id); });
    }

    function addToCart(id) {
        var product = getProduct(id);
        if (!product) return;
        var existing = state.cart[id];
        var currentQty = existing ? existing.qty : 0;
        if (state.trackStock && currentQty >= Number(product.stock)) {
            W.toast('Stok ' + product.name + ' hanya tersisa ' + product.stock + '.', 'error');
            return;
        }
        state.cart[id] = { product: product, qty: currentQty + 1, note: existing ? (existing.note || '') : '' };
        updateCart();
        renderProducts();
    }

    function changeQty(id, delta) {
        var item = state.cart[id];
        if (!item) return;
        var product = getProduct(id) || item.product;
        var nextQty = item.qty + delta;
        if (nextQty <= 0) {
            delete state.cart[id];
        } else {
            if (state.trackStock && nextQty > Number(product.stock)) {
                W.toast('Stok ' + product.name + ' hanya tersisa ' + product.stock + '.', 'error');
                return;
            }
            item.qty = nextQty;
        }
        updateCart();
        renderProducts();
    }

    function removeFromCart(id) {
        delete state.cart[id];
        updateCart();
        renderProducts();
    }

    function openItemNote(id) {
        var item = state.cart[id];
        if (!item) return;
        var currentNote = item.note || '';

        W.showModal({
            title: 'Catatan Pesanan',
            subtitle: W.escapeHtml(item.product.name),
            size: 'sm',
            body:
                '<div class="form-field">' +
                    '<label for="itemNoteInput">Catatan untuk dapur / karyawan</label>' +
                    '<textarea id="itemNoteInput" rows="3" maxlength="120" placeholder="Contoh: pedas, tanpa bawang, es sedikit...">' + W.escapeHtml(currentNote) + '</textarea>' +
                    '<div class="note-hint">Catatan ini akan muncul di struk pembayaran dan New Order.</div>' +
                '</div>',
            footer:
                '<button type="button" class="btn btn-outline" data-modal-close>Batal</button>' +
                '<button type="button" class="btn btn-primary" data-note-save>' + W.ico('check', 17) + ' Simpan Catatan</button>',
            onMount: function (element) {
                var input = element.querySelector('#itemNoteInput');
                var saveBtn = element.querySelector('[data-note-save]');
                if (input) {
                    setTimeout(function () {
                        input.focus();
                        input.select();
                    }, 40);
                }
                if (saveBtn) {
                    saveBtn.addEventListener('click', function () {
                        var note = input ? input.value.replace(/\s+/g, ' ').trim() : '';
                        if (note) {
                            item.note = note;
                        } else {
                            delete item.note;
                        }
                        W.closeModal();
                        updateCart();
                        W.toast(note ? 'Catatan pesanan disimpan.' : 'Catatan pesanan dihapus.', note ? 'success' : 'info');
                    });
                }
            }
        });
    }

    function cartTotals() {
        var subtotal = 0;
        Object.keys(state.cart).forEach(function (id) {
            var item = state.cart[id];
            subtotal += Number(item.product.price) * item.qty;
        });
        var tax = Math.round(subtotal * state.taxPercent / 100);
        return { subtotal: subtotal, tax: tax, total: subtotal + tax };
    }

    function renderCart() {
        var ids = Object.keys(state.cart);
        var hasItems = ids.length > 0;
        cartEmpty.hidden = hasItems;
        clearBtn.disabled = !hasItems;

        cartItems.innerHTML = ids.map(function (id) {
            var item = state.cart[id];
            var p = item.product;
            return '<div class="cart-item" data-cart-id="' + p.id + '">' +
                '<div class="cart-item-info">' +
                    '<div class="cart-item-name">' + W.escapeHtml(p.name) + '</div>' +
                    '<div class="cart-item-price">' + W.formatRupiah(p.price) + '</div>' +
                    (item.note ? '<div class="cart-item-note" title="' + W.escapeHtml(item.note) + '">Catatan: ' + W.escapeHtml(item.note) + '</div>' : '') +
                '</div>' +
                '<div class="qty-stepper">' +
                    '<button type="button" class="qty-btn" data-qty-action="dec" aria-label="Kurangi jumlah">' + W.ico('minus', 12) + '</button>' +
                    '<span class="qty-value">' + item.qty + '</span>' +
                    '<button type="button" class="qty-btn" data-qty-action="inc" aria-label="Tambah jumlah">' + W.ico('plus', 12) + '</button>' +
                '</div>' +
                '<button type="button" class="cart-note' + (item.note ? ' has-note' : '') + '" data-note-action="edit" aria-label="Catatan item" title="' + (item.note ? 'Ubah catatan' : 'Tambah catatan') + '">' + W.ico('edit', 14) + '</button>' +
                '<button type="button" class="cart-remove" data-qty-action="remove" aria-label="Hapus item">' + W.ico('trash', 14) + '</button>' +
            '</div>';
        }).join('');
    }

    function updateTotals() {
        updateCart();
    }

    function parsePaid() {
        var digits = paidInput.value.replace(/[^0-9]/g, '');
        return digits ? parseInt(digits, 10) : 0;
    }

    function updateCart() {
        renderCart();
        var ids = Object.keys(state.cart);
        var totals = cartTotals();

        subtotalEl.textContent = W.formatRupiah(totals.subtotal);
        taxEl.textContent = W.formatRupiah(totals.tax);
        totalEl.textContent = W.formatRupiah(totals.total);

        if (!ids.length) {
            paidInput.value = '';
            paidInput.disabled = state.method !== 'Tunai';
            processBtn.disabled = true;
        }
        var paid = parsePaid();
        if (state.method !== 'Tunai' && totals.total > 0) {
            paidInput.value = W.formatNumber(totals.total);
            paid = totals.total;
        }
        var change = Math.max(0, paid - totals.total);
        changeEl.textContent = W.formatRupiah(change);
        processBtn.disabled = !(totals.total > 0 && paid >= totals.total) || state.submitting;
        paidInput.disabled = state.method !== 'Tunai' || !ids.length;
        quickCash.style.display = state.method === 'Tunai' && ids.length ? 'flex' : 'none';
    }

    function reconcileCart() {
        Object.keys(state.cart).forEach(function (id) {
            var product = getProduct(id);
            if (!product) {
                delete state.cart[id];
                return;
            }
            state.cart[id].product = product;
            if (state.trackStock && state.cart[id].qty > Number(product.stock)) {
                state.cart[id].qty = Math.max(1, Number(product.stock));
            }
        });
        renderProducts();
        updateCart();
    }

    function resetPayment() {
        state.cart = {};
        state.method = 'Tunai';
        paidInput.value = '';
        paidInput.disabled = true;
        document.querySelectorAll('.method-btn').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.dataset.method === 'Tunai');
        });
        syncMethodBadge();
        updateCart();
    }

    // Events
    grid.addEventListener('click', function (event) {
        var categoryCard = event.target.closest('[data-category-card]');
        if (categoryCard) {
            clearSearch();
            state.category = categoryCard.dataset.categoryCard;
            renderProducts();
            return;
        }

        var card = event.target.closest('[data-product-id]');
        if (!card) return;
        if (card.getAttribute('aria-disabled') === 'true') {
            var name = card.dataset.name || 'Menu';
            W.toast('Stok ' + name + ' tidak mencukupi.', 'error');
            return;
        }
        addToCart(card.dataset.productId);
    });

    typeTabs.addEventListener('click', function (event) {
        var button = event.target.closest('[data-menu-type]');
        if (!button) return;
        clearSearch();
        state.menuType = button.dataset.menuType;
        state.category = null;
        renderProducts();
    });

    breadcrumb.addEventListener('click', function (event) {
        var button = event.target.closest('[data-crumb-action]');
        if (!button) return;
        var action = button.dataset.crumbAction;
        if (action === 'clear-search') {
            clearSearch();
        } else if (action === 'type') {
            state.category = null;
        }
        renderProducts();
    });

    searchInput.addEventListener('input', W.debounce(function () {
        state.search = searchInput.value;
        renderProducts();
    }, 180));

    cartItems.addEventListener('click', function (event) {
        var row = event.target.closest('[data-cart-id]');
        if (!row) return;
        var id = row.dataset.cartId;

        if (event.target.closest('[data-note-action]')) {
            openItemNote(id);
            return;
        }

        var button = event.target.closest('[data-qty-action]');
        if (!button) return;
        var action = button.dataset.qtyAction;
        if (action === 'inc') changeQty(id, 1);
        else if (action === 'dec') changeQty(id, -1);
        else if (action === 'remove') removeFromCart(id);
    });

    clearBtn.addEventListener('click', function () {
        if (!Object.keys(state.cart).length) return;
        W.confirmDialog({
            title: 'Kosongkan keranjang?',
            message: 'Semua pesanan yang sudah dipilih akan dihapus dari keranjang.',
            confirmText: 'Ya, kosongkan'
        }).then(function (confirmed) {
            if (confirmed) {
                state.cart = {};
                paidInput.value = '';
                updateCart();
                renderProducts();
                W.toast('Keranjang dikosongkan.', 'info');
            }
        });
    });

    methodsWrap.addEventListener('click', function (event) {
        var button = event.target.closest('[data-method]');
        if (!button) return;
        state.method = button.dataset.method;
        methodsWrap.querySelectorAll('.method-btn').forEach(function (btn) {
            btn.classList.toggle('is-active', btn === button);
        });
        if (state.method !== 'Tunai') {
            paidInput.value = W.formatNumber(cartTotals().total);
            paidInput.disabled = true;
        } else {
            paidInput.disabled = false;
            paidInput.value = '';
        }
        syncMethodBadge();
        updateCart();
    });

    paidInput.addEventListener('input', function () {
        var digits = paidInput.value.replace(/[^0-9]/g, '');
        if (digits) {
            var formatted = parseInt(digits, 10).toLocaleString('id-ID');
            paidInput.value = formatted;
        } else {
            paidInput.value = '';
        }
        updateTotals();
    });

    quickCash.addEventListener('click', function (event) {
        var button = event.target.closest('[data-cash]');
        if (!button) return;
        var totals = cartTotals();
        var amount = button.dataset.cash === 'exact' ? totals.total : parseInt(button.dataset.cash, 10);
        paidInput.value = W.formatNumber(amount);
        updateTotals();
    });

    processBtn.addEventListener('click', function () {
        if (state.submitting) return;
        var totals = cartTotals();
        if (totals.total <= 0) return;
        var paid = parsePaid();
        if (paid < totals.total) {
            W.toast('Jumlah pembayaran kurang ' + W.formatRupiah(totals.total - paid) + '.', 'error');
            return;
        }
        var items = Object.keys(state.cart).map(function (id) {
            return { id: Number(id), qty: state.cart[id].qty, note: state.cart[id].note || '' };
        });

        state.submitting = true;
        processBtn.disabled = true;
        W.setButtonLoading(processBtn, true, 'Memproses pembayaran...');

        W.api('transaction_create', {
            method: 'POST',
            body: { items: items, paid: paid, method: state.method }
        }).then(function (payload) {
            var receipt = payload.data;
            W.toast('Transaksi berhasil diproses.', 'success');
            resetPayment();
            loadProducts();
            W.openReceipt(receipt, {
                success: true,
                closeLabel: 'Lanjut',
                onClose: function () {
                    W.openOrderTicket(receipt, {
                        onClose: function () {
                            if (searchInput) searchInput.focus();
                        }
                    });
                }
            });
        }).catch(function (error) {
            W.toast(error.message, 'error');
            loadProducts();
        }).finally(function () {
            state.submitting = false;
            W.setButtonLoading(processBtn, false);
            updateCart();
        });
    });

    loadProducts();
    updateCart();
    syncMethodBadge();
})();

