@props(['activities', 'showProject' => false])

<ul class="divide-y divide-line">
    @foreach ($activities as $activity)
        <li class="px-5 py-3 text-sm">
            <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-0.5">
                <span class="min-w-0 [overflow-wrap:anywhere]">
                    @if ($showProject && $activity->project)
                        <a href="{{ route('projects.show', $activity->project) }}" class="text-ink hover:text-accent hover:underline">{{ $activity->description }}</a>
                    @else
                        {{ $activity->description }}
                    @endif
                </span>
                <span class="text-xs text-ink-3">
                    {{ $activity->user?->name ?? 'System' }}@if ($showProject && $activity->ip_address) · {{ $activity->ip_address }}@endif ·
                    <time datetime="{{ $activity->created_at->toIso8601String() }}" title="{{ $activity->created_at->format('j M Y H:i') }} UTC">{{ $activity->created_at->diffForHumans() }}</time>
                </span>
            </div>
            @if ($activity->changes)
                <details class="mt-1 text-ink-3">
                    <summary class="inline-block py-1 text-xs hover:text-ink">{{ count($activity->changes) }} {{ Str::plural('field', count($activity->changes)) }} changed</summary>
                    <dl class="mt-1 space-y-1 font-mono text-xs">
                        @foreach ($activity->changes as $field => [$old, $new])
                            <div class="[overflow-wrap:anywhere]"><dt class="inline text-ink-2">{{ $field }}:</dt> <dd class="inline"><del class="text-ink-3">{{ is_bool($old) ? ($old ? 'yes' : 'no') : ($old ?? 'empty') }}</del> → <ins class="text-ink no-underline">{{ is_bool($new) ? ($new ? 'yes' : 'no') : ($new ?? 'empty') }}</ins></dd></div>
                        @endforeach
                    </dl>
                </details>
            @endif
        </li>
    @endforeach
</ul>
