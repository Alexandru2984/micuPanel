<x-guest-layout :title="$title">
    <p class="font-mono text-sm text-ink-3">{{ $code }}</p>
    <h1 class="mt-1 mb-2 text-2xl">{{ $title }}</h1>
    <p class="mb-6 text-ink-2">{{ $message }}</p>
    <a href="{{ url($link ?? '/') }}" class="btn">{{ $action ?? 'Go to the start page' }}</a>
</x-guest-layout>
