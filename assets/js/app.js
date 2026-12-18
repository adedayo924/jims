/* ============================================================
   Jeilo IMS - front-end behaviour
   ============================================================ */
(function () {
    'use strict';

    var BASE = (window.APP_BASE || '').replace(/\/+$/, '/');
    var CSRF = window.APP_CSRF || '';
    var SYMBOL = window.APP_SYMBOL || '\u20A6';

    function money(n) {
        return SYMBOL + Number(n || 0).toFixed(2);
    }

    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    /* ---------- Accessible Toast Notifications ---------- */
    var toastContainer = null;
    function ensureToastContainer() {
        if (!toastContainer) {
            toastContainer = document.getElementById('toastContainer');
            if (!toastContainer) {
                toastContainer = document.createElement('div');
                toastContainer.id = 'toastContainer';
                toastContainer.className = 'toast-container';
                toastContainer.setAttribute('aria-live', 'polite');
                toastContainer.setAttribute('aria-atomic', 'true');
                document.body.appendChild(toastContainer);
            }
        }
        return toastContainer;
    }

    function dismissToast(toast) {
        if (!toast || toast.classList.contains('toast-closing')) { return; }
        toast.classList.add('toast-closing');
        setTimeout(function () {
            if (toast.parentElement) { toast.remove(); }
        }, 280);
    }

    function showToast(message, type) {
        if (!message) { return; }
        var container = ensureToastContainer();
        var toast = document.createElement('div');
        toast.className = 'toast toast-' + (type || 'info');
        toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
        toast.innerHTML = '<span class="toast-text">' + escapeHtml(message) + '</span>'
            + '<button type="button" class="toast-close" aria-label="Dismiss">&times;</button>';

        container.appendChild(toast);

        var timer = setTimeout(function () {
            dismissToast(toast);
        }, type === 'error' ? 5500 : 3800);

        var closeBtn = toast.querySelector('.toast-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                clearTimeout(timer);
                dismissToast(toast);
            });
        }
    }

    /* ---------- Flash dismiss ---------- */
    document.querySelectorAll('.flash').forEach(function (el) {
        // Errors stay until dismissed; successes auto-fade after 5s.
        if (!el.classList.contains('flash-error')) {
            setTimeout(function () {
                el.style.transition = 'opacity .4s ease';
                el.style.opacity = '0';
                setTimeout(function () { el.remove(); }, 450);
            }, 5000);
        }
    });

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-dismiss="flash"]');
        if (btn && btn.parentElement && btn.parentElement.classList.contains('flash')) {
            var el = btn.parentElement;
            el.style.transition = 'opacity .3s ease';
            el.style.opacity = '0';
            setTimeout(function () { el.remove(); }, 300);
        }
    });

    /* ---------- Mobile Drawer Navigation ---------- */
    var mobileNavToggle = document.getElementById('mobileNavToggle');
    var mobileDrawer = document.getElementById('mobileDrawer');
    var mobileDrawerOverlay = document.getElementById('mobileDrawerOverlay');
    var mobileDrawerClose = document.getElementById('mobileDrawerClose');

    function openMobileDrawer() {
        if (!mobileDrawer) { return; }
        mobileDrawer.classList.add('active');
        if (mobileDrawerOverlay) { mobileDrawerOverlay.classList.add('active'); }
        if (mobileNavToggle) {
            mobileNavToggle.classList.add('open');
            mobileNavToggle.setAttribute('aria-expanded', 'true');
        }
        document.body.style.overflow = 'hidden';
    }

    function closeMobileDrawer() {
        if (!mobileDrawer) { return; }
        mobileDrawer.classList.remove('active');
        if (mobileDrawerOverlay) { mobileDrawerOverlay.classList.remove('active'); }
        if (mobileNavToggle) {
            mobileNavToggle.classList.remove('open');
            mobileNavToggle.setAttribute('aria-expanded', 'false');
        }
        document.body.style.overflow = '';
    }

    if (mobileNavToggle) {
        mobileNavToggle.addEventListener('click', function () {
            if (mobileDrawer && mobileDrawer.classList.contains('active')) {
                closeMobileDrawer();
            } else {
                openMobileDrawer();
            }
        });
    }

    if (mobileDrawerClose) {
        mobileDrawerClose.addEventListener('click', closeMobileDrawer);
    }
    if (mobileDrawerOverlay) {
        mobileDrawerOverlay.addEventListener('click', closeMobileDrawer);
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && mobileDrawer && mobileDrawer.classList.contains('active')) {
            closeMobileDrawer();
        }
    });

    /* ---------- Dropdown Click Toggle for Touch Devices ---------- */
    document.querySelectorAll('.nav-dropdown-btn').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            var parent = btn.closest('.nav-dropdown');
            if (!parent) { return; }
            var isOpen = parent.classList.contains('open');
            document.querySelectorAll('.nav-dropdown.open').forEach(function (d) {
                if (d !== parent) {
                    d.classList.remove('open');
                    var b = d.querySelector('.nav-dropdown-btn');
                    if (b) { b.setAttribute('aria-expanded', 'false'); }
                }
            });
            if (isOpen) {
                parent.classList.remove('open');
                btn.setAttribute('aria-expanded', 'false');
            } else {
                parent.classList.add('open');
                btn.setAttribute('aria-expanded', 'true');
            }
        });
    });

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.nav-dropdown')) {
            document.querySelectorAll('.nav-dropdown.open').forEach(function (d) {
                d.classList.remove('open');
                var b = d.querySelector('.nav-dropdown-btn');
                if (b) { b.setAttribute('aria-expanded', 'false'); }
            });
        }
    });

    /* ---------- Native confirm dialog ---------- */
    var confirmDialog = document.getElementById('confirmDialog');
    var confirmMessage = document.getElementById('confirmMessage');
    var confirmAccept = document.getElementById('confirmAccept');
    var confirmCancel = document.getElementById('confirmCancel');
    var pendingConfirm = null;

    function closeConfirm() {
        pendingConfirm = null;
        if (confirmDialog && confirmDialog.open) {
            confirmDialog.close();
        }
    }

    function askConfirm(message, onConfirm) {
        if (!confirmDialog || typeof confirmDialog.showModal !== 'function') {
            if (window.confirm(message)) { onConfirm(); }
            return;
        }
        confirmMessage.textContent = message;
        pendingConfirm = onConfirm;
        confirmDialog.showModal();
    }

    if (confirmDialog) {
        confirmCancel.addEventListener('click', closeConfirm);
        confirmAccept.addEventListener('click', function () {
            var callback = pendingConfirm;
            closeConfirm();
            if (callback) { callback(); }
        });
        confirmDialog.addEventListener('cancel', function () { pendingConfirm = null; });
        confirmDialog.addEventListener('click', function (e) {
            if (e.target === confirmDialog) { closeConfirm(); }
        });
    }

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (form.getAttribute('data-confirmed') === '1') { return; }
            e.preventDefault();
            askConfirm(form.getAttribute('data-confirm') || 'Are you sure?', function () {
                form.setAttribute('data-confirmed', '1');
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            });
        });
    });

    /* ---------- Print buttons ---------- */
    document.querySelectorAll('[data-print]').forEach(function (btn) {
        btn.addEventListener('click', function () { window.print(); });
    });

    /* ---------- Settings: auto-fill currency symbol ---------- */
    var currencySelect = document.getElementById('currency');
    var symbolInput = document.getElementById('currency_symbol');
    if (currencySelect && symbolInput) {
        currencySelect.addEventListener('change', function () {
            var opt = currencySelect.options[currencySelect.selectedIndex];
            if (opt && opt.getAttribute('data-symbol')) {
                symbolInput.value = opt.getAttribute('data-symbol');
            }
        });
    }

    /* ============================================================
       POS module
       ============================================================ */
    var posApp = document.getElementById('posApp');
    if (posApp) {
        var products = [];
        var productMap = {};
        var productRequest = 0;
        var currentPage = 0;
        var lastPage = 1;
        var totalProducts = 0;
        var loadingProducts = false;
        var searchTimer = null;
        var cart = [];
        var grid = document.getElementById('posGrid');
        var emptyMsg = document.getElementById('posEmpty');
        var searchInput = document.getElementById('posSearch');
        var countEl = document.getElementById('posCount');
        var loadMoreBtn = document.getElementById('posLoadMore');
        var cartItemsEl = document.getElementById('cartItems');
        var subtotalEl = document.getElementById('subtotal');
        var taxEl = document.getElementById('tax');
        var totalEl = document.getElementById('total');
        var changeEl = document.getElementById('change');
        var changeRow = document.getElementById('changeRow');
        var dueEl = document.getElementById('due');
        var dueRow = document.getElementById('dueRow');
        var discountDisplayEl = document.getElementById('discountDisplay');
        var discountTypeEl = document.getElementById('discountType');
        var discountValueEl = document.getElementById('discountValue');
        var completeBtn = document.getElementById('completeBtn');
        var amountPaidEl = document.getElementById('amountPaid');
        var amountPaidLabelEl = document.getElementById('amountPaidLabel');
        var paymentMethodEl = document.getElementById('paymentMethod');
        var customerEl = document.getElementById('posCustomer');
        var distributorEl = document.getElementById('posDistributor');
        var clearCartBtn = document.getElementById('clearCartBtn');
        var splitToggleEl = document.getElementById('splitToggle');
        var splitPaymentsEl = document.getElementById('splitPayments');
        var splitRowsEl = document.getElementById('splitRows');
        var addSplitBtn = document.getElementById('addSplitBtn');
        var favouritesEl = document.getElementById('posFavourites');
        var posBarcodeBtn = document.getElementById('posBarcodeBtn');
        var creditDetailEl = document.getElementById('creditDetail');
        var modal = document.getElementById('receiptModal');
        var categoriesEl = document.getElementById('posCategories');
        var holdCartBtn = document.getElementById('holdCartBtn');
        var heldCartsBar = document.getElementById('heldCartsBar');
        var selectedCategoryId = 0;
        var FAV_KEY = 'jeilo_ims_pos_favourites';
        var HELD_KEY = 'jeilo_ims_pos_held';
        var favourites = loadFavourites();
        var heldCarts = loadHeldCarts();
        var splitMode = false;

        function normalizeProduct(p) {
            return {
                id: parseInt(p.id, 10),
                name: p.name || '',
                sku: p.sku || '',
                barcode: p.barcode || '',
                price: parseFloat(p.sell_price) || 0,
                tax_rate: parseFloat(p.tax_rate) || 0,
                stock: parseInt(p.stock, 10) || 0,
                expiry_date: p.expiry_date || null,
                active: parseInt(p.is_active, 10) || 0
            };
        }

        function loadHeldCarts() {
            try {
                var raw = JSON.parse(window.localStorage.getItem(HELD_KEY) || '[]');
                return Array.isArray(raw) ? raw.slice(0, 10) : [];
            } catch (e) {
                return [];
            }
        }

        function saveHeldCarts() {
            try { window.localStorage.setItem(HELD_KEY, JSON.stringify(heldCarts)); } catch (e) { /* ignore */ }
        }

        function renderHeldCarts() {
            if (!heldCartsBar) { return; }
            if (heldCarts.length === 0) {
                heldCartsBar.innerHTML = '';
                heldCartsBar.style.display = 'none';
                return;
            }
            heldCartsBar.style.display = 'flex';
            heldCartsBar.innerHTML = heldCarts.map(function (entry, idx) {
                var count = (entry.items || []).reduce(function (s, i) { return s + (parseInt(i.qty, 10) || 0); }, 0);
                var label = entry.customerName ? escapeHtml(entry.customerName) : ('Hold #' + (idx + 1));
                return '<div class="held-cart-chip">'
                    + '<button type="button" class="held-cart-resume" data-hold-resume="' + idx + '" title="Resume parked sale">'
                    + label + ' (' + count + ')'
                    + '</button>'
                    + '<button type="button" class="held-cart-drop" data-hold-drop="' + idx + '" aria-label="Discard held sale">&times;</button>'
                    + '</div>';
            }).join('');
        }

        function holdCurrentCart() {
            if (cart.length === 0) {
                showToast('Add items to the cart before holding a sale.', 'info');
                return;
            }
            var customerName = '';
            if (customerEl && customerEl.value) {
                var opt = customerEl.options[customerEl.selectedIndex];
                customerName = opt ? opt.textContent.trim() : '';
            }
            heldCarts.unshift({
                items: cart.map(function (i) { return Object.assign({}, i); }),
                customerId: customerEl ? customerEl.value : '',
                customerName: customerName,
                discountType: discountTypeEl ? discountTypeEl.value : 'none',
                discountValue: discountValueEl ? discountValueEl.value : '0'
            });
            heldCarts = heldCarts.slice(0, 10);
            saveHeldCarts();
            resetSaleForm();
            renderHeldCarts();
            showToast('Sale parked. You can resume it anytime.', 'info');
        }

        function resumeHeldCart(idx) {
            var entry = heldCarts[idx];
            if (!entry) { return; }
            if (cart.length > 0) {
                askConfirm('Replace current cart with the parked sale?', function () {
                    applyHeldCart(idx);
                });
                return;
            }
            applyHeldCart(idx);
        }

        function applyHeldCart(idx) {
            var entry = heldCarts[idx];
            if (!entry) { return; }
            heldCarts.splice(idx, 1);
            saveHeldCarts();
            cart = (entry.items || []).map(function (i) {
                var p = productMap[i.id];
                var maxQty = p ? stockOf(p) : (parseInt(i.qty, 10) || 1);
                var qty = Math.min(Math.max(1, parseInt(i.qty, 10) || 1), Math.max(1, maxQty));
                return Object.assign({}, i, { qty: qty });
            });
            if (customerEl) {
                customerEl.value = entry.customerId || '';
                updateCustomerCreditInfo();
            }
            if (discountTypeEl) { discountTypeEl.value = entry.discountType || 'none'; }
            if (discountValueEl) { discountValueEl.value = entry.discountValue || '0'; }
            renderHeldCarts();
            renderCart();
        }

        function loadFavourites() {
            try {
                var raw = JSON.parse(window.localStorage.getItem(FAV_KEY) || '[]');
                return Array.isArray(raw) ? raw.map(function (id) { return parseInt(id, 10); }).filter(Boolean).slice(0, 8) : [];
            } catch (e) {
                return [];
            }
        }

        function rememberFavourite(id) {
            favourites = favourites.filter(function (existing) { return existing !== id; });
            favourites.unshift(id);
            favourites = favourites.slice(0, 8);
            try { window.localStorage.setItem(FAV_KEY, JSON.stringify(favourites)); } catch (e) { /* ignore */ }
            renderFavourites();
        }

        function renderFavourites() {
            if (!favouritesEl) { return; }
            var visible = favourites.map(function (id) { return productMap[id]; }).filter(Boolean);
            if (visible.length === 0) {
                favouritesEl.innerHTML = '';
                favouritesEl.style.display = 'none';
                return;
            }
            favouritesEl.style.display = 'flex';
            favouritesEl.innerHTML = visible.map(function (p) {
                return '<button type="button" class="pos-fav" data-fav-id="' + p.id + '">' + escapeHtml(p.name) + '</button>';
            }).join('');
        }

        function addSplitRow(method, amount) {
            if (!splitRowsEl) { return; }
            var row = document.createElement('div');
            row.className = 'split-row';
            row.innerHTML = '<select class="split-method" aria-label="Split payment method">'
                + '<option value="cash">Cash</option>'
                + '<option value="card">Card</option>'
                + '<option value="mobile">Mobile</option>'
                + '<option value="bank_transfer">Bank Transfer</option>'
                + '</select>'
                + '<input type="number" class="split-amount" min="0" step="0.01" placeholder="0.00" aria-label="Split payment amount">'
                + '<button type="button" class="btn btn-sm btn-danger split-remove" aria-label="Remove payment">&times;</button>';
            splitRowsEl.appendChild(row);
            var methodEl = row.querySelector('.split-method');
            var amountEl = row.querySelector('.split-amount');
            if (method) { methodEl.value = method; }
            if (amount !== undefined && amount !== null) { amountEl.value = amount; }
            amountEl.addEventListener('input', checkPayment);
            methodEl.addEventListener('change', checkPayment);
            row.querySelector('.split-remove').addEventListener('click', function () {
                row.remove();
                if (splitRowsEl.children.length === 0) { addSplitRow('cash', ''); }
                checkPayment();
            });
            checkPayment();
        }

        function collectSplitPayments() {
            if (!splitRowsEl) { return []; }
            var payments = [];
            splitRowsEl.querySelectorAll('.split-row').forEach(function (row) {
                var method = row.querySelector('.split-method').value;
                var amount = parseFloat(row.querySelector('.split-amount').value) || 0;
                if (amount > 0) {
                    payments.push({ method: method, amount: amount, reference: null });
                }
            });
            return payments;
        }

        function loadProducts(reset) {
            if (!reset && loadingProducts) { return; }
            if (reset) {
                currentPage = 0;
                lastPage = 1;
                totalProducts = 0;
                products = [];
            } else if (currentPage >= lastPage) {
                return;
            }

            var requestId = ++productRequest;
            var page = reset ? 1 : currentPage + 1;
            var term = (searchInput ? searchInput.value : '').trim();
            loadingProducts = true;

            var url = BASE + 'pos/products?page=' + page + '&search=' + encodeURIComponent(term);
            if (selectedCategoryId > 0) {
                url += '&category_id=' + encodeURIComponent(selectedCategoryId);
            }

            return fetch(url, {
                headers: { 'Accept': 'application/json' }
            })
                .then(function (res) {
                    return res.json().catch(function () { return {}; }).then(function (data) {
                        return { status: res.status, data: data };
                    });
                })
                .then(function (result) {
                    if (requestId !== productRequest) { return; }
                    if (result.status >= 400 || !result.data.success) {
                        showToast(result.data.message || 'Could not load products.', 'error');
                        return;
                    }

                    var loaded = (result.data.products || []).map(normalizeProduct);
                    loaded.forEach(function (p) { productMap[p.id] = p; });
                    if (reset) {
                        products = loaded;
                    } else {
                        loaded.forEach(function (p) {
                            if (!products.some(function (existing) { return existing.id === p.id; })) {
                                products.push(p);
                            }
                        });
                    }

                    currentPage = parseInt(result.data.page, 10) || page;
                    lastPage = parseInt(result.data.last_page, 10) || 1;
                    totalProducts = parseInt(result.data.total, 10) || 0;
                    renderGrid();
                })
                .catch(function () {
                    if (requestId === productRequest) {
                        showToast('Could not load products. Please try again.', 'error');
                    }
                })
                .then(function () {
                    if (requestId === productRequest) {
                        loadingProducts = false;
                    }
                });
        }

        function stockOf(p) { return Math.max(0, parseInt(p.stock, 10) || 0); }

        function todayStr() {
            var d = new Date();
            var m = String(d.getMonth() + 1).padStart(2, '0');
            var day = String(d.getDate()).padStart(2, '0');
            return d.getFullYear() + '-' + m + '-' + day;
        }

        function isExpired(p) {
            return !!(p.expiry_date && p.expiry_date < todayStr());
        }

        function renderGrid() {
            var visible = products.filter(function (p) { return p.active; });

            grid.innerHTML = visible.map(function (p) {
                var inCart = cart.filter(function (i) { return i.id === p.id; })
                    .reduce(function (s, i) { return s + i.qty; }, 0);
                var left = stockOf(p) - inCart;
                var expired = isExpired(p);
                var out = left <= 0 || expired;
                return '<button type="button" class="product' + (out ? ' disabled' : '') + '" data-id="' + p.id + '"' + (out ? ' disabled' : '') + '>'
                    + '<div class="product-name">' + escapeHtml(p.name) + '</div>'
                    + '<div class="product-sku">' + escapeHtml(p.sku || '') + '</div>'
                    + '<div class="product-price">' + money(p.price) + '</div>'
                    + '<div class="product-stock">' + (expired ? '<span class="low">Expired (' + escapeHtml(p.expiry_date) + ')</span>' : (out ? '<span class="low">Out of stock</span>' : 'In stock: ' + left)) + '</div>'
                    + '</button>';
            }).join('');

            if (countEl) { countEl.textContent = products.length + ' of ' + totalProducts + ' products'; }
            if (emptyMsg) { emptyMsg.style.display = visible.length === 0 ? 'block' : 'none'; }
            if (loadMoreBtn) { loadMoreBtn.style.display = currentPage < lastPage ? 'block' : 'none'; }

            grid.querySelectorAll('.product').forEach(function (btn) {
                btn.addEventListener('click', function () { addToCart(parseInt(btn.getAttribute('data-id'), 10)); });
            });
            renderFavourites();
        }

        function addToCart(id) {
            var p = products.find(function (x) { return x.id === id; });
            if (!p) { return; }
            if (isExpired(p)) {
                showToast(p.name + ' expired on ' + p.expiry_date + ' and cannot be sold.', 'error');
                return;
            }
            var item = cart.find(function (i) { return i.id === id; });
            if (item) {
                if (stockOf(p) - item.qty <= 0) { return; }
                item.qty++;
            } else {
                if (stockOf(p) <= 0) { return; }
                cart.push({ id: p.id, name: p.name, sku: p.sku, price: p.price, tax_rate: p.tax_rate, qty: 1 });
            }
            rememberFavourite(id);
            renderCart();
        }

        function updateQty(id, delta) {
            var item = cart.find(function (i) { return i.id === id; });
            if (!item) { return; }
            item.qty += delta;
            if (item.qty <= 0) {
                cart = cart.filter(function (i) { return i.id !== id; });
            } else {
                var p = productMap[id];
                if (p && item.qty > stockOf(p)) { item.qty = stockOf(p); }
            }
            renderCart();
        }

        function setQty(id, qty) {
            var item = cart.find(function (i) { return i.id === id; });
            if (!item) { return; }
            var parsed = parseInt(qty, 10);
            if (isNaN(parsed) || parsed <= 0) {
                cart = cart.filter(function (i) { return i.id !== id; });
            } else {
                var p = productMap[id];
                var max = p ? stockOf(p) : parsed;
                item.qty = Math.min(parsed, Math.max(1, max));
                if (p && parsed > max) {
                    showToast('Only ' + max + ' in stock for ' + p.name + '.', 'error');
                }
            }
            renderCart();
        }

        function renderCart() {
            if (cart.length === 0) {
                cartItemsEl.innerHTML = '<div class="empty-cart">No items in cart</div>';
            } else {
                cartItemsEl.innerHTML = cart.map(function (item) {
                    var p = productMap[item.id];
                    var maxAttr = p ? ' max="' + Math.max(1, stockOf(p)) + '"' : '';
                    return '<div class="cart-item">'
                        + '<div class="cart-item-info">'
                        + '<div class="cart-item-name">' + escapeHtml(item.name) + '</div>'
                        + '<div class="cart-item-price">' + money(item.price) + ' x ' + item.qty + '</div>'
                        + '</div>'
                        + '<div class="cart-item-qty">'
                        + '<button type="button" class="qty-btn" data-act="dec" data-id="' + item.id + '" aria-label="Decrease quantity">-</button>'
                        + '<input type="number" class="qty-input" min="1"' + maxAttr + ' step="1" value="' + item.qty + '" data-act="set" data-id="' + item.id + '" aria-label="Quantity for ' + escapeHtml(item.name) + '">'
                        + '<button type="button" class="qty-btn" data-act="inc" data-id="' + item.id + '" aria-label="Increase quantity">+</button>'
                        + '</div>'
                        + '<div class="cart-item-line">' + money(item.price * item.qty) + '</div>'
                        + '<button type="button" class="cart-item-remove" data-act="del" data-id="' + item.id + '" title="Remove">&times;</button>'
                        + '</div>';
                }).join('');
            }

            var t = cartTotals();
            subtotalEl.textContent = money(t.subtotal);
            if (discountDisplayEl) { discountDisplayEl.textContent = '-' + money(t.discount); }
            taxEl.textContent = money(t.tax);
            totalEl.textContent = money(t.total);

            var mobileBadge = document.getElementById('mobileCartBadge');
            if (mobileBadge) {
                var totalQty = cart.reduce(function (s, i) { return s + i.qty; }, 0);
                mobileBadge.textContent = totalQty;
            }

            checkPayment();
            renderGrid();
        }

        function round2(n) {
            return Math.round((Number(n) + Number.EPSILON) * 100) / 100;
        }

        function cartTotals() {
            var subtotal = 0, taxAtFullPrice = 0;
            cart.forEach(function (item) {
                var line = round2(item.price * item.qty);
                subtotal += line;
                taxAtFullPrice += round2(line * (item.tax_rate || 0) / 100);
            });
            subtotal = round2(subtotal);
            taxAtFullPrice = round2(taxAtFullPrice);

            var type = discountTypeEl ? discountTypeEl.value : 'none';
            var value = discountValueEl ? (parseFloat(discountValueEl.value) || 0) : 0;
            var discount = 0;
            if (type === 'percent') {
                discount = round2(subtotal * Math.min(100, value) / 100);
            } else if (type === 'fixed') {
                discount = Math.min(subtotal, round2(value));
            }
            var factor = subtotal > 0 ? Math.max(0, (subtotal - discount) / subtotal) : 0;
            var tax = round2(taxAtFullPrice * factor);
            var total = round2(subtotal - discount + tax);

            return { subtotal: subtotal, discount: discount, tax: tax, total: total };
        }

        function cartTotal() {
            return cartTotals().total;
        }

        function hasCustomer() {
            return !!(customerEl && customerEl.value);
        }

        function customerCreditInfo() {
            var opt = customerEl ? customerEl.options[customerEl.selectedIndex] : null;
            var limit = opt ? (parseFloat(opt.getAttribute('data-credit-limit')) || 0) : 0;
            var outstanding = opt ? (parseFloat(opt.getAttribute('data-outstanding')) || 0) : 0;
            var available = Math.max(0, round2(limit - outstanding));
            return { limit: limit, outstanding: outstanding, available: available };
        }

        function paymentState() {
            var total = cartTotal();
            var method = paymentMethodEl.value;
            var credit = customerCreditInfo();
            var state = {
                total: total,
                paid: 0,
                due: 0,
                change: 0,
                payments: [],
                method: method,
                creditLimit: credit.limit,
                creditAvailable: credit.available,
                creditExceeded: false,
                valid: false
            };

            if (total <= 0) {
                return state;
            }

            if (splitMode) {
                state.payments = collectSplitPayments();
                state.paid = round2(state.payments.reduce(function (sum, p) { return sum + p.amount; }, 0));
                state.change = round2(Math.max(0, state.paid - total));
                state.due = round2(Math.max(0, total - state.paid));
                state.method = 'split';
                state.creditExceeded = state.due > 0.001 && hasCustomer() && state.due > credit.available + 0.001;
                state.valid = state.payments.length > 0 && (state.due <= 0.001 || (hasCustomer() && !state.creditExceeded));
                return state;
            }

            if (method === 'credit') {
                state.paid = round2(Math.max(0, parseFloat(amountPaidEl.value) || 0));
                state.due = round2(Math.max(0, total - state.paid));
                state.method = total - state.paid > 0 ? 'credit' : 'cash';
                state.creditExceeded = state.due > 0.001 && state.due > credit.available + 0.001;
                state.valid = hasCustomer() && !state.creditExceeded && state.paid <= total + 0.001;
                return state;
            }

            if (method === 'cash') {
                state.paid = round2(Math.max(0, parseFloat(amountPaidEl.value) || 0));
                state.due = round2(Math.max(0, total - state.paid));
                state.change = round2(Math.max(0, state.paid - total));
                state.valid = state.paid + 0.001 >= total;
                return state;
            }

            state.paid = total;
            state.valid = true;
            return state;
        }

        function checkPayment() {
            var state = paymentState();
            var method = paymentMethodEl.value;
            var needsTenderInput = !splitMode && (method === 'cash' || method === 'credit');

            if (amountPaidEl) {
                amountPaidEl.disabled = !needsTenderInput;
                if (!needsTenderInput) { amountPaidEl.value = ''; }
            }
            if (amountPaidLabelEl) {
                amountPaidLabelEl.textContent = method === 'credit' ? 'Down Payment (Cash)' : 'Amount Tendered';
            }
            if (splitPaymentsEl) {
                splitPaymentsEl.style.display = splitMode ? 'block' : 'none';
            }
            if (paymentMethodEl) { paymentMethodEl.disabled = splitMode; }

            if (dueRow) {
                dueRow.style.display = state.due > 0.001 ? 'flex' : 'none';
                if (dueEl) { dueEl.textContent = money(state.due); }
            }
            if (changeRow) {
                changeRow.style.display = state.change > 0.001 ? 'flex' : 'none';
                if (changeEl) { changeEl.textContent = money(state.change); }
            }

            completeBtn.disabled = !state.valid;
        }

        function resetSaleForm() {
            cart = [];
            if (amountPaidEl) { amountPaidEl.value = ''; }
            if (discountTypeEl) { discountTypeEl.value = 'none'; }
            if (discountValueEl) { discountValueEl.value = '0'; }
            if (paymentMethodEl) { paymentMethodEl.value = 'cash'; }
            if (splitToggleEl) { splitToggleEl.checked = false; }
            splitMode = false;
            if (splitRowsEl) { splitRowsEl.innerHTML = ''; addSplitRow('cash', ''); }
            if (distributorEl) { distributorEl.value = ''; }
            renderCart();
        }

        function completeSale() {
            if (cart.length === 0) { return; }
            var state = paymentState();

            if (!state.valid) {
                if (state.creditExceeded) {
                    showToast('Sale exceeds available credit of ' + money(state.creditAvailable) + ' (Balance due: ' + money(state.due) + ').', 'error');
                } else {
                    showToast(state.due > 0 && !hasCustomer()
                        ? 'Select a customer to sell the remaining balance on credit.'
                        : 'Payment is incomplete. Check the amount or payment split.', 'error');
                }
                return;
            }

            completeBtn.disabled = true;

            var payments = [];
            if (splitMode) {
                payments = state.payments;
            } else if (paymentMethodEl.value === 'credit' && state.paid > 0) {
                payments = [{ method: 'cash', amount: state.paid, reference: null }];
            }

            fetch(BASE + 'pos/sale', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF
                },
                body: JSON.stringify({
                    items: cart.map(function (i) { return { id: i.id, qty: i.qty }; }),
                    payment_method: splitMode ? 'split' : paymentMethodEl.value,
                    paid: state.paid,
                    payments: payments,
                    discount_type: discountTypeEl ? discountTypeEl.value : 'none',
                    discount_value: discountValueEl ? (parseFloat(discountValueEl.value) || 0) : 0,
                    customer_id: customerEl.value,
                    distributor_id: distributorEl ? distributorEl.value : ''
                })
            })
                .then(function (res) { return res.json().catch(function () { return {}; }).then(function (data) { return { status: res.status, data: data }; }); })
                .then(function (result) {
                    var data = result.data;
                    if (result.status >= 400 || !data.success) {
                        showToast(data.message || 'Could not complete the sale. Please try again.', 'error');
                        completeBtn.disabled = false;
                        return;
                    }
                    cart.forEach(function (i) {
                        var p = productMap[i.id];
                        if (p) { p.stock = Math.max(0, stockOf(p) - i.qty); }
                    });
                    showReceipt(data.sale);
                    resetSaleForm();
                    completeBtn.disabled = true;
                    loadProducts(true);
                })
                .catch(function () {
                    showToast('Network error. Please try again.', 'error');
                    completeBtn.disabled = false;
                });
        }

        function showReceipt(sale) {
            if (!sale || !modal) { return; }

            var method = String(sale.payment_method || '').replace(/_/g, ' ');
            document.getElementById('receiptInvoice').textContent = sale.invoice || '';
            document.getElementById('receiptDate').textContent = sale.created_at || '';
            document.getElementById('receiptPayment').textContent = method.charAt(0).toUpperCase() + method.slice(1);
            document.getElementById('receiptCashier').textContent = sale.cashier || '';

            var rows = (sale.items || []).map(function (item) {
                return '<tr><td>' + escapeHtml(item.name)
                    + '</td><td>' + (parseInt(item.qty, 10) || 0)
                    + '</td><td>' + money(item.price)
                    + '</td><td>' + money(item.subtotal) + '</td></tr>';
            }).join('');

            document.getElementById('receiptItems').innerHTML = rows;
            document.getElementById('receiptSubtotal').textContent = money(sale.subtotal);
            document.getElementById('receiptDiscount').textContent = '-' + money(sale.discount || 0);
            document.getElementById('receiptTax').textContent = money(sale.tax);
            document.getElementById('receiptTotal').textContent = money(sale.total);
            document.getElementById('receiptPaid').textContent = money(sale.paid);
            document.getElementById('receiptChange').textContent = money(sale.change);
            var due = parseFloat(sale.due) || 0;
            document.getElementById('receiptDueRow').style.display = due > 0 ? 'block' : 'none';
            document.getElementById('receiptDue').textContent = money(due);

            if (typeof modal.showModal === 'function') {
                if (!modal.open) { modal.showModal(); }
            } else {
                modal.setAttribute('open', '');
            }
        }

        function closeReceipt() {
            if (!modal) { return; }
            if (typeof modal.close === 'function' && modal.open) {
                modal.close();
            } else {
                modal.removeAttribute('open');
            }
        }

        function receiptMarkup() {
            var storeEl = document.getElementById('pos-store');
            var store = {};
            try { store = storeEl ? JSON.parse(storeEl.textContent || '{}') : {}; } catch (e) { store = {}; }
            var invoice = document.getElementById('receiptInvoice').textContent;
            var date = document.getElementById('receiptDate').textContent;
            var payment = document.getElementById('receiptPayment').textContent;
            var cashier = document.getElementById('receiptCashier').textContent;
            var itemsHtml = document.getElementById('receiptItems').innerHTML;
            var subtotal = document.getElementById('receiptSubtotal').textContent;
            var discount = document.getElementById('receiptDiscount').textContent;
            var tax = document.getElementById('receiptTax').textContent;
            var total = document.getElementById('receiptTotal').textContent;
            var paid = document.getElementById('receiptPaid').textContent;
            var change = document.getElementById('receiptChange').textContent;
            var dueValue = document.getElementById('receiptDue').textContent;
            var dueVisible = document.getElementById('receiptDueRow').style.display !== 'none';

            return '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Receipt ' + escapeHtml(invoice) + '</title>'
                + '<style>'
                + 'body{font-family:"Courier New",Courier,monospace;width:58mm;margin:0 auto;padding:5mm;font-size:12px;}'
                + '.h{text-align:center;padding-bottom:8px;border-bottom:1px dashed #000;margin-bottom:8px;}'
                + '.h h2{font-size:16px;margin:0 0 4px;}'
                + '.h p{margin:2px 0;font-size:11px;}'
                + '.d{font-size:11px;margin-bottom:8px;}'
                + '.d p{display:flex;justify-content:space-between;margin:3px 0;}'
                + 'table{width:100%;border-collapse:collapse;font-size:11px;margin-bottom:8px;}'
                + 'th,td{padding:3px 2px;text-align:left;}'
                + 'th{border-bottom:1px solid #000;}'
                + '.t{margin-top:8px;padding-top:8px;border-top:1px dashed #000;font-size:11px;}'
                + '.t p{display:flex;justify-content:space-between;margin:4px 0;}'
                + '.t .total{font-size:14px;font-weight:bold;}'
                + '.f{text-align:center;margin-top:12px;padding-top:8px;border-top:1px dashed #000;font-style:italic;font-size:11px;}'
                + '@media print{body{width:58mm!important;}}'
                + '</style></head><body>'
                + '<div class="h"><h2>' + escapeHtml(store.name || 'Jeilo IMS') + '</h2>'
                + (store.address ? '<p>' + escapeHtml(store.address) + '</p>' : '')
                + (store.phone ? '<p>' + escapeHtml(store.phone) + '</p>' : '')
                + '<p><strong>SALES RECEIPT</strong></p></div>'
                + '<div class="d">'
                + '<p><strong>Invoice:</strong><span>' + escapeHtml(invoice) + '</span></p>'
                + '<p><strong>Date:</strong><span>' + escapeHtml(date) + '</span></p>'
                + '<p><strong>Cashier:</strong><span>' + escapeHtml(cashier) + '</span></p>'
                + '<p><strong>Payment:</strong><span>' + escapeHtml(payment) + '</span></p>'
                + '</div>'
                + '<table><thead><tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead><tbody>' + itemsHtml + '</tbody></table>'
                + '<div class="t">'
                + '<p>Subtotal:<span>' + escapeHtml(subtotal) + '</span></p>'
                + '<p>Discount:<span>' + escapeHtml(discount) + '</span></p>'
                + '<p>Tax:<span>' + escapeHtml(tax) + '</span></p>'
                + '<p class="total">Total:<span>' + escapeHtml(total) + '</span></p>'
                + '<p>Paid:<span>' + escapeHtml(paid) + '</span></p>'
                + (dueVisible ? '<p>Balance Due:<span>' + escapeHtml(dueValue) + '</span></p>' : '')
                + '<p>Change:<span>' + escapeHtml(change) + '</span></p>'
                + '</div>'
                + '<div class="f"><p>Thank you for shopping with us!</p></div>'
                + '</body></html>';
        }

        function printReceipt() {
            var w = window.open('', '_blank', 'width=400,height=600');
            if (!w) { showToast('Please allow pop-ups to print the receipt.', 'warning'); return; }
            w.document.open();
            w.document.write(receiptMarkup());
            w.document.close();
            w.focus();
            setTimeout(function () { w.print(); }, 150);
        }

        function lookupBarcode(code) {
            return fetch(BASE + 'pos/barcode?code=' + encodeURIComponent(code), {
                headers: { 'Accept': 'application/json' }
            })
                .then(function (res) { return res.json().catch(function () { return {}; }).then(function (data) { return { status: res.status, data: data }; }); })
                .then(function (result) {
                    if (result.status >= 400 || !result.data.success || !result.data.product) { return false; }
                    var product = normalizeProduct(result.data.product);
                    productMap[product.id] = product;
                    var existing = products.find(function (p) { return p.id === product.id; });
                    if (existing) {
                        existing.stock = product.stock;
                    } else {
                        products.unshift(product);
                    }
                    addToCart(product.id);
                    return true;
                })
                .catch(function () { return false; });
        }

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(function () { loadProducts(true); }, 250);
            });
            searchInput.addEventListener('keydown', function (e) {
                if (e.key !== 'Enter') { return; }
                e.preventDefault();

                var code = searchInput.value.trim();
                var exactAttempt = code.length >= 4 ? lookupBarcode(code) : Promise.resolve(false);

                exactAttempt.then(function (found) {
                    if (found) {
                        searchInput.value = '';
                        renderGrid();
                        return;
                    }
                    loadProducts(true).then(function () {
                        var match = products.find(function (p) {
                            return p.active && stockOf(p) > 0 && !isExpired(p);
                        });
                        if (match) {
                            addToCart(match.id);
                            searchInput.value = '';
                            loadProducts(true);
                        }
                    });
                });
            });
        }
        window.posLookupBarcode = function (code) {
            return lookupBarcode(code).then(function (found) {
                if (found) {
                    if (searchInput) { searchInput.value = ''; }
                    renderGrid();
                    showToast('Added product to cart!', 'success');
                } else {
                    showToast('No product matching barcode "' + code + '"', 'error');
                }
                return found;
            });
        };

        if (posBarcodeBtn) {
            posBarcodeBtn.addEventListener('click', function () {
                if (typeof window.BarcodeScanner === 'object') {
                    window.BarcodeScanner.open({
                        title: '📷 Scan Product Barcode',
                        showContinuousToggle: true,
                        continuous: true,
                        onScan: function (code) {
                            window.posLookupBarcode(code);
                        }
                    });
                } else if (searchInput) {
                    searchInput.focus();
                    var code = prompt('Scan barcode (or enter manually):');
                    if (code && code.length >= 2) {
                        window.posLookupBarcode(code);
                    }
                }
            });
        }
        if (loadMoreBtn) {
            loadMoreBtn.addEventListener('click', function () { loadProducts(false); });
        }
        if (amountPaidEl) {
            amountPaidEl.addEventListener('input', checkPayment);
            amountPaidEl.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && !completeBtn.disabled) {
                    e.preventDefault();
                    completeSale();
                }
            });
        }

        var exactCashBtn = document.getElementById('exactCashBtn');
        if (exactCashBtn && amountPaidEl) {
            exactCashBtn.addEventListener('click', function () {
                amountPaidEl.value = cartTotal().toFixed(2);
                checkPayment();
            });
        }

        document.querySelectorAll('.quick-cash-chip').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (!amountPaidEl) { return; }
                var val = btn.getAttribute('data-cash');
                var currentTotal = cartTotal();
                if (val === 'exact') {
                    amountPaidEl.value = currentTotal.toFixed(2);
                } else {
                    var inc = parseFloat(val) || 0;
                    var curr = parseFloat(amountPaidEl.value) || 0;
                    if (curr === 0) {
                        amountPaidEl.value = (Math.ceil(currentTotal / inc) * inc || inc).toFixed(2);
                    } else {
                        amountPaidEl.value = (curr + inc).toFixed(2);
                    }
                }
                checkPayment();
            });
        });
        if (paymentMethodEl) { paymentMethodEl.addEventListener('change', checkPayment); }
        function updateCustomerCreditInfo() {
            if (!customerEl || !creditDetailEl) { return; }
            if (!customerEl.value) {
                creditDetailEl.style.display = 'none';
                return;
            }
            var info = customerCreditInfo();
            if (info.limit > 0 || info.outstanding > 0) {
                creditDetailEl.style.display = 'block';
                creditDetailEl.textContent = 'Limit: ' + money(info.limit)
                    + ' | Used: ' + money(info.outstanding)
                    + ' | Available: ' + money(info.available);
            } else {
                creditDetailEl.style.display = 'none';
            }
        }
        if (customerEl) {
            customerEl.addEventListener('change', function () {
                updateCustomerCreditInfo();
                checkPayment();
            });
            updateCustomerCreditInfo();
        }
        [discountTypeEl, discountValueEl].forEach(function (el) {
            if (el) {
                el.addEventListener('input', renderCart);
                el.addEventListener('change', renderCart);
            }
        });
        if (splitToggleEl) {
            splitToggleEl.addEventListener('change', function () {
                splitMode = splitToggleEl.checked;
                if (splitMode && splitRowsEl && splitRowsEl.children.length === 0) {
                    addSplitRow('cash', '');
                }
                checkPayment();
            });
        }
        if (addSplitBtn) {
            addSplitBtn.addEventListener('click', function () { addSplitRow('cash', ''); });
        }
        if (categoriesEl) {
            categoriesEl.addEventListener('click', function (e) {
                var pill = e.target.closest('[data-category-id]');
                if (!pill) { return; }
                selectedCategoryId = parseInt(pill.getAttribute('data-category-id'), 10) || 0;
                categoriesEl.querySelectorAll('.pos-cat-pill').forEach(function (el) {
                    el.classList.toggle('active', el === pill);
                });
                loadProducts(true);
            });
        }
        if (holdCartBtn) {
            holdCartBtn.addEventListener('click', holdCurrentCart);
        }
        if (heldCartsBar) {
            heldCartsBar.addEventListener('click', function (e) {
                var resumeBtn = e.target.closest('[data-hold-resume]');
                if (resumeBtn) {
                    resumeHeldCart(parseInt(resumeBtn.getAttribute('data-hold-resume'), 10));
                    return;
                }
                var dropBtn = e.target.closest('[data-hold-drop]');
                if (dropBtn) {
                    var idx = parseInt(dropBtn.getAttribute('data-hold-drop'), 10);
                    heldCarts.splice(idx, 1);
                    saveHeldCarts();
                    renderHeldCarts();
                }
            });
        }
        if (favouritesEl) {
            favouritesEl.addEventListener('click', function (e) {
                var btn = e.target.closest('[data-fav-id]');
                if (btn) { addToCart(parseInt(btn.getAttribute('data-fav-id'), 10)); }
            });
        }
        /* ---------- POS Mobile View Switcher Tabs ---------- */
        var tabShowProducts = document.getElementById('tabShowProducts');
        var tabShowCart = document.getElementById('tabShowCart');
        var posProductsPane = document.getElementById('posProductsPane');
        var posCartPane = document.getElementById('posCartPane');

        if (tabShowProducts && tabShowCart) {
            tabShowProducts.addEventListener('click', function () {
                tabShowProducts.classList.add('active');
                tabShowCart.classList.remove('active');
                if (posProductsPane) { posProductsPane.classList.remove('pos-pane-hidden'); }
                if (posCartPane) { posCartPane.classList.add('pos-pane-hidden'); }
            });
            tabShowCart.addEventListener('click', function () {
                tabShowCart.classList.add('active');
                tabShowProducts.classList.remove('active');
                if (posCartPane) { posCartPane.classList.remove('pos-pane-hidden'); }
                if (posProductsPane) { posProductsPane.classList.add('pos-pane-hidden'); }
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'F2') { e.preventDefault(); if (searchInput) { searchInput.focus(); } }
            else if (e.key === 'F4') { e.preventDefault(); if (customerEl) { customerEl.focus(); } }
            else if (e.key === 'F8') { e.preventDefault(); if (!completeBtn.disabled) { completeSale(); } }
            else if (e.key === 'F9') {
                e.preventDefault();
                if (cart.length > 0) {
                    askConfirm('Clear all items from the current sale?', function () {
                        resetSaleForm();
                    });
                }
            }
            else if (e.key === 'Escape' && modal && modal.open) { closeReceipt(); }
        });
        if (completeBtn) { completeBtn.addEventListener('click', completeSale); }
        if (clearCartBtn) {
            clearCartBtn.addEventListener('click', function () {
                if (cart.length === 0) { return; }
                askConfirm('Clear all items from the current sale?', function () {
                    resetSaleForm();
                });
            });
        }
        if (cartItemsEl) {
            cartItemsEl.addEventListener('click', function (e) {
                var btn = e.target.closest('button[data-act]');
                if (!btn) { return; }
                var id = parseInt(btn.getAttribute('data-id'), 10);
                var act = btn.getAttribute('data-act');
                if (act === 'inc') { updateQty(id, 1); }
                else if (act === 'dec') { updateQty(id, -1); }
                else if (act === 'del') { cart = cart.filter(function (i) { return i.id !== id; }); renderCart(); }
            });
            cartItemsEl.addEventListener('change', function (e) {
                var input = e.target.closest('input.qty-input[data-act="set"]');
                if (!input) { return; }
                setQty(parseInt(input.getAttribute('data-id'), 10), input.value);
            });
        }
        var printBtn = document.getElementById('printReceiptBtn');
        var closeBtn = document.getElementById('closeReceiptBtn');
        var newSaleBtn = document.getElementById('newSaleBtn');
        if (printBtn) { printBtn.addEventListener('click', printReceipt); }
        if (closeBtn) { closeBtn.addEventListener('click', closeReceipt); }
        if (newSaleBtn) {
            newSaleBtn.addEventListener('click', function () {
                closeReceipt();
                if (searchInput) { searchInput.focus(); }
            });
        }
        if (modal) {
            modal.addEventListener('click', function (e) { if (e.target === modal) { closeReceipt(); } });
        }
        renderHeldCarts();
        renderCart();
        loadProducts(true);
    }

    /* ============================================================
       Purchase order module
       ============================================================ */
    var purchaseForm = document.getElementById('purchaseForm');
    if (purchaseForm) {
        var pProductsEl = document.getElementById('purchase-products');
        var pProducts = [];
        if (pProductsEl) {
            try { pProducts = JSON.parse(pProductsEl.textContent || '[]'); } catch (e) { pProducts = []; }
        }
        var pBody = document.getElementById('purchaseItemsBody');
        var pTotalEl = document.getElementById('purchaseTotal');
        var addBtn = document.getElementById('addPurchaseRowBtn');

        function productOptions(selectedId) {
            return '<option value="">-- Select Product --</option>' + pProducts.map(function (p) {
                return '<option value="' + p.id + '"' + (String(p.id) === String(selectedId) ? ' selected' : '') + '>' + escapeHtml(p.name) + ' (' + escapeHtml(p.sku || '') + ')</option>';
            }).join('');
        }

        function rowMarkup(selectedId) {
            return '<tr class="purchase-row">'
                + '<td><select name="items[0][product_id]" class="p-product">' + productOptions(selectedId) + '</select></td>'
                + '<td><input type="number" name="items[0][quantity]" class="p-qty" min="1" step="1" value="1"></td>'
                + '<td><input type="number" name="items[0][cost_price]" class="p-cost" min="0" step="0.01" value="0"></td>'
                + '<td class="text-right p-sub">' + money(0) + '</td>'
                + '<td><button type="button" class="btn btn-sm btn-danger p-remove">&times;</button></td>'
                + '</tr>';
        }

        function renumberRows() {
            pBody.querySelectorAll('.purchase-row').forEach(function (tr, idx) {
                var fields = {
                    product_id: tr.querySelector('.p-product'),
                    quantity: tr.querySelector('.p-qty'),
                    cost_price: tr.querySelector('.p-cost')
                };
                Object.keys(fields).forEach(function (key) {
                    fields[key].setAttribute('name', 'items[' + idx + '][' + key + ']');
                });
            });
            updateTotals();
        }

        function updateTotals() {
            var total = 0;
            pBody.querySelectorAll('.purchase-row').forEach(function (tr) {
                var qty = parseFloat(tr.querySelector('.p-qty').value) || 0;
                var cost = parseFloat(tr.querySelector('.p-cost').value) || 0;
                var sub = qty * cost;
                tr.querySelector('.p-sub').textContent = money(sub);
                total += sub;
            });
            pTotalEl.textContent = money(total);
        }

        function addRow(selectedId) {
            pBody.insertAdjacentHTML('beforeend', rowMarkup(selectedId || ''));
            var rows = pBody.querySelectorAll('.purchase-row');
            var row = rows[rows.length - 1];

            row.querySelector('.p-remove').addEventListener('click', function () {
                row.remove();
                renumberRows();
            });
            row.querySelector('.p-qty').addEventListener('input', updateTotals);
            row.querySelector('.p-cost').addEventListener('input', updateTotals);
            row.querySelector('.p-product').addEventListener('change', function () {
                var selected = pProducts.find(function (p) { return String(p.id) === String(row.querySelector('.p-product').value); });
                if (selected) { row.querySelector('.p-cost').value = Number(selected.cost_price || 0).toFixed(2); }
                updateTotals();
            });
            renumberRows();
        }

        if (addBtn) { addBtn.addEventListener('click', function () { addRow(); }); }
        addRow();

        purchaseForm.addEventListener('submit', function (e) {
            var empty = true;
            pBody.querySelectorAll('.purchase-row').forEach(function (tr) {
                if (tr.querySelector('.p-product').value !== '') { empty = false; }
            });
            if (empty) {
                e.preventDefault();
                showToast('Add at least one item to the purchase order.', 'error');
            }
        });
    }

    /* ---------- Users Page Edit Modal ---------- */
    var editUserModal = document.getElementById('editUserModal');
    var editUserForm = document.getElementById('editUserForm');
    if (editUserModal && editUserForm) {
        var editUserClose = document.getElementById('closeEditUserModal');
        var editUserCancel = document.getElementById('cancelEditUserModal');
        var closeUserModal = function () {
            if (typeof editUserModal.close === 'function' && editUserModal.open) {
                editUserModal.close();
            } else {
                editUserModal.removeAttribute('open');
            }
        };

        document.querySelectorAll('.btn-edit-user').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = btn.getAttribute('data-user-id');
                editUserForm.setAttribute('action', BASE + 'users/' + encodeURIComponent(id));
                document.getElementById('edit_user_name').value = btn.getAttribute('data-user-name') || '';
                document.getElementById('edit_user_email').value = btn.getAttribute('data-user-email') || '';
                document.getElementById('edit_user_role').value = btn.getAttribute('data-user-role') || 'cashier';
                document.getElementById('edit_user_store').value = btn.getAttribute('data-user-store') || '';
                document.getElementById('edit_user_active').checked = btn.getAttribute('data-user-active') === '1';
                document.getElementById('edit_user_password').value = '';

                if (typeof editUserModal.showModal === 'function') {
                    editUserModal.showModal();
                } else {
                    editUserModal.setAttribute('open', '');
                }
            });
        });

        if (editUserClose) { editUserClose.addEventListener('click', closeUserModal); }
        if (editUserCancel) { editUserCancel.addEventListener('click', closeUserModal); }
        editUserModal.addEventListener('click', function (e) {
            if (e.target === editUserModal) { closeUserModal(); }
        });
    }

    /* ---------- Universal Barcode Scanner Button Hook ---------- */
    document.querySelectorAll('.btn-barcode-scan').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var targetSelector = btn.getAttribute('data-target') || '#barcode';
            var targetEl = document.querySelector(targetSelector);
            if (typeof window.BarcodeScanner === 'object') {
                window.BarcodeScanner.open({
                    title: '📷 Scan Product Barcode',
                    showContinuousToggle: false,
                    continuous: false,
                    onScan: function (code) {
                        if (targetEl) {
                            targetEl.value = code;
                            targetEl.dispatchEvent(new Event('input', { bubbles: true }));
                            targetEl.dispatchEvent(new Event('change', { bubbles: true }));
                            targetEl.focus();
                        }
                        if (typeof showToast === 'function') {
                            showToast('Barcode captured: ' + code, 'success');
                        }
                    }
                });
            }
        });
    });
})();
