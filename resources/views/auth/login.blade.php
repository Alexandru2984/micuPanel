<x-guest-layout title="Sign in">
    <h1 class="mb-6 text-2xl">Sign in</h1>
    @if (session('status'))<p role="status" class="mb-5 rounded-lg bg-good-soft px-4 py-3 text-sm text-good">{{ session('status') }}</p>@endif
    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <x-field name="email" label="Email" type="email" required autofocus autocomplete="username" />
        <x-field name="password" label="Password" type="password" required autocomplete="current-password" />
        <label class="flex min-h-10 items-center gap-3 text-sm"><input type="checkbox" name="remember" class="checkbox">Keep me signed in on this device</label>
        <button class="btn btn-primary w-full">Sign in</button>
    </form>
    <p class="mt-5 text-center text-sm"><a href="{{ route('password.request') }}" class="text-ink-3 hover:text-ink hover:underline">Forgot your password?</a></p>
</x-guest-layout>
