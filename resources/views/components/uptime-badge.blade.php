@props(['up'])

@php
    [$class, $icon, $label] = match ($up) {
        true => ['bg-good-soft text-good', 'up', 'Up'],
        false => ['bg-bad-soft text-bad', 'down', 'Down'],
        default => ['bg-sunken text-ink-2', 'unknown', 'Waiting for data'],
    };
@endphp

<span {{ $attributes->merge(['class' => "badge {$class}"]) }}><x-icon :name="$icon" size="12" />{{ $label }}</span>
