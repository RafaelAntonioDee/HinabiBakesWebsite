<main class="max-w-5xl mx-auto px-4 py-12 flex-grow w-full"
      x-data="checkoutPage()"
      @delivery-location-saved.window="onAddressSaved($event.detail)">
    <div class="text-center max-w-2xl mx-auto mb-10 space-y-2">
        <h1 class="text-3xl md:text-4xl font-extrabold text-amber-950">Checkout</h1>
        <p class="text-gray-600 text-sm">Complete your order details to place your bakery order.</p>
    </div>


    <template x-if="items.length === 0">
        <div class="bg-white rounded-xl shadow-md border border-amber-100 p-12 text-center">
            <svg class="w-16 h-16 text-amber-300 mx-auto mb-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/>
            </svg>
            <h2 class="text-xl font-bold text-gray-800 mb-2">Nothing to check out</h2>
            <p class="text-gray-500 text-sm mb-6">Add some treats to your cart first.</p>
            <a href="<?= url('/products') ?>" class="inline-block bg-amber-800 hover:bg-amber-900 text-white font-bold py-3 px-6 rounded-lg shadow transition duration-150 text-sm">
                Browse Menu
            </a>
        </div>
    </template>


    <template x-if="items.length > 0">
        <div class="grid lg:grid-cols-5 gap-8">

            <div class="lg:col-span-3 space-y-6">

               
                <div class="bg-white rounded-xl shadow-md border border-amber-100 p-6">
                    <h2 class="text-lg font-bold text-amber-950 mb-5 flex items-center gap-2">
                        <svg class="w-5 h-5 text-amber-700" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/>
                        </svg>
                        Delivery Information
                    </h2>

                    <form id="checkout-form" @submit.prevent="submitOrder($event)" action="<?= url('/checkout') ?>" method="POST" class="space-y-5">

                        <div data-ajax-alert class="hidden"></div>

                        <input type="hidden" name="address_id" :value="selectedAddressId || ''">

                        <!-- Saved Delivery Addresses (Pin / Add / Edit via Map Modal) -->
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
                                                    <input type="radio"
                                                           name="selected_address_radio"
                                                           :value="addr.id"
                                                           :checked="Number(selectedAddressId) === Number(addr.id)"
                                                           @change="selectedAddressId = addr.id"
                                                           class="mt-1 accent-amber-800 flex-shrink-0">
                                                    <div class="min-w-0 flex-1">
                                                        <div class="flex flex-wrap items-center gap-2 mb-1">
                                                            <span class="font-semibold text-amber-950" x-text="addr.recipient_name || '<?= e($user['full_name'] ?? '') ?>'"></span>
                                                            <span x-show="addr.is_default"
                                                                  class="text-[10px] font-bold uppercase tracking-wide px-2 py-0.5 rounded-full bg-amber-800 text-white">
                                                                Default
                                                            </span>
                                                        </div>
                                                        <p class="text-amber-950 font-medium"
                                                           x-text="[addr.street_address, addr.barangay, addr.city].filter(Boolean).join(', ') + (addr.postal_code ? ' ' + addr.postal_code : '')"></p>
                                                        <p x-show="addr.delivery_notes"
                                                           class="text-xs text-gray-600 mt-1 italic">
                                                            Address Delivery Note: <span x-text="addr.delivery_notes"></span>
                                                        </p>
                                                    </div>
                                                </div>
                                                <button type="button"
                                                        @click.stop="openDeliveryAddressModal(addr)"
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
                                    <button type="button"
                                            @click="openDeliveryAddressModal()"
                                            class="inline-flex items-center gap-2 px-4 py-2 bg-amber-900 hover:bg-amber-950 text-white rounded-xl text-xs sm:text-sm font-semibold transition shadow-sm cursor-pointer">
                                        <svg class="w-4 h-4 text-amber-300" fill="currentColor" viewBox="0 0 24 24">
                                            <path fill-rule="evenodd" d="M11.54 22.351l.07.04.028.016a.76.76 0 00.723 0l.028-.015.071-.041a16.975 16.975 0 001.144-.742 19.58 19.58 0 002.683-2.282c1.944-1.99 3.963-4.98 3.963-8.827a8.25 8.25 0 00-16.5 0c0 3.846 2.02 6.837 3.963 8.827a19.58 19.58 0 002.682 2.282 16.975 16.975 0 001.145.742zM12 13.5a3 3 0 100-6 3 3 0 000 6z" clip-rule="evenodd"/>
                                        </svg>
                                        <span>Pin &amp; Add Delivery Address</span>
                                    </button>
                                </div>
                            </template>
                        </div>

                        <div>
                            <label for="phone_number" class="block text-xs font-semibold text-gray-500 uppercase mb-1.5">Contact Phone Number</label>
                            <input type="tel" id="phone_number" name="phone_number" required placeholder="09XX XXX XXXX"
                                   value="<?= e($user['phone_number'] ?? '') ?>"
                                   class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-amber-800 focus:border-amber-800 transition">
                        </div>

                        <div>
                            <label for="notes" class="block text-xs font-semibold text-gray-500 uppercase mb-1.5">Order Note (Optional)</label>
                            <textarea id="notes" name="notes" rows="3"
                                      x-model="orderNote"
                                      @input="saveOrderNote()"
                                      maxlength="300"
                                      placeholder="Special baking requests, gift message, allergies, etc. (separate from address delivery note)"
                                      class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-amber-800 focus:border-amber-800 transition resize-none"></textarea>
                        </div>

                        <!-- Hidden fields for cart data -->
                        <input type="hidden" name="cart_items" :value="JSON.stringify(items)">
                        <input type="hidden" name="total_amount" :value="subtotal().toFixed(2)">
                    </form>
                </div>

                <!-- Payment Method -->
                <div class="bg-white rounded-xl shadow-md border border-amber-100 p-6">
                    <h2 class="text-lg font-bold text-amber-950 mb-5 flex items-center gap-2">
                        <svg class="w-5 h-5 text-amber-700" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"/>
                        </svg>
                        Payment Method
                    </h2>

                    <div class="space-y-3">
                        <label class="flex items-center gap-3 p-4 rounded-lg border cursor-pointer transition"
                               :class="paymentMethod === 'cod' ? 'border-amber-600 bg-amber-50 ring-2 ring-amber-600' : 'border-gray-200 hover:border-amber-300'">
                            <input type="radio" name="payment_method" value="cod" x-model="paymentMethod" class="accent-amber-800" form="checkout-form">
                            <div>
                                <span class="text-sm font-semibold text-gray-800">Cash on Delivery (COD)</span>
                                <p class="text-xs text-gray-500">Pay when your order arrives.</p>
                            </div>
                        </label>

                        <label class="flex items-center gap-3 p-4 rounded-lg border cursor-pointer transition"
                               :class="paymentMethod === 'gcash' ? 'border-amber-600 bg-amber-50 ring-2 ring-amber-600' : 'border-gray-200 hover:border-amber-300'">
                            <input type="radio" name="payment_method" value="gcash" x-model="paymentMethod" class="accent-amber-800" form="checkout-form">
                            <div>
                                <span class="text-sm font-semibold text-gray-800">GCash</span>
                                <p class="text-xs text-gray-500">Pay via GCash mobile wallet.</p>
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
                            <span class="text-[11px] font-bold uppercase tracking-wide px-2.5 py-0.5 rounded-full bg-stone-200 text-stone-600 flex-shrink-0">
                                Not Available Yet
                            </span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-2">
                <div class="bg-white rounded-xl shadow-md border border-amber-100 p-6 lg:sticky lg:top-24">
                    <h2 class="text-lg font-bold text-amber-950 mb-5 flex items-center gap-2">
                        <svg class="w-5 h-5 text-amber-700" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15a2.25 2.25 0 012.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25zM6.75 12h.008v.008H6.75V12zm0 3h.008v.008H6.75V15zm0 3h.008v.008H6.75V18z"/>
                        </svg>
                        Order Summary
                    </h2>

                    <div class="divide-y divide-amber-50 mb-5 max-h-64 overflow-y-auto">
                        <template x-for="item in items" :key="item.id">
                            <div class="flex items-center gap-3 py-3">
                                <img :src="item.image_url" :alt="item.name" class="w-12 h-12 rounded-lg object-cover border border-amber-100 flex-shrink-0">
                                <div class="flex-grow min-w-0">
                                    <p class="text-sm font-semibold text-gray-800 truncate" x-text="item.name"></p>
                                    <p class="text-xs text-gray-500">Qty: <span x-text="item.qty"></span></p>
                                    <p x-show="item.customer_note" class="text-[11px] text-amber-800 italic truncate" x-text="'Note: ' + item.customer_note"></p>
                                </div>
                                <span class="text-sm font-bold text-amber-700 whitespace-nowrap" x-text="'₱' + (parseFloat(item.price) * item.qty).toFixed(2)"></span>
                            </div>
                        </template>
                    </div>

                    <div x-show="orderNote.trim() !== ''" x-cloak class="mb-4 p-3 rounded-lg bg-amber-50/70 border border-amber-200/80 text-xs">
                        <span class="font-bold uppercase tracking-wider text-amber-900 block mb-0.5">Order Note</span>
                        <p class="text-gray-700 whitespace-pre-line" x-text="orderNote"></p>
                    </div>

                    <!-- Promo / Discount Code -->
                    <div class="mb-4 pt-3 border-t border-amber-100">
                        <label for="promo-code-input" class="block text-xs font-bold uppercase tracking-wider text-amber-900 mb-1.5">Promo / Discount Code</label>
                        <div class="flex gap-2">
                            <input type="text" id="promo-code-input" x-model="promoInput" :disabled="appliedDiscount !== null || promoLoading"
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
                            <span>Subtotal (<span x-text="totalItems()"></span> items)</span>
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

                    <div class="mt-6 space-y-3">
                        <button type="submit" form="checkout-form" @click="submitOrder($event)"
                                class="w-full bg-amber-800 hover:bg-amber-900 text-white font-bold py-3 px-6 rounded-lg shadow transition duration-150 text-sm cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                                :disabled="submitting">
                            <span x-show="!submitting">Place Order</span>
                            <span x-show="submitting" class="flex items-center justify-center gap-2">
                                <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/></svg>
                                Processing...
                            </span>
                        </button>
                        <a href="<?= url('/cart') ?>" class="block w-full text-center text-amber-800 font-semibold hover:underline text-sm py-2">
                            Back to Cart
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </template>

    <!-- Order Confirmed Modal Overlay -->
    <div x-show="orderConfirmed"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm px-4"
         role="dialog" aria-modal="true" aria-labelledby="order-confirmed-title"
         style="display: none;">
        <div x-show="orderConfirmed"
             x-transition:enter="transition ease-out duration-300 delay-100"
             x-transition:enter-start="opacity-0 scale-90 translate-y-4"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             class="bg-white rounded-2xl shadow-2xl border border-amber-100 max-w-md w-full p-8 text-center">

         
            <div class="w-20 h-20 mx-auto mb-5 bg-emerald-100 rounded-full flex items-center justify-center">
                <svg class="w-10 h-10 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>

            <h2 id="order-confirmed-title" class="text-2xl font-extrabold text-amber-950 mb-2">Order Complete</h2>
            <p class="text-gray-600 text-sm mb-6" x-text="confirmMessage"></p>

            <div class="bg-amber-50/60 rounded-xl p-4 mb-6 text-left">
                <div class="flex justify-between text-sm text-gray-600 mb-1" x-show="confirmOrderNumber">
                    <span>Order Number</span>
                    <span class="font-semibold text-amber-900 font-mono" x-text="confirmOrderNumber"></span>
                </div>
                <div class="flex justify-between text-sm text-gray-600 mb-1">
                    <span>Total Items</span>
                    <span class="font-semibold text-gray-800" x-text="confirmItemCount + ' items'"></span>
                </div>
                <div class="flex justify-between text-sm text-gray-600 mb-1">
                    <span>Payment</span>
                    <span class="font-semibold text-gray-800" x-text="confirmPayment"></span>
                </div>
                <div class="text-xs text-gray-600 mt-2 pt-2 border-t border-amber-200/70" x-show="confirmOrderNote">
                    <span class="font-semibold text-amber-950">Order Note:</span>
                    <span class="italic" x-text="confirmOrderNote"></span>
                </div>
                <div class="border-t border-amber-200 mt-2 pt-2 flex justify-between">
                    <span class="font-bold text-amber-950 text-sm">Total Paid</span>
                    <span class="font-bold text-amber-800 text-base" x-text="'₱' + confirmTotal"></span>
                </div>
            </div>

   
            <div class="space-y-3">
                <a :href="confirmRedirect"
                   class="block w-full bg-amber-800 hover:bg-amber-900 text-white font-bold py-3 px-6 rounded-lg shadow transition duration-150 text-sm text-center">
                    Back to Home
                </a>
                <a href="<?= url('/products') ?>"
                   class="block w-full text-center text-amber-800 font-semibold hover:underline text-sm py-2">
                    Continue Shopping
                </a>
            </div>
        </div>
    </div>
    <!-- GCash QR Payment Modal -->
    <div x-show="gcashModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm px-4"
         role="dialog" aria-modal="true" style="display: none;">
        <div class="bg-white rounded-2xl shadow-2xl border border-amber-100 max-w-lg w-full p-5 sm:p-6 max-h-[90vh] overflow-y-auto" @click.away="gcashModalOpen = false">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-full bg-sky-100 text-sky-700 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 6.75h.75v.75h-.75v-.75zM6.75 16.5h.75v.75h-.75v-.75zM16.5 6.75h.75v.75h-.75v-.75zM13.5 13.5h.75v.75h-.75v-.75zM13.5 19.5h.75v.75h-.75v-.75zM19.5 13.5h.75v.75h-.75v-.75zM19.5 19.5h.75v.75h-.75v-.75zM16.5 16.5h.75v.75h-.75v-.75z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-amber-950">Pay via GCash</h3>
                        <p class="text-xs text-gray-500">Scan QR &amp; enter your reference number</p>
                    </div>
                </div>
                <button type="button" @click="gcashModalOpen = false" class="text-gray-400 hover:text-gray-600 p-1 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="bg-sky-50/70 border border-sky-200 rounded-xl p-4 mb-4 text-center">
                <?php $checkoutQrUrl = gcashQrUrl(); ?>
                <div class="w-48 h-48 sm:w-64 sm:h-64 mx-auto bg-white p-3 rounded-xl border border-sky-200 shadow-sm flex items-center justify-center mb-3 overflow-hidden">
                    <?php if ($checkoutQrUrl): ?>
                        <img src="<?= e($checkoutQrUrl) ?>" alt="Hinabi Bakeshop GCash QR Code" class="w-full h-full object-contain">
                    <?php else: ?>
                        <svg class="w-full h-full text-sky-900" viewBox="0 0 100 100" fill="currentColor" aria-label="Placeholder GCash QR Code">
                            <rect x="6" y="6" width="26" height="26" rx="3" fill="none" stroke="currentColor" stroke-width="5"/>
                            <rect x="13" y="13" width="12" height="12" rx="1"/>
                            <rect x="68" y="6" width="26" height="26" rx="3" fill="none" stroke="currentColor" stroke-width="5"/>
                            <rect x="75" y="13" width="12" height="12" rx="1"/>
                            <rect x="6" y="68" width="26" height="26" rx="3" fill="none" stroke="currentColor" stroke-width="5"/>
                            <rect x="13" y="75" width="12" height="12" rx="1"/>
                            <rect x="40" y="10" width="6" height="6"/><rect x="52" y="10" width="8" height="6"/><rect x="42" y="22" width="10" height="6"/>
                            <rect x="10" y="42" width="6" height="8"/><rect x="22" y="44" width="10" height="6"/><rect x="38" y="40" width="12" height="12" rx="2"/>
                            <rect x="56" y="42" width="8" height="6"/><rect x="72" y="40" width="10" height="8"/><rect x="86" y="44" width="8" height="10"/>
                            <rect x="40" y="58" width="8" height="8"/><rect x="54" y="56" width="10" height="6"/><rect x="70" y="56" width="8" height="10"/>
                            <rect x="42" y="72" width="10" height="6"/><rect x="60" y="70" width="8" height="12"/><rect x="76" y="72" width="14" height="8"/>
                            <rect x="44" y="84" width="12" height="8"/><rect x="64" y="86" width="10" height="6"/><rect x="82" y="84" width="10" height="8"/>
                        </svg>
                    <?php endif; ?>
                </div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-sky-800">Hinabi Bakeshop · <?= $checkoutQrUrl ? 'GCash QR' : 'Placeholder GCash QR' ?></p>
                <p class="text-xs text-gray-600 mt-1">Amount Due: <span class="font-extrabold text-amber-900 text-sm" x-text="'₱' + grandTotal().toFixed(2)"></span></p>
            </div>

            <div class="mb-4">
                <label for="checkout-gcash-ref" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">GCash Reference / Transaction Number</label>
                <input type="text" id="checkout-gcash-ref" x-model="gcashTransactionNumber"
                       placeholder="e.g. 1234 567 890123"
                       class="w-full px-3.5 py-2.5 text-sm font-mono rounded-lg border border-amber-200 focus:outline-none focus:ring-2 focus:ring-sky-400">
                <p class="text-[11px] text-gray-500 mt-1">Our baker/admin will verify this reference number before confirming payment.</p>
            </div>

            <div class="space-y-2">
                <button type="button" @click="confirmGcashCheckout()" :disabled="submitting || !gcashTransactionNumber.trim()"
                        class="w-full py-2.5 px-4 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-sm font-bold transition cursor-pointer disabled:opacity-50">
                    Confirm &amp; Place Order
                </button>
                <button type="button" @click="payLaterGcashCheckout()" :disabled="submitting"
                        class="w-full py-2 px-4 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 text-xs font-semibold transition cursor-pointer">
                    Pay Later (Submit as Pending)
                </button>
            </div>
        </div>
    </div>

    <!-- Shared Pinning Address Modal Component -->
    <?php require_once dirname(__DIR__) . '/components/address_modal.php'; ?>
