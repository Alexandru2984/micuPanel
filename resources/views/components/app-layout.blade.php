@props(['title' => null])
@php
    $nav = [
        ['dashboard', 'Dashboard', 'dashboard', 'dashboard', 'd'],
        ['projects.index', 'Projects', 'projects', 'projects.*', 'p'],
        ['monitoring', 'Monitoring', 'monitoring', 'monitoring', 'm'],
        ['notes.index', 'Notes', 'notes', 'notes.*', 'o'],
        ['activity', 'Activity', 'history', 'activity', 'a'],
        ['profile.edit', 'Settings', 'settings', ['profile.*', 'settings.*'], 's'],
        ['docs', 'Docs', 'book', 'docs', 'h'],
    ];
    $pages = collect($nav)->map(fn ($item) => ['type' => 'Page', 'label' => $item[1], 'hint' => null, 'url' => route($item[0], [], false)])
        ->push(['type' => 'Action', 'label' => 'New project', 'hint' => null, 'url' => route('projects.create', [], false)])
        ->push(['type' => 'Page', 'label' => 'Security settings', 'hint' => null, 'url' => route('settings.security', [], false)])
        ->push(['type' => 'Page', 'label' => 'API tokens', 'hint' => null, 'url' => route('settings.tokens', [], false)])
        ->push(['type' => 'Page', 'label' => 'Import and export', 'hint' => null, 'url' => route('settings.data', [], false)])
        ->push(['type' => 'Page', 'label' => 'Public status page', 'hint' => null, 'url' => route('status', [], false)]);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-head :title="$title" />
