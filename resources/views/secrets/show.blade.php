@extends('layouts.app')

@section('title', 'View secret')

@section('content')
    <div class="dark:text-gray-100">
        <h1>Secret</h1>

        {{-- Text payload (if any). Only ciphertext + iv are embedded; the
             decryption key is in the URL fragment (#dataKey) which the browser
             strips before any request and which is NEVER logged by the server. --}}
        @if (!empty($payload['encrypted_payload']))
            <div id="decrypted" class="secret-output" style="white-space:pre-wrap"></div>
            <div id="error" class="error" style="display:none">Unable to decrypt this secret.</div>

            <script type="application/json" id="secret-payload">
                {!! json_encode($payload) !!}
            </script>
        @endif

        {{-- Slice 3: attached encrypted files. Each download is a short-TTL
             signed URL; the server streams ciphertext verbatim and the browser
             decrypts locally with the fragment key. --}}
        @if (!empty($files))
            <h2>Files</h2>
            <ul id="file-list">
                @foreach ($files as $file)
                    <li data-id="{{ $file['id'] }}" data-mime="{{ $file['mime'] }}">
                        <span class="file-meta">File #{{ $file['id'] }} ({{ $file['size'] }} bytes)</span>
                        <button type="button" class="file-download">Download &amp; decrypt</button>
                        <span class="file-status"></span>
                    </li>
                @endforeach
            </ul>

            <script type="application/json" id="file-urls">
                {!! json_encode($files) !!}
            </script>
        @endif
    </div>
@endsection

<script>
    // Crypto modules are bundled into app.js and exposed on `window` (see
    // resources/js/app.js). Top-level `import` is illegal inside a Livewire script block.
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
    const storedKey = fragmentKey
        ? fragmentKey
        : (idFromPath && sessionStorage.getItem('sd_datakey_' + idFromPath))
            ? atob(sessionStorage.getItem('sd_datakey_' + idFromPath))
            : '';

    if (document.getElementById('secret-payload')) {
        (async () => {
            if (!storedKey) {
                document.getElementById('error').style.display = 'block';
                return;
            }
            const payload = JSON.parse(document.getElementById('secret-payload').textContent);
            try {
                // Layer-1 path uses a base64url fragment; Layer-2 path stored raw
                // bytes (base64 of the Uint8Array) recovered via atob.
                let plaintext;
                if (fragmentKey) {
                    plaintext = await decryptText(payload.encrypted_payload, payload.iv, storedKey);
                } else {
                    const bytes = new Uint8Array([...atob(storedKey)].map((c) => c.charCodeAt(0)));
                    plaintext = await decryptTextFromKeyBytes(payload.encrypted_payload, payload.iv, bytes);
                }
                document.getElementById('decrypted').textContent = plaintext;
            } catch (e) {
                document.getElementById('error').style.display = 'block';
            }
        })();
    }

    if (document.getElementById('file-urls')) {
        const files = JSON.parse(document.getElementById('file-urls').textContent);
        const keyBytes = storedKey ? base64UrlToBytes(storedKey) : null;

        document.querySelectorAll('#file-list .file-download').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const li = btn.closest('li');
                const id = li.getAttribute('data-id');
                const meta = files.find((f) => String(f.id) === String(id));
                const status = li.querySelector('.file-status');

                if (!keyBytes) {
                    status.textContent = ' Missing decryption key in URL fragment.';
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
                    const plain = await decryptFileBlob(blob, keyBytes);

                    // Reconstruct the original file and trigger a local download.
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
</script>
