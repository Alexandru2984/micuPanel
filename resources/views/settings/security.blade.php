<x-settings-layout title="Security">
    <section class="card p-5 sm:p-6" id="two-factor">
        <div class="mb-1 flex flex-wrap items-center gap-3"><h2 class="section-title">Two-factor authentication</h2>@if ($user->hasTwoFactorEnabled())<span class="badge bg-good-soft text-good"><x-icon name="check" size="12" />On</span>@endif</div>

        @if (session('recovery_codes'))
            <div class="my-4 rounded-lg bg-warn-soft p-4" x-data="copy">
                <p class="mb-3 text-sm text-warn">Save these recovery codes somewhere safe. Each works once if you lose your phone, and they will not be shown again.</p>
                <pre tabindex="0" x-ref="source" class="code-block grid">{{ implode("\n", session('recovery_codes')) }}</pre>
                <button type="button" class="btn mt-3" x-on:click="copy()"><x-icon name="copy" size="16" /><span x-show="!copied">Copy codes</span><span x-show="copied" x-cloak>Copied</span></button>
            </div>
        @endif

        @if ($user->hasTwoFactorEnabled())
            <p class="mb-4 text-sm text-ink-3">Signing in needs a code from your authenticator app. {{ count($user->two_factor_recovery_codes ?? []) }} recovery codes left.</p>
            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ route('settings.two-factor.recovery-codes') }}" data-confirm="Replace the current recovery codes? The old ones stop working.">@csrf<button class="btn">New recovery codes</button></form>
                <form method="POST" action="{{ route('settings.two-factor.destroy') }}" data-confirm="Turn off two-factor authentication?">@csrf @method('DELETE')<button class="btn btn-quiet text-bad">Turn off</button></form>
            </div>
        @elseif ($user->two_factor_secret)
            <p class="mb-4 text-sm text-ink-3">Scan this with an authenticator app, then enter the code it shows.</p>
            <div class="flex flex-col gap-6 sm:flex-row">
                <img src="{{ app(App\Services\TwoFactor::class)->qrCode($user) }}" alt="QR code for your authenticator app" width="180" height="180" class="size-45 shrink-0 rounded-lg border border-line bg-white p-1">
                <div class="min-w-0 flex-1 space-y-4">
                    <div class="text-sm"><p class="text-ink-3">Or type this key:</p><p class="font-mono [overflow-wrap:anywhere]">{{ trim(chunk_split($user->two_factor_secret, 4, ' ')) }}</p></div>
                    <form method="POST" action="{{ route('settings.two-factor.confirm') }}" class="space-y-4">@csrf
                        <x-field name="code" label="Code from the app" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required class="font-mono" />
                        <button class="btn btn-primary">Turn on</button>
                    </form>
                    <form method="POST" action="{{ route('settings.two-factor.destroy') }}">@csrf @method('DELETE')<button class="btn btn-quiet">Cancel setup</button></form>
                </div>
            </div>
        @else
            <p class="mb-4 text-sm text-ink-3">Ask for a code from your phone after the password. Worth turning on: this panel describes your whole server.</p>
            <form method="POST" action="{{ route('settings.two-factor.store') }}">@csrf<button class="btn btn-primary">Set up two-factor</button></form>
        @endif
    </section>

    <section class="card p-5 sm:p-6">
        <h2 class="section-title mb-4">Password</h2>
        <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
            @csrf @method('PUT')
            <input type="hidden" name="username" value="{{ $user->email }}" autocomplete="username">
            <x-field name="current_password" label="Current password" type="password" bag="updatePassword" prefix="password-" required autocomplete="current-password" />
            <x-field name="password" label="New password" type="password" bag="updatePassword" prefix="password-" hint="At least 12 characters. Other devices are signed out." required minlength="12" autocomplete="new-password" />
            <x-field name="password_confirmation" label="Repeat the new password" type="password" bag="updatePassword" prefix="password-" required autocomplete="new-password" />
            <button class="btn btn-primary">Change password</button>
        </form>
        @if (session('status') === 'password-updated')<p role="status" class="mt-4 flex items-center gap-2 text-sm text-good"><x-icon name="check" size="16" />Password changed.</p>@endif
    </section>

    @if ($sessions->isNotEmpty())
        <section class="card">
            <div class="flex flex-wrap items-center justify-between gap-3 p-5 sm:px-6">
                <h2 class="section-title">Signed-in devices</h2>
                @if ($sessions->count() > 1)<form method="POST" action="{{ route('settings.sessions.destroy-others') }}" data-confirm="Sign out every other device?">@csrf @method('DELETE')<button class="btn">Sign out all others</button></form>@endif
            </div>
            <ul class="divide-y divide-line border-t border-line">
                @foreach ($sessions as $session)
                    <li class="flex items-center gap-3 px-5 py-3 text-sm sm:px-6">
                        <div class="min-w-0 flex-1"><p class="font-medium">{{ $session['device'] }}</p><p class="text-ink-3">{{ $session['ip'] }}, {{ $session['current'] ? 'this device' : 'active '.$session['last_active']->diffForHumans() }}</p></div>
                        @unless ($session['current'])<form method="POST" action="{{ route('settings.sessions.destroy', $session['key']) }}">@csrf @method('DELETE')<button class="btn btn-quiet">Sign out</button></form>@endunless
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-settings-layout>
