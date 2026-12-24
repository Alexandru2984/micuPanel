<x-guest-layout title="Reset password">
    <h1 class="mb-2 text-2xl">Reset your password</h1>
    <p class="mb-6 text-ink-3">We will email you a link to choose a new one.</p>
    @if (session('status'))<p role="status" class="mb-5 rounded-lg bg-good-soft px-4 py-3 text-sm text-good">{{ session('status') }}</p>@endif
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <x-field name="email" label="Email" type="email" required autofocus autocomplete="username" />
        <button class="btn btn-primary w-full">Send the link</button>
    </form>
    <p class="mt-5 text-center text-sm"><a href="{{ route('login') }}" class="text-ink-3 hover:text-ink hover:underline">Back to sign in</a></p>
</x-guest-layout>
