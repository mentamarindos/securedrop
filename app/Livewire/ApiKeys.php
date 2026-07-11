<?php

namespace App\Livewire;

use App\Models\ApiKey;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * API key management (spec: public-api / design: Public API & Keys).
 *
 * Lists the authenticated user's keys (masked — the raw key is never shown
 * again), creates new keys (a plaintext key is generated once via CSPRNG and
 * returned ONCE in the response for the user to copy), and revokes (deletes) a
 * key. Only `key_hash` (+ a non-reversible `masked_key` hint) is persisted; the
 * plaintext is shown exactly once and then discarded.
 */
#[Layout('layouts.app')]
class ApiKeys extends Component
{
    /** Newly generated plaintext key, surfaced exactly once after creation. */
    public ?string $plaintextKey = null;

    public ?string $newKeyName = null;

    /** Scopes selected for a freshly minted key. */
    public array $newKeyScopes = ['secrets:create', 'secrets:read', 'secrets:delete'];

    /** Supported scope set (used to validate user input). */
    private const ALLOWED_SCOPES = ['secrets:create', 'secrets:read', 'secrets:delete'];

    /**
     * The owner's keys, newest first. The raw key is never loaded — only the
     * non-reversible `masked_key` hint plus name/scopes/last_used_at.
     */
    public function getKeysProperty()
    {
        return Auth::user()
            ->apiKeys()
            ->latest()
            ->get(['id', 'name', 'masked_key', 'scopes', 'last_used_at', 'created_at']);
    }

    public function create(): void
    {
        $this->validate([
            'newKeyName' => ['required', 'string', 'max:255'],
            'newKeyScopes' => ['required', 'array', 'min:1'],
        ]);

        // Keep only recognised scopes; reject the whole request if none remain.
        $scopes = collect($this->newKeyScopes)
            ->filter(fn ($s) => in_array($s, self::ALLOWED_SCOPES, true))
            ->values()
            ->all();

        if (empty($scopes)) {
            $this->addError('newKeyScopes', 'Select at least one valid scope.');
            return;
        }

        // Generate the raw key and store ONLY its hash + a display mask.
        $plaintext = ApiKey::generatePlaintextKey();

        $key = Auth::user()->apiKeys()->create([
            'name' => $this->newKeyName,
            'key_hash' => hash('sha256', $plaintext),
            'masked_key' => ApiKey::maskFor($plaintext),
            'scopes' => $scopes,
            'last_used_at' => null,
        ]);

        // Hand the RAW key back exactly once (it is never persisted). The user
        // must copy it now; the form is reset so it is not echoed again.
        $this->plaintextKey = $plaintext;
        $this->newKeyName = null;
        $this->newKeyScopes = ['secrets:create', 'secrets:read', 'secrets:delete'];

        session()->flash('api_key_created', $key->getKey());
    }

    public function revoke(string $id): void
    {
        Auth::user()->apiKeys()->findOrFail($id)->delete();
    }

    public function render(): View
    {
        return view('livewire.api-keys', [
            'keys' => $this->keys,
        ]);
    }
}
