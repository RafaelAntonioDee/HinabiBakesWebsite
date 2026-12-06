<main class="max-w-7xl mx-auto px-4 py-12 flex-grow w-full" x-data="cartPage()">
    <div class="text-center max-w-2xl mx-auto mb-10 space-y-2">
        <h1 class="text-3xl md:text-4xl font-extrabold text-amber-950">Your Cart</h1>
        <p class="text-gray-600 text-sm">Review your selected treats before placing your order.</p>
    </div>

    <template x-if="items.length === 0">
        <div class="bg-white rounded-xl shadow-md border border-amber-100 p-12 text-center">
            <svg class="w-16 h-16 text-amber-300 mx-auto mb-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/>
            </svg>
            <h2 class="text-xl font-bold text-gray-800 mb-2">Your cart is empty</h2>
            <p class="text-gray-500 text-sm mb-6">Browse our fresh bakes menu and add some treats.</p>
            <a href="<?= url('/products') ?>" class="inline-block bg-amber-800 hover:bg-amber-900 text-white font-bold py-3 px-6 rounded-lg shadow transition duration-150 text-sm">
                Browse Menu
            </a>
        </div>
    </template>

    <template x-if="items.length > 0">
        <div class="space-y-6">
            <div class="bg-white rounded-xl shadow-md border border-amber-100 overflow-hidden">
                <div class="divide-y divide-amber-50">
                    <template x-for="(item, index) in items" :key="item.id">
                        <div class="flex items-center gap-4 p-4 sm:p-5 hover:bg-amber-50/30 transition">
                            <img :src="item.image_url" :alt="item.name" class="w-20 h-20 sm:w-24 sm:h-24 rounded-lg object-cover border border-amber-100 flex-shrink-0">

                            <div class="flex-grow min-w-0">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <h3 class="text-base font-bold text-gray-900 truncate" x-text="item.name"></h3>
                                        <span class="text-xs uppercase tracking-wider font-semibold px-2 py-0.5 rounded mt-1 inline-block"
                                              :class="item.category_id == 2 ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800'"
                                              x-text="item.category_name"></span>
                                        <p x-show="item.customer_note" x-cloak class="text-xs text-amber-800 mt-1 italic">
                                            Item note: <span x-text="item.customer_note"></span>
                                        </p>
                                    </div>
                                    <span class="text-amber-700 font-bold text-base whitespace-nowrap" x-text="'₱' + (parseFloat(item.price) * item.qty).toFixed(2)"></span>
                                </div>

                                <div class="flex items-center justify-between mt-3">
                                    <div class="flex items-center border border-gray-300 rounded-lg overflow-hidden">
                                        <button type="button" @click="updateQty(index, -1)"
                                                class="px-3 py-1.5 text-gray-600 hover:bg-amber-50 transition text-sm font-bold cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14"/></svg>
                                        </button>
                                        <input type="text"
                                               inputmode="numeric"
                                               :value="item.qty"
                                               @input="onQtyInput(index, $event.target.value, $event.target)"
                                               @change="setQty(index, $event.target.value, $event.target)"
                                               @blur="setQty(index, $event.target.value, $event.target)"
                                               aria-label="Quantity"
                                               class="w-12 py-1.5 text-sm font-semibold text-gray-800 bg-white text-center border-x border-gray-200 focus:outline-none focus:bg-amber-50/40">
                                        <button type="button" @click="updateQty(index, 1)"
                                                :disabled="item.qty >= 99"
                                                class="px-3 py-1.5 text-gray-600 hover:bg-amber-50 transition text-sm font-bold cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-white">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                                        </button>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs text-gray-400" x-text="'₱' + parseFloat(item.price).toFixed(2) + ' / ' + (item.unit || 'each')"></span>
                                    </div>
                                    <button type="button" @click="removeItem(index)"
                                            class="text-rose-500 hover:text-rose-700 transition cursor-pointer p-1" title="Remove item">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
                                        </svg>
                                    </button>
                                </div>
                                <div x-show="isItemOverStock(item)" x-cloak class="mt-2 flex items-center justify-between gap-2 rounded-lg bg-amber-50 border border-amber-200 px-3 py-1.5 text-xs text-amber-950">
                                    <span>Only <strong x-text="maxQtyFor(item)"></strong> in stock. You can pre-order more!</span>
                                    <a :href="'<?= url('/preorder') ?>?product_id=' + (item.product_id || 0) + '&qty=' + (parseInt(item.qty, 10) || 1)"
                                       class="font-bold text-amber-800 hover:text-amber-950 underline whitespace-nowrap">
                                        Pre-Order
                                    </a>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-md border border-amber-100 p-6">
                <h2 class="text-lg font-bold text-amber-950 mb-4">Order Summary</h2>
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between text-gray-600">
                        <span>Subtotal (<span x-text="totalItems()"></span> items)</span>
                        <span class="font-semibold text-gray-800" x-text="'₱' + subtotal().toFixed(2)"></span>
                    </div>
                    <div class="border-t border-amber-100 pt-3 flex justify-between text-base">
                        <span class="font-bold text-amber-950">Total</span>
                        <span class="font-bold text-amber-800 text-lg" x-text="'₱' + subtotal().toFixed(2)"></span>
                    </div>
                </div>

                <div class="mt-5 pt-4 border-t border-amber-100">
                    <label for="cart-order-note" class="block text-xs font-bold uppercase tracking-wider text-amber-900 mb-1.5">
                        Order Note <span class="text-[11px] font-normal normal-case text-gray-500">(Optional)</span>
                    </label>
                    <textarea id="cart-order-note"
                              x-model="orderNote"
                              @input="saveOrderNote()"
                              rows="2"
                              maxlength="300"
                              placeholder="Special baking requests, gift message, etc."
                              class="w-full px-3.5 py-2 text-sm border border-gray-300 rounded-lg bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-800 focus:border-amber-800 transition resize-none"></textarea>
                </div>

                <div x-show="cartError" x-cloak class="mt-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium" x-text="cartError"></div>

                <div x-show="hasStockIssue()" x-cloak class="mt-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                    One or more items exceed available stock. Adjust quantities to available stock or use Pre-Order before checking out.
                </div>

                <div x-show="!isSubtotalEnough()" x-cloak class="mt-4 p-3 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-xs font-medium">
                    Minimum order is <strong>₱100.00</strong>. Add <strong x-text="'₱' + amountToMinimum().toFixed(2)"></strong> more to proceed to checkout.
                </div>

                <div class="mt-5 space-y-3">
                    <a :href="canCheckout() ? '<?= url('/checkout') ?>' : '#'"
                       @click="if (!canCheckout()) $event.preventDefault()"
                       :aria-disabled="!canCheckout()"
                       :class="canCheckout() ? 'bg-amber-800 hover:bg-amber-900 text-white cursor-pointer' : 'bg-stone-300 text-stone-500 cursor-not-allowed pointer-events-none'"
                       class="block w-full font-bold py-3 px-6 rounded-lg shadow transition duration-150 text-sm text-center">
                        Proceed to Checkout
                    </a>
                    <a href="<?= url('/products') ?>" class="block w-full text-center text-amber-800 font-semibold hover:underline text-sm py-2">
                        Continue Shopping
                    </a>
                </div>
            </div>

 
            <div class="text-center">
                <button type="button" @click="clearCart()" class="text-sm text-rose-500 hover:text-rose-700 font-medium transition cursor-pointer">
                    Clear Entire Cart
                </button>
            </div>
        </div>
    </template>
