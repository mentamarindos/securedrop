@extends('layouts.app')

@section('title', 'Unlock secret')

@section('content')
    <div class="relative flex min-h-[70vh] items-center justify-center overflow-hidden bg-gradient-to-b from-gray-50 via-gray-50 to-indigo-50/50 px-4 py-10 dark:from-gray-950 dark:via-gray-950 dark:to-indigo-950/30">
        <div class="pointer-events-none absolute left-1/2 top-1/2 h-[26rem] w-[26rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-indigo-400/20 blur-3xl dark:bg-indigo-500/10"></div>

        <div class="relative w-full max-w-md sd-enter">
            <div class="overflow-hidden rounded-[1.75rem] bg-white/90 shadow-2xl shadow-indigo-500/10 ring-1 ring-gray-200/80 backdrop-blur-xl dark:bg-gray-900/90 dark:shadow-black/40 dark:ring-gray-800">
                <div class="flex flex-col items-center px-6 pt-10 text-center">
                    <div class="relative mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-lg shadow-indigo-500/30 sd-pop">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-8 w-8" aria-hidden="true">
                            <rect x="4" y="11" width="16" height="9" rx="2"></rect>
                            <path d="M8 11V7a4 4 0 0 1 8 0v4"></path>
                            <circle cx="12" cy="15.5" r="1.4" fill="currentColor" stroke="none"></circle>
                        </svg>
                    </div>
                    <span class="mb-3 inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-600 dark:bg-indigo-950/50 dark:text-indigo-300">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5" aria-hidden="true"><rect x="4" y="11" width="16" height="9" rx="2"></rect><path d="M8 11V7a4 4 0 0 1 8 0v4"></path></svg>
                        Password protected
                    </span>
                    <h1 class="text-xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">This secret is locked</h1>
                    <p class="mt-1.5 max-w-xs text-sm leading-6 text-gray-500 dark:text-gray-400">Enter the password to decrypt it in your browser. It never leaves your device.</p>
                </div>

                <div class="px-6 pb-8 pt-6 sm:px-8">
                    <form id="unlock-form" class="space-y-4">
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Password</span>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5" aria-hidden="true"><rect x="4" y="11" width="16" height="9" rx="2"></rect><path d="M8 11V7a4 4 0 0 1 8 0v4"></path></svg>
                                </span>
                                <input type="password" id="unlock-password" required autofocus
                                    class="block w-full rounded-xl border-0 bg-gray-50/80 py-2.5 pl-10 pr-11 text-gray-900 ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 transition duration-150 focus:bg-white focus:ring-2 focus:ring-indigo-500 dark:bg-gray-800/60 dark:text-gray-100 dark:ring-gray-700 dark:focus:bg-gray-800">
                                <button type="button" id="pw-toggle" aria-label="Show password"
                                    class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-400 transition hover:text-gray-600 focus:outline-none focus-visible:text-indigo-500 dark:hover:text-gray-200">
                                    <svg id="eye-open" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5" aria-hidden="true">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                    <svg id="eye-off" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="hidden h-5 w-5" aria-hidden="true">
                                        <path d="M3 3l18 18"></path>
                                        <path d="M10.6 10.6a3 3 0 0 0 4.2 4.2"></path>
                                        <path d="M9.4 5.2A10.6 10.6 0 0 1 12 5c6.5 0 10 7 10 7a18 18 0 0 1-2.3 3.1M6.1 6.1A18 18 0 0 0 2 12s3.5 7 10 7a10.6 10.6 0 0 0 3.4-.6"></path>
                                    </svg>
                                </button>
                            </div>
                        </label>
                        <p id="unlock-error" role="alert" aria-live="assertive" class="hidden rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700 ring-1 ring-red-200 dark:bg-red-950/40 dark:text-red-300 dark:ring-red-900"></p>
                        <button type="submit" id="unlock-submit"
                                class="group flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-3 py-2.5 text-sm font-semibold text-white shadow-lg shadow-indigo-500/25 transition duration-150 ease-out hover:from-indigo-500 hover:to-violet-500 hover:shadow-indigo-500/35 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400/70 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-80">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4" aria-hidden="true"><rect x="4" y="11" width="16" height="9" rx="2"></rect><path d="M8 11V7a4 4 0 0 1 8 0v4"></path></svg>
                            Unlock secret
                        </button>
                    </form>
                    <p class="mt-4 text-center text-xs text-gray-400">Press <kbd class="rounded bg-gray-100 px-1.5 py-0.5 font-medium text-gray-500 dark:bg-gray-800 dark:text-gray-400">Enter</kbd> to unlock</p>
                </div>
            </div>
        </div>
    </div>
