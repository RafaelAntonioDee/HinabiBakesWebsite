<main class="max-w-md mx-auto px-4 py-12 flex-grow w-full">
    <h1 class="text-3xl font-bold text-center text-amber-900 mb-8">Sign Up</h1>

    <?php if (!empty($pendingEmail)): ?>
        <div class="mb-5 p-4 bg-amber-50 border border-amber-200 rounded-xl text-sm text-amber-950 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2 min-w-0">
                <svg class="w-4 h-4 text-amber-700 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/>
                </svg>
                <span class="truncate">Pending code for <strong><?= e($pendingEmail) ?></strong></span>
            </div>
            <a href="<?= url('/register/verify-otp') ?>" class="text-amber-800 font-semibold hover:underline flex-shrink-0">Enter OTP</a>
        </div>
    <?php endif; ?>

    <form action="<?= url('/register') ?>" method="POST" data-ajax="true" novalidate class="bg-white p-8 rounded-lg shadow-md border border-amber-100 space-y-5">
        <div data-ajax-alert class="hidden"></div>
        <div>
            <label class="block text-gray-700 font-medium mb-2" for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name" value="<?= e($draft['full_name'] ?? '') ?>" required placeholder="e.g. Juan Dela Cruz" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-amber-600 focus:outline-none transition">
        </div>
        <div>
            <label class="block text-gray-700 font-medium mb-2" for="email">Email Address</label>
            <input type="email" id="email" name="email" value="<?= e($draft['email'] ?? '') ?>" required placeholder="e.g. juan@example.com" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-amber-600 focus:outline-none transition">
        </div>
        <div>
            <label class="block text-gray-700 font-medium mb-2" for="phone_number">Phone Number</label>
            <input type="tel" id="phone_number" name="phone_number" value="<?= e($draft['phone_number'] ?? '') ?>" inputmode="tel" minlength="10" maxlength="16" pattern="(09[\d\s\-]{9,12}|(\+?63)9[\d\s\-]{9,12}|0[2-8][\d\s\-()]{7,12})" title="Enter a valid PH mobile (11 digits, e.g. 09171234567 or +639171234567) or landline number" required placeholder="e.g. 0917 123 4567" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-amber-600 focus:outline-none transition">
        </div>
        <div>
            <label class="block text-gray-700 font-medium mb-2" for="password">Password (min 6 characters)</label>
            <input type="password" id="password" name="password" minlength="6" required placeholder="At least 6 characters" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-amber-600 focus:outline-none transition">
        </div>
        <button type="submit" data-loading-text="Sending Code..." class="w-full bg-amber-800 text-white font-bold py-3 rounded-md hover:bg-amber-900 transition cursor-pointer">Send Verification Code</button>
        
        <p class="text-sm text-center text-gray-600">
            Already have an account? 
            <a href="<?= url('/login') ?>" class="text-amber-800 font-semibold hover:underline">Login here</a>
        </p>
    </form>
</main>
