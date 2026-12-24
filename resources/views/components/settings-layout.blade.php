@props(['title'])

<x-app-layout :title="$title">
    <x-page-header title="Settings" />
    <div class="grid items-start gap-6 lg:grid-cols-[12rem_minmax(0,1fr)] lg:gap-10">
        <nav aria-label="Settings" class="-mx-4 flex gap-1 overflow-x-auto px-4 lg:mx-0 lg:flex-col lg:px-0">
            @foreach ([['profile.edit', 'Profile', 'user'], ['settings.security', 'Security', 'shield'], ['settings.tokens', 'API tokens', 'key'], ['settings.data', 'Data', 'database']] as [$route, $label, $icon])
                <a href="{{ route($route) }}" class="nav-item whitespace-nowrap" @if (request()->routeIs($route)) aria-current="page" @endif><x-icon :name="$icon" />{{ $label }}</a>
            @endforeach
        </nav>
        <div class="max-w-2xl min-w-0 space-y-6">{{ $slot }}</div>
    </div>
</x-app-layout>
