@props(['messages', 'id' => null])

@if ($messages)
    <p @if ($id) id="{{ $id }}" @endif {{ $attributes->merge(['class' => 'mt-1.5 text-sm text-bad']) }}>{{ implode(' ', (array) $messages) }}</p>
@endif
