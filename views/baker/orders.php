<?php require_once dirname(__DIR__) . '/layouts/baker_header.php'; ?>


<div class="flex flex-col sm:flex-row justify-between items-start sm:items-center pb-6 border-b border-amber-100 mb-6 gap-4">
    <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-stone-900 tracking-tight">Baking Queue</h1>
        <p class="text-sm text-stone-500 mt-1">Track batches from preparation into the oven and through to packing.</p>
    </div>
    <a href="<?= url('/baker') ?>" class="inline-flex items-center gap-1 text-xs text-amber-800 hover:text-amber-900 font-bold border border-amber-300 bg-amber-50 hover:bg-amber-100 px-3 py-2 rounded-lg transition">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/>
        </svg>
        Kitchen Dashboard
    </a>
</div>

<!-- Live-Updating Queue Wrapper -->
<div id="bakerOrdersLiveWrap">
<!-- Status Filter Tabs -->
<?php
    $queueCounts = $queueCounts ?? [];
    $pendingQueueCount = (int)($queueCounts['pending'] ?? $stats['pending_count'] ?? 0);
    $bakingQueueCount = (int)($queueCounts['baking'] ?? $stats['baking_count'] ?? 0);
    $readyQueueCount = (int)($queueCounts['ready'] ?? $stats['ready_count'] ?? 0);
    $activeQueueCount = (int)($queueCounts['active'] ?? ($pendingQueueCount + $bakingQueueCount + $readyQueueCount));
    $typeFilter = $typeFilter ?? '';
    $preorderCount = (int)($queueCounts['preorder'] ?? $preorderCount ?? 0);
?>
<div class="flex flex-wrap gap-2 mb-6">
    <a href="<?= url('/baker/orders') ?>" class="px-4 py-2 rounded-xl text-xs font-bold transition <?= ($currentFilter === null && $typeFilter !== 'preorder') ? 'bg-amber-900 text-white shadow' : 'bg-white text-stone-700 hover:bg-stone-100 border border-stone-200' ?>">
        Active Queue (<?= $activeQueueCount ?>)
    </a>
    <a href="<?= url('/baker/orders?type=preorder') ?>" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 <?= ($typeFilter === 'preorder') ? 'bg-purple-700 text-white shadow' : 'bg-white text-purple-800 hover:bg-purple-50 border border-purple-200' ?>">
        Pre-Orders
        <span class="px-1.5 rounded-full text-[10px] <?= ($typeFilter === 'preorder') ? 'bg-purple-900 text-white' : 'bg-purple-100 text-purple-900' ?>">
            <?= $preorderCount ?>
        </span>
    </a>
    <a href="<?= url('/baker/orders?status=1') ?>" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 <?= ($currentFilter === 1) ? 'bg-amber-600 text-white shadow' : 'bg-white text-amber-800 hover:bg-amber-50 border border-amber-200' ?>">
        Pending
        <span class="px-1.5 rounded-full text-[10px] <?= ($currentFilter === 1) ? 'bg-amber-800 text-white' : 'bg-amber-100 text-amber-900' ?>">
            <?= $pendingQueueCount ?>
        </span>
    </a>
    <a href="<?= url('/baker/orders?status=2') ?>" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 <?= ($currentFilter === 2) ? 'bg-orange-600 text-white shadow' : 'bg-white text-orange-800 hover:bg-orange-50 border border-orange-200' ?>">
        Baking / In Oven
        <span class="px-1.5 rounded-full text-[10px] <?= ($currentFilter === 2) ? 'bg-orange-800 text-white' : 'bg-orange-100 text-orange-900' ?>">
            <?= $bakingQueueCount ?>
        </span>
    </a>
    <a href="<?= url('/baker/orders?status=3') ?>" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 <?= ($currentFilter === 3) ? 'bg-blue-600 text-white shadow' : 'bg-white text-blue-800 hover:bg-blue-50 border border-blue-200' ?>">
        Ready for Delivery
        <span class="px-1.5 rounded-full text-[10px] <?= ($currentFilter === 3) ? 'bg-blue-800 text-white' : 'bg-blue-100 text-blue-900' ?>">
            <?= $readyQueueCount ?>
        </span>
    </a>
</div>

