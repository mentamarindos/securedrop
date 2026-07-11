<div>
    <h1>Share a secret</h1>

    @if ($createdId)
        <div class="alert" id="share-result" style="display:none">
            <p>Your secret is ready. Copy the link — it contains the decryption key in the URL fragment.</p>
            <code id="share-url"></code>
        </div>
    @endif

    <form wire:submit.prevent="save" id="create-form">
        <label>
            Title (optional, stored in plaintext as a label)
            <input type="text" wire:model="title" maxlength="255">
        </label>

        <label>
            Secret
            <textarea id="secret-text" required></textarea>
        </label>

        {{-- Slice 3: drag & drop file dropzone (multiple files). Files are
             encrypted in the browser and uploaded as resumable ciphertext chunks.
             The text path above is unchanged; if files are attached we route the
             whole secret through the upload session flow instead. --}}
        <fieldset id="file-dropzone">
            <legend>Files (optional, encrypted client-side)</legend>
            <div id="drop-area"
                 style="border:2px dashed #888;padding:1rem;text-align:center;cursor:pointer">
                Drag &amp; drop files here, or click to choose.
                <input type="file" id="file-input" multiple hidden>
            </div>
            <ul id="file-list"></ul>
        </fieldset>

        <label>
            Password (optional — Layer-2 wrapping: the browser derives a key from
            it and wraps the dataKey; the server stores only the wrapped blob + a
            one-way verifier. No password ever reaches the server.)
            <input type="password" id="secret-password">
        </label>

        <label>
            Expires after
            <select wire:model="expiration">
                <option value="10min">10 minutes</option>
                <option value="1h">1 hour</option>
                <option value="24h">24 hours</option>
                <option value="7d">7 days</option>
                <option value="30d">30 days</option>
                <option value="custom">Custom (30d default)</option>
            </select>
        </label>

        <label>
            Max views
            <select wire:model="maxViews">
                <option value="1">1</option>
                <option value="3">3</option>
                <option value="5">5</option>
                <option value="10">10</option>
                <option value="unlimited">Unlimited</option>
            </select>
        </label>

        <label>
            <input type="checkbox" wire:model="burnAfterRead"> Burn after read (delete on first view)
        </label>

        <label>
            <input type="checkbox" wire:model="burnAfterDownload"> Burn after download (files)
        </label>

        {{-- Ciphertext + iv are filled by the client-side crypto before submit. --}}
        <input type="hidden" wire:model="ciphertext" id="ciphertext">
        <input type="hidden" wire:model="iv" id="iv">

        <button type="button" id="create-submit">Create secret</button>
        <progress id="upload-progress" value="0" max="100" style="display:none;width:100%"></progress>
    </form>
</div>

@assets
    @vite('resources/js/secretdrop/crypto.js')
    @vite('resources/js/secretdrop/fileCrypto.js')
    @vite('resources/js/secretdrop/fileUpload.js')
@endassets

@script
<script>
    import { encryptText, encryptTextWithPassword, buildShareUrl } from '{{ Vite::asset('resources/js/secretdrop/crypto.js') }}';
    import { uploadSecret } from '{{ Vite::asset('resources/js/secretdrop/fileUpload.js') }}';

    let lastDataKey = null;
    const selectedFiles = [];

    const dropArea = document.getElementById('drop-area');
    const fileInput = document.getElementById('file-input');
    const fileList = document.getElementById('file-list');
    const progress = document.getElementById('upload-progress');

    function renderFileList() {
        fileList.innerHTML = '';
        selectedFiles.forEach((f, i) => {
            const li = document.createElement('li');
            li.textContent = `${f.name} (${f.size} bytes) `;
            const bar = document.createElement('progress');
            bar.value = 0;
            bar.max = 100;
            bar.id = `file-progress-${i}`;
            li.appendChild(bar);
            fileList.appendChild(li);
        });
    }

    function addFiles(fileObjs) {
        for (const f of fileObjs) selectedFiles.push(f);
        renderFileList();
    }

    dropArea.addEventListener('click', () => fileInput.click());
    dropArea.addEventListener('dragover', (e) => e.preventDefault());
    dropArea.addEventListener('drop', (e) => {
        e.preventDefault();
        addFiles(e.dataTransfer.files);
    });
    fileInput.addEventListener('change', (e) => addFiles(e.target.files));

    // Encrypt client-side, push ciphertext (+ optional Layer-2 wrapping blob)
    // into the Livewire component, then trigger save(). The server only ever
    // receives ciphertext + iv (+ wrapped_key/wrap_iv/salt/password_hash for L2).
    // The dataKey (Layer-1) lives in the URL fragment; the password (Layer-2)
    // never leaves the browser.
    async function sdEncryptAndSave(wire) {
        const plaintext = document.getElementById('secret-text').value;
        if (!plaintext) {
            alert('Enter a secret to share.');
            return;
        }

        const pw = document.getElementById('secret-password').value;
        let result;
        if (pw) {
            // Layer-2: the password wraps the dataKey in the browser. There is no
            // #fragment; the recipient must unlock to recover the dataKey.
            result = await encryptTextWithPassword(plaintext, pw);
            lastDataKey = null;
            await wire.set('wrapped_key', result.wrapped_key);
            await wire.set('wrap_iv', result.wrap_iv);
            await wire.set('salt', result.salt);
            await wire.set('password_hash', result.password_hash);
        } else {
            // Layer-1: dataKey goes into the URL fragment only.
            result = await encryptText(plaintext);
            lastDataKey = result.dataKey;
        }

        await wire.set('ciphertext', result.ciphertext);
        await wire.set('iv', result.iv);

        await wire.save();
    }

    // Slice 3: route the whole secret through the resumable upload session when
    // files are attached. Text (if any) is encrypted with the same Layer-1 key.
    async function sdUploadWithFiles(wire) {
        const text = document.getElementById('secret-text').value || null;
        progress.style.display = 'block';

        // Read create params from the Livewire component state (wire:model bound).
        const { shareUrl } = await uploadSecret({
            files: selectedFiles,
            text,
            params: {
                title: $wire.title || null,
                password: document.getElementById('secret-password').value || null,
                expiration: $wire.expiration,
                maxViews: $wire.maxViews,
                burnAfterRead: $wire.burnAfterRead,
                burnAfterDownload: $wire.burnAfterDownload,
            },
            onFileProgress: (fileIndex, p) => {
                const bar = document.getElementById(`file-progress-${fileIndex}`);
                if (bar) bar.value = Math.round(p * 100);
            },
            onStatus: () => {},
        });

        // Show the resulting share URL directly (includes the #dataKey fragment).
        const box = document.getElementById('share-result');
        const out = document.getElementById('share-url');
        if (box && out) {
            out.textContent = shareUrl;
            box.style.display = 'block';
        }
        progress.style.display = 'none';
    }

    document.getElementById('create-submit').addEventListener('click', () => {
        if (selectedFiles.length > 0) {
            sdUploadWithFiles($wire);
        } else {
            sdEncryptAndSave($wire);
        }
    });

    // Build the share URL once the server returns only { id } (text-only path).
    // Layer-1 keeps the dataKey in the fragment; Layer-2 has no fragment (the
    // recipient unlocks to recover the dataKey), so we emit a path-only URL.
    $wire.on('secret-created', (event) => {
        const id = event.detail.id;
        const url = lastDataKey ? buildShareUrl(id, lastDataKey) : `${location.origin}/s/${id}`;
        const box = document.getElementById('share-result');
        const out = document.getElementById('share-url');
        if (box && out) {
            out.textContent = url;
            box.style.display = 'block';
        }
    });
</script>
@endscript
