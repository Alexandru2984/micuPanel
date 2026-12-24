<x-guest-layout title="Two-factor check">
    <h1 class="mb-2 text-2xl">Enter your code</h1>
    <p class="mb-6 text-ink-3">Open your authenticator app and type the six digits it shows.</p>
    <form method="POST" action="{{ route('two-factor.challenge') }}" class="space-y-5">
        @csrf
        <x-field name="code" label="Code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" autofocus class="font-mono text-lg tracking-widest" />
        <button class="btn btn-primary w-full">Continue</button>
    </form>
    <details class="mt-6 text-sm" @error('recovery_code') open @enderror>
        <summary class="py-2 text-ink-3 hover:text-ink">Use a recovery code instead</summary>
        <form method="POST" action="{{ route('two-factor.challenge') }}" class="mt-3 space-y-4">
            @csrf
            <x-field name="recovery_code" label="Recovery code" autocomplete="off" maxlength="40" required class="font-mono" />
            <button class="btn w-full">Continue</button>
        </form>
    </details>
</x-guest-layout>
