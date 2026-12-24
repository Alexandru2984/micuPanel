<x-app-layout :title="$project->name">
    <x-page-header :title="$project->name" :subtitle="$project->description">
        <form method="POST" action="{{ route('projects.favorite', $project) }}">@csrf<button class="btn-icon" aria-pressed="{{ $project->is_favorite ? 'true' : 'false' }}" aria-label="Favorite"><x-icon name="star" class="{{ $project->is_favorite ? 'fill-warn-fill text-warn-fill' : '' }}" /></button></form>
        @if ($project->public_url)<a href="{{ $project->public_url }}" target="_blank" rel="noopener noreferrer" class="btn"><x-icon name="external" size="16" />Open site</a>@endif
        <a href="{{ route('projects.edit', $project) }}" class="btn"><x-icon name="pencil" size="16" />Edit</a>
    </x-page-header>

    <div class="-mt-2 mb-6 flex flex-wrap gap-1.5">
        <x-status-badge :status="$project->status" />
        @if ($project->monitor_enabled)<x-uptime-badge :up="$project->is_up" />@endif
        <span class="badge bg-sunken text-ink-2">{{ ucfirst($project->environment) }}</span>
        @if ($project->priority === 'high')<span class="badge bg-warn-soft text-warn"><x-icon name="alert" size="12" />High priority</span>@endif
        @if ($project->is_public)<a href="{{ route('status') }}" class="badge bg-accent-soft text-accent"><x-icon name="globe" size="12" />On the status page</a>@endif
        @foreach ($project->tags as $tag)<a href="{{ route('projects.index', ['tag' => $tag->slug]) }}" class="badge border border-line text-ink-3 hover:border-line-strong hover:text-ink">{{ $tag->name }}</a>@endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,3fr)]">
        <div class="min-w-0 space-y-6">
            @if ($project->monitor_enabled && $project->public_url)
                <section class="card p-5" aria-labelledby="uptime">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <h2 id="uptime" class="section-title">Uptime</h2>
                        <form method="POST" action="{{ route('projects.check', $project) }}">@csrf<button class="btn"><x-icon name="refresh" size="16" />Check now</button></form>
                    </div>
                    <dl class="mb-5 grid grid-cols-2 gap-4 sm:grid-cols-4">
                        @foreach ([
                            ['90 days', $project->uptime() === null ? 'No data' : $project->uptime().'%'],
                            ['24 hours', $checks->isEmpty() ? 'No data' : round($checks->where('is_up', true)->count() / $checks->count() * 100, 2).'%'],
                            ['Last response', $project->response_ms === null ? 'No data' : number_format($project->response_ms).' ms'],
                            ['Certificate', $project->ssl_expires_at === null ? 'No data' : ($project->sslDaysLeft() < 0 ? 'Expired' : $project->sslDaysLeft().' days left')],
                        ] as [$label, $value])
                            <div><dt class="text-sm text-ink-3">{{ $label }}</dt><dd class="text-lg font-semibold">{{ $value }}</dd></div>
                        @endforeach
                    </dl>
                    <x-uptime-bars :days="$project->uptimeDays" :name="$project->name" />
                    <div class="mt-1.5 mb-6 flex justify-between text-xs text-ink-3"><span>90 days ago</span><span>Today</span></div>
                    <h3 class="mb-3 text-sm font-medium">Response time</h3>
                    <x-response-chart :checks="$checks" />
                    @if ($incidents->isNotEmpty())
                        <h3 class="mt-6 mb-2 text-sm font-medium">Incidents</h3>
                        <ul class="divide-y divide-line text-sm">
                            @foreach ($incidents as $incident)
                                <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-2.5"><span class="flex items-center gap-2">@if ($incident->resolved_at)<x-icon name="up" size="15" class="text-good" />Resolved @else<x-icon name="down" size="15" class="text-bad" />Ongoing @endif <span class="text-ink-3">{{ $incident->cause }}</span></span><span class="text-ink-3">{{ $incident->started_at->format('j M, H:i') }} UTC, {{ $incident->duration() }}</span></li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endif

            @foreach ($types as $type)
                @php $records = $project->{$type->relation()}; @endphp
                <section class="card" id="{{ $type->value }}" aria-labelledby="{{ $type->value }}-title">
                    <div class="flex items-center justify-between py-2.5 pr-2.5 pl-5">
                        <h2 id="{{ $type->value }}-title" class="section-title">{{ ucfirst($type->value) }} @if ($records->isNotEmpty())<span class="font-normal text-ink-3">{{ $records->count() }}</span>@endif</h2>
                        <button type="button" class="btn btn-quiet" data-dialog-open="{{ $type->value }}-new"><x-icon name="plus" size="16" />Add</button>
                    </div>
                    @if ($records->isNotEmpty())
                        <ul class="divide-y divide-line border-t border-line">
                            @foreach ($records as $record)
                                <li class="flex items-start gap-3 py-2.5 pr-2.5 pl-5">
                                    <div class="min-w-0 flex-1 py-1">@include('projects.partials.record', ['type' => $type, 'record' => $record])</div>
                                    <button type="button" class="btn-icon" data-dialog-open="{{ $type->value }}-{{ $record->id }}" aria-label="Edit {{ $record->activityLabel() }}"><x-icon name="pencil" size="16" /></button>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach
        </div>

        <div class="min-w-0 space-y-6">
            <section class="card p-5" aria-labelledby="details">
                <h2 id="details" class="section-title mb-3">Details</h2>
                <dl class="space-y-3 text-sm">
                    @foreach (array_filter([
                        'Stack' => [$project->stack, false],
                        'Domain' => [$project->primary_domain, true],
                        'Path' => [$project->local_path, true],
                        'Port' => [$project->local_port, true],
                        'Service' => [$project->systemd_service_name, true],
                        'Nginx config' => [$project->nginx_config_path, true],
                        'Repository' => [$project->repository_url, true],
                        'Database' => [$project->database_type, false],
                        'Provider' => [$project->provider, false],
                    ], fn ($row) => filled($row[0])) as $label => [$value, $mono])
                        <div class="grid grid-cols-[6.5rem_minmax(0,1fr)] items-start gap-2">
                            <dt class="text-ink-3">{{ $label }}</dt>
                            <dd class="flex items-start justify-between gap-1" @if ($mono) x-data="copy" @endif>
                                <span class="[overflow-wrap:anywhere] {{ $mono ? 'font-mono text-[0.8125rem]' : '' }}" @if ($mono) x-ref="source" @endif>{{ $value }}</span>
                                @if ($mono)<button type="button" x-on:click="copy()" class="-my-1.5 flex size-8 shrink-0 items-center justify-center rounded-md text-ink-3 hover:bg-sunken hover:text-ink" aria-label="Copy {{ strtolower($label) }}"><span x-show="!copied"><x-icon name="copy" size="14" /></span><span x-show="copied" x-cloak class="text-good"><x-icon name="check" size="14" /></span></button>@endif
                            </dd>
                        </div>
                    @endforeach
                    <div class="grid grid-cols-[6.5rem_minmax(0,1fr)] items-center gap-2">
                        <dt class="text-ink-3">Deployed</dt>
                        <dd class="flex items-center justify-between gap-2">
                            <span>{{ $project->last_deployed_at ? $project->last_deployed_at->diffForHumans() : 'Not recorded' }}</span>
                            <form method="POST" action="{{ route('projects.deployed', $project) }}">@csrf<button class="btn min-h-8 px-2.5 text-xs"><x-icon name="rocket" size="14" />Mark as deployed</button></form>
                        </dd>
                    </div>
                </dl>
            </section>

            @if ($project->notes)
                <section class="card p-5" aria-labelledby="free-notes"><h2 id="free-notes" class="section-title mb-2">Project notes</h2><p class="text-sm whitespace-pre-line text-ink-2 [overflow-wrap:anywhere]">{{ $project->notes }}</p></section>
            @endif

            @if ($activities->isNotEmpty())
                <section class="card" aria-labelledby="history"><h2 id="history" class="section-title px-5 pt-4 pb-1">History</h2><x-activity-list :activities="$activities" /></section>
            @endif
        </div>
    </div>

    @foreach ($types as $type)
        @include('projects.partials.record-dialog', ['type' => $type, 'record' => null])
        @foreach ($project->{$type->relation()} as $record)
            @include('projects.partials.record-dialog', ['type' => $type, 'record' => $record])
        @endforeach
    @endforeach
</x-app-layout>
