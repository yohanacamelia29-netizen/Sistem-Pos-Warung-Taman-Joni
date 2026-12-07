/* Kelola Menu */
(function () {
    'use strict';
    var W = window.WTJ;
    var tbody = document.getElementById('menuBody');
    if (!tbody) return;

    var state = {
        page: 1,
        perPage: 5,
        search: '',
        category: 'all',
        status: 'all',
        products: [],
        categories: [],
        pages: 1,
        total: 0,
        loading: false
    };

    var searchInput = document.getElementById('menuSearch');
    var categoryFilter = document.getElementById('menuCategoryFilter');
    var statusFilter = document.getElementById('menuStatusFilter');
    var info = document.getElementById('menuInfo');
    var pagination = document.getElementById('menuPagination');
    var pageNumbers = document.getElementById('menuPageNumbers');
    var addButton = document.getElementById('addMenuBtn');
    var categoryButton = document.getElementById('manageCategoriesBtn');

    function loadProducts() {
        if (state.loading) return;
        state.loading = true;
        tbody.innerHTML = '<tr><td colspan="7" class="table-empty">Memuat data menu&hellip;</td></tr>';
        W.api('products', {
            query: {
                q: state.search,
                category: state.category,
                status: state.status,
                page: state.page,
                per_page: state.perPage
            }
        }).then(function (payload) {
            var data = payload.data;
            state.products = data.items || [];
            state.categories = data.categories || [];
            state.pages = data.pages || 1;
            state.total = data.total || 0;
            state.page = data.page || 1;
            renderTable();
            renderMeta(data.stats || {});
            populateCategoryFilter();
            renderPagination();
        }).catch(function (error) {
            tbody.innerHTML = '<tr><td colspan="7" class="table-empty">' + W.escapeHtml(error.message) + '</td></tr>';
            W.toast(error.message, 'error');
        }).finally(function () {
            state.loading = false;
        });
    }

    function renderMeta(stats) {
        document.getElementById('menuStatTotal').textContent = W.formatNumber(stats.total_products || 0);
        document.getElementById('menuStatActive').textContent = W.formatNumber(stats.active_products || 0);
        document.getElementById('menuStatLow').textContent = W.formatNumber(stats.low_stock || 0);
    }

    function populateCategoryFilter() {
        var current = state.category;
        var html = '<option value="all">Semua Kategori</option>';
        state.categories.forEach(function (category) {
            html += '<option value="' + category.id + '">' + W.escapeHtml(category.name) + '</option>';
        });
        categoryFilter.innerHTML = html;
        categoryFilter.value = current;
    }

    function renderTable() {
        if (!state.products.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="table-empty">Belum ada menu yang sesuai. Tambahkan menu baru untuk memulai.</td></tr>';
            info.textContent = 'Menampilkan 0 data';
            return;
        }
        tbody.innerHTML = state.products.map(function (product, index) {
            var number = (state.page - 1) * state.perPage + index + 1;
            var lowStock = Number(product.stock) <= 10 && Number(product.stock) > 0;
            var emptyStock = Number(product.stock) <= 0;
            var stockClass = emptyStock ? ' is-empty' : (lowStock ? ' is-low' : '');
            return '<tr data-id="' + product.id + '">' +
                '<td class="col-no">' + number + '</td>' +
                '<td>' +
                    '<div class="table-product">' +
                        '<div class="table-product-text">' +
                            '<div class="table-product-name">' + W.escapeHtml(product.name) + '</div>' +
                            '<div class="table-product-desc">' + W.escapeHtml(product.description || '') + '</div>' +
                        '</div>' +
                    '</div>' +
                '</td>' +
                '<td class="cell-muted">' + W.escapeHtml(product.category_name || '-') + '</td>' +
                '<td class="cell-strong">' + W.formatRupiah(product.price) + '</td>' +
                '<td><span class="stock-pill' + stockClass + '">' + W.formatNumber(product.stock) + '</span></td>' +
                '<td>' +
                    '<button type="button" class="status-badge ' + (product.status === 'active' ? 'is-active' : 'is-inactive') + '" data-toggle-status="' + product.id + '" title="Klik untuk mengubah status">' +
                        '<span class="dot"></span>' + (product.status === 'active' ? 'Aktif' : 'Nonaktif') +
                    '</button>' +
                '</td>' +
                '<td class="col-actions">' +
                    '<div class="row-actions">' +
                        '<button type="button" class="row-action" data-edit="' + product.id + '" title="Edit menu" aria-label="Edit ' + W.escapeHtml(product.name) + '">' + W.ico('edit', 16) + '</button>' +
                        '<button type="button" class="row-action danger" data-delete="' + product.id + '" title="Hapus menu" aria-label="Hapus ' + W.escapeHtml(product.name) + '">' + W.ico('trash', 16) + '</button>' +
                    '</div>' +
                '</td>' +
            '</tr>';
        }).join('');

        var start = (state.page - 1) * state.perPage + 1;
        var end = Math.min(state.page * state.perPage, state.total);
        info.textContent = 'Menampilkan ' + start + '–' + end + ' dari ' + state.total + ' data';
    }

    function renderPagination() {
        var totalPages = state.pages;
        var current = state.page;
        var prev = pagination.querySelector('[data-page-action="prev"]');
        var next = pagination.querySelector('[data-page-action="next"]');
        prev.disabled = current <= 1;
        next.disabled = current >= totalPages;

        var html = '';
        var pagesToShow = [];
        if (totalPages <= 6) {
            for (var i = 1; i <= totalPages; i++) pagesToShow.push(i);
        } else {
            pagesToShow = [1];
            if (current > 3) pagesToShow.push('...');
            for (var p = Math.max(2, current - 1); p <= Math.min(totalPages - 1, current + 1); p++) {
                pagesToShow.push(p);
            }
            if (current < totalPages - 2) pagesToShow.push('...');
            pagesToShow.push(totalPages);
        }
        pagesToShow.forEach(function (page) {
            if (page === '...') {
                html += '<span class="page-ellipsis">…</span>';
            } else {
                html += '<button type="button" class="page-btn' + (page === current ? ' is-active' : '') + '" data-go-page="' + page + '">' + page + '</button>';
            }
        });
        pageNumbers.innerHTML = html;
    }

    function goToPage(page) {
        if (page < 1 || page > state.pages || page === state.page) return;
        state.page = page;
        loadProducts();
    }

    pagination.addEventListener('click', function (event) {
        var actionBtn = event.target.closest('[data-page-action]');
        if (actionBtn) {
            goToPage(actionBtn.dataset.pageAction === 'prev' ? state.page - 1 : state.page + 1);
            return;
        }
        var pageBtn = event.target.closest('[data-go-page]');
        if (pageBtn) goToPage(Number(pageBtn.dataset.goPage));
    });

    searchInput.addEventListener('input', W.debounce(function () {
        state.search = searchInput.value.trim();
        state.page = 1;
        loadProducts();
    }, 280));

    categoryFilter.addEventListener('change', function () {
        state.category = categoryFilter.value;
        state.page = 1;
        loadProducts();
    });

    statusFilter.addEventListener('change', function () {
        state.status = statusFilter.value;
        state.page = 1;
        loadProducts();
    });

    // Table actions
    tbody.addEventListener('click', function (event) {
        var edit = event.target.closest('[data-edit]');
        if (edit) {
            var product = state.products.find(function (p) { return String(p.id) === edit.dataset.edit; });
            if (product) openProductModal(product);
            return;
        }
        var del = event.target.closest('[data-delete]');
        if (del) {
            var target = state.products.find(function (p) { return String(p.id) === del.dataset.delete; });
            if (target) deleteProduct(target);
            return;
        }
        var toggle = event.target.closest('[data-toggle-status]');
        if (toggle) {
            toggleStatus(toggle.dataset.toggleStatus, toggle);
        }
    });

    function toggleStatus(id, button) {
        button.disabled = true;
        W.api('product_toggle', { method: 'POST', body: { id: Number(id) } }).then(function (payload) {
            var isActive = payload.status === 'active';
            button.classList.toggle('is-active', isActive);
            button.classList.toggle('is-inactive', !isActive);
            button.innerHTML = '<span class="dot"></span>' + (isActive ? 'Aktif' : 'Nonaktif');
            var product = state.products.find(function (p) { return String(p.id) === String(id); });
            if (product) product.status = payload.status;
            W.toast('Status menu diperbarui.', 'success');
            loadProducts();
        }).catch(function (error) {
            W.toast(error.message, 'error');
        }).finally(function () {
            button.disabled = false;
        });
    }

    function deleteProduct(product) {
        W.confirmDialog({
            title: 'Hapus menu ini?',
            message: 'Menu "' + product.name + '" akan dihapus permanen. Riwayat transaksi lama tetap tersimpan.',
            confirmText: 'Ya, hapus menu'
        }).then(function (confirmed) {
            if (!confirmed) return;
            W.api('product_delete', { method: 'POST', body: { id: product.id } }).then(function () {
                W.toast('Menu berhasil dihapus.', 'success');
                if (state.products.length === 1 && state.page > 1) {
                    state.page -= 1;
                }
                loadProducts();
            }).catch(function (error) {
                W.toast(error.message, 'error');
            });
        });
    }

    // Product form
    function categoryOptions(selectedId) {
        return state.categories.map(function (category) {
            return '<option value="' + category.id + '"' + (String(category.id) === String(selectedId) ? ' selected' : '') + '>' + W.escapeHtml(category.name) + '</option>';
        }).join('');
    }

    function subcategorySuggestions(categoryId) {
        var category = state.categories.find(function (item) {
            return String(item.id) === String(categoryId);
        });
        var subs = category && category.subcategories ? category.subcategories : [];
        return subs.map(function (sub) {
            return '<option value="' + W.escapeHtml(sub.name) + '"></option>';
        }).join('');
    }

    function openProductModal(product) {
        var isEdit = !!product;
        var initialCategoryId = isEdit ? product.category_id : (state.categories[0] ? state.categories[0].id : '');
        var body =
            '<form id="productForm">' +
                '<div class="form-grid">' +
                    '<div class="form-field form-field-full">' +
                        '<label for="menuName">Nama Menu</label>' +
                        '<input type="text" id="menuName" name="name" required maxlength="80" value="' + W.escapeHtml(isEdit ? product.name : '') + '" placeholder="Contoh: Nasi Goreng Special">' +
                    '</div>' +
                    '<div class="form-field">' +
                        '<label for="menuCategory">Kategori</label>' +
                        '<select id="menuCategory" name="category_id" required>' + categoryOptions(initialCategoryId) + '</select>' +
                    '</div>' +
                    '<div class="form-field">' +
                        '<label for="menuStatus">Status</label>' +
                        '<select id="menuStatus" name="status">' +
                            '<option value="active"' + (!isEdit || product.status === 'active' ? ' selected' : '') + '>Aktif</option>' +
                            '<option value="inactive"' + (isEdit && product.status === 'inactive' ? ' selected' : '') + '>Nonaktif</option>' +
                        '</select>' +
                    '</div>' +
                    '<div class="form-field form-field-full">' +
                        '<label for="menuSubcategory">Subkategori</label>' +
                        '<input type="text" id="menuSubcategory" name="subcategory" list="menuSubcategoryList" maxlength="60" value="' + W.escapeHtml(isEdit ? (product.subcategory || '') : '') + '" placeholder="Contoh: Nasi Goreng">' +
                        '<datalist id="menuSubcategoryList"></datalist>' +
                        '<div class="field-hint">Kosongkan untuk memakai nama kategori sebagai subkategori.</div>' +
                    '</div>' +
                    '<div class="form-field">' +
                        '<label for="menuPrice">Harga (Rp)</label>' +
                        '<input type="number" id="menuPrice" name="price" min="1" step="1" required value="' + (isEdit ? product.price : '') + '" placeholder="25000">' +
                    '</div>' +
                    '<div class="form-field">' +
                        '<label for="menuStock">Stok</label>' +
                        '<input type="number" id="menuStock" name="stock" min="0" step="1" required value="' + (isEdit ? product.stock : '0') + '">' +
                    '</div>' +
                    '<div class="form-field form-field-full">' +
                        '<label for="menuDescription">Deskripsi</label>' +
                        '<textarea id="menuDescription" name="description" rows="3" maxlength="300" placeholder="Deskripsi singkat menu...">' + W.escapeHtml(isEdit ? (product.description || '') : '') + '</textarea>' +
                    '</div>' +
                '</div>' +
            '</form>';

        W.showModal({
            title: isEdit ? 'Edit Menu' : 'Tambah Menu Baru',
            subtitle: isEdit ? 'Perbarui informasi menu yang dipilih.' : 'Lengkapi informasi menu yang akan ditambahkan.',
            body: body,
            footer: '<button type="button" class="btn btn-outline" data-modal-close>Batal</button><button type="button" class="btn btn-primary" id="saveMenuBtn">' + W.ico('check', 17) + ' Simpan Menu</button>',
            size: 'lg',
            onMount: function (card) {
                var form = card.querySelector('#productForm');
                var saveBtn = card.querySelector('#saveMenuBtn');
                var categorySelect = card.querySelector('#menuCategory');
                var subcategoryList = card.querySelector('#menuSubcategoryList');

                function syncSubcategorySuggestions() {
                    subcategoryList.innerHTML = subcategorySuggestions(categorySelect.value);
                }
                categorySelect.addEventListener('change', syncSubcategorySuggestions);
                syncSubcategorySuggestions();

                saveBtn.addEventListener('click', function () {
                    if (!form.reportValidity()) return;
                    var name = card.querySelector('#menuName').value.trim();
                    if (!name) {
                        W.toast('Nama menu wajib diisi.', 'error');
                        return;
                    }
                    var formData = new FormData();
                    formData.append('id', isEdit ? product.id : '0');
                    formData.append('name', name);
                    formData.append('category_id', card.querySelector('#menuCategory').value);
                    formData.append('subcategory', card.querySelector('#menuSubcategory').value.trim());
                    formData.append('price', card.querySelector('#menuPrice').value);
                    formData.append('stock', card.querySelector('#menuStock').value);
                    formData.append('status', card.querySelector('#menuStatus').value);
                    formData.append('description', card.querySelector('#menuDescription').value.trim());

                    W.setButtonLoading(saveBtn, true, 'Menyimpan...');
                    W.api('product_save', { method: 'POST', body: formData }).then(function (payload) {
                        W.closeModal();
                        W.toast(isEdit ? 'Menu berhasil diperbarui.' : 'Menu baru berhasil ditambahkan.', 'success');
                        if (!isEdit) {
                            state.page = 1;
                            state.search = '';
                            if (searchInput) searchInput.value = '';
                        }
                        loadProducts();
                    }).catch(function (error) {
                        W.toast(error.message, 'error');
                        W.setButtonLoading(saveBtn, false);
                    });
                });
            }
        });
    }

    addButton.addEventListener('click', function () { openProductModal(null); });

    // Category management
    function openCategoryManager() {
        W.api('categories').then(function (payload) {
            renderCategoryManager(payload.data);
        }).catch(function (error) {
            W.toast(error.message, 'error');
        });
    }

    function renderCategoryManager(categories) {
        var body = '<div class="modal-category-list" id="categoryList">' +
            categories.map(function (category) {
                var typeLabel = category.menu_type === 'minuman' ? 'Minuman' : 'Makanan';
                return '<div class="category-row">' +
                    '<div class="category-row-info">' + W.ico('tag', 15) + ' <span>' + W.escapeHtml(category.name) + ' <small>(' + category.product_count + ' menu &middot; ' + typeLabel + ')</small></span></div>' +
                    '<div class="row-actions">' +
                        '<button type="button" class="row-action" data-cat-edit="' + category.id + '" data-cat-name="' + W.escapeHtml(category.name) + '" data-cat-type="' + (category.menu_type === 'minuman' ? 'minuman' : 'makanan') + '" title="Ubah kategori">' + W.ico('edit', 15) + '</button>' +
                        '<button type="button" class="row-action danger" data-cat-delete="' + category.id + '" data-cat-name="' + W.escapeHtml(category.name) + '" data-count="' + category.product_count + '" title="Hapus kategori">' + W.ico('trash', 15) + '</button>' +
                    '</div>' +
                '</div>';
            }).join('') +
        '</div>' +
        '<div class="category-add">' +
            '<select id="newCategoryType" aria-label="Jenis kategori">' +
                '<option value="makanan">Makanan</option>' +
                '<option value="minuman">Minuman</option>' +
            '</select>' +
            '<input type="text" id="newCategoryName" placeholder="Nama kategori baru..." maxlength="40">' +
            '<button type="button" class="btn btn-primary btn-sm" id="addCategoryBtn">' + W.ico('plus', 15) + ' Tambah</button>' +
        '</div>';

        W.showModal({
            title: 'Kelola Kategori',
            subtitle: 'Kategori digunakan untuk mengelompokkan menu.',
            body: body,
            footer: '<button type="button" class="btn btn-outline" data-modal-close>Tutup</button>',
            onMount: function (card) {
                var input = card.querySelector('#newCategoryName');
                var typeInput = card.querySelector('#newCategoryType');
                var addBtn = card.querySelector('#addCategoryBtn');

                function submitNewCategory() {
                    var name = input.value.trim();
                    if (!name) {
                        W.toast('Nama kategori wajib diisi.', 'error');
                        return;
                    }
                    W.setButtonLoading(addBtn, true, 'Menyimpan...');
                    W.api('category_save', { method: 'POST', body: { name: name, menu_type: typeInput.value } }).then(function () {
                        W.toast('Kategori berhasil ditambahkan.', 'success');
                        loadProducts();
                        openCategoryManager();
                    }).catch(function (error) {
                        W.toast(error.message, 'error');
                        W.setButtonLoading(addBtn, false);
                    });
                }

                addBtn.addEventListener('click', submitNewCategory);
                input.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        submitNewCategory();
                    }
                });

                card.querySelectorAll('[data-cat-edit]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        openCategoryNameModal(button.dataset.catEdit, button.dataset.catName, button.dataset.catType);
                    });
                });

                card.querySelectorAll('[data-cat-delete]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        if (Number(button.dataset.count) > 0) {
                            W.toast('Kategori masih digunakan oleh ' + button.dataset.count + ' menu.', 'error');
                            return;
                        }
                        var id = button.dataset.catDelete;
                        W.confirmDialog({
                            title: 'Hapus kategori?',
                            message: 'Kategori "' + button.dataset.catName + '" akan dihapus.',
                            confirmText: 'Ya, hapus'
                        }).then(function (confirmed) {
                            if (!confirmed) return;
                            W.api('category_delete', { method: 'POST', body: { id: Number(id) } }).then(function () {
                                W.toast('Kategori berhasil dihapus.', 'success');
                                loadProducts();
                                openCategoryManager();
                            }).catch(function (error) {
                                W.toast(error.message, 'error');
                            });
                        });
                    });
                });
            }
        });
    }

    function openCategoryNameModal(id, name, menuType) {
        W.showModal({
            title: 'Ubah Kategori',
            body: '<div class="form-field" style="margin-bottom:10px"><label for="editCategoryName">Nama Kategori</label><input type="text" id="editCategoryName" value="' + W.escapeHtml(name) + '" maxlength="40"></div>' +
                '<div class="form-field"><label for="editCategoryType">Jenis</label><select id="editCategoryType">' +
                    '<option value="makanan"' + (menuType !== 'minuman' ? ' selected' : '') + '>Makanan</option>' +
                    '<option value="minuman"' + (menuType === 'minuman' ? ' selected' : '') + '>Minuman</option>' +
                '</select></div>',
            footer: '<button type="button" class="btn btn-outline" data-modal-close>Batal</button><button type="button" class="btn btn-primary" id="saveCategoryName">Simpan</button>',
            size: 'sm',
            onMount: function (card) {
                var input = card.querySelector('#editCategoryName');
                var typeInput = card.querySelector('#editCategoryType');
                input.focus();
                input.select();
                function save() {
                    var value = input.value.trim();
                    if (!value) {
                        W.toast('Nama kategori wajib diisi.', 'error');
                        return;
                    }
                    W.api('category_save', { method: 'POST', body: { id: Number(id), name: value, menu_type: typeInput.value } }).then(function () {
                        W.toast('Kategori berhasil diperbarui.', 'success');
                        loadProducts();
                        openCategoryManager();
                    }).catch(function (error) {
                        W.toast(error.message, 'error');
                    });
                }
                card.querySelector('#saveCategoryName').addEventListener('click', save);
                input.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter') { e.preventDefault(); save(); }
                });
            }
        });
    }

    categoryButton.addEventListener('click', openCategoryManager);

    loadProducts();
})();

