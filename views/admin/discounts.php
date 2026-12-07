<?php require_once dirname(__DIR__) . '/layouts/admin_header.php'; ?>

<!-- Page Header -->
<div class="flex flex-col sm:flex-row justify-between items-start sm:items-center pb-6 border-b border-amber-100 mb-6 gap-4">
    <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-stone-900 tracking-tight">Promo &amp; Discount Codes</h1>
        <p class="text-sm text-stone-500 mt-1">Create percentage discount codes and vouchers for checkout and pre-orders.</p>
    </div>
    <button type="button" onclick="openNewDiscountForm()"
            class="inline-flex items-center gap-1.5 bg-amber-800 hover:bg-amber-900 text-white font-bold py-2.5 px-4 rounded-xl text-xs shadow transition cursor-pointer">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
        </svg>
        Add Promo Code
    </button>
</div>

<!-- Add / Edit Form -->
<div id="discountFormModal" class="hidden mb-8 bg-white border border-amber-200 rounded-2xl p-6 shadow-md">
    <div class="flex justify-between items-center mb-4 pb-3 border-b border-amber-50">
        <h3 id="discountFormTitle" class="font-bold text-stone-900 text-base">Add Promo Code</h3>
        <button type="button" onclick="closeDiscountForm()" class="text-stone-400 hover:text-stone-600 font-bold text-lg leading-none cursor-pointer">&times;</button>
    </div>
    <form action="<?= url('/admin/discounts/save') ?>" method="POST" id="discountForm" data-ajax="true" novalidate class="space-y-4">
        <div data-ajax-alert class="hidden"></div>
        <input type="hidden" name="id" id="disc_id" value="0">
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
            <div>
                <label class="block text-xs font-bold text-stone-700 mb-1">Promo Code</label>
                <input type="text" name="code" id="disc_code" required placeholder="e.g. HINABI10"
                       class="w-full text-xs px-3 py-2 border border-stone-300 rounded-lg uppercase focus:outline-none focus:ring-2 focus:ring-amber-700 bg-stone-50">
            </div>
            <div>
                <label class="block text-xs font-bold text-stone-700 mb-1">Discount (%)</label>
                <input type="number" name="discount" id="disc_percent" min="1" max="100" step="0.01" required placeholder="e.g. 10"
                       class="w-full text-xs px-3 py-2 border border-stone-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-700 bg-stone-50">
            </div>
            <div>
                <label class="block text-xs font-bold text-stone-700 mb-1">Uses Left (use_count)</label>
                <input type="number" name="use_count" id="disc_use_count" min="0" step="1" required placeholder="e.g. 10"
                       class="w-full text-xs px-3 py-2 border border-stone-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-700 bg-stone-50">
            </div>
            <div class="flex items-center h-9">
                <label class="flex items-center gap-2 text-xs font-bold text-stone-700 cursor-pointer">
                    <input type="checkbox" name="is_active" id="disc_active" value="1" checked class="rounded text-amber-800 focus:ring-amber-700">
                    Active
                </label>
            </div>
        </div>
        <div class="flex justify-end gap-2 pt-2 border-t border-amber-50">
            <button type="button" onclick="closeDiscountForm()" class="px-4 py-2 border border-stone-300 text-stone-600 rounded-lg text-xs font-semibold hover:bg-stone-50 cursor-pointer">Cancel</button>
            <button type="submit" data-loading-text="Saving..." class="bg-amber-800 hover:bg-amber-900 text-white font-bold px-6 py-2 rounded-lg text-xs shadow cursor-pointer">Save Code</button>
        </div>
    </form>
</div>

<!-- Codes Table -->
<div class="bg-white rounded-2xl shadow-sm border border-amber-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs text-stone-600">
            <thead class="bg-amber-50/70 uppercase text-stone-500 border-b border-amber-100">
                <tr>
                    <th class="px-5 py-3.5 font-semibold">Code</th>
                    <th class="px-5 py-3.5 font-semibold">Discount</th>
                    <th class="px-5 py-3.5 font-semibold">Uses Left</th>
                    <th class="px-5 py-3.5 font-semibold">Status</th>
                    <th class="px-5 py-3.5 font-semibold text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-amber-50">
                <?php if (empty($discounts)): ?>
                    <tr><td colspan="5" class="px-5 py-10 text-center text-stone-400">No promo codes created yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($discounts as $d): ?>
                        <?php $usesLeft = (int)($d['use_count'] ?? 0); ?>
                        <tr class="hover:bg-amber-50/40 transition">
                            <td class="px-5 py-3 font-mono font-bold text-stone-900 text-sm"><?= e($d['code']) ?></td>
                            <td class="px-5 py-3 font-bold text-amber-800"><?= number_format((float)$d['discount'], 0) ?>% OFF</td>
                            <td class="px-5 py-3">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= $usesLeft > 0 ? 'bg-sky-50 text-sky-800' : 'bg-rose-100 text-rose-700' ?>">
                                    <?= $usesLeft > 0 ? $usesLeft . ' left' : '0 (Exhausted)' ?>
                                </span>
                            </td>
                            <td class="px-5 py-3">
                                <?php if (!empty($d['is_active'])): ?>
                                    <span class="bg-emerald-100 text-emerald-800 text-[10px] uppercase font-bold px-2.5 py-0.5 rounded-full">Active</span>
                                <?php else: ?>
                                    <span class="bg-stone-100 text-stone-600 text-[10px] uppercase font-bold px-2.5 py-0.5 rounded-full">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <button type="button" onclick='editDiscount(<?= json_encode($d, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                        class="text-amber-800 hover:text-amber-900 font-semibold hover:underline cursor-pointer">
                                    Edit
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function openNewDiscountForm() {
    document.getElementById('discountForm').reset();
    document.getElementById('disc_id').value = '0';
    document.getElementById('disc_use_count').value = '10';
    document.getElementById('disc_active').checked = true;
    document.getElementById('discountFormTitle').textContent = 'Add Promo Code';
    document.getElementById('discountFormModal').classList.remove('hidden');
}
function closeDiscountForm() {
    document.getElementById('discountFormModal').classList.add('hidden');
}
function editDiscount(d) {
    document.getElementById('disc_id').value = d.id;
    document.getElementById('disc_code').value = d.code;
    document.getElementById('disc_percent').value = d.discount;
    document.getElementById('disc_use_count').value = d.use_count ?? 0;
    document.getElementById('disc_active').checked = Boolean(d.is_active);
    document.getElementById('discountFormTitle').textContent = 'Edit Promo Code';
    document.getElementById('discountFormModal').classList.remove('hidden');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>

<?php require_once dirname(__DIR__) . '/layouts/admin_footer.php'; ?>