<?php if (empty($orders)): ?>
    <div class="bg-white rounded-2xl border border-amber-100 p-12 text-center">
        <div class="w-14 h-14 mx-auto mb-3 rounded-full bg-amber-100 flex items-center justify-center">
            <svg class="w-7 h-7 text-amber-600" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zM3.75 12h.007v.008H3.75V12zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm-.375 5.25h.007v.008H3.75v-.008zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/>
            </svg>
        </div>
        <h3 class="text-lg font-bold text-stone-800">No orders in this view</h3>
        <p class="text-sm text-stone-500 mt-1">No orders match the selected status filter.</p>
        <a href="<?= url('/baker/orders') ?>" class="inline-block mt-4 text-xs font-bold text-amber-800 bg-amber-100 hover:bg-amber-200 px-4 py-2 rounded-lg transition">
            View All Orders
        </a>
    </div>
<?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <?php foreach ($orders as $order): ?>
            <?php
                $st = (int)($order['status'] ?? 1);
                $cardAccent = match($st) {
                    1 => 'border-amber-300',
                    2 => 'border-orange-400',
                    3 => 'border-blue-300',
                    4 => 'border-emerald-200',
                    default => 'border-stone-200'
                };
            ?>
            <div class="bg-white rounded-2xl shadow-sm border <?= $cardAccent ?> p-6 flex flex-col justify-between hover:shadow-md transition">
                <div>
                    <!-- Order Header -->
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-extrabold uppercase tracking-wider text-stone-500">Order #<?= e($order['order_number'] ?: $order['id']) ?></span>
                                <?php if (!empty($order['is_preorder'])): ?>
                                    <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-purple-100 text-purple-800 border border-purple-200">
                                        Pre-Order
                                    </span>
                                <?php endif; ?>
                            </div>
                            <h3 class="text-lg font-bold text-stone-900 mt-0.5"><?= e($order['customer_name'] ?? 'Guest Customer') ?></h3>
                            <p class="text-xs text-stone-500 flex items-center gap-1 mt-0.5">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z"/></svg>
                                <?= e($order['phone_number'] ?? 'No phone') ?>
                                &bull;
                                <?= e($order['barangay'] ?? '') ?><?= !empty($order['city']) ? ', ' . e($order['city']) : '' ?>
                            </p>
                        </div>
                        <div class="text-right">
                            <?php $badgeStyle = match($st) {
                                1 => 'bg-amber-100 text-amber-800 border-amber-300',
                                2 => 'bg-orange-100 text-orange-800 border-orange-300',
                                3 => 'bg-blue-100 text-blue-800 border-blue-300',
                                4 => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                                default => 'bg-stone-100 text-stone-800 border-stone-200'
                            }; ?>
                            <span class="inline-block px-3 py-1 rounded-full text-xs font-bold border <?= $badgeStyle ?>">
                                <?= e($order['status_name'] ?? 'Pending') ?>
                            </span>
                            <span class="block text-[10px] text-stone-400 mt-1">
                                <?= !empty($order['created_at']) ? date('M j, Y h:i A', strtotime($order['created_at'])) : '' ?>
                            </span>
                        </div>
                    </div>

                    <?php if (!empty($order['is_preorder']) && !empty($order['preorder_deadline'])): ?>
                        <?php
                            $deadlineTs = strtotime($order['preorder_deadline']);
                            $isUrgent = $deadlineTs !== false && $deadlineTs <= strtotime('+24 hours');
                        ?>
                        <div class="mb-4 px-3.5 py-2.5 rounded-xl border text-xs flex items-center justify-between gap-2 <?= $isUrgent ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-purple-50 border-purple-200 text-purple-900' ?>">
                            <span class="font-bold uppercase tracking-wider flex items-center gap-1.5">
                                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                Pre-Order Deadline
                            </span>
                            <span class="font-extrabold">
                                <?= $deadlineTs !== false ? e(date('M d, Y · g:i A', $deadlineTs)) : e($order['preorder_deadline']) ?>
                            </span>
                        </div>
                    <?php endif; ?>

                    <!-- Items -->
                    <div class="mb-4">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-stone-500 mb-2">Items in this Order:</h4>
                        <div class="space-y-2 bg-amber-50/50 rounded-xl p-3 border border-amber-100">
                            <?php if (!empty($order['items'])): ?>
                                <?php foreach ($order['items'] as $item): ?>
                                    <div class="flex justify-between items-center text-sm">
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-amber-900 bg-amber-100 px-2 py-0.5 rounded text-xs"><?= (int)$item['quantity'] ?>x</span>
                                            <span class="font-medium text-stone-900"><?= e($item['product_name'] ?? 'Custom Item') ?></span>
                                            <span class="text-xs text-stone-400">(<?= e($item['category_name'] ?? 'Bakery') ?>)</span>
                                        </div>
                                        <span class="text-xs text-stone-500 font-mono">₱<?= number_format((float)($item['price'] ?? 0), 2) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-xs text-stone-400 italic">No specific items listed.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Customer Note -->
                    <?php if (!empty($order['customer_note'])): ?>
                        <div class="mb-4 p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 flex items-start gap-2">
                            <svg class="w-3.5 h-3.5 mt-0.5 text-amber-700 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/>
                            </svg>
                            <div>
                                <strong class="font-semibold">Special Instructions:</strong>
                                <p class="mt-0.5 text-stone-700"><?= e($order['customer_note']) ?></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Payment & Total Details -->
                    <?php
                        $pTypeId = (int)($order['payment_type_id'] ?? 0);
                        $pStatusId = (int)($order['payment_status_id'] ?? 3);
                        $isGcash = ($pTypeId === 2);
                        $isPaymentPending = ($pStatusId === 3);
                    ?>
                    <div class="mb-3 p-3 rounded-xl <?= $isGcash ? 'bg-sky-50/70 border border-sky-200' : 'bg-stone-50 border border-stone-200' ?> text-xs space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-stone-600">Total Price</span>
                            <span class="font-extrabold text-amber-900 text-sm">
                                ₱<?= number_format((float)($order['total_amount'] ?? 0), 2) ?>
                                <?php if (!empty($order['discount_code'])): ?>
                                    <span class="ml-1 text-[10px] font-bold px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800"><?= e($order['discount_code']) ?></span>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-stone-600">Payment</span>
                            <span class="font-bold <?= $pStatusId === 2 ? 'text-emerald-700' : ($isGcash && $isPaymentPending ? 'text-sky-800' : 'text-stone-700') ?>">
                                <?= e($order['payment_type_name'] ?? 'N/A') ?> · <?= e($order['payment_status_name'] ?? 'Pending') ?>
                            </span>
                        </div>
                        <?php if ($isGcash): ?>
                            <div class="flex items-center justify-between gap-2 pt-1 border-t border-sky-200/70">
                                <span class="text-sky-900 font-semibold">GCash Tx No.</span>
                                <?php if (!empty($order['transaction_number'])): ?>
                                    <span class="font-mono font-bold text-sky-950"><?= e($order['transaction_number']) ?></span>
                                <?php else: ?>
                                    <span class="italic text-amber-700">Not submitted yet</span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Workflow Progression -->
                <div class="pt-4 border-t border-amber-100 mt-2">
                    <?php
                        $pa = $order['preorder_accepted'] ?? null;
                        $isPreorderPendingReview = !empty($order['is_preorder']) && $pa === null && $st === 1;
                    ?>
                    <?php if ($isPreorderPendingReview): ?>
                        <div class="space-y-2">
                            <div class="flex items-center gap-2">
                                <form action="<?= url('/baker/orders/accept-preorder') ?>" method="POST" data-ajax="true" data-alert-target="#portal-ajax-alert" class="flex-1">
                                    <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                    <button type="submit" class="w-full bg-purple-700 hover:bg-purple-800 text-white font-bold py-2.5 px-4 rounded-xl text-xs shadow transition flex items-center justify-center gap-1.5 cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        Verify &amp; Accept
                                    </button>
                                </form>
                                <button type="button"
                                        onclick="openDeclinePreOrderModal(<?= (int)$order['id'] ?>, '<?= e(addslashes($order['order_number'] ?: ('#' . $order['id']))) ?>')"
                                        class="bg-white hover:bg-rose-50 text-rose-700 border border-rose-300 font-bold py-2.5 px-4 rounded-xl text-xs transition cursor-pointer">
                                    Decline
                                </button>
                            </div>
                            <p class="text-[11px] text-center text-stone-500">Customer will be prompted to pay via GCash once accepted.</p>
                        </div>
                    <?php else: ?>
                    <form action="<?= url('/baker/orders/status') ?>" method="POST" data-ajax="true" data-alert-target="#portal-ajax-alert" class="flex flex-wrap items-center justify-between gap-2 baker-order-status-form">
                        <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                        <div class="flex-grow">
                            <?php if ($st === 1): ?>
                                <input type="hidden" name="status_id" value="2">
                                <button type="button" onclick="confirmBakerStatusChange(this, 'Baking / In Oven')" class="w-full bg-orange-600 hover:bg-orange-700 text-white font-bold py-2.5 px-4 rounded-xl text-xs shadow transition flex items-center justify-center gap-1.5 cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.362 5.214A8.252 8.252 0 0112 21 8.25 8.25 0 016.038 7.048A8.287 8.287 0 009 9.6a8.983 8.983 0 013.361-6.867 8.21 8.21 0 003 2.48z"/></svg>
                                    Put In Oven / Start Baking
                                </button>
                            <?php elseif ($st === 2): ?>
                                <input type="hidden" name="status_id" value="3">
                                <button type="button" onclick="confirmBakerStatusChange(this, 'Ready for Delivery')" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 px-4 rounded-xl text-xs shadow transition flex items-center justify-center gap-1.5 cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5"/></svg>
                                    Done &rarr; Mark Ready for Delivery
                                </button>
                            <?php elseif ($st === 3): ?>
                                <input type="hidden" name="status_id" value="4">
                                <button type="button" onclick="confirmBakerStatusChange(this, 'Completed')" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 px-4 rounded-xl text-xs shadow transition flex items-center justify-center gap-1.5 cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    Dispatched / Mark Completed
                                </button>
                            <?php else: ?>
                                <div class="text-xs text-emerald-700 font-semibold flex items-center gap-1">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    Order Completed and Dispatched
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php if ($st === 1 && $isGcash && $isPaymentPending): ?>
                            <button type="button"
                                    onclick="openDeclinePaymentModal(<?= (int)$order['id'] ?>, '<?= e(addslashes($order['order_number'] ?: ('#' . $order['id']))) ?>')"
                                    class="bg-white hover:bg-rose-50 text-rose-700 border border-rose-300 font-bold py-2.5 px-4 rounded-xl text-xs transition cursor-pointer">
                                Decline
                            </button>
                        <?php endif; ?>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
