<?php
    $minDeadline = date('Y-m-d\TH:i', strtotime('+24 hours'));
    $defaultDeadline = date('Y-m-d\TH:i', strtotime('+2 days 14:00'));
?>
<main class="max-w-7xl mx-auto px-4 py-12 flex-grow w-full"
      x-data="preOrderPage()"
      @delivery-location-saved.window="onAddressSaved($event.detail)">

    <div class="text-center max-w-2xl mx-auto mb-10 space-y-2">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-purple-100 text-purple-800 text-xs font-bold uppercase tracking-wider">
            Advance Batch Request
        </span>
        <h1 class="text-3xl md:text-4xl font-extrabold text-amber-950">Schedule a Pre-Order</h1>
        <p class="text-gray-600 text-sm">Need more than our ready stock or planning for an event? Pick your treats and set your target date &amp; time.</p>
    </div>

    <div class="grid lg:grid-cols-5 gap-8">
        <!-- Left 3 Cols: Items, Deadline, Address, Payment -->
        <div class="lg:col-span-3 space-y-6">
            <!-- 1. Select Products & Quantities -->
            <div class="bg-white rounded-xl shadow-md border border-amber-100 p-6">
                <div class="flex items-center justify-between gap-3 mb-4">
                    <h2 class="text-lg font-bold text-amber-950 flex items-center gap-2">
                        <svg class="w-5 h-5 text-amber-700" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007z"/>
                        </svg>
                        Pre-Order Items
                    </h2>
                    <div class="flex items-center gap-2">
                        <select x-model="addProductId"
                                class="text-xs px-3 py-2 border border-gray-300 rounded-lg bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-800">
                            <option value="">+ Add another item...</option>
                            <template x-for="p in availableCatalog()" :key="p.id">
                                <option :value="p.id" x-text="p.name + ' (₱' + parseFloat(p.price).toFixed(2) + ')'"></option>
                            </template>
                        </select>
                        <button type="button" @click="addCatalogItem()"
                                :disabled="!addProductId"
                                class="px-3 py-2 bg-amber-800 hover:bg-amber-900 text-white text-xs font-bold rounded-lg transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                            Add
                        </button>
                    </div>
                </div>

                <template x-if="selectedItems.length === 0">
                    <div class="p-6 rounded-xl border border-dashed border-amber-200 bg-amber-50/40 text-center text-sm text-gray-500">
                        Select a cookie or mini cake above to start your pre-order.
                    </div>
                </template>

                <div class="divide-y divide-amber-50" x-show="selectedItems.length > 0">
                    <template x-for="(item, idx) in selectedItems" :key="item.id">
                        <div class="py-3.5 flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3 min-w-0">
                                <img :src="item.image_url" :alt="item.name" class="w-14 h-14 rounded-lg object-cover border border-amber-100 flex-shrink-0">
                                <div class="min-w-0">
                                    <p class="font-bold text-sm text-gray-900 truncate" x-text="item.name"></p>
                                    <p class="text-xs text-gray-500" x-text="'₱' + parseFloat(item.price).toFixed(2) + ' / ' + (item.unit || 'each')"></p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3 flex-shrink-0">
                                <div class="inline-flex items-center border border-gray-300 rounded-lg overflow-hidden bg-white">
                                    <button type="button" @click="item.qty = Math.max(1, item.qty - 1)"
                                            class="px-2.5 py-1 text-gray-600 hover:bg-amber-50 font-bold text-sm cursor-pointer">&minus;</button>
                                    <input type="text" inputmode="numeric"
                                           :value="item.qty"
                                           @input="item.qty = Math.max(1, Math.min(200, parseInt($event.target.value.replace(/\D/g, ''), 10) || 1))"
                                           class="w-12 py-1 text-center text-sm font-semibold text-gray-800 border-x border-gray-200 focus:outline-none">
                                    <button type="button" @click="item.qty = Math.min(200, item.qty + 1)"
                                            class="px-2.5 py-1 text-gray-600 hover:bg-amber-50 font-bold text-sm cursor-pointer">+</button>
                                </div>
                                <span class="text-sm font-bold text-amber-800 w-20 text-right" x-text="'₱' + (parseFloat(item.price) * item.qty).toFixed(2)"></span>
                                <button type="button" @click="selectedItems.splice(idx, 1)"
                                        class="text-rose-500 hover:text-rose-700 p-1 cursor-pointer" title="Remove">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- 2. Target Deadline & Delivery Details -->
            <div class="bg-white rounded-xl shadow-md border border-amber-100 p-6">
                <h2 class="text-lg font-bold text-amber-950 mb-5 flex items-center gap-2">
                    <svg class="w-5 h-5 text-amber-700" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/>
                    </svg>
                    Schedule &amp; Delivery Information
                </h2>

                <form id="preorder-form" @submit.prevent="submitPreOrder($event)" action="<?= url('/preorder') ?>" method="POST" class="space-y-5">
                    <div data-ajax-alert class="hidden"></div>
                    <input type="hidden" name="address_id" :value="selectedAddressId || ''">

                    <div>
                        <label for="preorder_deadline" class="block text-xs font-semibold text-gray-500 uppercase mb-1.5">
                            Needed By (Deadline Date &amp; Time)
                        </label>
                        <input type="datetime-local"
                               id="preorder_deadline"
                               name="preorder_deadline"
                               x-model="deadline"
                               min="<?= e($minDeadline) ?>"
                               required
                               class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-amber-800 focus:border-amber-800 transition">
                        <p class="text-[11px] text-gray-500 mt-1">Pre-orders must be scheduled at least 1 day (24 hours) in advance.</p>
                    </div>

                    <!-- Saved Delivery Addresses -->
                    <div>
                        <div class="flex items-center justify-between mb-2.5">
                            <label class="block text-xs font-semibold text-gray-500 uppercase">
                                Delivery Address (<span x-text="addresses.length"></span> / 3)
                            </label>
                            <button type="button"
                                    x-show="addresses.length > 0 && addresses.length < 3"
                                    x-cloak
                                    @click="openDeliveryAddressModal()"
                                    class="inline-flex items-center gap-1 text-xs font-semibold text-amber-900 hover:text-amber-950 bg-amber-100 hover:bg-amber-200/80 px-3 py-1.5 rounded-lg transition cursor-pointer">
                                <span>+ Pin / Add Address</span>
                            </button>
                        </div>

                        <template x-if="addresses.length > 0">
                            <div class="space-y-2.5">
                                <template x-for="addr in addresses" :key="addr.id">
                                    <div @click="selectedAddressId = addr.id"
                                         class="p-4 rounded-xl border text-sm transition cursor-pointer"
                                         :class="Number(selectedAddressId) === Number(addr.id) ? 'bg-amber-50/90 border-amber-500 ring-2 ring-amber-500/30' : 'bg-stone-50/60 border-gray-200 hover:border-amber-300'">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="flex items-start gap-3 min-w-0 flex-1">
                                                <input type="radio" name="selected_address_radio" :value="addr.id"
                                                       :checked="Number(selectedAddressId) === Number(addr.id)"
                                                       @change="selectedAddressId = addr.id"
                                                       class="mt-1 accent-amber-800 flex-shrink-0">
                                                <div class="min-w-0 flex-1">
                                                    <div class="flex flex-wrap items-center gap-2 mb-1">
                                                        <span class="font-semibold text-amber-950" x-text="addr.recipient_name || '<?= e($user['full_name'] ?? '') ?>'"></span>
                                                        <span x-show="addr.is_default" class="text-[10px] font-bold uppercase tracking-wide px-2 py-0.5 rounded-full bg-amber-800 text-white">Default</span>
                                                    </div>
                                                    <p class="text-amber-950 font-medium"
                                                       x-text="[addr.street_address, addr.barangay, addr.city].filter(Boolean).join(', ') + (addr.postal_code ? ' ' + addr.postal_code : '')"></p>
                                                </div>
                                            </div>
                                            <button type="button" @click.stop="openDeliveryAddressModal(addr)"
                                                    class="text-xs font-semibold text-amber-800 hover:text-amber-950 underline flex-shrink-0 cursor-pointer">
                                                Edit / Pin
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <template x-if="addresses.length === 0">
                            <div class="p-5 bg-amber-50/40 rounded-xl border border-dashed border-amber-200 text-center">
                                <p class="text-sm text-gray-500 italic mb-3">No delivery address saved yet.</p>
                                <button type="button" @click="openDeliveryAddressModal()"
                                        class="inline-flex items-center gap-2 px-4 py-2 bg-amber-900 hover:bg-amber-950 text-white rounded-xl text-xs sm:text-sm font-semibold transition shadow-sm cursor-pointer">
                                    Pin &amp; Add Delivery Address
                                </button>
                            </div>
                        </template>
                    </div>

                    <div>
                        <label for="preorder_phone" class="block text-xs font-semibold text-gray-500 uppercase mb-1.5">Contact Phone Number</label>
                        <input type="tel" id="preorder_phone" name="phone_number" required placeholder="09XX XXX XXXX"
                               value="<?= e($user['phone_number'] ?? '') ?>"
                               class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-amber-800 focus:border-amber-800 transition">
                    </div>

                    <div>
                        <label for="preorder_notes" class="block text-xs font-semibold text-gray-500 uppercase mb-1.5">Order Note (Optional)</label>
                        <textarea id="preorder_notes" name="notes" x-model="orderNote" rows="3" maxlength="300"
                                  placeholder="Event details, packaging requests, gift message, etc."
                                  class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-amber-800 focus:border-amber-800 transition resize-none"></textarea>
                    </div>
                </form>
            </div>

            <!-- 3. Payment Method -->
            <div class="bg-white rounded-xl shadow-md border border-amber-100 p-6">
                <h2 class="text-lg font-bold text-amber-950 mb-4">Payment Method</h2>
                <div class="space-y-3">
                    <label class="flex items-center gap-3 p-4 rounded-lg border border-amber-600 bg-amber-50 ring-2 ring-amber-600 cursor-pointer transition">
                        <input type="radio" name="payment_method" value="gcash" x-model="paymentMethod" checked class="accent-amber-800" form="preorder-form">
                        <div>
                            <span class="text-sm font-semibold text-gray-800">GCash</span>
                            <p class="text-xs text-gray-500">Pre-orders require GCash payment (marked Pending until verified by our baker/admin).</p>
                        </div>
                    </label>
                    <label class="flex items-center justify-between gap-3 p-4 rounded-lg border border-gray-200 bg-stone-50 opacity-60 cursor-not-allowed" aria-disabled="true">
                        <div class="flex items-center gap-3">
                            <input type="radio" name="payment_method" value="bank" disabled class="accent-amber-800 cursor-not-allowed">
                            <div>
                                <span class="text-sm font-semibold text-gray-700">Bank Transfer</span>
                                <p class="text-xs text-gray-500">Transfer directly to our bank account.</p>
                            </div>
                        </div>
                        <span class="text-[11px] font-bold uppercase tracking-wide px-2.5 py-0.5 rounded-full bg-stone-200 text-stone-600 flex-shrink-0">Not Available Yet</span>
                    </label>
                </div>
            </div>
        </div>

        <!-- Right 2 Cols: Pre-Order Summary -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-xl shadow-md border border-amber-100 p-6 lg:sticky lg:top-24">
                <h2 class="text-lg font-bold text-amber-950 mb-4">Pre-Order Summary</h2>

                <div class="mb-4 p-3 rounded-lg bg-purple-50 border border-purple-200 text-xs text-purple-900">
                    <span class="font-bold uppercase tracking-wider block mb-0.5">Target Deadline</span>
                    <span x-text="formattedDeadline()"></span>
                </div>

                <!-- Promo / Discount Code -->
                <div class="mb-4 pt-3 border-t border-amber-100">
                    <label for="preorder-promo-input" class="block text-xs font-bold uppercase tracking-wider text-amber-900 mb-1.5">Promo / Discount Code</label>
                    <div class="flex gap-2">
                        <input type="text" id="preorder-promo-input" x-model="promoInput" :disabled="appliedDiscount !== null || promoLoading"
                               @keydown.enter.prevent="applyPromo()"
                               placeholder="Enter promo code"
                               class="flex-1 min-w-0 px-3 py-2 text-xs uppercase placeholder:normal-case tracking-wider font-semibold placeholder:font-normal placeholder:tracking-normal rounded-lg border border-amber-200 bg-amber-50/40 focus:outline-none focus:ring-2 focus:ring-amber-400 disabled:opacity-60">
                        <button type="button" x-show="appliedDiscount === null" @click="applyPromo()" :disabled="promoLoading || !promoInput.trim()"
                                class="px-3.5 py-2 rounded-lg bg-amber-800 hover:bg-amber-900 text-white text-xs font-bold transition cursor-pointer disabled:opacity-50">
                            <span x-show="!promoLoading">Apply</span>
                            <span x-show="promoLoading">...</span>
                        </button>
                        <button type="button" x-show="appliedDiscount !== null" @click="removePromo()"
                                class="px-3 py-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold transition cursor-pointer">
                            Remove
                        </button>
                    </div>
                    <p x-show="promoMessage" x-text="promoMessage"
                       :class="promoSuccess ? 'text-emerald-700' : 'text-rose-600'"
                       class="text-[11px] font-medium mt-1.5"></p>
                </div>

                <div class="space-y-2.5 text-sm border-t border-amber-100 pt-4">
                    <div class="flex justify-between text-gray-600">
                        <span>Items (<span x-text="totalItems()"></span>)</span>
                        <span class="font-semibold text-gray-800" x-text="'₱' + subtotal().toFixed(2)"></span>
                    </div>
                    <div class="flex justify-between text-gray-600">
                        <span>Delivery Fee <span class="text-[11px] text-gray-400" x-text="deliveryFeeLabel()"></span></span>
                        <span class="font-semibold text-gray-800" x-text="'₱' + deliveryFee().toFixed(2)"></span>
                    </div>
                    <div x-show="discountAmount() > 0" x-cloak class="flex justify-between text-emerald-700">
                        <span>Discount (<span x-text="appliedDiscount ? appliedDiscount.code + ' · ' + appliedDiscount.discount_percent + '%' : ''"></span>)</span>
                        <span class="font-semibold" x-text="'-₱' + discountAmount().toFixed(2)"></span>
                    </div>
                    <div class="border-t border-amber-100 pt-3 flex justify-between text-base">
                        <span class="font-bold text-amber-950">Total</span>
                        <span class="font-bold text-amber-800 text-lg" x-text="'₱' + grandTotal().toFixed(2)"></span>
                    </div>
                </div>

                <div x-show="subtotal() < 100" x-cloak class="mt-4 p-3 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-xs font-medium">
                    Minimum pre-order is <strong>₱100.00</strong>.
                </div>

                <div class="mt-6 space-y-3">
                    <button type="submit" form="preorder-form" @click="submitPreOrder($event)"
                            :disabled="submitting || selectedItems.length === 0 || subtotal() < 100"
                            class="w-full bg-amber-800 hover:bg-amber-900 text-white font-bold py-3 px-6 rounded-lg shadow transition duration-150 text-sm cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                        <span x-show="!submitting">Schedule Pre-Order</span>
                        <span x-show="submitting">Scheduling...</span>
                    </button>
                    <a href="<?= url('/products') ?>" class="block w-full text-center text-amber-800 font-semibold hover:underline text-sm py-2">
                        Back to Menu
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Pre-Order Confirmed Modal -->
    <div x-show="orderConfirmed" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm px-4" role="dialog" aria-modal="true">
        <div class="bg-white rounded-2xl shadow-2xl border border-amber-100 max-w-md w-full p-8 text-center">
            <div class="w-16 h-16 mx-auto mb-4 bg-emerald-100 rounded-full flex items-center justify-center">
                <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <h2 class="text-2xl font-extrabold text-amber-950 mb-2">Pre-Order Scheduled</h2>
            <p class="text-gray-600 text-sm mb-5" x-text="confirmMessage"></p>
            <div class="bg-amber-50/70 rounded-xl p-4 mb-6 text-left text-sm space-y-1.5">
                <div class="flex justify-between">
                    <span class="text-gray-600">Order Number</span>
                    <span class="font-bold font-mono text-amber-900" x-text="confirmOrderNumber"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Deadline</span>
                    <span class="font-semibold text-purple-800" x-text="confirmDeadline"></span>
                </div>
                <div class="flex justify-between border-t border-amber-200 pt-2">
                    <span class="font-bold text-amber-950">Total</span>
                    <span class="font-bold text-amber-800" x-text="'₱' + confirmTotal"></span>
                </div>
            </div>
            <a href="<?= url('/orders') ?>" class="block w-full bg-amber-800 hover:bg-amber-900 text-white font-bold py-3 px-6 rounded-lg shadow text-sm">
                View My Orders
            </a>
        </div>
    </div>

    <?php require_once dirname(__DIR__) . '/components/address_modal.php'; ?>
