<?php require_once dirname(__DIR__) . '/layouts/admin_header.php'; ?>

<!-- Page Header -->
<div class="flex flex-col sm:flex-row justify-between items-start sm:items-center pb-6 border-b border-amber-100 mb-6 gap-4">
    <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-stone-900 tracking-tight">Executive Dashboard</h1>
        <p class="text-sm text-stone-500 mt-1">System metrics, revenue, staff and operations at a glance.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="<?= url('/admin/users') ?>" class="inline-flex items-center gap-1.5 bg-stone-900 hover:bg-stone-800 text-white font-bold py-2 px-4 rounded-lg text-xs shadow transition">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/></svg>
            Manage Users
        </a>
        <a href="<?= url('/admin/products') ?>" class="inline-flex items-center gap-1.5 bg-amber-800 hover:bg-amber-900 text-white font-bold py-2 px-4 rounded-lg text-xs shadow transition">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35m0 0a3.001 3.001 0 003.75-.615A2.993 2.993 0 009.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 002.25 1.016c.896 0 1.7-.393 2.25-1.015a3.001 3.001 0 003.75.614m-16.5 0a3.004 3.004 0 01-.621-4.72L4.318 3.44A1.5 1.5 0 015.378 3h13.243a1.5 1.5 0 011.06.44l1.19 1.189a3 3 0 01-.621 4.72m-13.5 8.65h3.75a.75.75 0 00.75-.75V13.5a.75.75 0 00-.75-.75H6.75a.75.75 0 00-.75.75v3.75c0 .415.336.75.75.75z"/></svg>
            Catalog &amp; Prices
        </a>
        <a href="<?= url('/admin/discounts') ?>" class="inline-flex items-center gap-1.5 bg-amber-100 hover:bg-amber-200 text-amber-900 font-bold py-2 px-4 rounded-lg text-xs border border-amber-200 transition">
            Promo Codes
        </a>
        <button type="button" onclick="document.getElementById('adminQrModal').classList.remove('hidden')"
                class="inline-flex items-center gap-1.5 bg-sky-600 hover:bg-sky-700 text-white font-bold py-2 px-4 rounded-lg text-xs shadow transition cursor-pointer">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/>
            </svg>
            GCash QR
        </button>
        <button type="button" onclick="openStoreLocationModal()"
                class="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2 px-4 rounded-lg text-xs shadow transition cursor-pointer">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/>
            </svg>
            Store Location
        </button>
    </div>
</div>

<!-- Live-Updating Admin Dashboard Wrapper -->
<div id="adminDashboardLiveWrap">
<!-- Analytics Period Filter -->
<?php
    $revenuePeriod = $revenuePeriod ?? 'all';
    $periodOptions = [
        'today' => 'Today',
        'week'  => 'This Week',
        'month' => 'This Month',
        'year'  => 'This Year',
        'all'   => 'All Time',
    ];
    $periodLabel = $periodOptions[$revenuePeriod] ?? 'All Time';
