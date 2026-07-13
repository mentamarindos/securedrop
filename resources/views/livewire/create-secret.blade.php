<div class="min-h-[calc(100vh-4rem)] overflow-hidden bg-slate-50 px-4 py-8 sm:px-6 sm:py-12 dark:bg-slate-950">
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

        @if ($createdId)
            <section class="mb-6 overflow-hidden rounded-3xl border border-emerald-200/80 bg-emerald-50/80 p-5 shadow-[0_18px_50px_-24px_rgba(5,150,105,0.45)] backdrop-blur-xl dark:border-emerald-400/20 dark:bg-emerald-950/40" id="share-result" role="status">
                <div class="flex gap-4">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-white shadow-sm">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h2 class="font-semibold text-emerald-950 dark:text-emerald-100">Your secret is ready to share</h2>
                        <p class="mt-1 text-sm leading-6 text-emerald-800/80 dark:text-emerald-200/80">Copy this link now. It holds the decryption key after the <code class="rounded bg-emerald-900/10 px-1 py-0.5 text-xs dark:bg-white/10">#</code> and cannot be recovered later.</p>
                        <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                            <code class="min-w-0 flex-1 truncate rounded-xl border border-emerald-200 bg-white/80 px-3 py-2.5 font-mono text-sm text-slate-700 dark:border-emerald-400/15 dark:bg-slate-900/80 dark:text-slate-200" id="share-url"></code>
                            <button type="button" id="copy-share-url" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition duration-150 ease-out hover:bg-emerald-800 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                                <span data-copy-label>Copy link</span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>
        @endif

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

        function addFiles(fileObjs) { for (const file of fileObjs) selectedFiles.push(file); renderFileList(); }
        dropArea.addEventListener('click', () => fileInput.click());
        dropArea.addEventListener('dragover', (event) => { event.preventDefault(); dropArea.classList.add('border-indigo-500', 'bg-indigo-50'); });
        dropArea.addEventListener('dragleave', () => dropArea.classList.remove('border-indigo-500', 'bg-indigo-50'));
        dropArea.addEventListener('drop', (event) => { event.preventDefault(); dropArea.classList.remove('border-indigo-500', 'bg-indigo-50'); addFiles(event.dataTransfer.files); });
        fileInput.addEventListener('change', (event) => addFiles(event.target.files));

        async function sdEncryptAndSave(wire) {
            clearError();
            setLoading(true);
            try {
                const plaintext = document.getElementById('secret-text').value;
                if (!plaintext) { showError('Enter a secret to share.'); return; }
                const password = document.getElementById('secret-password').value;
                let result;
                if (password) {
                    result = await encryptTextWithPassword(plaintext, password); lastDataKey = null;
                    await wire.set('wrapped_key', result.wrapped_key); await wire.set('wrap_iv', result.wrap_iv);
                    await wire.set('salt', result.salt); await wire.set('password_hash', result.password_hash);
                } else { result = await encryptText(plaintext); lastDataKey = result.dataKey; }
                await wire.set('ciphertext', result.ciphertext); await wire.set('iv', result.iv);
                await wire.save();

                // Populate the share URL immediately after save. For Layer-1 the fragment key
                // never reaches the server, so the client must build the URL here.
                const createdId = wire.createdId;
                if (createdId) {
                    const url = lastDataKey ? buildShareUrl(createdId, lastDataKey) : `${location.origin}/s/${createdId}`;
                    const box = document.getElementById('share-result');
                    const output = document.getElementById('share-url');
                    if (box && output) { output.textContent = url; box.classList.remove('hidden'); }
                }
            } catch (err) {
                console.error(err);
                showError('Could not create the secure link: ' + (err && err.message ? err.message : err));
            } finally {
                setLoading(false);
            }
        }

        async function sdUploadWithFiles(wire) {
            clearError();
            setLoading(true);
            try {
                const text = document.getElementById('secret-text').value || null;
                progress.classList.remove('hidden');
                const { shareUrl } = await uploadSecret({
                    files: selectedFiles, text,
                    params: { title: $wire.title || null, password: document.getElementById('secret-password').value || null, expiration: $wire.expiration, maxViews: $wire.maxViews, burnAfterRead: $wire.burnAfterRead, burnAfterDownload: $wire.burnAfterDownload },
                    onFileProgress: (index, value) => { const bar = document.getElementById(`file-progress-${index}`); if (bar) { bar.classList.remove('hidden'); bar.value = Math.round(value * 100); } }, onStatus: () => {},
                });
                const box = document.getElementById('share-result'); const output = document.getElementById('share-url');
                if (box && output) { output.textContent = shareUrl; box.classList.remove('hidden'); }
            } catch (err) {
                console.error(err);
                showError('Could not upload the secret: ' + (err && err.message ? err.message : err));
            } finally {
                setLoading(false);
                progress.classList.add('hidden');
            }
        }

        submitBtn.addEventListener('click', () => selectedFiles.length > 0 ? sdUploadWithFiles($wire) : sdEncryptAndSave($wire));
        document.getElementById('copy-share-url')?.addEventListener('click', async (event) => { await navigator.clipboard.writeText(document.getElementById('share-url').textContent); const label = event.currentTarget.querySelector('[data-copy-label]'); label.textContent = 'Copied'; setTimeout(() => label.textContent = 'Copy link', 1800); });
        $wire.on('secret-created', (event) => {
            // Livewire may pass the payload directly or wrapped in event.detail.
            const payload = (event && event.detail) ? event.detail : event;
            const id = payload && payload.id ? payload.id : null;
            if (! id) return;
            const url = lastDataKey ? buildShareUrl(id, lastDataKey) : `${location.origin}/s/${id}`;
            const box = document.getElementById('share-result'); const output = document.getElementById('share-url');
            if (box && output) { output.textContent = url; box.classList.remove('hidden'); }
        });
    })();
</script>
@endscript
</div>
