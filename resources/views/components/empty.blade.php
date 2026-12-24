@props(['icon', 'title'])

<div class="flex flex-col items-center px-6 py-14 text-center">
    <span class="mb-4 flex size-12 items-center justify-center rounded-xl bg-sunken text-ink-3"><x-icon :name="$icon" size="22" /></span>
    <p class="font-medium text-ink">{{ $title }}</p>
    <div class="mt-1 max-w-sm text-sm text-ink-3">{{ $slot }}</div>
</div>