@endsection

<style>
    @keyframes sd-fade-up {
        from { opacity: 0; transform: translateY(10px); }
        to   { opacity: 1; transform: translateY(0); }
    }
    @keyframes sd-pop {
        0%   { transform: scale(0.8); opacity: 0; }
        60%  { transform: scale(1.05); }
        100% { transform: scale(1); opacity: 1; }
    }
    @keyframes sd-fade {
        from { opacity: 0; }
        to   { opacity: 1; }
    }
    .sd-enter { animation: sd-fade-up 320ms cubic-bezier(0.23, 1, 0.32, 1) both; }
    .sd-pop   { animation: sd-pop 360ms cubic-bezier(0.23, 1, 0.32, 1) both; }
    .sd-fade  { animation: sd-fade 200ms ease-out both; }
    @media (prefers-reduced-motion: reduce) {
        .sd-enter, .sd-pop, .sd-fade { animation: none; }
    }
</style>

<script type="module">
    // The crypto API is exposed on `window` by app.js (a module in <head>). This
    // inline module can be parsed BEFORE app.js has executed, so we WAIT for the
    // global instead of reading it at the top level (which would throw and
    // silently break unlocking). If it never loads, we surface a visible error.
    function bootUnlock() {
    const { deriveGateVerifier, unwrapDataKey } = window.SecretDropCrypto;

    const secretId = @json($secret->getKey());
    const salt = @json($secret->salt); // public salt; safe to expose pre-unlock

    const errEl = document.getElementById('unlock-error');
    const form = document.getElementById('unlock-form');
    const pwInput = document.getElementById('unlock-password');
    const toggleBtn = document.getElementById('pw-toggle');
    const eyeOpen = document.getElementById('eye-open');
    const eyeOff = document.getElementById('eye-off');
    const submitBtn = document.getElementById('unlock-submit');

    toggleBtn?.addEventListener('click', () => {
        const showing = pwInput.type === 'text';
        pwInput.type = showing ? 'password' : 'text';
        eyeOpen.classList.toggle('hidden', !showing);
        eyeOff.classList.toggle('hidden', showing);
        toggleBtn.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
        pwInput.focus();
    });

    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        errEl.classList.add('hidden');

        const password = pwInput.value;
        if (!password) {
            errEl.textContent = 'Enter the password to unlock this secret.';
            errEl.classList.remove('hidden');
            errEl.classList.add('sd-fade');
            pwInput.focus();
            return;
        }

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span> Unlocking…';

        try {
            // One-way verifier — proves password knowledge without sending the password.
            const verifier = await deriveGateVerifier(password, salt);

            const res = await fetch(`/s/${secretId}/unlock`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ password_hash: verifier }),
            });

            if (res.status === 200) {
                const blob = await res.json();
                // Recover the dataKey locally. The password and dataKey never reach the server.
                const dataKey = await unwrapDataKey(password, blob.wrapped_key, blob.wrap_iv, blob.salt);
                sessionStorage.setItem('sd_datakey_' + secretId, btoa(String.fromCharCode.apply(null, dataKey)));
                window.location.href = `/s/${secretId}`;
                return;
            }

            if (res.status === 401) {
                errEl.textContent = 'Incorrect password. Try again — it is never sent to the server.';
            } else if (res.status === 429) {
                errEl.textContent = 'Too many attempts. Please wait a minute and try again.';
            } else {
                errEl.textContent = 'Could not unlock the secret. Check your connection and try again.';
            }
        } catch (err) {
            errEl.textContent = 'Could not unlock the secret. Check your connection and try again.';
        }

        errEl.classList.remove('hidden');
        errEl.classList.add('sd-fade');
        submitBtn.disabled = false;
        submitBtn.textContent = 'Unlock';
        pwInput.focus();
    });
    }

    (function waitForCrypto() {
        if (window.SecretDropCrypto) { bootUnlock(); return; }
        if (window.__unlockCryptoDeadline && Date.now() > window.__unlockCryptoDeadline) {
            const e = document.getElementById('unlock-error');
            if (e) {
                e.textContent = 'Could not load the decryption module. Please refresh the page.';
                e.classList.remove('hidden');
                e.classList.add('sd-fade');
            }
            return;
        }
        window.__unlockCryptoDeadline = window.__unlockCryptoDeadline || (Date.now() + 5000);
        setTimeout(waitForCrypto, 30);
    })();
</script>
