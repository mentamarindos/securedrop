@extends('layouts.app')

@section('title', 'Unlock secret')

@section('content')
    <div class="dark:text-gray-100">
        <h1>This secret is password protected</h1>

        {{-- Slice 5: the browser proves password knowledge with a one-way gate
             verifier (SHA-256 of the PBKDF2-derived key) computed from the
             password + the public salt. The raw password is NEVER sent. On
             success the server returns the wrapping blob; the browser unwraps
             the dataKey locally and stashes it for the show page (no fragment). --}}
        <form id="unlock-form">
            <label>
                Password
                <input type="password" id="unlock-password" required>
            </label>
            <p id="unlock-error" class="error" style="display:none"></p>
            <button type="submit">Unlock</button>
        </form>
    </div>
@endsection

<script>
    // Crypto module is bundled into app.js and exposed on `window` (see
    // resources/js/app.js). Top-level `import` is illegal inside a Livewire script block.
    const { deriveGateVerifier, unwrapDataKey } = window.SecretDropCrypto;

    const secretId = @json($secret->getKey());
    const salt = @json($secret->salt); // public salt; safe to expose pre-unlock

    const errEl = document.getElementById('unlock-error');

    document.getElementById('unlock-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        errEl.style.display = 'none';

        const password = document.getElementById('unlock-password').value;
        if (!password) return;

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
            errEl.textContent = 'Incorrect password.';
        } else if (res.status === 429) {
            errEl.textContent = 'Too many attempts. Please wait and try again.';
        } else {
            errEl.textContent = 'Unlock failed.';
        }
        errEl.style.display = 'block';
    });
</script>
