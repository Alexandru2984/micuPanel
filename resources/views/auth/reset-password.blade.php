<x-guest-layout title="Choose a new password">
    <h1 class="mb-6 text-2xl">Choose a new password</h1>
    <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-field name="email" label="Email" type="email" :value="$request->email" required autocomplete="username" />
        <x-field name="password" label="New password" type="password" hint="At least 12 characters." required minlength="12" autofocus autocomplete="new-password" />
        <x-field name="password_confirmation" label="Repeat the new password" type="password" required autocomplete="new-password" />
        <button class="btn btn-primary w-full">Save password</button>
    </form>
</x-guest-layout>