</div>

<!-- In-Page Decline Pre-Order / Payment Modal -->
<div id="declinePreOrderModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-stone-950/60 backdrop-blur-sm px-4" role="dialog" aria-modal="true">
    <div class="bg-white rounded-2xl shadow-2xl border border-rose-100 max-w-md w-full p-5 sm:p-6 space-y-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between border-b border-stone-100 pb-3">
            <h3 class="text-base font-bold text-stone-900"><span id="declineModalTitle">Decline Pre-Order</span> <span id="declineModalOrderLabel" class="font-mono text-rose-700"></span></h3>
            <button type="button" onclick="closeDeclinePreOrderModal()" class="text-stone-400 hover:text-stone-600 text-xl leading-none cursor-pointer">&times;</button>
        </div>
        <form id="declineModalForm" action="<?= url('/baker/orders/decline-preorder') ?>" method="POST" data-ajax="true" data-alert-target="#portal-ajax-alert" class="space-y-3">
            <div data-ajax-alert class="hidden"></div>
            <input type="hidden" name="order_id" id="declineModalOrderId" value="0">
            <div>
                <label class="block text-xs font-semibold text-stone-600 uppercase mb-1.5">Quick Reasons</label>
                <div id="declinePreorderReasons" class="flex flex-wrap gap-1.5">
                    <button type="button" onclick="document.getElementById('declineModalReason').value = this.textContent.trim()" class="px-2.5 py-1 rounded-lg bg-stone-100 hover:bg-rose-50 text-stone-700 hover:text-rose-700 text-[11px] font-medium transition cursor-pointer">Date/time fully booked</button>
                    <button type="button" onclick="document.getElementById('declineModalReason').value = this.textContent.trim()" class="px-2.5 py-1 rounded-lg bg-stone-100 hover:bg-rose-50 text-stone-700 hover:text-rose-700 text-[11px] font-medium transition cursor-pointer">Schedule unavailable</button>
                    <button type="button" onclick="document.getElementById('declineModalReason').value = this.textContent.trim()" class="px-2.5 py-1 rounded-lg bg-stone-100 hover:bg-rose-50 text-stone-700 hover:text-rose-700 text-[11px] font-medium transition cursor-pointer">Insufficient ingredients</button>
                </div>
                <div id="declinePaymentReasons" class="hidden flex flex-wrap gap-1.5">
                    <button type="button" onclick="document.getElementById('declineModalReason').value = this.textContent.trim()" class="px-2.5 py-1 rounded-lg bg-stone-100 hover:bg-rose-50 text-stone-700 hover:text-rose-700 text-[11px] font-medium transition cursor-pointer">Reference number not found</button>
                    <button type="button" onclick="document.getElementById('declineModalReason').value = this.textContent.trim()" class="px-2.5 py-1 rounded-lg bg-stone-100 hover:bg-rose-50 text-stone-700 hover:text-rose-700 text-[11px] font-medium transition cursor-pointer">Amount sent does not match total</button>
                    <button type="button" onclick="document.getElementById('declineModalReason').value = this.textContent.trim()" class="px-2.5 py-1 rounded-lg bg-stone-100 hover:bg-rose-50 text-stone-700 hover:text-rose-700 text-[11px] font-medium transition cursor-pointer">Invalid GCash reference number</button>
                </div>
            </div>
            <div>
                <label for="declineModalReason" class="block text-xs font-semibold text-stone-600 uppercase mb-1">Reason for Customer (Optional)</label>
                <textarea id="declineModalReason" name="decline_reason" rows="3" maxlength="300"
                          placeholder="Let the customer know why this was declined..."
                          class="w-full px-3 py-2 border border-stone-300 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-rose-600 resize-none"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-stone-100">
                <button type="button" onclick="closeDeclinePreOrderModal()" class="px-4 py-2 border border-stone-300 rounded-xl text-xs font-semibold text-stone-700 hover:bg-stone-50 cursor-pointer">
                    Cancel
                </button>
                <button type="submit" data-loading-text="Declining..." class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow cursor-pointer">
                    Confirm Decline
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function confirmBakerStatusChange(btn, nextLabel) {
    const form = btn && btn.form;
    if (!form) return;
    const msg = 'Are you sure you want to change this order status to "' + nextLabel + '"?';
    if (window.showConfirmModal) {
        window.showConfirmModal(msg, function() {
            $(form).trigger('submit');
        }, 'Yes, Update Status');
    } else {
        $(form).trigger('submit');
    }
}
function openDeclinePreOrderModal(orderId, label) {
    document.getElementById('declineModalTitle').textContent = 'Decline Pre-Order';
    document.getElementById('declineModalForm').action = '<?= url('/baker/orders/decline-preorder') ?>';
    document.getElementById('declinePreorderReasons').classList.remove('hidden');
    document.getElementById('declinePaymentReasons').classList.add('hidden');
    document.getElementById('declineModalOrderId').value = orderId;
    document.getElementById('declineModalOrderLabel').textContent = label || ('#' + orderId);
    document.getElementById('declineModalReason').value = '';
    document.getElementById('declinePreOrderModal').classList.remove('hidden');
}
function openDeclinePaymentModal(orderId, label) {
    document.getElementById('declineModalTitle').textContent = 'Decline GCash Payment';
    document.getElementById('declineModalForm').action = '<?= url('/baker/orders/decline-payment') ?>';
    document.getElementById('declinePreorderReasons').classList.add('hidden');
    document.getElementById('declinePaymentReasons').classList.remove('hidden');
    document.getElementById('declineModalOrderId').value = orderId;
    document.getElementById('declineModalOrderLabel').textContent = label || ('#' + orderId);
    document.getElementById('declineModalReason').value = '';
    document.getElementById('declinePreOrderModal').classList.remove('hidden');
}
function closeDeclinePreOrderModal() {
    document.getElementById('declinePreOrderModal').classList.add('hidden');
}
</script>

