<?php
    // Tab filters: each tab maps to order_status.id values (1: Pending, 2: Baking, 3: Ready for Delivery, 4: Completed)
    $tabs = [
        'all'        => ['label' => 'All',        'ids' => []],
        'to_pay'     => ['label' => 'To Pay',     'ids' => [1]],
        'to_deliver' => ['label' => 'To Deliver', 'ids' => [2, 3]],
        'completed'  => ['label' => 'Completed',  'ids' => [4]],
    ];

    // Status badge styles keyed by order_status.id
    $statusStyles = [
        1 => 'bg-amber-100 text-amber-800',
        2 => 'bg-orange-100 text-orange-800',
        3 => 'bg-sky-100 text-sky-800',
        4 => 'bg-emerald-100 text-emerald-800',
    ];

    $orders = $orders ?? [];

    // Placeholder display disabled: always render live orders from Supabase
    $usePlaceholders = false;
    $isPlaceholder = false;

    if (empty($orders) && $usePlaceholders) {
        $isPlaceholder = true;
        $orders = [
            [
                'id' => 1, 'order_number' => 'HB-20261129-A1B2C3', 'status' => 1, 'status_name' => 'Pending',
                'created_at' => '2026-11-29 10:15:00', 'total_amount' => 98.00,
                'items' => [
                    ['product_id' => 1, 'product_name' => 'Classic Chocolate Chunk', 'price' => 15.00, 'quantity' => 2, 'customer_note' => '', 'image_url' => 'https://images.unsplash.com/photo-1558961363-fa8fdf82db35?auto=format&fit=crop&w=200&q=80'],
                    ['product_id' => 2, 'product_name' => 'Nutella Lava Cookie', 'price' => 18.00, 'quantity' => 1, 'customer_note' => 'Please pack separately', 'image_url' => 'https://images.unsplash.com/photo-1618923850107-d1a234d7a73a?auto=format&fit=crop&w=200&q=80'],
                ],
            ],
            [
                'id' => 2, 'order_number' => 'HB-20261128-J1K2L3', 'status' => 2, 'status_name' => 'Baking',
                'created_at' => '2026-11-28 08:30:00', 'total_amount' => 135.00,
                'items' => [
                    ['product_id' => 3, 'product_name' => 'Double Chocolate Fudge', 'price' => 17.00, 'quantity' => 5, 'customer_note' => '', 'image_url' => 'https://images.unsplash.com/photo-1582623201359-74e936ed48c4?auto=format&fit=crop&w=200&q=80'],
                ],
            ],
            [
                'id' => 3, 'order_number' => 'HB-20261127-D4E5F6', 'status' => 3, 'status_name' => 'Ready for Delivery',
                'created_at' => '2026-11-27 15:40:00', 'total_amount' => 84.00,
                'items' => [
                    ['product_id' => 3, 'product_name' => 'Double Chocolate Fudge', 'price' => 17.00, 'quantity' => 2, 'customer_note' => '', 'image_url' => 'https://images.unsplash.com/photo-1582623201359-74e936ed48c4?auto=format&fit=crop&w=200&q=80'],
                ],
            ],
            [
                'id' => 4, 'order_number' => 'HB-20261120-G7H8I9', 'status' => 4, 'status_name' => 'Completed',
                'created_at' => '2026-11-20 09:05:00', 'total_amount' => 76.50,
                'items' => [
                    ['product_id' => 12, 'product_name' => 'Signature Basque Burnt Cheesecake', 'price' => 26.50, 'quantity' => 1, 'customer_note' => '', 'image_url' => 'https://images.unsplash.com/photo-1533134242443-d4fd215305ad?auto=format&fit=crop&w=200&q=80'],
                ],
            ],
            [
                'id' => 5, 'order_number' => 'HB-20261115-M4N5O6', 'status' => 4, 'status_name' => 'Completed',
                'created_at' => '2026-11-15 13:20:00', 'total_amount' => 61.00,
                'items' => [
                    ['product_id' => 1, 'product_name' => 'Classic Chocolate Chunk', 'price' => 15.00, 'quantity' => 1, 'customer_note' => '', 'image_url' => 'https://images.unsplash.com/photo-1558961363-fa8fdf82db35?auto=format&fit=crop&w=200&q=80'],
                    ['product_id' => 2, 'product_name' => 'Nutella Lava Cookie', 'price' => 18.00, 'quantity' => 2, 'customer_note' => '', 'image_url' => 'https://images.unsplash.com/photo-1618923850107-d1a234d7a73a?auto=format&fit=crop&w=200&q=80'],
                ],
            ],
        ];
    }

    // Tab counts and id groups passed to Alpine
    $tabCounts = [];
    foreach ($tabs as $key => $tab) {
        $tabCounts[$key] = ($key === 'all')
            ? count($orders)
            : count(array_filter($orders, fn($o) => in_array((int)($o['status'] ?? 0), $tab['ids'], true)));
    }
    $tabGroups = array_map(fn($t) => $t['ids'], $tabs);
