<x-guest-layout title="Verify your email">
    <h1 class="mb-2 text-2xl">Verify your email</h1>
    <p class="mb-6 text-ink-3">Open the link we sent you. If it did not arrive, we can send another one.</p>
    @if (session('status') === 'verification-link-sent')<p role="status" class="mb-5 rounded-lg bg-good-soft px-4 py-3 text-sm text-good">A new link is on its way.</p>@endif
    <form method="POST" action="{{ route('verification.send') }}">@csrf<button class="btn btn-primary w-full">Send another link</button></form>
    <form method="POST" action="{{ route('logout') }}" class="mt-3">@csrf<button class="btn btn-quiet w-full">Sign out</button></form>
</x-guest-layout>