<?php require_once dirname(__DIR__) . '/layouts/baker_footer.php'; ?>

<script>
function refreshBakerOrdersLive(force) {
    if (!force) {
        if (document.hidden) return;
        if (!$('#declinePreOrderModal').hasClass('hidden')) return;
        const confirmModal = document.getElementById('confirm-modal');
        if (confirmModal && !confirmModal.classList.contains('hidden')) return;
        if ($('#bakerOrdersLiveWrap form').filter(function() { return $(this).data('submitting'); }).length > 0) return;
    }

    $.ajax({
        url: window.location.href,
        method: 'GET',
        dataType: 'html',
        cache: false,
        success: function(html) {
            const parsed = $('<div>').html(html);
            const $nextWrap = parsed.find('#bakerOrdersLiveWrap');
            if (!$nextWrap.length) return;
            const nextHtml = $nextWrap.html();
            const $currentWrap = $('#bakerOrdersLiveWrap');
            if (force || $currentWrap.html() !== nextHtml) {
                $currentWrap.html(nextHtml);
            }
        }
    });
}

$(document).ready(function() {
    $(document).on('ajax:success', '.baker-order-status-form', function() {
        refreshBakerOrdersLive(true);
    });
    setInterval(function() {
        refreshBakerOrdersLive(false);
    }, 10000);
    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) refreshBakerOrdersLive(false);
    });
});
</script>