</main>

<script>
function preOrderPage() {
    const catalog = <?= json_encode($products ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const rawAddresses = <?= json_encode($addresses ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const preselectId = <?= (int)($preselectId ?? 0) ?>;
    const preselectQty = <?= (int)($preselectQty ?? 1) ?>;

    const initialItems = [];
    if (preselectId > 0) {
        const match = (catalog || []).find(p => Number(p.id) === preselectId);
        if (match) {
            initialItems.push({ ...match, qty: Math.max(1, Math.min(200, preselectQty)) });
        }
    }
    const defaultAddr = (rawAddresses || []).find(a => a.is_default) || (rawAddresses || [])[0] || null;

    return {
        catalog: catalog || [],
        selectedItems: initialItems,
        addProductId: '',
        addresses: rawAddresses || [],
        selectedAddressId: defaultAddr ? defaultAddr.id : null,
        deadline: <?= json_encode($defaultDeadline) ?>,
        orderNote: '',
        paymentMethod: 'gcash',
        promoInput: '',
        promoLoading: false,
        promoMessage: '',
        promoSuccess: false,
        appliedDiscount: null,
        submitting: false,
        orderConfirmed: false,
        confirmMessage: '',
        confirmOrderNumber: '',
        confirmDeadline: '',
        confirmTotal: '0.00',

        availableCatalog() {
            const chosenIds = new Set(this.selectedItems.map(i => Number(i.id)));
            return this.catalog.filter(p => !chosenIds.has(Number(p.id)));
        },

        addCatalogItem() {
            const id = Number(this.addProductId);
            if (!id) return;
            const prod = this.catalog.find(p => Number(p.id) === id);
            if (prod) {
                this.selectedItems.push({ ...prod, qty: 1 });
            }
            this.addProductId = '';
        },

        totalItems() {
            return this.selectedItems.reduce((sum, i) => sum + (parseInt(i.qty, 10) || 0), 0);
        },

        subtotal() {
            return this.selectedItems.reduce((sum, i) => sum + (parseFloat(i.price) * (parseInt(i.qty, 10) || 0)), 0);
        },

        selectedAddress() {
            return (this.addresses || []).find(a => Number(a.id) === Number(this.selectedAddressId)) || null;
        },

        deliveryFee() {
            const addr = this.selectedAddress();
            if (!addr) return 40;
            const storeLat = <?= json_encode((float)(storeLocation()['latitude'] ?? 14.3367)) ?>;
            const storeLng = <?= json_encode((float)(storeLocation()['longitude'] ?? 121.0806)) ?>;
            const lat = parseFloat(addr.latitude);
            const lng = parseFloat(addr.longitude);
            if (!isNaN(lat) && !isNaN(lng) && lat !== 0 && lng !== 0) {
                const R = 6371;
                const dLat = (lat - storeLat) * Math.PI / 180;
                const dLon = (lng - storeLng) * Math.PI / 180;
                const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                    Math.cos(storeLat * Math.PI / 180) * Math.cos(lat * Math.PI / 180) *
                    Math.sin(dLon / 2) * Math.sin(dLon / 2);
                const distKm = R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
                if (distKm <= 5.0) return 40.00;
                return 40.00 + (Math.ceil(distKm - 5.0) * 10.00);
            }
            const city = (addr.city || '').toLowerCase();
            return (city.includes('binan') || city.includes('biñan')) ? 40.00 : 60.00;
        },

        deliveryFeeLabel() {
            const fee = this.deliveryFee();
            return fee <= 40 ? '(Biñan Base)' : '(Distance-based)';
        },

        discountAmount() {
            if (!this.appliedDiscount) return 0;
            const pct = parseFloat(this.appliedDiscount.discount_percent || 0);
            if (isNaN(pct) || pct <= 0) return 0;
            return Math.round((this.subtotal() * (pct / 100)) * 100) / 100;
        },

        grandTotal() {
            return Math.max(0, Math.round((this.subtotal() + this.deliveryFee() - this.discountAmount()) * 100) / 100);
        },

        applyPromo() {
            const code = (this.promoInput || '').trim().toUpperCase();
            if (!code || this.promoLoading) return;
            this.promoLoading = true;
            this.promoMessage = '';
            $.ajax({
                url: '<?= url('/api/discount/validate') ?>',
                type: 'POST',
                data: { code },
                dataType: 'json',
                success: (res) => {
                    this.promoLoading = false;
                    if (res.success) {
                        this.appliedDiscount = {
                            discount_id: res.discount_id,
                            code: res.code,
                            discount_percent: res.discount_percent
                        };
                        this.promoSuccess = true;
                        this.promoMessage = `Code ${res.code} applied (${res.discount_percent}% off subtotal).`;
                    } else {
                        this.promoSuccess = false;
                        const err = res.message || res.error || 'Invalid or inactive promo code.';
                        this.promoMessage = err;
                        if (window.showNotification) window.showNotification(err, 'error');
                    }
                },
                error: (xhr) => {
                    this.promoLoading = false;
                    this.promoSuccess = false;
                    const res = xhr && xhr.responseJSON ? xhr.responseJSON : {};
                    const err = res.message || res.error || 'Could not validate promo code.';
                    this.promoMessage = err;
                    if (window.showNotification) window.showNotification(err, 'error');
                }
            });
        },

        removePromo() {
            this.appliedDiscount = null;
            this.promoInput = '';
            this.promoMessage = '';
            this.promoSuccess = false;
        },

        formattedDeadline() {
            if (!this.deadline) return 'Not selected';
            const d = new Date(this.deadline);
            return isNaN(d.getTime()) ? this.deadline : d.toLocaleString('en-PH', { timeZone: 'Asia/Manila', dateStyle: 'medium', timeStyle: 'short' });
        },

        onAddressSaved(savedAddr) {
            if (!savedAddr || !savedAddr.id) return;
            const idx = this.addresses.findIndex(a => Number(a.id) === Number(savedAddr.id));
            if (savedAddr.is_default) {
                this.addresses = this.addresses.map(a => ({ ...a, is_default: false }));
            }
            if (idx >= 0) this.addresses.splice(idx, 1, savedAddr);
            else this.addresses.push(savedAddr);
            this.selectedAddressId = savedAddr.id;
        },

        submitPreOrder(e) {
            e.preventDefault();
            if (this.submitting || this.selectedItems.length === 0) return;

            const form = document.getElementById('preorder-form');
            if (!this.selectedAddressId) {
                if (window.showNotification) window.showNotification('Please pin and select a delivery address first.', 'error');
                return;
            }
            const deadlineMs = new Date(this.deadline).getTime();
            if (!this.deadline || isNaN(deadlineMs) || deadlineMs < (Date.now() + 24 * 60 * 60 * 1000)) {
                if (window.showNotification) window.showNotification('Pre-orders must be scheduled at least 1 day (24 hours) in advance.', 'error');
                return;
            }
            if (!form.reportValidity()) return;

            this.submitting = true;
            const formData = new FormData(form);
            formData.set('preorder_items', JSON.stringify(this.selectedItems.map(i => ({ product_id: i.id, quantity: i.qty }))));
            formData.set('payment_method', this.paymentMethod);
            if (this.appliedDiscount && this.appliedDiscount.code) {
                formData.set('discount_code', this.appliedDiscount.code);
            }

            $.ajax({
                url: form.action,
                type: 'POST',
                data: Object.fromEntries(formData),
                dataType: 'json',
                success: (res) => {
                    if (res && res.success) {
                        this.confirmMessage = res.message || 'Your pre-order has been scheduled.';
                        this.confirmOrderNumber = res.order_number || '';
                        this.confirmDeadline = res.deadline || this.formattedDeadline();
                        this.confirmTotal = res.total || this.grandTotal().toFixed(2);
                        this.orderConfirmed = true;
                    } else {
                        if (window.showNotification) window.showNotification((res && res.message) || 'Could not schedule pre-order.', 'error');
                        this.submitting = false;
                    }
                },
                error: (xhr) => {
                    const res = xhr.responseJSON || {};
                    if (xhr.status === 401) {
                        window.location.href = '<?= url('/login') ?>';
                        return;
                    }
                    if (window.showNotification) window.showNotification(res.message || 'Could not connect to server.', 'error');
                    this.submitting = false;
                }
            });
        }
    };
}
</script>
