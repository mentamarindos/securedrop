<div class="min-h-[calc(100vh-4rem)] overflow-hidden bg-slate-50 px-4 py-8 sm:px-6 sm:py-12 dark:bg-slate-950">
    <style>
        .share-modal { padding: 0; border: 0; background: transparent; max-width: 100%; max-height: 100%; }
        .share-modal::backdrop { background: rgba(2, 6, 23, 0.45); -webkit-backdrop-filter: blur(6px); backdrop-filter: blur(6px); }
        .share-modal[open] { display: flex; align-items: center; justify-content: center; }
        .share-modal-backdrop { position: fixed; inset: 0; z-index: -1; }
        .share-modal-panel {
            position: relative; width: min(calc(100% - 2rem), 28rem);
            border-radius: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.45);
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.78), rgba(255, 255, 255, 0.58));
            -webkit-backdrop-filter: blur(24px) saturate(150%);
            backdrop-filter: blur(24px) saturate(150%);
            box-shadow: 0 1px 0 rgba(255, 255, 255, 0.55) inset, 0 32px 80px -24px rgba(15, 23, 42, 0.35);
            padding: 1.75rem;
        }
        .dark .share-modal-panel {
            border-color: rgba(255, 255, 255, 0.12);
            background: linear-gradient(135deg, rgba(30, 35, 52, 0.72), rgba(13, 17, 28, 0.62));
            box-shadow: 0 1px 0 rgba(255, 255, 255, 0.08) inset, 0 36px 90px -28px rgba(0, 0, 0, 0.65);
        }
        .share-modal-close {
            position: absolute; top: 0.875rem; right: 0.875rem;
            display: inline-flex; align-items: center; justify-content: center;
            width: 2rem; height: 2rem; border-radius: 999px;
            color: #64748b; background: rgba(255, 255, 255, 0.55);
            border: 1px solid rgba(255, 255, 255, 0.40);
            transition: color 150ms ease, background 150ms ease;
        }
        .share-modal-close:hover { color: #0f172a; background: rgba(255, 255, 255, 0.85); }
        .dark .share-modal-close { color: #94a3b8; background: rgba(255, 255, 255, 0.08); border-color: rgba(255, 255, 255, 0.10); }
        .dark .share-modal-close:hover { color: #f8fafc; background: rgba(255, 255, 255, 0.14); }
        .share-modal-loading, .share-modal-result { display: flex; flex-direction: column; align-items: center; }
        .share-modal-loading.hidden, .share-modal-result.hidden { display: none; }
        .share-modal-spinner {
            width: 2.5rem; height: 2.5rem; border-radius: 999px;
            border: 3px solid rgba(99, 102, 241, 0.20);
            border-top-color: rgb(99, 102, 241);
            animation: share-modal-spin 0.9s linear infinite;
        }
        @keyframes share-modal-spin { to { transform: rotate(360deg); } }
    </style>

    <div class="pointer-events-none fixed inset-x-0 top-16 -z-0 h-80 bg-[radial-gradient(ellipse_at_top,rgba(99,102,241,0.14),transparent_68%)] dark:bg-[radial-gradient(ellipse_at_top,rgba(129,140,248,0.18),transparent_68%)]"></div>

    <div class="relative z-10 mx-auto max-w-5xl">
        <div class="mb-8 max-w-2xl sm:mb-10">
            <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-indigo-200/70 bg-white/70 px-3 py-1.5 text-xs font-semibold tracking-wide text-indigo-700 shadow-sm backdrop-blur-xl dark:border-indigo-400/20 dark:bg-slate-900/70 dark:text-indigo-300">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                End-to-end encrypted
            </div>
            <h1 class="text-4xl font-semibold tracking-[-0.035em] text-slate-950 sm:text-5xl dark:text-white">Share a secret.</h1>
            <p class="mt-3 max-w-xl text-base leading-7 text-slate-600 dark:text-slate-300">Write a private note, add files if needed, and choose exactly how long it stays available. Your content is encrypted in this browser before it leaves your device.</p>
        </div>

        {{-- Success modal: opens immediately on submit, shows URL as soon as it is ready.
             wire:ignore keeps the dialog in the top layer across Livewire re-renders. --}}
        <dialog id="share-modal" class="share-modal" aria-labelledby="share-modal-title" aria-modal="true" wire:ignore>
            <div class="share-modal-backdrop" data-close-modal></div>
            <div class="share-modal-panel">
                <button type="button" class="share-modal-close" data-close-modal aria-label="Close">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>

                <div class="share-modal-loading" id="share-modal-loading">
                    <div class="share-modal-spinner" aria-hidden="true"></div>
                    <p class="mt-4 text-sm font-medium text-slate-600 dark:text-slate-300">Creating your secure link…</p>
                </div>

                <div class="share-modal-result hidden" id="share-modal-result">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-500 text-white shadow-lg shadow-emerald-500/30">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                    </div>
                    <h2 id="share-modal-title" class="mt-4 text-center text-lg font-semibold text-slate-900 dark:text-white">Your secret is ready</h2>
                    <p class="mt-1 text-center text-sm text-slate-500 dark:text-slate-400">Copy this link now. It cannot be recovered later.</p>
                    <div class="mt-5">
                        <code id="share-modal-url" class="block w-full break-all rounded-xl border border-emerald-200 bg-white/70 px-3 py-2.5 font-mono text-sm text-slate-700 dark:border-emerald-400/15 dark:bg-slate-900/70 dark:text-slate-200"></code>
                    </div>
                    <div class="mt-5 flex flex-col gap-3 sm:flex-row">
                        <button type="button" id="share-modal-copy" class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition duration-150 ease-out hover:bg-emerald-800 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                            <span data-copy-label>Copy link</span>
                        </button>
                        <a href="{{ route('dashboard') }}" class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition duration-150 ease-out hover:bg-slate-50 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 dark:focus-visible:ring-offset-slate-900">
                            Go to dashboard
                        </a>
                    </div>
                </div>
            </div>
        </dialog>

        <form wire:submit.prevent="save" id="create-form" class="overflow-hidden rounded-[1.75rem] border border-white/80 bg-white/80 shadow-[0_24px_70px_-30px_rgba(15,23,42,0.28)] backdrop-blur-xl dark:border-white/10 dark:bg-slate-900/80">
            <div class="grid lg:grid-cols-[minmax(0,1fr)_18rem]">
                <div class="p-5 sm:p-8">
                    <div class="mb-7 flex items-start gap-3">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-sm font-bold text-white shadow-lg shadow-indigo-600/20">1</div>
                        <div>
                            <h2 class="font-semibold tracking-[-0.01em] text-slate-900 dark:text-white">What do you want to protect?</h2>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">The secret itself never appears on our servers in readable form.</p>
                        </div>
                    </div>

                    <div class="space-y-5">
                        <label class="block">
                            <span class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Title <span class="font-normal text-slate-400">Optional</span></span>
                            <input type="text" wire:model="title" maxlength="255" placeholder="e.g. Production database credentials" class="block w-full rounded-xl border-slate-200 bg-white/75 px-3.5 py-3 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 transition duration-150 ease-out focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-950/50 dark:text-white dark:placeholder:text-slate-500 dark:focus:border-indigo-400 dark:focus:ring-indigo-400/15">
                            <span class="mt-1.5 block text-xs text-slate-400">This label is not encrypted. Leave it blank for maximum privacy.</span>
                        </label>

                        <label class="block">
                            <span class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Secret</span>
                            <textarea id="secret-text" required rows="8" placeholder="Paste or write something only the recipient should see…" class="block w-full resize-y rounded-xl border-slate-200 bg-white/75 px-3.5 py-3 text-sm leading-6 text-slate-900 shadow-sm placeholder:text-slate-400 transition duration-150 ease-out focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-950/50 dark:text-white dark:placeholder:text-slate-500 dark:focus:border-indigo-400 dark:focus:ring-indigo-400/15"></textarea>
                        </label>

                        <fieldset>
                            <legend class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Files <span class="font-normal text-slate-400">Optional</span></legend>
                            <div id="drop-area" class="group cursor-pointer rounded-2xl border border-dashed border-slate-300 bg-slate-50/70 px-5 py-7 text-center transition duration-150 ease-out hover:border-indigo-400 hover:bg-indigo-50/50 dark:border-slate-700 dark:bg-slate-950/35 dark:hover:border-indigo-400 dark:hover:bg-indigo-500/10">
                                <input type="file" id="file-input" multiple hidden>
                                <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-xl bg-white text-indigo-600 shadow-sm ring-1 ring-slate-200 transition duration-150 group-hover:scale-105 dark:bg-slate-900 dark:text-indigo-300 dark:ring-slate-700">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 16V4m0 0L8 8m4-4 4 4M4 15v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/></svg>
                                </div>
                                <p class="mt-3 text-sm font-medium text-slate-700 dark:text-slate-200">Drop files here, or <span class="text-indigo-600 dark:text-indigo-300">browse</span></p>
                                <p class="mt-1 text-xs text-slate-400">Files are encrypted in this browser before upload.</p>
                            </div>
                            <ul id="file-list" class="mt-3 space-y-2" aria-live="polite"></ul>
                        </fieldset>
                    </div>
                </div>

                <aside class="border-t border-slate-200/80 bg-slate-50/70 p-5 sm:p-8 lg:border-l lg:border-t-0 dark:border-slate-800 dark:bg-slate-950/35">
                    <div class="mb-7 flex items-start gap-3">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-sm font-bold text-white shadow-lg shadow-slate-900/15 dark:bg-white dark:text-slate-900">2</div>
                        <div>
                            <h2 class="font-semibold tracking-[-0.01em] text-slate-900 dark:text-white">Set access rules</h2>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Choose a lifespan and viewing limits.</p>
                        </div>
                    </div>

                    <div class="space-y-5">
                        <label class="block">
                            <span class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Expires after</span>
                            <select wire:model="expiration" class="block w-full rounded-xl border-slate-200 bg-white px-3.5 py-3 text-sm text-slate-900 shadow-sm transition duration-150 ease-out focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-white dark:focus:border-indigo-400 dark:focus:ring-indigo-400/15">
                                <option value="10min">10 minutes</option><option value="1h">1 hour</option><option value="24h">24 hours</option><option value="7d">7 days</option><option value="30d">30 days</option><option value="custom">Custom (30d default)</option>
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Maximum views</span>
                            <select wire:model="maxViews" class="block w-full rounded-xl border-slate-200 bg-white px-3.5 py-3 text-sm text-slate-900 shadow-sm transition duration-150 ease-out focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-white dark:focus:border-indigo-400 dark:focus:ring-indigo-400/15">
                                <option value="1">1 view</option><option value="3">3 views</option><option value="5">5 views</option><option value="10">10 views</option><option value="unlimited">Unlimited</option>
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Password <span class="font-normal text-slate-400">Optional</span></span>
                            <input type="password" id="secret-password" autocomplete="new-password" placeholder="Add another layer" class="block w-full rounded-xl border-slate-200 bg-white px-3.5 py-3 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 transition duration-150 ease-out focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-900 dark:text-white dark:placeholder:text-slate-500 dark:focus:border-indigo-400 dark:focus:ring-indigo-400/15">
                            <span class="mt-1.5 block text-xs leading-5 text-slate-400">Never sent to the server. Share it separately.</span>
                        </label>

                        <div class="space-y-2 pt-1">
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-transparent p-2 transition hover:bg-white/70 dark:hover:bg-slate-900/70">
                                <input type="checkbox" wire:model="burnAfterRead" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-900">
                                <span><span class="block text-sm font-medium text-slate-700 dark:text-slate-200">Burn after read</span><span class="block text-xs leading-5 text-slate-400">Delete after the first view.</span></span>
                            </label>
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-transparent p-2 transition hover:bg-white/70 dark:hover:bg-slate-900/70">
                                <input type="checkbox" wire:model="burnAfterDownload" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-900">
                                <span><span class="block text-sm font-medium text-slate-700 dark:text-slate-200">Burn after download</span><span class="block text-xs leading-5 text-slate-400">For secrets with attached files.</span></span>
                            </label>
                        </div>
                    </div>
                </aside>
            </div>

            <input type="hidden" wire:model="ciphertext" id="ciphertext">
            <input type="hidden" wire:model="iv" id="iv">

            <div class="flex flex-col gap-4 border-t border-slate-200/80 bg-white/65 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-8 dark:border-slate-800 dark:bg-slate-900/65">
                <p class="flex max-w-xl items-start gap-2 text-xs leading-5 text-slate-500 dark:text-slate-400"><svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-8 9-4.5-1.5-8-4-8-9V5l8-3 8 3v8Z"/><path d="m9 12 2 2 4-4"/></svg>Encryption happens locally. We cannot read your secret or password.</p>
                <button type="button" id="create-submit" class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-indigo-600/25 transition duration-150 ease-out hover:bg-indigo-500 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:cursor-wait disabled:opacity-70 dark:focus-visible:ring-offset-slate-900">
                    <svg data-spinner class="hidden h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
                    <svg data-icon class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 17V3m0 0L7 8m5-5 5 5M5 21h14"/></svg>
                    <span data-label>Create secure link</span>
                </button>
            </div>
            <p id="create-error" class="hidden px-5 pb-5 text-sm font-medium text-red-600 sm:px-8 dark:text-red-400" role="alert"></p>
            <progress id="upload-progress" value="0" max="100" class="hidden h-1 w-full accent-indigo-600"></progress>
        </form>
    </div>

@script
<script>
    // Livewire evaluates script blocks as a NON-module function body, so top-level
    // `import` is illegal and previously threw a swallowed SyntaxError that aborted
    // this whole block (the button did nothing). The crypto modules are bundled into
    // app.js and exposed on `window` (see resources/js/app.js), so we read them from
    // there instead.
    (() => {
        const { encryptText, encryptTextWithPassword, buildShareUrl } = window.SecretDropCrypto;
        const { uploadSecret } = window.SecretDropUpload;

        let lastDataKey = null;
        const selectedFiles = [];
        const dropArea = document.getElementById('drop-area');
        const fileInput = document.getElementById('file-input');
        const fileList = document.getElementById('file-list');
        const progress = document.getElementById('upload-progress');
        const submitBtn = document.getElementById('create-submit');
        const errorBox = document.getElementById('create-error');

        const shareModal = document.getElementById('share-modal');
        const shareModalLoading = document.getElementById('share-modal-loading');
        const shareModalResult = document.getElementById('share-modal-result');
        const shareModalUrl = document.getElementById('share-modal-url');
        const shareModalCopy = document.getElementById('share-modal-copy');

        function openShareModal() {
            if (!shareModal) return;
            shareModalLoading.classList.remove('hidden');
            shareModalResult.classList.add('hidden');
            shareModal.showModal();
            if (window.console) console.log('[SecretDrop] modal opened');
        }
        function showShareUrl(url) {
            if (window.console) console.log('[SecretDrop] showing URL', url);
            if (shareModalUrl) shareModalUrl.textContent = url;
            if (shareModalLoading) shareModalLoading.classList.add('hidden');
            if (shareModalResult) shareModalResult.classList.remove('hidden');
        }
        function closeShareModal() {
            if (shareModal) shareModal.close();
            if (window.console) console.log('[SecretDrop] modal closed');
        }
        // Close button: close when the button (or its icon) is clicked.
        document.querySelector('.share-modal-close')?.addEventListener('click', () => closeShareModal());
        // Backdrop: close only when the backdrop itself is clicked, not the panel.
        document.querySelector('.share-modal-backdrop')?.addEventListener('click', (event) => {
            if (event.target === event.currentTarget) closeShareModal();
        });

        function showError(message) {
            if (errorBox) { errorBox.textContent = message; errorBox.classList.remove('hidden'); }
            else { alert(message); }
        }
        function clearError() { if (errorBox) errorBox.classList.add('hidden'); }

        function setLoading(loading) {
            if (!submitBtn) return;
            submitBtn.disabled = loading;
            const spinner = submitBtn.querySelector('[data-spinner]');
            const icon = submitBtn.querySelector('[data-icon]');
            const label = submitBtn.querySelector('[data-label]');
            if (spinner) spinner.classList.toggle('hidden', !loading);
            if (icon) icon.classList.toggle('hidden', loading);
            if (label) label.textContent = loading ? 'Creating…' : 'Create secure link';
        }

        function renderFileList() {
            fileList.innerHTML = '';
            selectedFiles.forEach((file, index) => {
                const item = document.createElement('li');
                item.className = 'flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm shadow-sm dark:border-slate-700 dark:bg-slate-900';
                item.innerHTML = `<svg class="h-4 w-4 shrink-0 text-indigo-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg><span class="min-w-0 flex-1 truncate text-slate-700 dark:text-slate-200">${file.name}</span><span class="shrink-0 text-xs text-slate-400">${Math.ceil(file.size / 1024)} KB</span>`;
                const bar = document.createElement('progress');
                bar.value = 0; bar.max = 100; bar.id = `file-progress-${index}`; bar.className = 'hidden';
                item.appendChild(bar);
                fileList.appendChild(item);
            });
        }

        // Max encrypted-blob bytes from server config; the original file must be
        // smaller by ~64 bytes for AES-GCM IV + tag overhead.
        const MAX_FILE_BYTES = {{ config('secretdrop.file_max_size') }};
        const MAX_ORIGINAL_BYTES = MAX_FILE_BYTES - 64;
        const MAX_FILE_MB = Math.round(MAX_ORIGINAL_BYTES / (1024 * 1024) * 10) / 10;

        function addFiles(fileObjs) {
            clearError();
            for (const file of fileObjs) {
                if (file.size > MAX_ORIGINAL_BYTES) {
                    showError(`"${file.name}" excede el límite de ${MAX_FILE_MB} MB por archivo.`);
                    continue;
                }
                selectedFiles.push(file);
            }
            renderFileList();
        }
        dropArea.addEventListener('click', () => fileInput.click());
        dropArea.addEventListener('dragover', (event) => { event.preventDefault(); dropArea.classList.add('border-indigo-500', 'bg-indigo-50'); });
        dropArea.addEventListener('dragleave', () => dropArea.classList.remove('border-indigo-500', 'bg-indigo-50'));
        dropArea.addEventListener('drop', (event) => { event.preventDefault(); dropArea.classList.remove('border-indigo-500', 'bg-indigo-50'); addFiles(event.dataTransfer.files); });
        fileInput.addEventListener('change', (event) => addFiles(event.target.files));

        async function sdEncryptAndSave(wire) {
            clearError();
            setLoading(true);
            openShareModal();
            try {
                const plaintext = document.getElementById('secret-text').value;
                if (!plaintext) { showError('Enter a secret to share.'); closeShareModal(); return; }
                const password = document.getElementById('secret-password').value;
                let result;
                if (password) {
                    result = await encryptTextWithPassword(plaintext, password); lastDataKey = null;
                    $wire.wrapped_key = result.wrapped_key;
                    $wire.wrap_iv = result.wrap_iv;
                    $wire.salt = result.salt;
                    $wire.password_hash = result.password_hash;
                } else { result = await encryptText(plaintext); lastDataKey = result.dataKey; }
                $wire.ciphertext = result.ciphertext;
                $wire.iv = result.iv;
                if (window.console) { console.log('[SecretDrop] calling wire.save()'); window.__sdSaveStart = performance.now(); }
                await wire.save();
                if (window.console && window.__sdSaveStart) console.log('[SecretDrop] wire.save() took', Math.round(performance.now() - window.__sdSaveStart), 'ms');

                // Populate the share URL immediately after save. For Layer-1 the fragment key
                // never reaches the server, so the client must build the URL here.
                const createdId = wire.createdId;
                if (window.console) console.log('[SecretDrop] createdId after save', createdId);
                if (createdId) {
                    const url = lastDataKey ? buildShareUrl(createdId, lastDataKey) : `${location.origin}/s/${createdId}`;
                    showShareUrl(url);
                }
            } catch (err) {
                console.error('[SecretDrop] save error', err);
                showError('Could not create the secure link: ' + (err && err.message ? err.message : err));
                closeShareModal();
            } finally {
                setLoading(false);
            }
        }

        async function sdUploadWithFiles(wire) {
            clearError();
            setLoading(true);
            openShareModal();
            try {
                const text = document.getElementById('secret-text').value || null;
                progress.classList.remove('hidden');
                const { shareUrl } = await uploadSecret({
                    files: selectedFiles, text,
                    params: { title: $wire.title || null, password: document.getElementById('secret-password').value || null, expiration: $wire.expiration, maxViews: $wire.maxViews, burnAfterRead: $wire.burnAfterRead, burnAfterDownload: $wire.burnAfterDownload },
                    onFileProgress: (index, value) => { const bar = document.getElementById(`file-progress-${index}`); if (bar) { bar.classList.remove('hidden'); bar.value = Math.round(value * 100); } }, onStatus: () => {}, maxFileBytes: MAX_FILE_BYTES,
                });
                showShareUrl(shareUrl);
            } catch (err) {
                console.error(err);
                showError('Could not upload the secret: ' + (err && err.message ? err.message : err));
                closeShareModal();
            } finally {
                setLoading(false);
                progress.classList.add('hidden');
            }
        }

        submitBtn.addEventListener('click', () => selectedFiles.length > 0 ? sdUploadWithFiles($wire) : sdEncryptAndSave($wire));
        shareModalCopy?.addEventListener('click', async () => {
            const url = shareModalUrl?.textContent;
            if (!url) return;
            await navigator.clipboard.writeText(url);
            const label = shareModalCopy.querySelector('[data-copy-label]');
            if (label) label.textContent = 'Copied!';
            setTimeout(() => { if (label) label.textContent = 'Copy link'; }, 1800);
        });
        $wire.on('secret-created', (event) => {
            if (window.console) console.log('[SecretDrop] secret-created event', event);
            // Livewire may pass the payload directly or wrapped in event.detail.
            const payload = (event && event.detail) ? event.detail : event;
            const id = payload && payload.id ? payload.id : null;
            if (!id) return;
            const url = lastDataKey ? buildShareUrl(id, lastDataKey) : `${location.origin}/s/${id}`;
            showShareUrl(url);
        });
    })();
</script>
@endscript
</div>
