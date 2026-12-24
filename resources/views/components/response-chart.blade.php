@props(['checks'])

@php
    $ok = $checks->whereNotNull('response_ms')->where('is_up', true)->values();
    [$width, $height] = [720, 180];
    $start = now()->subDay()->getTimestamp();
    $peak = max(1, (int) $ok->max('response_ms'));
    // Round the axis up to 1, 2 or 5 times a power of ten.
    $magnitude = 10 ** floor(log10($peak));
    $top = collect([1, 2, 5, 10])->map(fn ($step) => $step * $magnitude)->first(fn ($value) => $value >= $peak);
    $points = $ok->map(fn ($check) => [
        'x' => round(($check->checked_at->getTimestamp() - $start) / 86400 * $width, 1),
        'y' => round($height - $check->response_ms / $top * $height, 1),
        'value' => number_format($check->response_ms).' ms',
        'label' => $check->checked_at->format('H:i').' UTC',
    ]);
    $path = $points->map(fn ($point, $i) => ($i ? 'L' : 'M')."{$point['x']} {$point['y']}")->implode('');
    $median = (int) $ok->median('response_ms');
@endphp

@if ($points->count() < 2)
    <p class="py-8 text-center text-sm text-ink-3">The response time chart appears after a few checks.</p>
@else
    {{-- The plot stretches to its box; text and marker are HTML so they keep their size. --}}
    <figure x-data="chart" data-points="{{ $points->toJson() }}" data-width="{{ $width }}" data-height="{{ $height }}">
        <div class="relative h-44">
            <svg x-ref="svg" viewBox="0 0 {{ $width }} {{ $height }}" preserveAspectRatio="none" class="size-full touch-pan-y overflow-visible" role="img" tabindex="0"
                aria-label="Response time over the last 24 hours. Median {{ $median }} ms, slowest {{ $peak }} ms."
                x-on:pointermove="track($event)" x-on:pointerdown="track($event)" x-on:pointerleave="leave()" x-on:blur="leave()"
                x-on:keydown.left.prevent="step(-1)" x-on:keydown.right.prevent="step(1)">
                @foreach ([0, 90, 180] as $y)
                    <line x1="0" x2="{{ $width }}" y1="{{ $y }}" y2="{{ $y }}" class="stroke-line" stroke-width="1" vector-effect="non-scaling-stroke" />
                @endforeach
                <path d="{{ $path }}" fill="none" class="stroke-series" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
            </svg>
            <span class="pointer-events-none absolute top-0 left-0 -translate-y-1/2 bg-surface pr-1.5 text-xs text-ink-3" aria-hidden="true">{{ number_format($top) }} ms</span>
            <span class="pointer-events-none absolute top-1/2 left-0 -translate-y-1/2 bg-surface pr-1.5 text-xs text-ink-3" aria-hidden="true">{{ number_format($top / 2) }} ms</span>
            <span x-show="visible" x-cloak x-bind:style="marker" class="pointer-events-none absolute size-3 -translate-1/2 rounded-full border-2 border-surface bg-series"></span>
            <div x-show="visible" x-cloak x-bind:style="position" aria-live="polite"
                class="pointer-events-none absolute -top-10 -translate-x-1/2 rounded-lg border border-line bg-surface px-2.5 py-1 text-center text-xs whitespace-nowrap shadow-sm">
                <span class="block font-semibold text-ink" x-text="point.value"></span>
                <span class="block text-ink-3" x-text="point.label"></span>
            </div>
        </div>
        <figcaption class="mt-1.5 flex justify-between text-xs text-ink-3"><span>24 hours ago</span><span>Now</span></figcaption>
    </figure>
@endif
