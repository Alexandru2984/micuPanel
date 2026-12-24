<x-settings-layout title="API tokens">
    @if (session('plain_token'))
        <section class="rounded-xl bg-good-soft p-5" x-data="copy" role="status">
            <h2 class="section-title mb-1">Your new token</h2>
            <p class="mb-3 text-sm text-ink-2">Copy it now. It will not be shown again.</p>
            <div class="flex flex-wrap gap-2"><code x-ref="source" class="min-w-0 flex-1 rounded-lg border border-line bg-surface px-3 py-2 font-mono text-sm [overflow-wrap:anywhere]">{{ session('plain_token') }}</code><button type="button" class="btn" x-on:click="copy()"><x-icon name="copy" size="16" /><span x-show="!copied">Copy</span><span x-show="copied" x-cloak>Copied</span></button></div>
        </section>
    @endif

    <section class="card p-5 sm:p-6">
        <h2 class="section-title mb-1">New token</h2>
        <p class="mb-4 text-sm text-ink-3">For scripts and deployment jobs. Give each one its own token, so you can revoke it alone.</p>
        <form method="POST" action="{{ route('settings.tokens.store') }}" class="space-y-5">
            @csrf
            <x-field name="name" label="Name" placeholder="GitHub Actions" required maxlength="100" />
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field name="access" label="Access" type="select" :options="['read' => 'Read only', 'write' => 'Read and write']" value="read" />
                <x-field name="days" label="Expires after" type="select" :options="$lifetimes" suffix=" days" value="90" />
            </div>
            <button class="btn btn-primary">Create token</button>
        </form>
    </section>

    <section class="card">
        <h2 class="section-title p-5 sm:px-6">Active tokens</h2>
        @forelse ($tokens as $token)
            <div class="flex items-center gap-3 border-t border-line px-5 py-3 text-sm sm:px-6">
                <div class="min-w-0 flex-1">
                    <p class="flex flex-wrap items-center gap-2 font-medium [overflow-wrap:anywhere]">{{ $token->name }} <span class="badge bg-sunken text-ink-2">{{ $token->can('write') ? 'Read and write' : 'Read only' }}</span></p>
                    <p class="text-ink-3">{{ $token->last_used_at ? 'Used '.$token->last_used_at->diffForHumans() : 'Never used' }}, {{ $token->expires_at ? ($token->expires_at->isPast() ? 'expired' : 'expires '.$token->expires_at->format('j M Y')) : 'never expires' }}</p>
                </div>
                <form method="POST" action="{{ route('settings.tokens.destroy', $token->id) }}" data-confirm="Revoke {{ $token->name }}? Anything using it stops working.">@csrf @method('DELETE')<button class="btn btn-quiet text-bad">Revoke</button></form>
            </div>
        @empty
            <p class="border-t border-line px-5 py-4 text-sm text-ink-3 sm:px-6">No tokens yet.</p>
        @endforelse
    </section>
</x-settings-layout>
