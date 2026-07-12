@section('title', 'API keys')

<div class="max-w-5xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold text-gray-900 mb-6 dark:text-gray-100">API Keys</h1>

    <p class="mb-6 text-sm text-gray-500 dark:text-gray-400">
        Create scoped keys to use the public REST API. The plaintext key is shown
        <strong>only once</strong> at creation — copy it immediately. The server stores
        only a hash of the key, never the key itself.
    </p>

    {{-- Newly created plaintext key (shown exactly once) --}}
    @if ($plaintextKey)
        <div class="mb-6 rounded-lg border border-green-300 bg-green-50 p-4 dark:border-green-800/60 dark:bg-green-950/40">
            <div class="mb-1 text-sm font-medium text-green-800 dark:text-green-300">
                Copy your new API key now — it will not be shown again.
            </div>
            <code class="block break-all rounded bg-white px-3 py-2 text-sm text-gray-800 dark:bg-gray-700 dark:text-gray-200">{{ $plaintextKey }}</code>
        </div>
    @endif

    {{-- Create form --}}
    <form wire:submit="create" class="mb-8 rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="flex flex-col gap-4 md:flex-row md:items-end">
            <div class="flex-1">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300" for="newKeyName">Key name</label>
                <input
                    id="newKeyName"
                    type="text"
                    wire:model="newKeyName"
                    placeholder="e.g. CI deploy key"
                    class="mt-1 w-full rounded border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                />
                @error('newKeyName') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <div class="flex-1">
                <span class="block text-sm font-medium text-gray-700 dark:text-gray-300">Scopes</span>
                <div class="mt-2 flex flex-wrap gap-3">
                    @foreach (['secrets:create', 'secrets:read', 'secrets:delete'] as $scope)
                        <label class="inline-flex items-center gap-1 text-sm text-gray-700 dark:text-gray-300">
                            <input type="checkbox" wire:model="newKeyScopes" value="{{ $scope }}"
                                class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                            {{ $scope }}
                        </label>
                    @endforeach
                </div>
                @error('newKeyScopes') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <button type="submit"
                class="rounded bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                Create key
            </button>
        </div>
    </form>

    {{-- Key list --}}
    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="bg-gray-50 dark:bg-gray-800">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Name</th>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Masked key</th>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Scopes</th>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Last used</th>
                    <th class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse ($keys as $key)
                    <tr wire:key="apikey-{{ $key->id }}">
                        <td class="px-4 py-3 text-sm text-gray-900 dark:text-gray-100">{{ $key->name }}</td>
                        <td class="px-4 py-3 font-mono text-sm text-gray-500 dark:text-gray-400">{{ $key->masked_key }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">{{ implode(', ', (array) $key->scopes) }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">
                            {{ $key->last_used_at ? $key->last_used_at->format('Y-m-d H:i') : 'never' }}
                        </td>
                        <td class="px-4 py-3 text-right text-sm">
                            <button
                                type="button"
                                wire:click="revoke('{{ $key->id }}')"
                                wire:confirm="Revoke (delete) this API key?"
                                class="rounded border border-red-300 px-2 py-1 text-xs text-red-700 hover:bg-red-50 dark:border-red-700/60 dark:text-red-400 dark:hover:bg-red-900/40"
                            >Revoke</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-sm text-gray-400">
                            No API keys yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
