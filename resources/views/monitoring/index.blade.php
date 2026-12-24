<x-app-layout title="Monitoring">
    <x-page-header title="Monitoring" :subtitle="$lastCheck ? 'Last check '.$lastCheck->diffForHumans() : null">
        <a href="{{ route('status') }}" class="btn"><x-icon name="globe" size="16" />Public status page</a>
    </x-page-header>

    @if ($lastCheck && $lastCheck->lt(now()->subMinutes(20)))
        <p role="alert" class="mb-5 flex items-start gap-2 rounded-lg bg-warn-soft px-4 py-3 text-sm text-warn"><x-icon name="alert" size="16" class="mt-0.5" /><span>Checks have stopped. Make sure the scheduler runs every minute: <code class="font-mono">php artisan schedule:run</code></span></p>
    @endif

    @if ($projects->isEmpty())
        <div class="card"><x-empty icon="monitoring" title="No project is monitored yet"><p>Open a project, choose Edit, and turn on “Monitor the public URL”.</p><p class="mt-4"><a href="{{ route('projects.index') }}" class="btn">Go to projects</a></p></x-empty></div>
    @else
        <ul class="card divide-y divide-line">
            @foreach ($projects as $project)
                <li class="relative grid gap-x-6 gap-y-3 p-5 hover:bg-sunken md:grid-cols-[minmax(0,1fr)_minmax(0,1.6fr)]">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2.5"><h2 class="min-w-0 truncate text-base"><a href="{{ route('projects.show', $project) }}" class="after:absolute after:inset-0">{{ $project->name }}</a></h2><x-uptime-badge :up="$project->is_up" /></div>
                        <p class="truncate text-sm text-ink-3">{{ parse_url($project->public_url, PHP_URL_HOST) }}@if ($project->response_ms !== null), {{ number_format($project->response_ms) }} ms @endif</p>
                    </div>
                    <div class="min-w-0">
                        <x-uptime-bars :days="$project->uptimeDays" :name="$project->name" class="relative" />
                        <div class="mt-1 flex justify-between text-xs text-ink-3"><span>90 days ago</span><span>{{ $project->uptime() === null ? 'No data yet' : $project->uptime().'% up' }}</span><span>Today</span></div>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    @if ($incidents->isNotEmpty())
        <h2 class="mt-10 mb-3 text-lg">Incidents</h2>
        <ul class="card divide-y divide-line">
            @foreach ($incidents as $incident)
                <li class="flex flex-wrap items-center justify-between gap-x-6 gap-y-1 px-5 py-3 text-sm">
                    <span class="flex min-w-0 items-center gap-2.5">@if ($incident->resolved_at)<span class="badge bg-good-soft text-good"><x-icon name="up" size="12" />Resolved</span>@else<span class="badge bg-bad-soft text-bad"><x-icon name="down" size="12" />Ongoing</span>@endif<a href="{{ route('projects.show', $incident->project) }}" class="font-medium hover:text-accent hover:underline">{{ $incident->project->name }}</a><span class="text-ink-3">{{ $incident->cause }}</span></span>
                    <span class="text-ink-3">{{ $incident->started_at->format('j M Y, H:i') }} UTC, {{ $incident->duration() }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</x-app-layout>