?>
<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <span class="text-xs font-bold uppercase tracking-wider text-stone-500">Revenue &amp; Order Analytics</span>
    <div class="inline-flex flex-wrap rounded-xl bg-amber-100/70 p-1 gap-1">
        <?php foreach ($periodOptions as $pKey => $pLabel): ?>
            <?php $isActivePeriod = ($revenuePeriod === $pKey); ?>
            <a href="<?= url('/admin' . ($pKey === 'all' ? '' : '?period=' . $pKey)) ?>"
               class="px-3 py-1 rounded-lg text-xs transition <?= $isActivePeriod ? 'bg-white text-amber-900 font-bold shadow-sm' : 'text-stone-600 hover:text-amber-900 font-semibold' ?>">
                <?= e($pLabel) ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<!-- KPI Stat Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
    <!-- Total Revenue -->
    <div class="bg-white p-5 rounded-2xl shadow-sm border border-amber-100 flex items-center gap-4">
        <div class="w-11 h-11 rounded-xl bg-emerald-100 flex items-center justify-center flex-shrink-0">
            <svg class="w-5 h-5 text-emerald-700" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <div>
            <div class="text-[11px] uppercase tracking-wider text-stone-500 font-semibold">Total Revenue</div>
            <div class="text-2xl font-black text-stone-900">₱<?= number_format((float)($orderStats['total_revenue'] ?? 0), 2) ?></div>
            <div class="text-xs text-emerald-600 font-medium mt-0.5"><?= e($periodLabel) ?></div>
        </div>
    </div>

    <!-- Total Orders -->
    <div class="bg-white p-5 rounded-2xl shadow-sm border border-amber-100 flex items-center gap-4">
        <div class="w-11 h-11 rounded-xl bg-blue-100 flex items-center justify-center flex-shrink-0">
            <svg class="w-5 h-5 text-blue-700" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/>
            </svg>
        </div>
        <div>
            <div class="text-[11px] uppercase tracking-wider text-stone-500 font-semibold">Total Orders</div>
            <div class="text-2xl font-black text-stone-900"><?= (int)($orderStats['total_orders'] ?? 0) ?></div>
            <div class="text-xs text-blue-600 font-medium mt-0.5">
                <?= (int)($orderStats['pending_count'] ?? 0) ?> pending &bull; <?= (int)($orderStats['baking_count'] ?? 0) ?> baking
            </div>
        </div>
    </div>

    <!-- Registered Accounts -->
    <div class="bg-white p-5 rounded-2xl shadow-sm border border-amber-100 flex items-center gap-4">
        <div class="w-11 h-11 rounded-xl bg-amber-100 flex items-center justify-center flex-shrink-0">
            <svg class="w-5 h-5 text-amber-700" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/>
            </svg>
        </div>
        <div>
            <div class="text-[11px] uppercase tracking-wider text-stone-500 font-semibold">Registered Accounts</div>
            <div class="text-2xl font-black text-stone-900"><?= (int)($userStats['total_users'] ?? 0) ?></div>
            <div class="text-xs text-amber-700 font-medium mt-0.5">
                <?= (int)($userStats['total_bakers'] ?? 0) ?> Bakers &bull; <?= (int)($userStats['total_admins'] ?? 0) ?> Admins
            </div>
        </div>
    </div>

    <!-- Bakery Items -->
    <div class="bg-white p-5 rounded-2xl shadow-sm border border-amber-100 flex items-center gap-4">
        <div class="w-11 h-11 rounded-xl bg-orange-100 flex items-center justify-center flex-shrink-0">
            <svg class="w-5 h-5 text-orange-700" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35m0 0a3.001 3.001 0 003.75-.615A2.993 2.993 0 009.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 002.25 1.016c.896 0 1.7-.393 2.25-1.015a3.001 3.001 0 003.75.614m-16.5 0a3.004 3.004 0 01-.621-4.72L4.318 3.44A1.5 1.5 0 015.378 3h13.243a1.5 1.5 0 011.06.44l1.19 1.189a3 3 0 01-.621 4.72m-13.5 8.65h3.75a.75.75 0 00.75-.75V13.5a.75.75 0 00-.75-.75H6.75a.75.75 0 00-.75.75v3.75c0 .415.336.75.75.75z"/>
            </svg>
        </div>
        <div>
            <div class="text-[11px] uppercase tracking-wider text-stone-500 font-semibold">Bakery Items</div>
            <div class="text-2xl font-black text-stone-900"><?= (int)$totalProducts ?></div>
            <a href="<?= url('/admin/inquiries') ?>" class="text-xs text-amber-800 font-semibold hover:underline mt-0.5 block">
                <?= (int)$inquiriesCount ?> Contact Inquiries &rarr;
            </a>
        </div>
    </div>
</div>

