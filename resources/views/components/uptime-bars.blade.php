@props(['days', 'count' => 90, 'name' => ''])

{{-- One bar per day. Each bar has a native tooltip; the summary is the text alternative. --}}
@php
    $byDay = $days->keyBy(fn ($row) => substr((string) $row->day, 0, 10));
    $checks = $days->sum('checks');
    $summary = $checks
        ? $name.' uptime over the last '.$count.' days: '.round($days->sum('up') / $checks * 100, 2).'%'
        : $name.' has no uptime data yet';
@endphp

<svg viewBox="0 0 {{ $count * 4 }} 28" preserveAspectRatio="none" role="img" aria-label="{{ $summary }}" {{ $attributes->merge(['class' => 'h-7 w-full']) }}>
    @for ($i = $count - 1; $i >= 0; $i--)
        @php
            $date = now()->subDays($i);
            $row = $byDay->get($date->toDateString());
            $ratio = $row && $row->checks ? $row->up / $row->checks : null;
            $fill = match (true) {
                $ratio === null => 'fill-line-strong opacity-50',
                $ratio >= 0.999 => 'fill-good-fill',
                $ratio >= 0.95 => 'fill-warn-fill',
                default => 'fill-bad-fill',
            };
            $height = $ratio === null ? 10 : 28;
        @endphp
        <g>
            <title>{{ $date->format('j M Y') }}: {{ $ratio === null ? 'no data' : round($ratio * 100, 2).'% up' }}</title>
            <rect x="{{ ($count - 1 - $i) * 4 }}" y="0" width="4" height="28" fill="transparent" />
            <rect class="{{ $fill }}" x="{{ ($count - 1 - $i) * 4 + 0.5 }}" y="{{ 28 - $height }}" width="3" height="{{ $height }}" rx="1" />
        </g>
    @endfor
</svg>
