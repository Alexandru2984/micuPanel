@php
    $down = $projects->where('is_up', false)->count();
    $unknown = $projects->whereNull('is_up')->count();
    $lastCheck = $projects->max('last_checked_at');
    $isStale = $lastCheck && $lastCheck->lt(now()->subMinutes(30));
    [$tone, $icon, $headline] = match (true) {
        $projects->isEmpty() => ['bg-surface border border-line', 'unknown', 'No services are published here yet'],
        $isStale => ['bg-warn-soft text-warn', 'alert', 'The checks are paused, so this may be out of date'],
        $down > 0 => ['bg-bad-soft text-bad', 'down', $down === 1 ? 'One service is down' : "{$down} services are down"],
        $unknown === $projects->count() => ['bg-surface border border-line', 'unknown', 'Waiting for the first checks'],
        default => ['bg-good-soft text-good', 'up', 'All services are up'],
    };
@endphp
<x-public-layout title="Service status" description="Current status, 90-day uptime and recent incidents for the services monitored by {{ config('app.name') }}." :canonical="route('status')">
    <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6">
        <h1 class="mb-6 text-3xl">Service status</h1>
        <p class="flex items-center gap-3 rounded-xl px-5 py-4 text-lg font-medium {{ $tone }}"><x-icon :name="$icon" size="22" />{{ $headline }}</p>
        @if ($lastCheck)<p class="mt-2 text-sm text-ink-3">Last checked <time datetime="{{ $lastCheck->toIso8601String() }}">{{ $lastCheck->diffForHumans() }}</time>.</p>@endif

        @if ($projects->isNotEmpty())
            <ul class="card mt-8 divide-y divide-line">
                @foreach ($projects as $project)
                    <li class="p-5">
                        <div class="mb-3 flex items-center justify-between gap-3"><h2 class="min-w-0 truncate text-base"><a href="{{ $project->public_url }}" class="hover:text-accent hover:underline" rel="noopener">{{ $project->name }}</a></h2><x-uptime-badge :up="$project->is_up" /></div>
                        <x-uptime-bars :days="$project->uptimeDays" :name="$project->name" />
                        <div class="mt-1.5 flex justify-between text-xs text-ink-3"><span>90 days ago</span><span>{{ $project->uptime() === null ? 'No data yet' : $project->uptime().'% uptime' }}</span><span>Today</span></div>
                    </li>
                @endforeach
            </ul>

            <h2 class="mt-12 mb-3 text-xl">Incidents in the last 30 days</h2>
            @if ($incidents->isEmpty())
                <p class="text-ink-3">None.</p>
            @else
                <ul class="card divide-y divide-line">
                    @foreach ($incidents as $incident)
                        <li class="flex flex-wrap items-center justify-between gap-x-6 gap-y-1 px-5 py-3.5 text-sm"><span><span class="font-medium">{{ $incident->project->name }}</span> {{ $incident->resolved_at ? 'was unavailable for '.$incident->duration() : 'has been unavailable for '.$incident->duration() }}</span><time datetime="{{ $incident->started_at->toIso8601String() }}" class="text-ink-3">{{ $incident->started_at->format('j M Y, H:i') }} UTC</time></li>
                    @endforeach
                </ul>
            @endif
        @endif
    </div>
</x-public-layout>
