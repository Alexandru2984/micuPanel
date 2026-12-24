@props(['title', 'subtitle' => null])

<header class="mb-6 flex flex-wrap items-start justify-between gap-x-6 gap-y-4">
    <div class="min-w-0">
        <h1 class="text-2xl [overflow-wrap:anywhere]">{{ $title }}</h1>
        @if ($subtitle)<p class="mt-1 text-ink-3">{{ $subtitle }}</p>@endif
    </div>
    @if ($slot->isNotEmpty())<div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>@endif
</header>
