<x-app-layout title="Notes">
    <x-page-header title="Notes" :subtitle="$counts->sum().' open across all projects'" />

    <div class="mb-5 flex flex-wrap items-center gap-2">
        <nav aria-label="Filter by type" class="flex flex-wrap gap-1.5">
            <a href="{{ route('notes.index', array_filter(['show' => $done ? 'done' : null])) }}" class="btn {{ $type ? 'btn-quiet' : '' }}" @if (! $type) aria-current="true" @endif>All</a>
            @foreach (App\Models\Note::TYPES as $option)
                <a href="{{ route('notes.index', array_filter(['type' => $option, 'show' => $done ? 'done' : null])) }}" class="btn {{ $type === $option ? '' : 'btn-quiet' }}" @if ($type === $option) aria-current="true" @endif>{{ ucfirst($option) }}@if (! $done && ($counts[$option] ?? 0)) <span class="text-ink-3">{{ $counts[$option] }}</span>@endif</a>
            @endforeach
        </nav>
        <a href="{{ route('notes.index', array_filter(['type' => $type, 'show' => $done ? null : 'done'])) }}" class="btn btn-quiet sm:ml-auto">{{ $done ? 'Show open' : 'Show done' }}</a>
    </div>

    <div class="card">
        @forelse ($notes as $note)
            @if ($loop->first)<ul class="divide-y divide-line">@endif
            <li class="flex items-start gap-1 py-3 pr-5 pl-3">
                <form method="POST" action="{{ route('notes.toggle', $note) }}">@csrf<button class="btn-icon" aria-label="{{ $note->completed_at ? 'Reopen' : 'Mark as done' }}: {{ $note->title }}">@if ($note->completed_at)<x-icon name="up" class="text-good" />@else<span class="size-4.5 rounded-full border-2 border-line-strong"></span>@endif</button></form>
                <div class="min-w-0 flex-1 py-1.5">
                    <p class="flex flex-wrap items-center gap-2"><span class="font-medium [overflow-wrap:anywhere]">{{ $note->title }}</span><span class="badge bg-sunken text-ink-2">{{ ucfirst($note->type) }}</span>@if ($note->pinned)<x-icon name="pin" size="14" class="text-ink-3" /><span class="sr-only">Pinned</span>@endif</p>
                    <p class="mt-0.5 text-sm whitespace-pre-line text-ink-2 [overflow-wrap:anywhere]">{{ Str::limit($note->body, 300) }}</p>
                    <p class="mt-1 text-sm text-ink-3"><a href="{{ route('projects.show', $note->project) }}#notes" class="hover:text-accent hover:underline">{{ $note->project->name }}</a>, {{ $note->created_at->diffForHumans() }}</p>
                </div>
            </li>
            @if ($loop->last)</ul>@endif
        @empty
            <x-empty icon="notes" :title="$done ? 'Nothing is marked as done' : 'No open notes'">Notes are added from a project page and collected here.</x-empty>
        @endforelse
    </div>
    <div class="mt-6">{{ $notes->links('components.pagination') }}</div>
</x-app-layout>
