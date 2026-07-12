@extends('layouts.app')

@section('title', 'View secret')

@section('content')
    <div class="flex min-h-[70vh] items-center justify-center bg-gradient-to-b from-gray-50 to-gray-100 px-4 py-10 dark:from-gray-950 dark:to-gray-900">
        <div id="secret-card" class="w-full max-w-2xl sd-enter">
            <div class="overflow-hidden rounded-3xl bg-white/90 shadow-xl shadow-gray-200/50 ring-1 ring-gray-200/80 backdrop-blur dark:bg-gray-900/90 dark:shadow-black/30 dark:ring-gray-800">
                <div class="flex items-center justify-between gap-4 border-b border-gray-100/80 px-6 py-4 dark:border-gray-800/80">
                    <h1 class="flex items-center gap-2 text-lg font-semibold tracking-tight text-gray-900 dark:text-gray-100">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5 text-indigo-500" aria-hidden="true">
                            <rect x="3" y="11" width="18" height="10" rx="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 17 7v4"></path>
                        </svg>
                        Secret
                    </h1>
                    <button id="copy-btn" type="button" disabled aria-label="Copy secret to clipboard"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3 py-1.5 text-sm font-medium text-white transition-[transform,background-color] duration-150 ease-out hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400/70 active:scale-[0.97] disabled:cursor-not-allowed disabled:opacity-50">
                        <svg id="copy-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4" aria-hidden="true">
                            <rect x="9" y="9" width="11" height="11" rx="2"></rect>
                            <path d="M5 15V5a2 2 0 0 1 2-2h10"></path>
                        </svg>
                        <svg id="check-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="hidden h-4 w-4" aria-hidden="true">
                            <path d="M20 6 9 17l-5-5"></path>
                        </svg>
                        <span id="copy-label">Copy</span>
                    </button>
                </div>

                <div class="p-6 sm:p-8">
                    @if (!empty($payload['encrypted_payload']))
                        <div id="decrypted"
                             class="secret-output block max-h-[60vh] overflow-auto whitespace-pre-wrap break-words rounded-2xl bg-gray-50/80 p-4 font-mono text-sm leading-relaxed text-gray-800 ring-1 ring-gray-200/70 dark:bg-gray-800/50 dark:text-gray-100 dark:ring-gray-700/70">
                            <span class="flex items-center gap-2 text-gray-400">
                                <span class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-gray-300 border-t-indigo-500"></span>
                                Decrypting…
                            </span>
                        </div>
                        <p id="error" role="alert" aria-live="assertive" class="mt-3 hidden rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700 ring-1 ring-red-200 dark:bg-red-950/40 dark:text-red-300 dark:ring-red-900">Unable to decrypt this secret.</p>

                        <script type="application/json" id="secret-payload">
                            {!! json_encode($payload) !!}
                        </script>
                    @endif

                    @if (!empty($files))
                        <h2 class="mb-3 mt-8 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Attached files</h2>
                        <ul id="file-list" class="divide-y divide-gray-100/80 overflow-hidden rounded-2xl ring-1 ring-gray-200/70 dark:divide-gray-800/80 dark:ring-gray-700/70">
                            @foreach ($files as $file)
                                <li data-id="{{ $file['id'] }}" data-mime="{{ $file['mime'] }}"
                                    class="flex items-center justify-between gap-3 px-4 py-3">
                                    <span class="flex min-w-0 items-center gap-2 text-sm text-gray-700 dark:text-gray-200">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-4 w-4 shrink-0 text-gray-400" aria-hidden="true">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                            <path d="M14 2v6h6"></path>
                                        </svg>
                                        <span class="file-meta truncate">File #{{ $file['id'] }} ({{ $file['size'] }} bytes)</span>
                                    </span>
                                    <span class="flex shrink-0 items-center gap-3">
                                        <span class="file-status text-xs text-gray-400"></span>
                                        <button type="button"
                                                class="file-download inline-flex items-center rounded-lg bg-gray-100 px-3 py-1.5 text-sm font-medium text-gray-700 transition-[transform,background-color] duration-150 ease-out hover:bg-gray-200 active:scale-[0.97] dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">Download &amp; decrypt</button>
                                    </span>
                                </li>
                            @endforeach
                        </ul>

                        <script type="application/json" id="file-urls">
                            {!! json_encode($files) !!}
                        </script>
                    @endif

                    <div class="mt-8 flex items-center justify-between gap-4 border-t border-gray-100/80 pt-5 dark:border-gray-800/80">
                        <p class="text-xs text-gray-400">End-to-end encrypted. The key never left your browser.</p>
                        <div class="flex items-center gap-2">
                            <button id="destroy-cancel" type="button" class="hidden rounded-lg px-3 py-1.5 text-sm font-medium text-gray-500 transition hover:bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-gray-400/60 dark:hover:bg-gray-800">Cancel</button>
                            <button id="destroy-btn" type="button"
                                    class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-medium text-red-600 transition-[transform,background-color,color] duration-150 ease-out hover:bg-red-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-400/60 active:scale-[0.97] dark:hover:bg-red-950/40">
                                Destroy secret
                            </button>
                        </div>
                    </div>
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
    @keyframes sd-blur-in {
        from { opacity: 0; filter: blur(6px); }
        to   { opacity: 1; filter: blur(0); }
    }
    @keyframes sd-pop {
        0%   { transform: scale(0.9); }
        60%  { transform: scale(1.04); }
        100% { transform: scale(1); }
    }
    @keyframes sd-fade {
        from { opacity: 0; }
        to   { opacity: 1; }
    }
    .sd-enter  { animation: sd-fade-up 320ms cubic-bezier(0.23, 1, 0.32, 1) both; }
    .sd-reveal { animation: sd-blur-in 360ms cubic-bezier(0.23, 1, 0.32, 1) both; }
    .sd-pop    { animation: sd-pop 240ms cubic-bezier(0.23, 1, 0.32, 1) both; }
    .sd-fade   { animation: sd-fade 200ms ease-out both; }
    @media (prefers-reduced-motion: reduce) {
        .sd-enter, .sd-reveal, .sd-pop, .sd-fade { animation: none; }
        .sd-reveal { opacity: 1; }
    }
