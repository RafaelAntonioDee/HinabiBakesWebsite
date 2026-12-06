<?php require_once dirname(__DIR__) . '/layouts/admin_header.php'; ?>

<!-- Page Header -->
<div class="flex flex-col sm:flex-row justify-between items-start sm:items-center pb-6 border-b border-amber-100 mb-6 gap-4">
    <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-stone-900 tracking-tight">Audit Logs</h1>
        <p class="text-sm text-stone-500 mt-1">Track Baker and Admin changes to stock, orders, products, and user accounts.</p>
    </div>
    <a href="<?= url('/admin') ?>" class="inline-flex items-center gap-1 text-xs text-amber-800 hover:text-amber-900 font-bold border border-amber-300 bg-amber-50 hover:bg-amber-100 px-3 py-2 rounded-lg transition">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/>
        </svg>
        Admin Overview
    </a>
</div>

<!-- History Section Tabs: Orders / Audit Logs -->
<div class="inline-flex rounded-xl bg-amber-100/70 p-1 mb-5">
    <a href="<?= url('/admin/orders') ?>" class="px-4 py-1.5 rounded-lg text-xs font-semibold text-stone-600 hover:text-amber-900 transition">
        Orders
    </a>
    <a href="<?= url('/admin/audit-logs') ?>" class="px-4 py-1.5 rounded-lg text-xs font-bold bg-white text-amber-900 shadow-sm">
        Audit Logs
    </a>
</div>

<!-- Filters -->
<form action="<?= url('/admin/audit-logs') ?>" method="GET" class="bg-white rounded-2xl shadow-sm border border-amber-100 p-4 mb-6 grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
    <div>
        <label for="audit-role" class="block text-[11px] font-bold uppercase tracking-wider text-stone-500 mb-1">Role</label>
        <select id="audit-role" name="role" class="w-full text-xs px-3 py-2 border border-stone-300 rounded-xl bg-stone-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-700">
            <option value="">All Roles</option>
            <option value="baker" <?= (strtolower($roleFilter ?? '') === 'baker') ? 'selected' : '' ?>>Baker</option>
            <option value="admin" <?= (strtolower($roleFilter ?? '') === 'admin') ? 'selected' : '' ?>>Admin</option>
        </select>
    </div>
    <div>
        <label for="audit-target" class="block text-[11px] font-bold uppercase tracking-wider text-stone-500 mb-1">Category</label>
        <select id="audit-target" name="target" class="w-full text-xs px-3 py-2 border border-stone-300 rounded-xl bg-stone-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-700">
            <option value="">All Categories</option>
            <option value="product" <?= (strtolower($targetFilter ?? '') === 'product') ? 'selected' : '' ?>>Stock &amp; Products</option>
            <option value="order" <?= (strtolower($targetFilter ?? '') === 'order') ? 'selected' : '' ?>>Orders</option>
            <option value="user" <?= (strtolower($targetFilter ?? '') === 'user') ? 'selected' : '' ?>>Users &amp; Staff</option>
        </select>
    </div>
    <div>
        <label for="audit-search" class="block text-[11px] font-bold uppercase tracking-wider text-stone-500 mb-1">Search</label>
        <input id="audit-search" type="text" name="search" value="<?= e($search ?? '') ?>" placeholder="Actor, action, or details..."
               class="w-full text-xs px-3 py-2 border border-stone-300 rounded-xl bg-stone-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-700">
    </div>
    <div class="flex items-center gap-2">
        <button type="submit" class="flex-1 bg-amber-800 hover:bg-amber-900 text-white font-bold py-2 px-4 rounded-xl text-xs shadow transition cursor-pointer">
            Filter
        </button>
        <?php if (!empty($roleFilter) || !empty($targetFilter) || !empty($search)): ?>
            <a href="<?= url('/admin/audit-logs') ?>" class="px-3 py-2 border border-stone-300 text-stone-600 hover:bg-stone-50 rounded-xl text-xs font-semibold transition">
                Reset
            </a>
        <?php endif; ?>
    </div>
</form>

<!-- Logs Table -->
<div class="bg-white rounded-2xl shadow-sm border border-amber-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-stone-600">
            <thead class="bg-amber-50/70 text-xs uppercase text-stone-500 border-b border-amber-100">
                <tr>
                    <th class="px-5 py-3.5 font-semibold">Date &amp; Time</th>
                    <th class="px-5 py-3.5 font-semibold">Actor</th>
                    <th class="px-5 py-3.5 font-semibold">Role</th>
                    <th class="px-5 py-3.5 font-semibold">Action</th>
                    <th class="px-5 py-3.5 font-semibold">Target</th>
                    <th class="px-5 py-3.5 font-semibold">Details</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-amber-50">
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-stone-400">
                            No audit log entries recorded yet. Changes by Bakers and Admins will appear here.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <?php
                            $roleLower = strtolower((string)($log['actor_role'] ?? ''));
                            $roleBadge = match($roleLower) {
                                'admin' => 'bg-amber-100 text-amber-900',
                                'baker' => 'bg-orange-100 text-orange-800',
                                default => 'bg-stone-100 text-stone-700',
                            };
                            $targetLower = strtolower((string)($log['target_type'] ?? ''));
                            $targetBadge = match($targetLower) {
                                'product' => 'bg-emerald-100 text-emerald-800',
                                'order'   => 'bg-sky-100 text-sky-800',
                                'user'    => 'bg-purple-100 text-purple-800',
                                default   => 'bg-stone-100 text-stone-700',
                            };
                            $ts = !empty($log['created_at']) ? date('M d, Y, g:i A', strtotime($log['created_at'])) : '';
                        ?>
                        <tr class="hover:bg-amber-50/40 transition">
                            <td class="px-5 py-3.5 text-xs text-stone-500 whitespace-nowrap"><?= e($ts) ?></td>
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-stone-900 text-xs"><?= e($log['actor_name'] ?? 'System') ?></div>
                                <?php if (!empty($log['actor_email'])): ?>
                                    <div class="text-[11px] text-stone-400"><?= e($log['actor_email']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= $roleBadge ?>">
                                    <?= e($log['actor_role'] ?? 'System') ?>
                                </span>
                            </td>
                            <td class="px-5 py-3.5 font-semibold text-stone-900 text-xs whitespace-nowrap">
                                <?= e($log['action'] ?? '') ?>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="inline-block px-2 py-0.5 rounded text-[11px] font-bold uppercase <?= $targetBadge ?>">
                                    <?= e($log['target_type'] ?? '') ?><?= !empty($log['target_id']) ? ' #' . (int)$log['target_id'] : '' ?>
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-stone-700">
                                <?= e($log['details'] ?? '') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/layouts/admin_footer.php'; ?>