?>
<main class="max-w-7xl mx-auto px-4 py-12 flex-grow w-full"
      x-data="{
          tab: 'all',
          groups: <?= e(json_encode($tabGroups)) ?>,
          counts: <?= e(json_encode($tabCounts)) ?>,
          gcashModalOpen: false,
          gcashOrderId: 0,
          gcashOrderNumber: '',
          gcashAmount: '0.00',
          openGcashModal(id, orderNumber, amount) {
              this.gcashOrderId = id;
              this.gcashOrderNumber = orderNumber;
              this.gcashAmount = amount;
              this.gcashModalOpen = true;
          }
      }">

    <div class="text-center max-w-2xl mx-auto mb-8 space-y-2">
        <h1 class="text-3xl md:text-4xl font-extrabold text-amber-950">My Orders</h1>
        <p class="text-gray-600 text-sm">Track your cookie and cake orders from the oven to your door.</p>
    </div>

    <?php if (empty($orders)): ?>
        <!-- Empty state -->
        <div class="bg-white rounded-xl shadow-md border border-amber-100 p-10 text-center">
            <div class="mx-auto w-14 h-14 rounded-full bg-amber-50 flex items-center justify-center mb-4">
                <svg class="w-7 h-7 text-amber-800" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/>
                </svg>
            </div>
            <h2 class="text-lg font-bold text-amber-950">No orders yet</h2>
            <p class="text-sm text-gray-600 mt-1 mb-6">When you place an order, it will show up here.</p>
            <a href="<?= url('/products') ?>" class="inline-block bg-amber-800 hover:bg-amber-900 text-white font-bold py-2.5 px-6 rounded-lg shadow transition duration-150 text-sm">
                Browse Cookies &amp; Treats
            </a>
        </div>
    <?php else: ?>

        <?php if ($isPlaceholder): ?>
            <!-- Placeholder notice (visible only while sample data is used) -->
            <div class="mb-5 flex items-center gap-2 bg-amber-50 border border-amber-200 text-amber-900 text-xs font-semibold rounded-lg px-3 py-2">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/>
                </svg>
                Sample display: these orders are placeholders until real orders are available.
            </div>
        <?php endif; ?>

        <!-- Status tabs (filtered by numerical status id) -->
        <div class="flex gap-3 overflow-x-auto whitespace-nowrap scrollbar-none pb-1 mb-6">
            <?php foreach ($tabs as $key => $tab): ?>
                <button type="button"
                        @click="tab = '<?= e($key) ?>'"
                        :class="tab === '<?= e($key) ?>' ? 'bg-amber-800 text-white' : 'bg-gray-200 text-gray-800 hover:bg-gray-300'"
                        class="order-tab px-6 py-2 rounded-full font-medium transition cursor-pointer shadow-sm flex-shrink-0">
                    <?= e($tab['label']) ?> (<span data-tab-count="<?= e($key) ?>"><?= (int)$tabCounts[$key] ?></span>)
                </button>
            <?php endforeach; ?>
        </div>

        <!-- Empty message for a tab without orders -->
        <div x-show="counts[tab] === 0" style="display: none;" class="bg-white rounded-xl shadow-md border border-amber-100 p-10 text-center">
            <h2 class="text-lg font-bold text-amber-950">No orders in this tab</h2>
            <p class="text-sm text-gray-600 mt-1">Orders with this status will show up here.</p>
        </div>

        <div id="userOrdersLiveWrap" class="space-y-5">
            <?php foreach ($orders as $order): ?>
                <?php
                    $statusId    = (int)($order['status'] ?? 1);
                    $statusName  = $order['status_name'] ?? 'Pending';
                    $statusClass = $statusStyles[$statusId] ?? 'bg-gray-100 text-gray-700';
                    $items       = $order['items'] ?? [];
                    $itemCount   = 0;
                    $reorder     = [];
                    foreach ($items as $it) {
                        $itemCount += (int)($it['quantity'] ?? 0);
                        $reorder[] = ['productId' => (int)($it['product_id'] ?? 0), 'quantity' => (int)($it['quantity'] ?? 1)];
                    }
                    $placedAt = !empty($order['created_at']) ? date('M d, Y, g:i A', strtotime($order['created_at'])) : '';
                ?>
                <div class="order-item bg-white rounded-xl shadow-md border border-amber-100 overflow-hidden transition hover:shadow-lg"
                     data-status-id="<?= $statusId ?>"
                     x-show="tab === 'all' || groups[tab].includes(<?= $statusId ?>)"
                     x-data="{
                         added: false,
                         buyingAgain: false,
                         items: <?= e(json_encode($reorder)) ?>,
                         async buyAgain() {
                             if (this.buyingAgain || !this.items.length) return;
                             this.buyingAgain = true;
                             let lastRes = null;
                             const errors = [];
                             try {
                                 for (const item of this.items) {
                                     if (!item.productId) continue;
                                     const resp = await fetch('<?= url('/cart/add') ?>', {
                                         method: 'POST',
                                         headers: {
                                             'Content-Type': 'application/json',
                                             'X-Requested-With': 'XMLHttpRequest',
                                             'Accept': 'application/json'
                                         },
                                         body: JSON.stringify({
                                             product_id: item.productId,
                                             quantity: item.quantity || 1
                                         })
                                     });
                                     const data = await resp.json();
                                     if (data && data.requires_login) {
                                         window.location.href = '<?= url('/login') ?>';
                                         return;
                                     }
                                     if (data && data.success) {
                                         lastRes = data;
                                     } else if (data && data.error) {
                                         errors.push(data.error);
                                     }
                                 }
                                 if (lastRes) {
                                     window.dispatchEvent(new CustomEvent('cart-updated', { detail: lastRes }));
                                     this.added = true;
                                     setTimeout(() => { this.added = false; }, 1800);
                                     if (errors.length) {
                                         showNotification(errors.join('\n'), 'error');
                                     }
                                 } else {
                                     showNotification(errors.length ? errors.join('\n') : 'Could not re-add items to cart.', 'error');
                                 }
                             } catch (err) {
                                 showNotification('Could not connect to server.', 'error');
                             } finally {
                                 this.buyingAgain = false;
                             }
                         }
                     }">

                    <!-- Order header -->
                    <div class="px-5 py-3 flex flex-wrap items-center justify-between gap-3 border-b border-amber-50">
                        <div class="flex flex-wrap items-center gap-2 min-w-0">
                            <h3 class="text-sm font-bold text-gray-900 truncate"><?= e($order['order_number'] ?? ('#' . ($order['id'] ?? ''))) ?></h3>
                            <?php if (!empty($order['is_preorder'])): ?>
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-purple-100 text-purple-800">
                                    Pre-Order
                                </span>
                                <?php if (!empty($order['preorder_deadline'])): ?>
                                    <span class="text-[11px] font-semibold text-purple-800">
                                        Deadline: <?= e(date('M d, Y, g:i A', strtotime($order['preorder_deadline']))) ?>
                                    </span>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php if (!empty($order['payment_type_name'])): ?>
                                <span class="text-[11px] font-medium px-2 py-0.5 rounded bg-stone-100 text-stone-700">
                                    <?= e($order['payment_type_name']) ?><?= !empty($order['payment_status_name']) ? ' · ' . e($order['payment_status_name']) : '' ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <span class="text-xs uppercase tracking-wider font-semibold px-2 py-0.5 rounded flex-shrink-0 <?= $statusClass ?>">
                            <?= e($statusName) ?>
                        </span>
                    </div>

                    <?php if (!empty($order['customer_note']) || !empty($order['street_address'])): ?>
                        <div class="px-5 py-2.5 bg-amber-50/30 border-b border-amber-50 text-xs text-gray-600 flex flex-wrap items-center justify-between gap-2">
                            <?php if (!empty($order['street_address'])): ?>
                                <span>
                                    <strong class="text-amber-950">Deliver to:</strong>
                                    <?= e(implode(', ', array_filter([$order['street_address'] ?? '', $order['barangay'] ?? '', $order['city'] ?? '']))) ?>
                                </span>
                            <?php endif; ?>
                            <?php if (!empty($order['customer_note'])): ?>
                                <span class="italic text-amber-900">
                                    <strong>Order Note:</strong> <?= e($order['customer_note']) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php
                        $paHeader = $order['preorder_accepted'] ?? null;
                        $isDeclinedHeader = !empty($order['is_preorder']) && ($paHeader === false || $paHeader === 0 || $paHeader === '0' || $paHeader === 'f' || $paHeader === 'false');
                    ?>
                    <?php if ($isDeclinedHeader && !empty($order['decline_reason'])): ?>
                        <div class="px-5 py-2.5 bg-rose-50 border-b border-rose-100 text-xs text-rose-800">
                            <strong>Decline Reason:</strong> <?= e($order['decline_reason']) ?>
                        </div>
                    <?php elseif (!$isDeclinedHeader && (int)($order['payment_type_id'] ?? 0) === 2 && (int)($order['payment_status_id'] ?? 3) === 3 && !empty($order['decline_reason']) && empty($order['transaction_number'])): ?>
                        <div class="px-5 py-2.5 bg-rose-50 border-b border-rose-100 text-xs text-rose-800">
                            <strong>Payment Declined:</strong> <?= e($order['decline_reason']) ?> — Please click <strong>Pay via GCash</strong> below to submit a new reference number.
                        </div>
                    <?php endif; ?>

                    <!-- Order items -->
                    <?php if (empty($items)): ?>
                        <p class="px-5 py-4 text-sm text-gray-500">No item details available for this order.</p>
                    <?php else: ?>
                        <ul class="divide-y divide-amber-50 px-5">
                            <?php foreach ($items as $it): ?>
                                <?php
                                    $qty       = (int)($it['quantity'] ?? 1);
                                    $unitPrice = (float)($it['price'] ?? 0);
                                    $note      = trim((string)($it['customer_note'] ?? ''));
                                ?>
                                <li class="py-4 flex items-start gap-4">
                                    <img src="<?= e($it['image_url'] ?? '') ?>"
                                         alt="<?= e($it['product_name'] ?? 'Product') ?>"
                                         class="w-20 h-20 rounded-lg object-cover border border-amber-100 flex-shrink-0 bg-amber-50"
                                         loading="lazy">
                                    <div class="min-w-0 flex-grow">
                                        <p class="text-sm font-bold text-gray-900 line-clamp-2"><?= e($it['product_name'] ?? 'Product') ?></p>
                                        <?php if ($note !== ''): ?>
                                            <p class="text-xs text-gray-500 italic mt-0.5 line-clamp-1">Note: <?= e($note) ?></p>
                                        <?php endif; ?>
                                        <p class="text-xs text-gray-500 mt-1">₱<?= number_format($unitPrice, 2) ?> each</p>
                                    </div>
                                    <div class="text-right flex-shrink-0">
                                        <p class="text-xs text-gray-500">x<?= $qty ?></p>
                                        <p class="text-sm font-semibold text-amber-950 mt-1">₱<?= number_format($unitPrice * $qty, 2) ?></p>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <!-- Order footer: date, total, action -->
                    <div class="px-5 py-4 border-t border-amber-50 bg-amber-50/20 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <p class="text-xs text-gray-500"><?= e($placedAt) ?></p>
                        <div class="flex items-center justify-between sm:justify-end gap-4">
                            <p class="text-sm text-gray-700">
                                Total <?= $itemCount ?> item<?= $itemCount === 1 ? '' : 's' ?>:
                                <span class="text-amber-800 font-extrabold text-lg">₱<?= number_format((float)($order['total_amount'] ?? 0), 2) ?></span>
                            </p>
                            <?php if (!empty($order['is_preorder'])): ?>
                                <?php
                                    $pa = $order['preorder_accepted'] ?? null;
                                    $isDeclined = ($pa === false || $pa === 0 || $pa === '0' || $pa === 'f' || $pa === 'false');
                                    $isAccepted = ($pa === true || $pa === 1 || $pa === '1' || $pa === 't' || $pa === 'true');
                                    $isPaid = ((int)($order['payment_status_id'] ?? 3) === 2);
                                ?>
                                <?php if ($isDeclined): ?>
                                    <span class="text-[11px] font-bold px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-200 text-rose-700">
                                        Declined by Bakery
                                    </span>
                                    <?php if (!empty($reorder)): ?>
                                        <a href="<?= url('/preorder') ?>?product_id=<?= (int)($reorder[0]['productId'] ?? 0) ?>&qty=<?= (int)($reorder[0]['quantity'] ?? 1) ?>"
                                           class="px-4 py-1.5 rounded-lg bg-amber-800 hover:bg-amber-900 text-white text-xs font-bold shadow transition">
                                            Order Again
                                        </a>
                                    <?php endif; ?>
                                <?php elseif (!$isAccepted): ?>
                                    <span class="text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-900">
                                        Awaiting Baker/Admin Acceptance
                                    </span>
                                <?php elseif (!$isPaid): ?>
                                    <?php if (!empty($order['transaction_number'])): ?>
                                        <span class="text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-sky-50 border border-sky-200 text-sky-800">
                                            Ref: <?= e($order['transaction_number']) ?> · Awaiting Verification
                                        </span>
                                    <?php endif; ?>
                                    <button type="button"
                                            @click="openGcashModal(<?= (int)$order['id'] ?>, '<?= e(addslashes($order['order_number'] ?? ('#' . $order['id']))) ?>', '<?= number_format((float)($order['total_amount'] ?? 0), 2) ?>')"
                                            class="px-4 py-1.5 rounded-lg bg-purple-700 hover:bg-purple-800 text-white text-xs font-bold shadow transition cursor-pointer">
                                        <?= !empty($order['transaction_number']) ? 'Update GCash Ref' : 'Pay via GCash' ?>
                                    </button>
                                <?php else: ?>
                                    <span class="text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800">
                                        Paid<?= !empty($order['transaction_number']) ? ' · Ref: ' . e($order['transaction_number']) : '' ?>
                                    </span>
                                <?php endif; ?>
                            <?php elseif ((int)($order['payment_type_id'] ?? 0) === 2 && $statusId !== 5): ?>
                                <?php if ((int)($order['payment_status_id'] ?? 3) === 3): ?>
                                    <?php if (!empty($order['transaction_number'])): ?>
                                        <span class="text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-sky-50 border border-sky-200 text-sky-800">
                                            Ref: <?= e($order['transaction_number']) ?> · Pending Verification
                                        </span>
                                    <?php else: ?>
                                        <span class="text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-800">
                                            Payment Pending
                                        </span>
                                    <?php endif; ?>
                                    <button type="button"
                                            @click="openGcashModal(<?= (int)$order['id'] ?>, '<?= e(addslashes($order['order_number'] ?? ('#' . $order['id']))) ?>', '<?= number_format((float)($order['total_amount'] ?? 0), 2) ?>')"
                                            class="px-4 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shadow transition cursor-pointer">
                                        <?= !empty($order['transaction_number']) ? 'Update GCash Ref' : 'Pay via GCash' ?>
                                    </button>
                                <?php elseif ((int)($order['payment_status_id'] ?? 3) === 2): ?>
                                    <span class="text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800">
                                        Paid<?= !empty($order['transaction_number']) ? ' · Ref: ' . e($order['transaction_number']) : '' ?>
                                    </span>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php if ($statusId === 1): ?>
                                <?php $isDeclinedBtn = !empty($isDeclinedHeader); ?>
                                <form action="<?= url('/orders/cancel') ?>" method="POST" data-ajax="true" data-alert-target="#orders-ajax-alert"
                                      class="cancel-order-form"
                                      onsubmit="if (!this.dataset.confirmed) { event.preventDefault(); event.stopImmediatePropagation(); const f = this; window.showConfirmModal('<?= $isDeclinedBtn ? 'Are you sure you want to remove this declined order?' : 'Are you sure you want to cancel this pending order?' ?>', function() { f.dataset.confirmed = '1'; $(f).trigger('submit'); }, '<?= $isDeclinedBtn ? 'Yes, Remove Order' : 'Yes, Cancel Order' ?>'); }">
                                    <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                    <button type="submit" data-loading-text="<?= $isDeclinedBtn ? 'Removing...' : 'Cancelling...' ?>"
                                            class="px-4 py-1.5 rounded-lg border border-rose-300 text-rose-700 hover:bg-rose-50 text-xs font-semibold transition cursor-pointer">
                                        <?= $isDeclinedBtn ? 'Remove Order' : 'Cancel Order' ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                            <?php if ($statusId === 4 && !empty($reorder)): ?>
                                <button type="button"
                                        @click="buyAgain()"
                                        :disabled="buyingAgain"
                                        class="px-5 py-1.5 rounded-lg border text-sm font-semibold transition duration-150 cursor-pointer disabled:opacity-60 focus:outline-none focus:ring-2 focus:ring-amber-800 focus:ring-offset-1"
                                        :class="added ? 'border-emerald-600 text-emerald-700 bg-emerald-50' : 'border-amber-800 text-amber-800 hover:bg-amber-50'">
                                    <span x-text="buyingAgain ? 'Adding...' : (added ? 'Added' : 'Buy Again')">Buy Again</span>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- GCash Payment Modal (Regular & Accepted Pre-Orders) -->
    <div x-show="gcashModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm px-4" role="dialog" aria-modal="true">
        <div class="bg-white rounded-2xl shadow-2xl border border-amber-100 max-w-lg w-full p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-amber-100 pb-3">
                <h3 class="text-lg font-bold text-amber-950">Pay via GCash</h3>
                <button type="button" @click="gcashModalOpen = false" class="text-gray-400 hover:text-gray-600 text-xl leading-none cursor-pointer">&times;</button>
            </div>
            <div class="p-3.5 rounded-xl bg-sky-50/70 border border-sky-200 text-xs text-sky-950 space-y-2 text-center">
                <?php $ordersQrUrl = gcashQrUrl(); ?>
                <div class="w-64 h-64 mx-auto bg-white p-3 rounded-xl border border-sky-200 shadow-sm flex items-center justify-center overflow-hidden">
                    <?php if ($ordersQrUrl): ?>
                        <img src="<?= e($ordersQrUrl) ?>" alt="Hinabi Bakeshop GCash QR Code" class="w-full h-full object-contain">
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
                <p class="text-[11px] font-semibold uppercase tracking-wider text-sky-800">Hinabi Bakeshop · <?= $ordersQrUrl ? 'GCash QR' : 'Placeholder GCash QR' ?></p>
                <div class="flex justify-between pt-1 text-left border-t border-sky-200/70">
                    <span><strong>Order:</strong> <span x-text="gcashOrderNumber"></span></span>
                    <span><strong>Amount Due:</strong> <span class="font-bold text-amber-900" x-text="'₱' + gcashAmount"></span></span>
                </div>
                <p class="text-[11px] text-sky-800 text-left">Scan the QR code, send your GCash payment, and enter your reference number below for Baker/Admin verification.</p>
            </div>
            <form action="<?= url('/orders/pay-gcash') ?>" method="POST" data-ajax="true" class="space-y-4">
                <div data-ajax-alert class="hidden"></div>
                <input type="hidden" name="order_id" :value="gcashOrderId">
                <div>
                    <label for="gcash_tx_number" class="block text-xs font-semibold text-gray-600 uppercase mb-1">GCash Reference Number</label>
                    <input type="text" id="gcash_tx_number" name="transaction_number" required minlength="4" maxlength="100"
                           placeholder="e.g. 901234567890"
                           class="w-full px-3.5 py-2.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-purple-700">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="gcashModalOpen = false" class="px-4 py-2 border border-gray-300 rounded-lg text-xs font-semibold text-gray-700 hover:bg-gray-50 cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" data-loading-text="Submitting..." class="px-5 py-2 bg-purple-700 hover:bg-purple-800 text-white rounded-lg text-xs font-bold shadow cursor-pointer">
                        Submit Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>
