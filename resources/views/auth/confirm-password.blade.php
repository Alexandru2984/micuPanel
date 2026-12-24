<x-guest-layout title="Confirm your password">
    <h1 class="mb-2 text-2xl">Confirm it’s you</h1>
    <p class="mb-6 text-ink-3">Security settings and API tokens need your password once more.</p>
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf
        <x-field name="password" label="Password" type="password" required autofocus autocomplete="current-password" />
        <button class="btn btn-primary w-full">Continue</button>
    </form>
    <p class="mt-5 text-center text-sm"><a href="{{ route('dashboard') }}" class="text-ink-3 hover:text-ink hover:underline">Back to the dashboard</a></p>
</x-guest-layout>
