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

    <div id="global-toast-container" class="fixed top-20 right-4 z-[60] flex flex-col gap-2 max-w-sm w-[calc(100%-2rem)] pointer-events-none"></div>

    <script>
    window.showNotification = function(message, type = 'error') {
        const container = document.getElementById('global-toast-container');
        if (!container) return;

        const isSuccess = type === 'success';
        const toast = document.createElement('div');
        toast.setAttribute('role', 'alert');
        toast.className = 'pointer-events-auto p-4 rounded-xl text-sm font-medium shadow-lg border flex items-start justify-between gap-3 transition-all duration-200 ' +
            (isSuccess
                ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                : 'bg-rose-50 border-rose-200 text-rose-700');

        const left = document.createElement('div');
        left.className = 'flex items-start gap-2.5 min-w-0';
        left.innerHTML = isSuccess
            ? '<svg class="w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>'
            : '<svg class="w-4 h-4 text-rose-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>';

        const textSpan = document.createElement('span');
        textSpan.className = 'whitespace-pre-line';
        textSpan.textContent = message;
        left.appendChild(textSpan);

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = (isSuccess ? 'text-emerald-700 hover:text-emerald-900' : 'text-rose-700 hover:text-rose-900') + ' font-bold leading-none cursor-pointer flex-shrink-0';
        closeBtn.innerHTML = '&times;';
        closeBtn.onclick = function() { toast.remove(); };

        toast.appendChild(left);
        toast.appendChild(closeBtn);
        container.appendChild(toast);

        setTimeout(function() {
            toast.classList.add('opacity-0');
            setTimeout(function() { toast.remove(); }, 200);
        }, 4500);
    };
    </script>

    <script src="<?= asset('assets/js/main.js') ?>?v=<?= time() ?>"></script>
</body>
</html>