</head>
<body>
    <a href="#content" class="btn btn-primary fixed top-2 left-2 z-50 -translate-y-20 focus:translate-y-0">Skip to content</a>

    <div class="lg:grid lg:min-h-dvh lg:grid-cols-[15rem_minmax(0,1fr)]">
        <aside class="sticky top-0 hidden h-dvh flex-col border-r border-line bg-surface lg:flex">
            <a href="{{ route('dashboard') }}" class="flex h-16 items-center gap-2.5 px-5 font-semibold"><x-application-logo class="size-7" />{{ config('app.name') }}</a>
            <div class="px-3 pb-3">
                <button type="button" data-dialog-open="palette" class="input flex items-center gap-2 text-ink-3 hover:border-ink-3">
                    <x-icon name="search" size="16" /><span class="flex-1 text-left">Search</span><kbd class="kbd">Ctrl K</kbd>
                </button>
            </div>
            <nav aria-label="Main" class="flex-1 space-y-1 overflow-y-auto px-3">
                @foreach ($nav as [$route, $label, $icon, $pattern, $key])
                    <a href="{{ route($route) }}" class="nav-item" data-go="{{ $key }}" @if (request()->routeIs($pattern)) aria-current="page" @endif><x-icon :name="$icon" />{{ $label }}</a>
                @endforeach
            </nav>
            <div class="flex items-center gap-1 border-t border-line p-3">
                <div class="min-w-0 flex-1 px-2 text-sm">
                    <span class="block truncate font-medium">{{ auth()->user()->name }}</span>
                    <span class="block truncate text-xs text-ink-3">{{ auth()->user()->email }}</span>
                </div>
                <x-theme-switch />
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-icon" aria-label="Sign out" title="Sign out"><x-icon name="logout" /></button></form>
            </div>
        </aside>

        <div class="min-w-0">
            <header class="sticky top-0 z-30 flex h-14 items-center gap-1 border-b border-line bg-surface px-3 lg:hidden">
                <a href="{{ route('dashboard') }}" class="flex flex-1 items-center gap-2.5 px-1 font-semibold"><x-application-logo class="size-7" />{{ config('app.name') }}</a>
                <button type="button" data-dialog-open="palette" class="btn-icon" aria-label="Search"><x-icon name="search" /></button>
                <x-theme-switch />
            </header>

            <main id="content" class="mx-auto max-w-6xl px-4 pt-6 pb-28 sm:px-6 lg:px-8 lg:pt-10 lg:pb-16">{{ $slot }}</main>
        </div>
    </div>

    <nav aria-label="Main" class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t border-line bg-surface pb-[env(safe-area-inset-bottom)] lg:hidden">
        @foreach (array_slice($nav, 0, 4) as [$route, $label, $icon, $pattern])
            <a href="{{ route($route) }}" class="flex h-15 flex-col items-center justify-center gap-1 text-[0.6875rem] font-medium text-ink-3 aria-[current=page]:text-accent" @if (request()->routeIs($pattern)) aria-current="page" @endif><x-icon :name="$icon" size="20" />{{ $label }}</a>
        @endforeach
        <button type="button" data-dialog-open="more" class="flex h-15 flex-col items-center justify-center gap-1 text-[0.6875rem] font-medium text-ink-3"><x-icon name="more" size="20" />More</button>
    </nav>

    <dialog id="more" aria-label="More" class="mb-0 w-full max-w-none rounded-t-2xl border-t border-line bg-surface p-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] text-ink lg:hidden">
        <div class="flex items-center justify-between pb-2 pl-3">
            <span class="min-w-0 truncate text-sm text-ink-3">{{ auth()->user()->email }}</span>
            <button type="button" class="btn-icon" data-dialog-close aria-label="Close"><x-icon name="close" /></button>
        </div>
        @foreach (array_slice($nav, 4) as [$route, $label, $icon, $pattern])
            <a href="{{ route($route) }}" class="nav-item min-h-12" @if (request()->routeIs($pattern)) aria-current="page" @endif><x-icon :name="$icon" />{{ $label }}</a>
        @endforeach
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="nav-item min-h-12 w-full"><x-icon name="logout" />Sign out</button></form>
    </dialog>

    <dialog id="palette" x-data="palette" data-url="{{ route('search', [], false) }}" data-pages="{{ $pages->toJson() }}" aria-label="Search"
        class="mt-[10vh] mb-auto w-[calc(100%-1.5rem)] max-w-xl overflow-hidden rounded-xl border border-line bg-surface p-0 text-ink shadow-xl">
        <div class="flex items-center gap-3 border-b border-line px-4 text-ink-3">
            <x-icon name="search" />
            <input type="text" x-model="query" autofocus autocomplete="off" spellcheck="false" placeholder="Search projects, domains, services, notes"
                class="h-14 min-w-0 flex-1 border-0 bg-transparent p-0 text-base text-ink placeholder:text-ink-3 focus:ring-0 focus-visible:outline-none"
                role="combobox" aria-label="Search" aria-expanded="true" aria-controls="palette-list" x-bind:aria-activedescendant="activeId"
                x-on:keydown.down.prevent="move(1)" x-on:keydown.up.prevent="move(-1)" x-on:keydown.enter.prevent="go()">
            <button type="button" class="btn-icon -mr-2" data-dialog-close aria-label="Close"><x-icon name="close" /></button>
        </div>
        <ul id="palette-list" role="listbox" aria-label="Results" class="max-h-[50vh] overflow-y-auto p-2">
            <template x-for="item in items" x-bind:key="item.id">
                <li role="option" x-bind:id="item.id" x-bind:aria-selected="isActive(item)" class="rounded-lg aria-selected:bg-accent-soft">
                    <a x-bind:href="item.url" tabindex="-1" class="flex min-h-11 items-center gap-3 px-3 py-2 text-sm">
                        <span class="min-w-0 flex-1 truncate" x-text="item.label"></span>
                        <span class="truncate text-xs text-ink-3" x-text="item.hint"></span>
                        <span class="badge bg-sunken text-ink-2" x-text="item.type"></span>
                    </a>
                </li>
            </template>
        </ul>
        <p x-show="isEmpty" x-cloak class="px-5 pb-6 text-sm text-ink-3">Nothing matches that search.</p>
        <p x-show="failed" x-cloak class="px-5 pb-6 text-sm text-bad">Search is not responding. Check your connection and try again.</p>
    </dialog>

    <x-dialog id="shortcuts" title="Keyboard shortcuts">
        <dl class="grid grid-cols-[1fr_auto] gap-y-2.5 text-sm">
            <dt>Search</dt><dd><kbd class="kbd">Ctrl K</kbd> or <kbd class="kbd">/</kbd></dd>
            <dt>New project</dt><dd><kbd class="kbd">N</kbd></dd>
            @foreach ($nav as [$route, $label, $icon, $pattern, $key])
                <dt>Go to {{ $label }}</dt><dd><kbd class="kbd">G</kbd> then <kbd class="kbd">{{ strtoupper($key) }}</kbd></dd>
            @endforeach
        </dl>
    </x-dialog>
    <a href="{{ route('projects.create') }}" data-shortcut-new hidden tabindex="-1">New project</a>

    @if (session('toast'))
        <div x-data="toast" x-show="open" role="status" class="toast fixed inset-x-4 bottom-20 z-40 mx-auto flex w-fit max-w-md items-center gap-3 rounded-lg bg-ink py-1.5 pr-1.5 pl-4 text-sm font-medium text-bg shadow-lg lg:bottom-6">
            <span>{{ session('toast') }}</span>
            <button type="button" x-on:click="close()" aria-label="Dismiss" class="flex size-8 items-center justify-center rounded-md opacity-70 hover:opacity-100"><x-icon name="close" size="16" /></button>
        </div>
    @endif
</body>
</html>
