<?php

namespace App\Livewire;

use App\Models\Secret;
use App\Services\AuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Secret creation form (spec: secret-management / client-crypto).
 *
 * The browser encrypts the plaintext locally via Web Crypto (see
 * resources/js/secretdrop/crypto.js). For Layer-1 (no password) it POSTs ONLY
 * { ciphertext, iv } and keeps the dataKey in the URL fragment (#dataKey). For
 * Layer-2 (password set) it POSTs { ciphertext, iv, wrapped_key, wrap_iv, salt,
 * password_hash } — the password-derived wrapping blob plus a one-way gate
 * verifier. The server NEVER receives the plaintext, the password, or the
 * dataKey. On success we dispatch a `secret-created` browser event carrying
 * only `{ id }`; for Layer-1 the client appends the fragment key, for Layer-2
 * there is no fragment (the recipient must unlock to recover the dataKey).
 *
 * Slice 5 implements the REAL two-layer model: the client does all crypto; the
 * server stores the wrapped_key/wrap_iv/salt (real encryption material) and a
 * password_hash gate verifier. No password ever crosses the wire.
 */
#[Layout('layouts.app')]
class CreateSecret extends Component
{
    public ?string $title = null;

    /** Ciphertext (base64) — populated client-side before save(). */
    public ?string $ciphertext = null;

    /** Initialization vector (base64) — populated client-side before save(). */
    public ?string $iv = null;

    // ---- Layer-2 password wrapping (Slice 5) -------------------------------
    // All four are populated client-side by encryptTextWithPassword() and sent
    // in lieu of a raw password. They are NEVER logged and the dataKey/password
    // are not among them (see PasswordCryptoTest test 'e').
    /** AES-256-GCM( dataKey, key2 ) blob — base64. */
    public ?string $wrapped_key = null;

    /** IV for the wrapped_key blob — base64. */
    public ?string $wrap_iv = null;

    /** PBKDF2 salt — base64 (client-generated). */
    public ?string $salt = null;

    /** One-way gate verifier SHA-256(PBKDF2(password, salt)) — base64. NOT raw. */
    public ?string $password_hash = null;

    public string $expiration = '24h';

    /** '1' | '3' | '5' | '10' | 'unlimited' */
    public string $maxViews = 'unlimited';

    public bool $burnAfterRead = false;

    public bool $burnAfterDownload = false;

    /** Set after a successful create so the view can render the share URL. */
    public ?string $createdId = null;

    protected function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'ciphertext' => ['required', 'string'],
            'iv' => ['required', 'string'],
            // Layer-2 fields are a group: present together or all absent.
            'wrapped_key' => ['nullable', 'string'],
            'wrap_iv' => ['nullable', 'string'],
            'salt' => ['nullable', 'string'],
            'password_hash' => ['nullable', 'string'],
            'expiration' => ['required', Rule::in(['10min', '1h', '24h', '7d', '30d', 'custom'])],
            'maxViews' => ['required', Rule::in(['1', '3', '5', '10', 'unlimited'])],
            'burnAfterRead' => ['boolean'],
            'burnAfterDownload' => ['boolean'],
        ];
    }

    /**
     * Persist the vault row. For Layer-1 the ciphertext + iv are set by the
     * client crypto glue; for Layer-2 the wrapping blob (wrapped_key/wrap_iv/
     * salt) + gate verifier (password_hash) are also set client-side. The
     * server never receives the plaintext, the password, or the dataKey.
     */
    public function save(): void
    {
        $this->validate();

        // If any Layer-2 field is present, all four must be (consistent blob).
        $l2 = collect([$this->wrapped_key, $this->wrap_iv, $this->salt, $this->password_hash]);
        if ($l2->contains(fn ($v) => $v !== null && $v !== '')) {
            $this->validate([
                'wrapped_key' => ['required', 'string'],
                'wrap_iv' => ['required', 'string'],
                'salt' => ['required', 'string'],
                'password_hash' => ['required', 'string'],
            ]);
        }

        $expiresAt = $this->resolveExpiresAt();
        $maxViews = $this->maxViews === 'unlimited' ? null : (int) $this->maxViews;

        $isPasswordProtected = $this->wrapped_key !== null && $this->wrapped_key !== '';

        // Run the two inserts inside one transaction. This cuts the commit
        // overhead and DB round trips roughly in half, which is especially
        // noticeable on slower filesystems or containerized databases.
        $secret = DB::transaction(function () use ($expiresAt, $maxViews, $isPasswordProtected) {
            $created = Secret::create([
                'owner_id' => auth()->id(),
                'title' => $this->title ?: null,
                'encrypted_payload' => $this->ciphertext,
                'iv' => $this->iv,
                'expires_at' => $expiresAt,
                'max_views' => $maxViews,
                'current_views' => 0,
                'password_hash' => $isPasswordProtected ? $this->password_hash : null,
                'wrapped_key' => $isPasswordProtected ? $this->wrapped_key : null,
                'wrap_iv' => $isPasswordProtected ? $this->wrap_iv : null,
                'salt' => $isPasswordProtected ? $this->salt : null,
                'burn_after_read' => $this->burnAfterRead,
                'burn_after_download' => $this->burnAfterDownload,
            ]);

            // Audit the creation inside the same transaction. Never logs the
            // payload, the fragment, the password, or the dataKey.
            AuditLog::record('created', $created, request(), auth()->id());

            return $created;
        });

        $this->createdId = $secret->getKey();

        // Hand the id back to the client. For Layer-1 the client appends the
        // #dataKey fragment (which the server never sees). For Layer-2 there is
        // no fragment; the recipient unlocks to recover the dataKey client-side.
        $this->dispatch('secret-created', id: $secret->getKey());

        $this->reset([
            'title', 'ciphertext', 'iv',
            'wrapped_key', 'wrap_iv', 'salt', 'password_hash',
            'burnAfterRead', 'burnAfterDownload',
        ]);
        $this->expiration = '24h';
        $this->maxViews = 'unlimited';
    }

    private function resolveExpiresAt(): ?string
    {
        if ($this->expiration === 'custom') {
            // Custom expiration is refined in later slices; default to 30d
            // when no explicit datetime is supplied yet.
            return now()->addDays(30);
        }

        $map = [
            '10min' => now()->addMinutes(10),
            '1h' => now()->addHour(),
            '24h' => now()->addDay(),
            '7d' => now()->addWeek(),
            '30d' => now()->addDays(30),
        ];

        return $map[$this->expiration] ?? now()->addDay();
    }

    public function render()
    {
        return view('livewire.create-secret');
    }
}
