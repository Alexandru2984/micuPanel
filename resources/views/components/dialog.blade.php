@props(['id', 'title', 'open' => false])

<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-heading" @if ($open) data-open @endif
    class="w-[calc(100%-2rem)] max-w-lg rounded-xl border border-line bg-surface p-0 text-ink shadow-xl">
    <div class="flex items-center justify-between gap-4 border-b border-line py-3 pr-3 pl-5">
        <h2 id="{{ $id }}-heading" class="section-title">{{ $title }}</h2>
        <button type="button" class="btn-icon" data-dialog-close aria-label="Close"><x-icon name="close" /></button>
    </div>
    <div class="p-5">{{ $slot }}</div>
</dialog>
