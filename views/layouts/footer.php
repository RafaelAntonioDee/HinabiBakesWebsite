    <?php
    $_footerRoute = function_exists('currentRoute') ? currentRoute() : '';
    $_showFloatingCart = str_starts_with($_footerRoute, '/products');
    if ($_showFloatingCart):
        $_floatingCartCount = $_initialCartCount ?? 0;
        $_floatingCartSubtotal = 0.0;
        if (\App\Core\Session::check()) {
            $_floatingCartModel = new \App\Models\Cart();
            $_floatingCartTotals = $_floatingCartModel->calculateTotals($_floatingCartModel->getByUserId(\App\Core\Session::id()));
            $_floatingCartCount = (int)$_floatingCartTotals['itemCount'];
            $_floatingCartSubtotal = (float)$_floatingCartTotals['subtotal'];
        }
    ?>
    <a href="<?= url('/cart') ?>"
       x-data="{ cartCount: <?= (int)$_floatingCartCount ?>, subtotal: <?= json_encode($_floatingCartSubtotal) ?> }"
       @cart-updated.window="if ($event.detail) { if (typeof $event.detail.itemCount !== 'undefined') cartCount = Number($event.detail.itemCount) || 0; if (typeof $event.detail.subtotal !== 'undefined') subtotal = Number($event.detail.subtotal) || 0; }"
       aria-label="View Cart"
       class="fixed bottom-5 right-5 z-40 inline-flex items-center gap-2.5 bg-amber-800 hover:bg-amber-900 text-white font-semibold text-sm px-4 py-3 rounded-full shadow-lg hover:shadow-xl transition-all duration-200 border border-amber-700/50">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/>
        </svg>
        <span x-text="subtotal > 0 ? 'View Cart · ₱' + Number(subtotal).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : 'View Cart'"></span>
        <span x-show="cartCount > 0" x-cloak x-text="cartCount"
              class="bg-white text-amber-900 text-xs font-bold rounded-full min-w-[1.25rem] h-5 px-1.5 flex items-center justify-center"></span>
    </a>
    <?php endif; ?>

    <footer class="bg-amber-900 text-white py-6 mt-auto text-center">
        <div class="max-w-7xl mx-auto px-4">
            <p>&copy; <?= date('Y') ?> Sweet Cookie Oven. All rights reserved.</p>
        </div>
    </footer>

    <script src="<?= asset('assets/js/main.js') ?>?v=<?= time() ?>"></script>
</body>
</html>