<!-- Two-Col Table Grid -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
    <!-- Recent Orders -->
    <div class="bg-white rounded-2xl shadow-sm border border-amber-100 overflow-hidden">
        <div class="p-5 border-b border-amber-50 flex justify-between items-center">
            <div>
                <h2 class="font-bold text-stone-900 text-base">Recent Orders</h2>
                <p class="text-xs text-stone-500">Live order activity across the store</p>
            </div>
            <a href="<?= url('/admin/orders') ?>" class="text-xs text-amber-800 hover:text-amber-900 font-bold hover:underline">
                View All &rarr;
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-stone-600">
                <thead class="bg-amber-50/60 uppercase text-stone-500 border-b border-amber-100">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Order</th>
                        <th class="px-5 py-3 font-semibold">Customer</th>
                        <th class="px-5 py-3 font-semibold">Total</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-amber-50">
                    <?php if (empty($recentOrders)): ?>
                        <tr><td colspan="4" class="px-5 py-6 text-center text-stone-400">No orders yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentOrders as $order): ?>
                            <?php $st = (int)($order['status'] ?? 1); ?>
                            <tr class="hover:bg-amber-50/40 transition">
                                <td class="px-5 py-3 font-bold text-stone-900">#<?= e($order['order_number'] ?: $order['id']) ?></td>
                                <td class="px-5 py-3 font-medium"><?= e($order['customer_name'] ?? 'Guest') ?></td>
                                <td class="px-5 py-3 font-mono font-bold text-stone-900">₱<?= number_format((float)($order['total_amount'] ?? 0), 2) ?></td>
                                <td class="px-5 py-3">
                                    <?php $badge = match($st) {
                                        1 => 'bg-amber-100 text-amber-800',
                                        2 => 'bg-orange-100 text-orange-800',
                                        3 => 'bg-blue-100 text-blue-800',
                                        4 => 'bg-emerald-100 text-emerald-800',
                                        default => 'bg-stone-100 text-stone-700'
                                    }; ?>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?= $badge ?>"><?= e($order['status_name'] ?? 'Pending') ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recent Users -->
    <div class="bg-white rounded-2xl shadow-sm border border-amber-100 overflow-hidden">
        <div class="p-5 border-b border-amber-50 flex justify-between items-center">
            <div>
                <h2 class="font-bold text-stone-900 text-base">User Directory Preview</h2>
                <p class="text-xs text-stone-500">Recently registered customers and staff</p>
            </div>
            <a href="<?= url('/admin/users') ?>" class="text-xs text-amber-800 hover:text-amber-900 font-bold hover:underline">
                Manage All &rarr;
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-stone-600">
                <thead class="bg-amber-50/60 uppercase text-stone-500 border-b border-amber-100">
                    <tr>
                        <th class="px-5 py-3 font-semibold">User</th>
                        <th class="px-5 py-3 font-semibold">Email</th>
                        <th class="px-5 py-3 font-semibold">Role</th>
                        <th class="px-5 py-3 font-semibold text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-amber-50">
                    <?php if (empty($recentUsers)): ?>
                        <tr><td colspan="4" class="px-5 py-6 text-center text-stone-400">No users found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentUsers as $usr): ?>
                            <?php
                                $rId = (int)($usr['role_id'] ?? 1);
                                $rolePill = match($rId) {
                                    3 => 'bg-amber-100 text-amber-900 font-bold',
                                    2 => 'bg-orange-100 text-orange-800 font-bold',
                                    default => 'bg-stone-100 text-stone-700'
                                };
                            ?>
                            <tr class="hover:bg-amber-50/40 transition">
                                <td class="px-5 py-3 font-bold text-stone-900"><?= e($usr['full_name']) ?></td>
                                <td class="px-5 py-3 font-mono text-stone-500 text-[11px]"><?= e($usr['email']) ?></td>
                                <td class="px-5 py-3">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] uppercase tracking-wider <?= $rolePill ?>">
                                        <?= e($usr['role_name'] ?? 'Customer') ?>
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="<?= url('/admin/users?search=' . urlencode($usr['email'])) ?>" class="text-amber-800 hover:text-amber-900 font-semibold hover:underline">
                                        Edit Role &rarr;
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>

