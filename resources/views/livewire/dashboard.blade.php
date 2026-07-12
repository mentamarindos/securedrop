@section('title', 'Your secrets')

<div class="max-w-5xl mx-auto px-4 py-8" x-data="{ qrId: null }">
    <style>[x-cloak] { display: none !important; }</style>
    {{-- Overview cards --}}
    <h1 class="text-2xl font-bold text-gray-900 mb-6 dark:text-gray-100">Your Secrets</h1>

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
                                    x-data="{}"
                                    x-on:click="navigator.clipboard.writeText('{{ url('/s/'.$secret->id) }}')"
                                    class="rounded border border-gray-300 px-2 py-1 text-xs text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
                                    title="Copies /s/{{ $secret->id }} — append the #key from creation time"
                                >Copy Link</button>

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
</div>
