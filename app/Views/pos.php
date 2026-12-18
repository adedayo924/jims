<?php
/** @var array<int, array<string, mixed>> $customers */
/** @var array<int, array<string, mixed>> $categories */
/** @var array<int, array<string, mixed>> $distributors */
/** @var array<string, mixed> $store */
/** @var array<string, mixed>|null $shift */
$symbol = $store['currency_symbol'] ?? '₦';
$currency = strtoupper((string) ($store['currency'] ?? 'NGN'));
$quickChips = match (true) {
    in_array($currency, ['NGN', 'KES'], true) => [500, 1000, 5000],
    in_array($currency, ['GHS', 'ZAR', 'INR'], true) => [50, 100, 500],
    default => [10, 20, 50],
};
?>
<div id="posApp" class="pos-wrap">
    <div class="pos-mobile-nav" id="posMobileNav">
        <button type="button" class="pos-mobile-tab active" id="tabShowProducts">Products</button>
        <button type="button" class="pos-mobile-tab" id="tabShowCart">Cart <span id="mobileCartBadge" class="badge badge-primary">0</span></button>
    </div>
    <section class="pos-products-pane" id="posProductsPane">
        <?php if ($shift === null): ?>
        <div class="alert alert-error pos-shift-warning" role="status">
            No cash shift is open. Cash sales will not be tied to a drawer. <a href="<?= e(url('/shifts')) ?>">Open a shift</a>
        </div>
        <?php endif; ?>
        <div class="pos-search">
            <label class="sr-only" for="posSearch">Search products</label>
            <input type="search" id="posSearch" class="search" placeholder="Search products by name, SKU or barcode..." autocomplete="off">
            <span class="pos-count muted" id="posCount" aria-live="polite"></span>
            <button type="button" class="btn btn-sm pos-barcode" id="posBarcodeBtn" aria-label="Scan barcode" title="Scan with phone camera or barcode reader">📷 Scan</button>
        </div>
        <?php if (!empty($categories)): ?>
        <div class="pos-categories" id="posCategories" role="group" aria-label="Filter by category">
            <button type="button" class="pos-cat-pill active" data-category-id="0">All</button>
            <?php foreach ($categories as $cat): ?>
                <button type="button" class="pos-cat-pill" data-category-id="<?= (int) $cat['id'] ?>"><?= e($cat['name']) ?></button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div class="pos-favourites" id="posFavourites" aria-label="Favourite products"></div>
        <div class="products-grid" id="posGrid"></div>
        <div class="empty" id="posEmpty" style="display:none;" role="status">No products match your search.</div>
        <button type="button" class="btn btn-block" id="posLoadMore" style="display:none;">Load more products</button>
    </section>

    <aside class="pos-cart-pane pos-pane-hidden" id="posCartPane">
        <div class="cart-head">
            <h2>Current Sale</h2>
            <div class="cart-head-actions">
                <button type="button" class="btn btn-sm" id="holdCartBtn" title="Park current cart to resume later">Hold</button>
                <button type="button" class="btn btn-sm" id="clearCartBtn">Clear</button>
            </div>
        </div>
        <div id="heldCartsBar" class="held-carts-bar" style="display:none;" aria-live="polite"></div>

        <div class="pos-cart-scroll">
            <div class="cart-items" id="cartItems">
                <div class="empty-cart">No items in cart</div>
            </div>

            <div class="cart-summary">
                <div class="summary-row"><span>Subtotal</span><span id="subtotal"><?= e($symbol) ?>0.00</span></div>
                <div class="summary-row"><span>Discount</span><span id="discountDisplay">-<?= e($symbol) ?>0.00</span></div>
                <div class="summary-row"><span>Tax</span><span id="tax"><?= e($symbol) ?>0.00</span></div>
                <div class="summary-row summary-total"><span>Total</span><span id="total"><?= e($symbol) ?>0.00</span></div>
            </div>

            <div class="payment-section">
                <div class="form-group">
                    <label for="posCustomer">Customer</label>
                    <select id="posCustomer">
                        <option value="">Walk-in Customer</option>
                        <?php foreach ($customers as $cust): ?>
                            <option value="<?= (int) $cust['id'] ?>"
                                    data-credit-limit="<?= e((string) ($cust['credit_limit'] ?? 0)) ?>"
                                    data-outstanding="<?= e((string) ($cust['outstanding'] ?? 0)) ?>"><?= e($cust['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="hint" id="creditHint">Credit sales require a customer with available credit.</small>
                    <div id="creditDetail" class="pos-credit-detail" style="display:none;"></div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="discountType">Discount Type</label>
                        <select id="discountType">
                            <option value="none">None</option>
                            <option value="percent">Percent (%)</option>
                            <option value="fixed">Fixed Amount</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="discountValue">Discount Value</label>
                        <input type="number" id="discountValue" min="0" step="0.01" value="0">
                    </div>
                </div>
                <?php if (!empty($distributors)): ?>
                <div class="form-group">
                    <label for="posDistributor">Distributor</label>
                    <select id="posDistributor">
                        <option value="">None</option>
                        <?php foreach ($distributors as $d): ?>
                            <option value="<?= (int) $d['id'] ?>"><?= e($d['name']) ?><?= !empty($d['code']) ? ' (' . e($d['code']) . ')' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <div class="form-group">
                    <label for="paymentMethod">Payment Method</label>
                    <select id="paymentMethod">
                        <option value="cash">Cash</option>
                        <option value="card">Card</option>
                        <option value="mobile">Mobile Payment</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="credit">Credit (Pay Later)</option>
                    </select>
                </div>
                <div class="form-group">
                    <div class="pos-tender-head">
                        <label for="amountPaid" id="amountPaidLabel">Amount Tendered</label>
                        <button type="button" id="exactCashBtn" class="pos-match-btn">Match Total</button>
                    </div>
                    <input type="number" id="amountPaid" step="0.01" min="0" placeholder="Amount paid">
                    <div class="quick-cash-row" id="quickCashRow">
                        <button type="button" class="quick-cash-chip" data-cash="exact">Exact</button>
                        <?php foreach ($quickChips as $chip): ?>
                            <button type="button" class="quick-cash-chip" data-cash="<?= (int) $chip ?>">+<?= number_format($chip) ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <label class="checkbox-label">
                    <input type="checkbox" id="splitToggle">
                    Split payment across methods
                </label>
                <div id="splitPayments" class="split-payments" style="display:none;">
                    <div class="split-head">
                        <span>Method</span>
                        <span>Amount</span>
                        <span></span>
                    </div>
                    <div id="splitRows"></div>
                    <button type="button" class="btn btn-sm" id="addSplitBtn">+ Add Payment</button>
                </div>
            </div>
        </div>

        <div class="pos-cart-footer">
            <div class="summary-row" id="dueRow" style="display:none;">
                <span>Balance Due</span>
                <span id="due"><?= e($symbol) ?>0.00</span>
            </div>
            <div class="summary-row" id="changeRow" style="display:none;">
                <span>Change</span>
                <span id="change"><?= e($symbol) ?>0.00</span>
            </div>
            <button type="button" id="completeBtn" class="btn btn-success btn-block btn-lg" disabled>Complete Sale</button>
            <p class="pos-shortcuts muted">F2 search &middot; F4 customer &middot; F8 complete &middot; F9 clear &middot; Esc close</p>
        </div>
    </aside>
</div>

<dialog class="receipt-modal" id="receiptModal" aria-labelledby="receiptHeading">
    <div class="receipt-content">
        <div class="receipt-header">
            <h2 id="receiptHeading"><?= e($store['name'] ?? 'Jeilo IMS') ?></h2>
            <?php if (!empty($store['address'])): ?><p><?= e($store['address']) ?></p><?php endif; ?>
            <?php if (!empty($store['phone'])): ?><p><?= e($store['phone']) ?></p><?php endif; ?>
            <p class="receipt-title">SALES RECEIPT</p>
        </div>
        <div class="receipt-details">
            <p><strong>Invoice:</strong> <span id="receiptInvoice"></span></p>
            <p><strong>Date:</strong> <span id="receiptDate"></span></p>
            <p><strong>Cashier:</strong> <span id="receiptCashier"><?= e(auth_user()['name'] ?? '') ?></span></p>
            <p><strong>Payment:</strong> <span id="receiptPayment"></span></p>
        </div>
        <table class="receipt-items">
            <caption class="sr-only">Receipt items</caption>
            <thead>
                <tr><th scope="col">Item</th><th scope="col">Qty</th><th scope="col">Price</th><th scope="col">Total</th></tr>
            </thead>
            <tbody id="receiptItems"></tbody>
        </table>
        <div class="receipt-totals">
            <p>Subtotal: <span id="receiptSubtotal"></span></p>
            <p>Discount: <span id="receiptDiscount"></span></p>
            <p>Tax: <span id="receiptTax"></span></p>
            <p class="total">Total: <span id="receiptTotal"></span></p>
            <p>Paid: <span id="receiptPaid"></span></p>
            <p id="receiptDueRow" style="display:none;">Balance Due: <span id="receiptDue"></span></p>
            <p>Change: <span id="receiptChange"></span></p>
        </div>
        <div class="receipt-footer">
            <p>Thank you for shopping with us!</p>
        </div>
        <div class="receipt-buttons">
            <button type="button" id="closeReceiptBtn" class="btn">Close</button>
            <button type="button" id="printReceiptBtn" class="btn btn-primary">Print / Save PDF</button>
            <button type="button" id="newSaleBtn" class="btn btn-success">New Sale</button>
        </div>
    </div>
</dialog>