<!-- GCash Payment QR Code Modal -->
<?php $currentQrUrl = gcashQrUrl(); ?>
<div id="adminQrModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-stone-950/60 backdrop-blur-sm px-4" role="dialog" aria-modal="true">
    <div class="bg-white rounded-2xl shadow-2xl border border-amber-100 max-w-md w-full p-5 sm:p-6 space-y-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between border-b border-stone-100 pb-3">
            <div class="flex items-center gap-2">
                <h3 class="text-base font-bold text-stone-900">GCash Payment QR Code</h3>
                <span id="adminQrStatusBadge" class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider <?= $currentQrUrl ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
                    <?= $currentQrUrl ? 'Custom QR Active' : 'Placeholder' ?>
                </span>
            </div>
            <button type="button" onclick="document.getElementById('adminQrModal').classList.add('hidden')" class="text-stone-400 hover:text-stone-600 text-xl leading-none cursor-pointer">&times;</button>
        </div>

        <div class="bg-sky-50/70 border border-sky-200 rounded-xl p-4 text-center">
            <div id="adminQrPreviewWrap" class="w-44 h-44 sm:w-56 sm:h-56 mx-auto rounded-xl border border-sky-200 bg-white p-2.5 flex items-center justify-center overflow-hidden shadow-sm">
                <?php if ($currentQrUrl): ?>
                    <img src="<?= e($currentQrUrl) ?>" alt="Current GCash QR" class="w-full h-full object-contain rounded-lg">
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
            <p class="text-[11px] text-stone-500 mt-2">Shown to customers on Checkout and My Orders (PNG, JPG, or WEBP, max 5 MB).</p>
        </div>

        <form id="adminQrForm" action="<?= url('/admin/qr/upload') ?>" method="POST" enctype="multipart/form-data" data-ajax="true" class="space-y-4">
            <div data-ajax-alert class="hidden"></div>
            <div>
                <label for="adminQrFileInput" class="block text-xs font-semibold text-stone-600 uppercase mb-1.5">Upload New QR Image</label>
                <input type="file" id="adminQrFileInput" name="qr_image" accept="image/png,image/jpeg,image/webp" required
                       class="w-full text-xs text-stone-600 border border-stone-200 rounded-xl p-2 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-amber-50 file:text-amber-900 hover:file:bg-amber-100 cursor-pointer">
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-stone-100">
                <button type="button" onclick="document.getElementById('adminQrModal').classList.add('hidden')"
                        class="px-4 py-2 border border-stone-300 rounded-xl text-xs font-semibold text-stone-700 hover:bg-stone-50 cursor-pointer">
                    Cancel
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shadow transition cursor-pointer">
                    Update QR Code
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Store Location Modal (Leaflet + OpenStreetMap) -->
<?php $currentStoreLoc = storeLocation(); ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<div id="adminStoreLocationModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-stone-950/60 backdrop-blur-sm px-4" role="dialog" aria-modal="true">
    <div class="bg-white rounded-2xl shadow-2xl border border-amber-100 max-w-lg w-full p-5 sm:p-6 space-y-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between border-b border-stone-100 pb-3">
            <div>
                <h3 class="text-base font-bold text-stone-900">Pin Store Location</h3>
                <p class="text-[11px] text-stone-500">Delivery fees calculate from this pin (₱40 within 5 km, +₱10/km beyond).</p>
            </div>
            <button type="button" onclick="closeStoreLocationModal()" class="text-stone-400 hover:text-stone-600 text-xl leading-none cursor-pointer">&times;</button>
        </div>

        <div class="flex gap-2">
            <input type="text" id="storeSearchQuery" placeholder="Search street, barangay, or city..."
                   onkeydown="if (event.key === 'Enter') { event.preventDefault(); searchStoreLocation(); }"
                   class="flex-1 px-3 py-2 text-xs border border-stone-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-emerald-600">
            <button type="button" onclick="searchStoreLocation()"
                    class="px-3.5 py-2 rounded-xl bg-stone-900 hover:bg-stone-800 text-white text-xs font-bold transition cursor-pointer">
                Search
            </button>
        </div>

        <div id="storeLocationMap" class="w-full h-52 sm:h-64 rounded-xl border border-stone-200 overflow-hidden bg-stone-100"></div>

        <form id="adminStoreLocationForm" action="<?= url('/admin/store-location/save') ?>" method="POST" data-ajax="true" class="space-y-3">
            <div data-ajax-alert class="hidden"></div>
            <input type="hidden" name="latitude" id="storeLatInput" value="<?= e($currentStoreLoc['latitude']) ?>">
            <input type="hidden" name="longitude" id="storeLngInput" value="<?= e($currentStoreLoc['longitude']) ?>">

            <div class="bg-emerald-50/70 border border-emerald-200 rounded-xl p-3 text-xs space-y-1">
                <div class="flex items-center justify-between text-[11px] font-mono text-emerald-900">
                    <span>Pinned Coordinates:</span>
                    <span id="storeCoordsLabel" class="font-bold"><?= number_format((float)$currentStoreLoc['latitude'], 6) ?>, <?= number_format((float)$currentStoreLoc['longitude'], 6) ?></span>
                </div>
                <input type="text" name="address" id="storeAddressInput" value="<?= e($currentStoreLoc['address']) ?>"
                       placeholder="Pinned store address"
                       class="w-full mt-1 px-2.5 py-1.5 text-xs bg-white border border-emerald-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-emerald-600">
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-stone-100">
                <button type="button" onclick="closeStoreLocationModal()"
                        class="px-4 py-2 border border-stone-300 rounded-xl text-xs font-semibold text-stone-700 hover:bg-stone-50 cursor-pointer">
                    Cancel
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow transition cursor-pointer">
                    Save Store Location
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let storeMap = null;
let storeMarker = null;

