@props(['status'])

@php
    [$class, $icon] = match ($status) {
        'active' => ['bg-good-soft text-good', 'check'],
        'broken' => ['bg-bad-soft text-bad', 'alert'],
        'paused' => ['bg-warn-soft text-warn', 'clock'],
        'experimental' => ['bg-accent-soft text-accent', 'rocket'],
        default => ['bg-sunken text-ink-2', 'history'],
    };
@endphp

<span {{ $attributes->merge(['class' => "badge {$class}"]) }}><x-icon :name="$icon" size="12" />{{ ucfirst($status) }}</span>