<script>
function refreshUserOrdersLive() {
    if (document.hidden) return;
    const mainEl = document.querySelector('main[x-data]');
    if (mainEl && mainEl._x_dataStack && mainEl._x_dataStack[0] && mainEl._x_dataStack[0].gcashModalOpen) return;
    const confirmModal = document.getElementById('confirm-modal');
    if (confirmModal && !confirmModal.classList.contains('hidden')) return;
    if ($('#userOrdersLiveWrap form').filter(function() { return $(this).data('submitting'); }).length > 0) return;

    $.ajax({
        url: window.location.href,
        method: 'GET',
        dataType: 'html',
        cache: false,
        success: function(html) {
            const parsed = $('<div>').html(html);
            const $nextWrap = parsed.find('#userOrdersLiveWrap');
            if ($nextWrap.length) {
                const nextHtml = $nextWrap.html();
                const $currentWrap = $('#userOrdersLiveWrap');
                if ($currentWrap.html() !== nextHtml) {
                    $currentWrap.html(nextHtml);
                }
            }
            parsed.find('[data-tab-count]').each(function() {
                const key = $(this).attr('data-tab-count');
                $('[data-tab-count="' + key + '"]').text($(this).text());
            });
        }
    });
}

$(document).ready(function() {
    setInterval(refreshUserOrdersLive, 15000);
    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) refreshUserOrdersLive();
    });
});

$(document).on('ajax:success', '.cancel-order-form', function(e, res) {
    const $card = $(this).closest('.bg-white.rounded-xl');
    if (window.showNotification && res && res.message) {
        window.showNotification(res.message, 'success');
    }
    $card.fadeOut(250, function() {
        $(this).remove();
    });
});
</script>