</style>

<script type="module">
    // The crypto APIs are exposed on `window` by app.js (a module in <head>).
    // This inline module can be parsed BEFORE app.js has executed, so we WAIT for
    // the globals instead of reading them at the top level (which would throw and
    // silently break decryption). A visible error is shown if they never load.
    function bootShow() {
    const { decryptText, decryptTextFromKeyBytes, base64UrlToBytes } = window.SecretDropCrypto;
    const { decryptFileBlob } = window.SecretDropFileCrypto;

    // Decryption key source (Slice 5):
    //  - Layer-1: the key lives in the URL fragment (#dataKey), stripped before
    //    any request and never logged by the server.
    //  - Layer-2: there is no fragment; after a successful unlock the key was
    //    recovered client-side and stashed in sessionStorage (never the server,
    //    never the URL). We prefer the fragment, then the sessionStorage fallback.
    const fragmentKey = window.location.hash.replace(/^#/, '');
    const idFromPath = window.location.pathname.split('/').filter(Boolean).pop();

    // Recover the raw key bytes (Uint8Array) ONCE, for both text and files.
    // The fragment is base64url; the sessionStorage value is base64 of the raw
    // bytes (stashed by unlock.blade.php via btoa) so it needs a single atob().
    let dataKeyBytes = null;
    if (fragmentKey) {
        dataKeyBytes = base64UrlToBytes(fragmentKey);
    } else if (idFromPath && sessionStorage.getItem('sd_datakey_' + idFromPath)) {
        const raw = atob(sessionStorage.getItem('sd_datakey_' + idFromPath));
        dataKeyBytes = new Uint8Array([...raw].map((c) => c.charCodeAt(0)));
    }

    if (document.getElementById('secret-payload')) {
        (async () => {
            const errorEl = document.getElementById('error');
            const outEl = document.getElementById('decrypted');
            const copyBtn = document.getElementById('copy-btn');
            if (!dataKeyBytes) {
                if (errorEl) {
                    errorEl.textContent = 'This secret’s decryption key wasn’t found in this browser. Reopen the original link (it includes a #key after the URL) or unlock the secret again here.';
                    errorEl.classList.remove('hidden');
                }
                if (outEl) outEl.textContent = '';
                return;
            }
            const payload = JSON.parse(document.getElementById('secret-payload').textContent);
            try {
                const plaintext = await decryptTextFromKeyBytes(payload.encrypted_payload, payload.iv, dataKeyBytes);
                outEl.textContent = plaintext;
                outEl.classList.add('sd-reveal');
                if (copyBtn) copyBtn.disabled = false;
            } catch (e) {
                if (errorEl) {
                    errorEl.textContent = 'Unable to decrypt. The link may be incomplete or the key was lost.';
                    errorEl.classList.remove('hidden');
                }
                if (outEl) outEl.textContent = '';
            }
        })();
    }

    if (document.getElementById('file-urls')) {
        const files = JSON.parse(document.getElementById('file-urls').textContent);
        document.querySelectorAll('#file-list .file-download').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const li = btn.closest('li');
                const id = li.getAttribute('data-id');
                const meta = files.find((f) => String(f.id) === String(id));
                const status = li.querySelector('.file-status');

                if (!dataKeyBytes) {
                    status.textContent = ' Missing decryption key.';
                    return;
                }
                try {
                    status.textContent = ' Downloading…';
                    const res = await fetch(meta.url);
                    if (!res.ok) {
                        status.textContent = ` Failed (HTTP ${res.status}).`;
                        return;
                    }
                    const blob = new Uint8Array(await res.arrayBuffer());
                    const plain = await decryptFileBlob(blob, dataKeyBytes);

                    const out = new Blob([plain], { type: meta.mime || 'application/octet-stream' });
                    const url = URL.createObjectURL(out);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = `secret-file-${id}`;
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    URL.revokeObjectURL(url);
                    status.textContent = ' Decrypted.';
                } catch (e) {
                    status.textContent = ' Decryption failed.';
                }
            });
        });
    }

    // Copy decrypted text to the clipboard, with a checkmark completion state.
    const copyBtn = document.getElementById('copy-btn');
    const copyIcon = document.getElementById('copy-icon');
    const checkIcon = document.getElementById('check-icon');
    const copyLabel = document.getElementById('copy-label');
    copyBtn?.addEventListener('click', async () => {
        const outEl = document.getElementById('decrypted');
        const text = outEl?.textContent;
        if (!text) return;
        try {
            await navigator.clipboard.writeText(text);
            copyIcon.classList.add('hidden');
            checkIcon.classList.remove('hidden');
            copyLabel.textContent = 'Copied';
            copyBtn.classList.remove('bg-indigo-600', 'hover:bg-indigo-500');
            copyBtn.classList.add('bg-emerald-600', 'hover:bg-emerald-500');
            copyBtn.classList.remove('sd-pop');
            void copyBtn.offsetWidth;
            copyBtn.classList.add('sd-pop');
            setTimeout(() => {
                copyIcon.classList.remove('hidden');
                checkIcon.classList.add('hidden');
                copyLabel.textContent = 'Copy';
                copyBtn.classList.remove('bg-emerald-600', 'hover:bg-emerald-500', 'sd-pop');
                copyBtn.classList.add('bg-indigo-600', 'hover:bg-indigo-500');
            }, 1500);
        } catch (e) {
            copyLabel.textContent = 'Copy failed';
        }
    });

    // Destroy the secret: inline two-step confirm (slow to arm, instant to commit).
    const destroyBtn = document.getElementById('destroy-btn');
    const destroyCancel = document.getElementById('destroy-cancel');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    let destroyArmed = false;
    let destroyTimer = null;

    function armDestroy() {
        destroyArmed = true;
        destroyBtn.textContent = 'Click again to confirm';
        destroyBtn.classList.remove('text-red-600', 'hover:bg-red-50', 'dark:hover:bg-red-950/40');
        destroyBtn.classList.add('bg-red-600', 'text-white', 'hover:bg-red-700');
        destroyCancel.classList.remove('hidden');
        destroyTimer = setTimeout(disarmDestroy, 4000);
    }
    function disarmDestroy() {
        destroyArmed = false;
        clearTimeout(destroyTimer);
        destroyBtn.textContent = 'Destroy secret';
        destroyBtn.classList.add('text-red-600', 'hover:bg-red-50', 'dark:hover:bg-red-950/40');
        destroyBtn.classList.remove('bg-red-600', 'text-white', 'hover:bg-red-700');
        destroyCancel.classList.add('hidden');
    }
    function showDestroyed() {
        const card = document.getElementById('secret-card');
        if (card) {
            card.innerHTML = `
                <div class="overflow-hidden rounded-3xl bg-white/90 shadow-xl shadow-gray-200/50 ring-1 ring-gray-200/80 backdrop-blur dark:bg-gray-900/90 dark:shadow-black/30 dark:ring-gray-800">
                    <div class="flex flex-col items-center px-6 py-12 text-center">
                        <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-red-50 text-red-500 dark:bg-red-950/40">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-6 w-6" aria-hidden="true"><path d="M5 7h14M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2m-9 0 1 12a2 2 0 0 0 2 2h4a2 2 0 0 0 2-2l1-12"></path></svg>
                        </div>
                        <h1 class="text-lg font-semibold tracking-tight text-gray-900 dark:text-gray-100">This secret has been destroyed</h1>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">The link no longer works.</p>
                    </div>
                </div>`;
        }
    }
    destroyBtn?.addEventListener('click', () => {
        if (!destroyArmed) { armDestroy(); return; }
        disarmDestroy();
        destroyBtn.disabled = true;
        destroyBtn.textContent = 'Destroying…';
        fetch(`/s/${idFromPath}/delete`, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
        })
            .then((res) => { if (res.ok || res.redirected) showDestroyed(); else throw new Error('failed'); })
            .catch(() => {
                destroyBtn.disabled = false;
                destroyBtn.textContent = 'Destroy secret';
                alert('Could not destroy the secret.');
            });
    });
    destroyCancel?.addEventListener('click', disarmDestroy);
    }

    (function waitForCrypto() {
        if (window.SecretDropCrypto && window.SecretDropFileCrypto) { bootShow(); return; }
        if (window.__showCryptoDeadline && Date.now() > window.__showCryptoDeadline) {
            const e = document.getElementById('error');
            if (e) {
                e.textContent = 'Could not load the decryption module. Please refresh the page.';
                e.classList.remove('hidden');
            }
            return;
        }
        window.__showCryptoDeadline = window.__showCryptoDeadline || (Date.now() + 5000);
        setTimeout(waitForCrypto, 30);
    })();
</script>
