@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'options' => null,
    'hint' => null,
    'bag' => 'default',
    'prefix' => '',
    'rows' => 3,
    'suffix' => '',
])

@php
    $id = $prefix.$name;
    $messages = $errors->getBag($bag)->get($name) ?: $errors->getBag($bag)->get($name.'.*');
    $messages = \Illuminate\Support\Arr::flatten($messages);
    // Old input belongs to the form that failed, not to every form on the page.
    $current = $errors->getBag($bag)->any() && $type !== 'password' ? old($name, $value) : $value;
    $current = is_array($current) ? implode(', ', $current) : $current;
    $aria = collect([$messages ? "{$id}-error" : null, $hint ? "{$id}-hint" : null])->filter()->implode(' ');
    $common = $attributes->merge(['class' => 'input']);
@endphp

@if ($type === 'checkbox')
    <div>
        <input type="hidden" name="{{ $name }}" value="0">
        <label for="{{ $id }}" class="flex min-h-10 items-start gap-3 py-2">
            <input {{ $attributes->merge(['class' => 'checkbox mt-0.5']) }} id="{{ $id }}" type="checkbox" name="{{ $name }}" value="1" @checked($current) @if ($aria) aria-describedby="{{ $aria }}" @endif>
            <span class="text-sm">
                <span class="font-medium text-ink">{{ $label }}</span>
                @if ($hint)<span id="{{ $id }}-hint" class="block text-ink-3">{{ $hint }}</span>@endif
            </span>
        </label>
        <x-input-error :messages="$messages" :id="$id.'-error'" />
    </div>
@else
    <div>
        <label for="{{ $id }}" class="label">{{ $label }}</label>
        @if ($type === 'textarea')
            <textarea {{ $common }} id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" @if ($messages) aria-invalid="true" @endif @if ($aria) aria-describedby="{{ $aria }}" @endif>{{ $current }}</textarea>
        @elseif ($type === 'select')
            <select {{ $common }} id="{{ $id }}" name="{{ $name }}" @if ($messages) aria-invalid="true" @endif @if ($aria) aria-describedby="{{ $aria }}" @endif>
                @foreach ($options as $key => $option)
                    @php $optionValue = is_int($key) ? $option : $key; @endphp
                    <option value="{{ $optionValue }}" @selected((string) $current === (string) $optionValue)>{{ (is_int($key) ? ucfirst($option) : $option).$suffix }}</option>
                @endforeach
            </select>
        @else
            <input {{ $common }} id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" @if ($type !== 'password') value="{{ $current }}" @endif @if ($messages) aria-invalid="true" @endif @if ($aria) aria-describedby="{{ $aria }}" @endif>
        @endif
        @if ($hint)<p id="{{ $id }}-hint" class="mt-1.5 text-sm text-ink-3">{{ $hint }}</p>@endif
        <x-input-error :messages="$messages" :id="$id.'-error'" />
    </div>
@endif