function setStorePin(lat, lng, updateAddress = true) {
    const fixedLat = Number(lat).toFixed(6);
    const fixedLng = Number(lng).toFixed(6);
    document.getElementById('storeLatInput').value = fixedLat;
    document.getElementById('storeLngInput').value = fixedLng;
    document.getElementById('storeCoordsLabel').textContent = fixedLat + ', ' + fixedLng;
    if (updateAddress) {
        fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${fixedLat}&lon=${fixedLng}`)
            .then(r => r.json())
            .then(data => {
                if (data && data.display_name) {
                    document.getElementById('storeAddressInput').value = data.display_name;
                }
            })
            .catch(() => {});
    }
}

function openStoreLocationModal() {
    document.getElementById('adminStoreLocationModal').classList.remove('hidden');
    const lat = parseFloat(document.getElementById('storeLatInput').value) || 14.3367;
    const lng = parseFloat(document.getElementById('storeLngInput').value) || 121.0806;

    setTimeout(() => {
        if (!storeMap) {
            storeMap = L.map('storeLocationMap').setView([lat, lng], 15);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(storeMap);
            storeMarker = L.marker([lat, lng], { draggable: true }).addTo(storeMap);
            storeMarker.on('dragend', (e) => {
                const pos = e.target.getLatLng();
                setStorePin(pos.lat, pos.lng, true);
            });
            storeMap.on('click', (e) => {
                storeMarker.setLatLng(e.latlng);
                setStorePin(e.latlng.lat, e.latlng.lng, true);
            });
        } else {
            storeMap.invalidateSize();
            storeMap.setView([lat, lng], 15);
            storeMarker.setLatLng([lat, lng]);
        }
    }, 100);
}

function closeStoreLocationModal() {
    document.getElementById('adminStoreLocationModal').classList.add('hidden');
}

function searchStoreLocation() {
    const q = (document.getElementById('storeSearchQuery').value || '').trim();
    if (!q) return;
    fetch(`https://nominatim.openstreetmap.org/search?format=jsonv2&q=${encodeURIComponent(q)}&limit=1`)
        .then(r => r.json())
        .then(results => {
            if (Array.isArray(results) && results.length > 0) {
                const hit = results[0];
                const lat = parseFloat(hit.lat);
                const lng = parseFloat(hit.lon);
                if (storeMap && storeMarker) {
                    storeMap.setView([lat, lng], 16);
                    storeMarker.setLatLng([lat, lng]);
                }
                setStorePin(lat, lng, false);
                if (hit.display_name) {
                    document.getElementById('storeAddressInput').value = hit.display_name;
                }
            } else if (window.showNotification) {
                window.showNotification('Location not found. Try a more specific search.', 'error');
            }
        })
        .catch(() => {
            if (window.showNotification) window.showNotification('Could not search OpenStreetMap.', 'error');
        });
}

$(document).on('ajax:success', '#adminQrForm', function(e, res) {
    if (res && res.url) {
        $('#adminQrPreviewWrap').html($('<img>', {
            src: res.url,
            alt: 'Current GCash QR',
            class: 'w-full h-full object-contain rounded-lg'
        }));
        $('#adminQrStatusBadge')
            .removeClass('bg-amber-100 text-amber-800')
            .addClass('bg-emerald-100 text-emerald-800')
            .text('Custom QR Active');
    }
    this.reset();
    document.getElementById('adminQrModal').classList.add('hidden');
    if (window.showNotification && res && res.message) {
        window.showNotification(res.message, 'success');
    }
});

$(document).on('ajax:success', '#adminStoreLocationForm', function(e, res) {
    closeStoreLocationModal();
    if (window.showNotification && res && res.message) {
        window.showNotification(res.message, 'success');
    }
});

function refreshAdminDashboardLive() {
    if (document.hidden) return;
    if (!$('#adminQrModal').hasClass('hidden')) return;
    if (!$('#adminStoreLocationModal').hasClass('hidden')) return;
    $.ajax({
        url: window.location.href,
        method: 'GET',
        dataType: 'html',
        cache: false,
        success: function(html) {
            const parsed = $('<div>').html(html);
            const $nextWrap = parsed.find('#adminDashboardLiveWrap');
            if (!$nextWrap.length) return;
            const nextHtml = $nextWrap.html();
            const $currentWrap = $('#adminDashboardLiveWrap');
            if ($currentWrap.html() !== nextHtml) {
                $currentWrap.html(nextHtml);
            }
        }
    });
}

$(document).ready(function() {
    setInterval(refreshAdminDashboardLive, 10000);
    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) refreshAdminDashboardLive();
    });
});
</script>

<?php require_once dirname(__DIR__) . '/layouts/admin_footer.php'; ?>
