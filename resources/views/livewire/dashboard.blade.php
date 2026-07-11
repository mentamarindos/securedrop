<div class="max-w-5xl mx-auto px-4 py-8">
    {{-- Overview cards --}}
    <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100 mb-6">Your Secrets</h1>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="text-sm text-gray-500 dark:text-gray-400">Active</div>
            <div class="text-3xl font-semibold text-gray-900 dark:text-gray-100">{{ $activeCount }}</div>
            <div class="text-xs text-gray-400">not expired &amp; views left</div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="text-sm text-gray-500 dark:text-gray-400">Expired</div>
            <div class="text-3xl font-semibold text-gray-900 dark:text-gray-100">{{ $expiredCount }}</div>
            <div class="text-xs text-gray-400">past expiration</div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="text-sm text-gray-500 dark:text-gray-400">Downloads</div>
            <div class="text-3xl font-semibold text-gray-900 dark:text-gray-100">{{ $downloadsCount }}</div>
            <div class="text-xs text-gray-400">file downloads</div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="text-sm text-gray-500 dark:text-gray-400">Views</div>
            <div class="text-3xl font-semibold text-gray-900 dark:text-gray-100">{{ $viewsCount }}</div>
            <div class="text-xs text-gray-400">secret views</div>
        </div>
    </div>

    {{-- Secret list --}}
    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500">Title</th>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500">Type</th>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500">Created</th>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500">Expiration</th>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500">Remaining Views</th>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500">Status</th>
                    <th class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wide text-gray-500">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse ($secrets as $secret)
                    <tr wire:key="secret-{{ $secret->id }}">
                        <td class="px-4 py-3 text-sm text-gray-900 dark:text-gray-100">
                            {{ $secret->title ?: '(untitled)' }}
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-500">
                            {{ $secret->files->isNotEmpty() ? 'File' : 'Text' }}
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-500">
                            {{ $secret->created_at->format('Y-m-d H:i') }}
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-500">
                            {{ $secret->expires_at ? $secret->expires_at->format('Y-m-d H:i') : '—' }}
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-500">
                            {{ $secret->max_views === null ? '∞' : max(0, $secret->max_views - $secret->current_views) }}
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium
                                @if($this->statusFor($secret) === 'Active') bg-green-100 text-green-800
                                @elseif($this->statusFor($secret) === 'Expired') bg-red-100 text-red-800
                                @else bg-yellow-100 text-yellow-800 @endif">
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
                                    class="rounded border border-gray-300 px-2 py-1 text-xs text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700"
                                    title="Copies /s/{{ $secret->id }} — append the #key from creation time"
                                >Copy Link</button>

                                <button
                                    type="button"
                                    wire:click="showQr('{{ $secret->id }}')"
                                    class="rounded border border-gray-300 px-2 py-1 text-xs text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700"
                                >QR</button>

                                <button
                                    type="button"
                                    wire:click="delete('{{ $secret->id }}')"
                                    wire:confirm="Delete this secret permanently?"
                                    class="rounded border border-red-300 px-2 py-1 text-xs text-red-700 hover:bg-red-50 dark:border-red-600 dark:text-red-300 dark:hover:bg-red-900/30"
                                >Delete</button>

                                {{-- MVP: Revoke == Delete (true revocation is future scope). --}}
                                <button
                                    type="button"
                                    wire:click="revoke('{{ $secret->id }}')"
                                    wire:confirm="Revoke (delete) this secret?"
                                    class="rounded border border-orange-300 px-2 py-1 text-xs text-orange-700 hover:bg-orange-50 dark:border-orange-600 dark:text-orange-300 dark:hover:bg-orange-900/30"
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

    {{-- QR modal --}}
    @if ($qrSecretId !== null)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50" wire:click="closeQr">
            <div class="rounded-lg bg-white p-6 shadow-xl dark:bg-gray-800" wire:click.stop>
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Scan to share</h2>
                    <button type="button" wire:click="closeQr" class="text-gray-400 hover:text-gray-600">✕</button>
                </div>
                <div class="flex justify-center">
                    {!! $qrSvg !!}
                </div>
                <p class="mt-3 text-xs text-gray-400">
                    This QR encodes <code>/s/{{ $qrSecretId }}</code>. To make it decryptable, append the
                    <code>#key</code> fragment you hold before sharing (your choice — the server never stores it).
                </p>
            </div>
        </div>
    @endif
</div>