</main>

<script>
function checkoutPage() {
    const rawItems = <?= json_encode($cart ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const rawAddresses = <?= json_encode($addresses ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const items = (rawItems || []).map(item => ({
        ...item,
        qty: Math.max(1, parseInt(item.quantity ?? item.qty, 10) || 1)
    }));
    const defaultAddr = (rawAddresses || []).find(a => a.is_default) || (rawAddresses || [])[0] || null;

    return {
        items,
        addresses: rawAddresses || [],
        selectedAddressId: defaultAddr ? defaultAddr.id : null,
        orderNote: sessionStorage.getItem('hinabi_order_note') || '',
        paymentMethod: 'cod',
        promoInput: '',
        promoLoading: false,
        promoMessage: '',
        promoSuccess: false,
        appliedDiscount: null,
        gcashModalOpen: false,
        gcashTransactionNumber: '',
        submitting: false,
        orderConfirmed: false,
        confirmMessage: '',
        confirmOrderNumber: '',
        confirmTotal: '0.00',
        confirmItemCount: 0,
        confirmPayment: '',
        confirmOrderNote: '',
        confirmRedirect: '<?= url('/') ?>',

        saveOrderNote() {
            sessionStorage.setItem('hinabi_order_note', this.orderNote || '');
        },

        onAddressSaved(savedAddr) {
            if (!savedAddr || !savedAddr.id) return;
            const idx = this.addresses.findIndex(a => Number(a.id) === Number(savedAddr.id));
            if (savedAddr.is_default) {
                this.addresses = this.addresses.map(a => ({ ...a, is_default: false }));
            }
            if (idx >= 0) {
                this.addresses.splice(idx, 1, savedAddr);
            } else {
                this.addresses.push(savedAddr);
            }
            this.selectedAddressId = savedAddr.id;
        },

        subtotal() {
            return this.items.reduce((sum, item) => sum + (parseFloat(item.price) * item.qty), 0);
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

        totalItems() {
            return this.items.reduce((sum, item) => sum + item.qty, 0);
        },

        getPaymentLabel() {
            const labels = { cod: 'Cash on Delivery', gcash: 'GCash', bank: 'Bank Transfer' };
            return labels[this.paymentMethod] || this.paymentMethod;
        },

        showError(alertBox, message) {
            if (window.showNotification) {
                window.showNotification(message, 'error');
            }
            if (alertBox) {
                alertBox.className = 'p-4 mb-4 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-sm font-medium';
                alertBox.textContent = message;
            }
        },

        submitOrder(e) {
            e.preventDefault();

            if (this.items.length === 0 || this.submitting) {
                return;
            }

            const form = document.getElementById('checkout-form');
            const alertBox = form.querySelector('[data-ajax-alert]');

            if (!this.selectedAddressId) {
                this.showError(alertBox, 'Please pin and select a delivery address first.');
                return;
            }

            if (!form.reportValidity()) {
                return;
            }

            if (this.paymentMethod === 'gcash') {
                this.gcashModalOpen = true;
                return;
            }

            this.executeOrderSubmit('');
        },

        confirmGcashCheckout() {
            const ref = (this.gcashTransactionNumber || '').trim();
            if (!ref) {
                if (window.showNotification) window.showNotification('Please enter your GCash reference number.', 'error');
                return;
            }
            this.gcashModalOpen = false;
            this.executeOrderSubmit(ref);
        },

        payLaterGcashCheckout() {
            this.gcashModalOpen = false;
            this.executeOrderSubmit('');
        },

        executeOrderSubmit(transactionNumber) {
            const form = document.getElementById('checkout-form');
            const alertBox = form.querySelector('[data-ajax-alert]');

            if (alertBox) {
                alertBox.className = 'hidden';
                alertBox.textContent = '';
            }

            this.submitting = true;
            const formData = new FormData(form);
            formData.set('cart_items', JSON.stringify(this.items));
            formData.set('total_amount', this.grandTotal().toFixed(2));
            formData.set('payment_method', this.paymentMethod);
            if (this.appliedDiscount && this.appliedDiscount.code) {
                formData.set('discount_code', this.appliedDiscount.code);
            }
            if (transactionNumber) {
                formData.set('transaction_number', transactionNumber);
            }

            const savedTotal = this.grandTotal().toFixed(2);
            const savedCount = this.totalItems();
            const savedPayment = this.getPaymentLabel();

            $.ajax({
                url: form.action,
                type: 'POST',
                data: Object.fromEntries(formData),
                dataType: 'json',
                success: (res) => {
                    if (res.success) {
                        localStorage.removeItem('hinabi_cart');
                        sessionStorage.removeItem('hinabi_order_note');
                        window.dispatchEvent(new CustomEvent('cart-updated', { detail: { itemCount: 0, subtotal: 0 } }));

                        this.confirmMessage = res.message || 'Your order has been placed successfully. We will start preparing your treats right away.';
                        this.confirmOrderNumber = res.order_number || '';
                        this.confirmTotal = res.total || savedTotal;
                        this.confirmItemCount = savedCount;
                        this.confirmPayment = savedPayment;
                        this.confirmOrderNote = (this.orderNote || '').trim();
                        this.confirmRedirect = res.redirect || '<?= url('/') ?>';
                        this.orderConfirmed = true;
                        document.body.classList.add('overflow-hidden');
                    } else {
                        this.showError(alertBox, res.message || res.error || 'Something went wrong. Please try again.');
                        this.submitting = false;
                    }
                },
                error: (xhr) => {
           
                    const res = xhr.responseJSON || {};
                    if (xhr.status === 401) {
                        window.location.href = '<?= url('/login') ?>';
                        return;
                    }
                    this.showError(alertBox, res.message || res.error || 'Connection error. Please check your internet and try again.');
                    this.submitting = false;
                }
            });
        }
    };
}
</script>
