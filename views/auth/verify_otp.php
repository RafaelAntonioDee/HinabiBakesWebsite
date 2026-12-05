<main class="max-w-md mx-auto px-4 py-12 flex-grow w-full">
    <div class="text-center mb-8">
        <div class="w-14 h-14 mx-auto mb-4 rounded-full bg-amber-100 text-amber-800 flex items-center justify-center border border-amber-200">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/>
            </svg>
        </div>
        <h1 class="text-3xl font-bold text-amber-900">Verify Your Email</h1>
        <p class="text-sm text-gray-600 mt-2">
            We sent a 6-digit verification code to
            <span class="font-semibold text-amber-950 break-all"><?= e($email) ?></span>.
        </p>
    </div>

    <div
        class="bg-white p-8 rounded-lg shadow-md border border-amber-100 space-y-6"
        x-data="otpVerificationState(<?= (int)$expiresRemaining ?>, <?= (int)$resendCooldown ?>, <?= json_encode(url('/register/resend-otp')) ?>)"
        x-init="startTimers()"
    >
        <div id="otp-alert-box" data-ajax-alert class="hidden"></div>

        <form action="<?= url('/register/verify-otp') ?>" method="POST" data-ajax="true" data-alert-target="#otp-alert-box" novalidate class="space-y-5">
            <div>
                <label class="block text-gray-700 font-medium mb-2 text-sm" for="otp">Verification Code</label>
                <input
                    type="text"
                    id="otp"
                    name="otp"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    maxlength="6"
                    pattern="\d{6}"
                    required
                    autofocus
                    placeholder="000000"
                    oninput="this.value = this.value.replace(/\D/g, '').slice(0, 6)"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg text-center text-2xl font-bold tracking-[0.5em] text-amber-950 placeholder:text-gray-300 focus:outline-none focus:ring-2 focus:ring-amber-800 focus:border-amber-800 transition"
                >
                <div class="mt-2 flex items-center justify-between text-xs text-gray-500">
                    <span x-show="expiresIn > 0">
                        Code expires in <span class="font-semibold text-amber-900" x-text="formatTime(expiresIn)"></span>
                    </span>
                    <span x-show="expiresIn <= 0" x-cloak class="font-medium text-rose-600">
                        Code expired. Request a new code below.
                    </span>
                    <span>6 digits</span>
                </div>
            </div>

            <button
                type="submit"
                data-loading-text="Verifying..."
                class="w-full bg-amber-800 hover:bg-amber-900 text-white font-bold py-3 px-6 rounded-lg shadow transition duration-150 text-sm cursor-pointer"
            >
                Confirm &amp; Create Account
            </button>
        </form>

        <div class="pt-4 border-t border-amber-100 space-y-3">
            <form
                action="<?= url('/register/resend-otp') ?>"
                method="POST"
                @submit.prevent="resendCode()"
                class="flex items-center justify-between gap-3"
            >
                <span class="text-sm text-gray-600">Did not receive the email?</span>
                <button
                    type="submit"
                    :disabled="resendCooldown > 0 || resending"
                    :class="(resendCooldown > 0 || resending) ? 'text-gray-400 cursor-not-allowed' : 'text-amber-800 hover:text-amber-950 hover:underline cursor-pointer'"
                    class="text-sm font-semibold transition"
                >
                    <span x-show="resending" x-cloak>Sending...</span>
                    <span x-show="!resending && resendCooldown <= 0">Resend Code</span>
                    <span x-show="!resending && resendCooldown > 0" x-cloak x-text="'Resend in ' + resendCooldown + 's'"></span>
                </button>
            </form>

            <form action="<?= url('/register/cancel-otp') ?>" method="POST" class="text-center pt-1">
                <button
                    type="submit"
                    class="inline-flex items-center gap-1.5 text-xs font-medium text-gray-500 hover:text-amber-900 transition cursor-pointer"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/>
                    </svg>
                    <span>Change email or edit sign-up details</span>
                </button>
            </form>
        </div>

        <p class="text-xs text-center text-gray-500 bg-amber-50/70 border border-amber-100 rounded-lg p-3">
            Your account will only be created after your email verification code is confirmed.
        </p>
    </div>
</main>

<script>
    function otpVerificationState(initialExpiry, initialCooldown, resendUrl) {
        return {
            expiresIn: Math.max(0, Number(initialExpiry) || 0),
            resendCooldown: Math.max(0, Number(initialCooldown) || 0),
            resending: false,
            intervalId: null,
            startTimers() {
                if (this.intervalId) clearInterval(this.intervalId);
                this.intervalId = setInterval(() => {
                    if (this.expiresIn > 0) this.expiresIn--;
                    if (this.resendCooldown > 0) this.resendCooldown--;
                }, 1000);
            },
            formatTime(totalSeconds) {
                const mins = Math.floor(totalSeconds / 60);
                const secs = totalSeconds % 60;
                return String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
            },
            showAlert(type, message) {
                const $box = $('#otp-alert-box');
                const classes = type === 'error'
                    ? 'p-3.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-sm font-medium'
                    : 'p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-sm font-medium';
                $box.stop(true, true)
                    .removeClass('hidden')
                    .html($('<div>').addClass(classes).text(message))
                    .fadeIn(150);
            },
            resendCode() {
                if (this.resending || this.resendCooldown > 0) return;
                this.resending = true;
                $('#otp').removeClass('border-rose-500 ring-2 ring-rose-200 focus:ring-rose-500 focus:border-rose-500');
                $('[data-field-error]').remove();

                $.ajax({
                    url: resendUrl,
                    method: 'POST',
                    dataType: 'json',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .done((res) => {
                    if (res && res.success) {
                        this.expiresIn = Math.max(0, Number(res.expires_in) || 600);
                        this.resendCooldown = Math.max(0, Number(res.resend_cooldown) || 60);
                        this.showAlert('success', res.message || 'A new verification code has been sent.');
                        $('#otp').val('').focus();
                    } else {
                        this.showAlert('error', (res && res.error) ? res.error : 'Unable to resend verification code.');
                    }
                })
                .fail((xhr) => {
                    const json = xhr.responseJSON;
                    if (json && json.cooldown_remaining) {
                        this.resendCooldown = Math.max(0, Number(json.cooldown_remaining) || 0);
                    }
                    const errMsg = (json && json.error) ? json.error : 'Could not connect to server. Please try again.';
                    this.showAlert('error', errMsg);
                })
                .always(() => {
                    this.resending = false;
                });
            }
        };
    }
</script>