</main>

<script>
function cartPage() {
    const normalize = (rows) => (rows || []).map(item => ({
        ...item,
        qty: Math.max(1, parseInt(item.quantity ?? item.qty, 10) || 1)
    }));

    return {
        items: normalize(<?= json_encode($cart ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>),
        orderNote: sessionStorage.getItem('hinabi_order_note') || '',
        cartError: '',
        syncTimers: {},
        syncVersions: {},
        pendingPrevQty: {},

        maxQtyFor(item) {
            const stock = parseInt(item && item.stock, 10);
            return (!isNaN(stock) && stock >= 0) ? Math.min(99, stock) : 99;
        },

        isItemOverStock(item) {
            return (parseInt(item && item.qty, 10) || 1) > this.maxQtyFor(item);
        },

        hasStockIssue() {
            return this.items.some(i => this.isItemOverStock(i) || (parseInt(i.stock, 10) || 0) <= 0);
        },

        isSubtotalEnough() {
            return this.subtotal() >= 100;
        },

        canCheckout() {
            return this.isSubtotalEnough() && !this.hasStockIssue();
        },

        amountToMinimum() {
            return Math.max(0, 100 - this.subtotal());
        },

        saveOrderNote() {
            sessionStorage.setItem('hinabi_order_note', this.orderNote || '');
        },

        emitCartUpdated() {
            window.dispatchEvent(new CustomEvent('cart-updated', {
                detail: {
                    itemCount: this.totalItems(),
                    subtotal: this.subtotal()
                }
            }));
        },

        scheduleSync(index, targetQty) {
            const item = this.items[index];
            if (!item) return;
            const cartId = item.id;
            if (typeof this.pendingPrevQty[cartId] === 'undefined') {
                this.pendingPrevQty[cartId] = item.qty;
            }

            item.qty = targetQty;
            item.quantity = targetQty;
            item.sub_total = (parseFloat(item.price) * targetQty).toFixed(2);
            this.emitCartUpdated();

            if (this.syncTimers[cartId]) {
                clearTimeout(this.syncTimers[cartId]);
            }
            const nextVer = (this.syncVersions[cartId] || 0) + 1;
            this.syncVersions[cartId] = nextVer;

            this.syncTimers[cartId] = setTimeout(() => {
                delete this.syncTimers[cartId];
                const rollbackQty = this.pendingPrevQty[cartId];
                delete this.pendingPrevQty[cartId];

                $.ajax({
                    url: '<?= url('/cart/update') ?>',
                    method: 'POST',
                    contentType: 'application/json',
                    dataType: 'json',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    data: JSON.stringify({ cart_id: cartId, quantity: targetQty })
                }).done((res) => {
                    if (this.syncVersions[cartId] !== nextVer) return;
                    if (res && res.success) {
                        this.cartError = '';
                        if (!this.syncTimers[cartId] && !this.hasStockIssue()) {
                            this.items = normalize(res.items);
                            window.dispatchEvent(new CustomEvent('cart-updated', { detail: res }));
                        }
                    } else {
                        this.cartError = (res && (res.error || res.message)) ? (res.error || res.message) : 'Could not update quantity.';
                        const target = this.items.find(i => i.id === cartId);
                        if (target && typeof rollbackQty !== 'undefined') {
                            target.qty = rollbackQty;
                            target.quantity = rollbackQty;
                            this.emitCartUpdated();
                        }
                    }
                }).fail((xhr) => {
                    if (this.syncVersions[cartId] !== nextVer) return;
                    const json = xhr && xhr.responseJSON ? xhr.responseJSON : null;
                    this.cartError = (json && (json.error || json.message)) ? (json.error || json.message) : 'Could not update quantity.';
                    const target = this.items.find(i => i.id === cartId);
                    if (target && typeof rollbackQty !== 'undefined') {
                        target.qty = rollbackQty;
                        target.quantity = rollbackQty;
                        this.emitCartUpdated();
                    }
                });
            }, 250);
        },

        onQtyInput(index, rawValue, inputEl) {
            const item = this.items[index];
            if (!item) return;
            const cleaned = String(rawValue).replace(/\D/g, '');
            if (inputEl && inputEl.value !== cleaned) inputEl.value = cleaned;
            if (cleaned === '') return;
            const parsed = parseInt(cleaned, 10);
            if (isNaN(parsed)) return;
            const clamped = Math.max(1, Math.min(99, parsed));
            if (inputEl && parsed > 99) inputEl.value = 99;

            if (clamped > this.maxQtyFor(item)) {
                if (this.syncTimers[item.id]) {
                    clearTimeout(this.syncTimers[item.id]);
                    delete this.syncTimers[item.id];
                }
                this.syncVersions[item.id] = (this.syncVersions[item.id] || 0) + 1;
                item.qty = clamped;
                item.quantity = clamped;
                item.sub_total = (parseFloat(item.price) * clamped).toFixed(2);
                this.emitCartUpdated();
            }
        },

        setQty(index, rawValue, inputEl) {
            const item = this.items[index];
            if (!item) return;
            this.cartError = '';
            const parsed = parseInt(rawValue, 10);
            const clamped = isNaN(parsed) ? 1 : Math.max(1, Math.min(99, parsed));
            if (inputEl) inputEl.value = clamped;
            if (clamped > this.maxQtyFor(item)) {
                if (this.syncTimers[item.id]) {
                    clearTimeout(this.syncTimers[item.id]);
                    delete this.syncTimers[item.id];
                }
                this.syncVersions[item.id] = (this.syncVersions[item.id] || 0) + 1;
                item.qty = clamped;
                item.quantity = clamped;
                item.sub_total = (parseFloat(item.price) * clamped).toFixed(2);
                this.emitCartUpdated();
                return;
            }
            if (clamped === item.qty) return;
            this.scheduleSync(index, clamped);
        },

        updateQty(index, delta) {
            const item = this.items[index];
            if (!item) return;
            this.cartError = '';
            const newQty = item.qty + delta;
            if (newQty < 1) {
                this.removeItem(index);
                return;
            }
            const clamped = Math.min(99, newQty);
            if (clamped === item.qty) return;
            if (clamped > this.maxQtyFor(item)) {
                if (this.syncTimers[item.id]) {
                    clearTimeout(this.syncTimers[item.id]);
                    delete this.syncTimers[item.id];
                }
                this.syncVersions[item.id] = (this.syncVersions[item.id] || 0) + 1;
                item.qty = clamped;
                item.quantity = clamped;
                item.sub_total = (parseFloat(item.price) * clamped).toFixed(2);
                this.emitCartUpdated();
                return;
            }
            this.scheduleSync(index, clamped);
        },

        removeItem(index) {
            const item = this.items[index];
            if (!item) return;
            window.showConfirmModal('Are you sure you want to remove "' + (item.name || 'this item') + '" from your cart?', () => {
                $.ajax({
                    url: '<?= url('/cart/remove') ?>',
                    method: 'POST',
                    contentType: 'application/json',
                    dataType: 'json',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    data: JSON.stringify({ cart_id: item.id })
                }).done((res) => {
                    if (res && res.success) {
                        this.items = normalize(res.items);
                        window.dispatchEvent(new CustomEvent('cart-updated', { detail: res }));
                    }
                });
            }, 'Yes, Remove');
        },

        clearCart() {
            window.showConfirmModal('Are you sure you want to clear your entire cart?', () => {
                $.ajax({
                    url: '<?= url('/cart/clear') ?>',
                    method: 'POST',
                    dataType: 'json',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                }).done((res) => {
                    if (res && res.success) {
                        this.items = [];
                        window.dispatchEvent(new CustomEvent('cart-updated', { detail: res }));
                    }
                });
            }, 'Yes, Clear Cart');
        },

        subtotal() {
            return this.items.reduce((sum, item) => sum + (parseFloat(item.price) * item.qty), 0);
        },

        totalItems() {
            return this.items.reduce((sum, item) => sum + item.qty, 0);
        }
    };
}
</script>
