@section('title', 'Your secrets')

<div class="max-w-5xl mx-auto px-4 py-8" x-data="{ qrId: null, createOpen: false }"
     x-init="$wire.on('secret-created', () => { createOpen = false; $wire.$refresh(); })">
    <style>[x-cloak] { display: none !important; }</style>
    {{-- Overview cards --}}
    <div class="mb-6 flex items-center justify-between gap-4">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Your Secrets</h1>
        <button
            type="button"
            @click="createOpen = true"
            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition duration-150 ease-out hover:bg-indigo-500 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Create new secret
        </button>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="text-sm text-gray-500 dark:text-gray-400">Active</div>
            <div class="text-3xl font-semibold text-gray-900 dark:text-gray-100">{{ $activeCount }}</div>
            <div class="text-xs text-gray-400">not expired &amp; views left</div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="text-sm text-gray-500 dark:text-gray-400">Expired</div>
            <div class="text-3xl font-semibold text-gray-900">{{ $expiredCount }}</div>
            <div class="text-xs text-gray-400">past expiration</div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="text-sm text-gray-500 dark:text-gray-400">Downloads</div>
            <div class="text-3xl font-semibold text-gray-900">{{ $downloadsCount }}</div>
            <div class="text-xs text-gray-400">file downloads</div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="text-sm text-gray-500 dark:text-gray-400">Views</div>
            <div class="text-3xl font-semibold text-gray-900">{{ $viewsCount }}</div>
            <div class="text-xs text-gray-400">secret views</div>
        </div>
    </div>

    {{-- Secret list --}}
    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="bg-gray-50 dark:bg-gray-800">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Title</th>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Type</th>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Created</th>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Expiration</th>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Remaining Views</th>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Status</th>
                    <th class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse ($secrets as $secret)
                    <tr wire:key="secret-{{ $secret->id }}" class="divide-y divide-gray-200 dark:divide-gray-700">
                        <td class="px-4 py-3 text-sm text-gray-900 dark:text-gray-100">
                            {{ $secret->title ?: '(untitled)' }}
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">
                            {{ $secret->files->isNotEmpty() ? 'File' : 'Text' }}
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">
                            {{ $secret->created_at->format('Y-m-d H:i') }}
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">
                            {{ $secret->expires_at ? $secret->expires_at->format('Y-m-d H:i') : '—' }}
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">
                            {{ $secret->max_views === null ? '∞' : max(0, $secret->max_views - $secret->current_views) }}
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium
                                @if($this->statusFor($secret) === 'Active') bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300
                                @elseif($this->statusFor($secret) === 'Expired') bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300
                                @else bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300 @endif">
                                {{ $this->statusFor($secret) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right text-sm">
                            <div class="inline-flex gap-2">
                                {{-- Copy Link: copies the share PATH. The #key fragment is
                                     client-held from creation time and cannot be reconstructed
                                     server-side (zero-knowledge). Tell recipients to append it. --}}
                                <button
                                    type="button"
                                    x-data="{ copied: false }"
                                    x-on:click="navigator.clipboard.writeText('{{ url('/s/'.$secret->id) }}').then(() => { copied = true; setTimeout(() => copied = false, 1500); })"
                                    class="inline-flex items-center gap-1 rounded border px-2 py-1 text-xs transition-colors duration-150"
                                    :class="copied
                                        ? 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-700/60 dark:bg-emerald-950/40 dark:text-emerald-300'
                                        : 'border-gray-300 text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700'"
                                    title="Copies /s/{{ $secret->id }} — append the #key from creation time"
                                >
                                    <svg x-show="!copied" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2"></rect><path d="M5 15V5a2 2 0 0 1 2-2h10"></path></svg>
                                    <svg x-show="copied" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 6 9 17l-5-5"></path></svg>
                                    <span x-text="copied ? 'Copied!' : 'Copy Link'"></span>
                                </button>

                                <button
                                    type="button"
                                    @click="qrId = '{{ $secret->id }}'"
                                    class="rounded border border-gray-300 px-2 py-1 text-xs text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
                                >QR</button>

                                <button
                                    type="button"
                                    wire:click="delete('{{ $secret->id }}')"
                                    wire:confirm="Delete this secret permanently?"
                                    class="rounded border border-red-300 px-2 py-1 text-xs text-red-700 hover:bg-red-50 dark:border-red-700/60 dark:text-red-400 dark:hover:bg-red-900/40"
                                >Delete</button>

                                {{-- MVP: Revoke == Delete (true revocation is future scope). --}}
                                <button
                                    type="button"
                                    wire:click="revoke('{{ $secret->id }}')"
                                    wire:confirm="Revoke (delete) this secret?"
                                    class="rounded border border-orange-300 px-2 py-1 text-xs text-orange-700 hover:bg-orange-50 dark:border-orange-700/60 dark:text-orange-400 dark:hover:bg-orange-900/40"
                                >Revoke</button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-6 text-center text-sm text-gray-400">
                            No secrets yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <p class="mt-4 text-xs text-gray-400">
        Note: the decryption key lives only in the URL <code>#fragment</code> on the recipient's
        device. Copy Link / QR carry the share <em>path</em>; append the <code>#key</code> you were
        given at creation time to make a complete link. Deleted secrets are purged and no longer listed.
    </p>

    {{-- QR modal (pure client-side Alpine; renders QR in-browser, no server roundtrip) --}}
    <div
        x-cloak
        x-show="qrId !== null"
        x-init="$watch('qrId', value => { if (value) $nextTick(() => window.SecretDropQR && window.SecretDropQR.render($refs.qrCanvas, window.location.origin + '/s/' + value)) })"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50"
        @click="qrId = null"
    >
        <div class="rounded-lg bg-white p-6 shadow-xl dark:bg-gray-800" @click.stop>
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Scan to share</h2>
                <button type="button" @click="qrId = null" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">✕</button>
            </div>
            <div class="flex justify-center">
                <canvas x-ref="qrCanvas"></canvas>
            </div>
            <p class="mt-3 text-xs text-gray-400">
                This QR encodes <code>/s/<span x-text="qrId"></span></code>. To make it decryptable, append the
                <code>#key</code> fragment you hold before sharing (your choice — the server never stores it).
            </p>
        </div>
    </div>

    {{-- Create-secret modal: opens the existing create flow inside a modal --}}
    <div
        x-cloak
        x-show="createOpen"
        x-init="$watch('createOpen', value => { if (value) $nextTick(() => {}) })"
        @keydown.escape.window="createOpen = false"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50"
        @click="createOpen = false"
    >
        <div class="w-full max-w-5xl max-h-[90vh] overflow-auto rounded-2xl bg-white shadow-2xl dark:bg-slate-900" @click.stop>
            <div class="mb-2 flex items-center justify-between px-6 pt-5">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">New secret</h2>
                <button type="button" @click="createOpen = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">✕</button>
            </div>
            <livewire:create-secret />
        </div>
    </div>
</div>
