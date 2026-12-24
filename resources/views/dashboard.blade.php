<x-app-layout title="Dashboard">
    <x-page-header title="Dashboard">
        <a href="{{ route('projects.create') }}" class="btn btn-primary"><x-icon name="plus" size="16" />New project</a>
    </x-page-header>

    @php $attention = $down->count() + $expiring->count() + $broken->count(); @endphp

    @if ($stats['projects'] === 0)
        <section class="card">
            <x-empty icon="projects" title="No projects yet">
                <p>Add one by hand, import a backup, or let the panel find the ones already on this server.</p>
                <p class="mt-4 flex flex-wrap justify-center gap-2">
                    <a href="{{ route('projects.create') }}" class="btn btn-primary">New project</a>
                    <a href="{{ route('settings.data') }}" class="btn">Import a backup</a>
                </p>
                <p class="mt-4"><code class="font-mono text-xs">php artisan micupanel:discover</code></p>
            </x-empty>
        </section>
    @else
        <dl class="card grid grid-cols-2 gap-px overflow-hidden bg-line lg:grid-cols-4">
            @foreach ([
                ['Projects', $stats['projects'], $stats['active'].' active', route('projects.index')],
                ['Sites up', $stats['monitored'] ? $stats['up'].' / '.$stats['monitored'] : 'None', $stats['monitored'] ? 'monitored' : 'monitored yet', route('monitoring')],
                ['Domains', $stats['domains'], 'tracked', null],
                ['Open notes', $stats['open_notes'], 'to go through', route('notes.index')],
            ] as [$label, $value, $hint, $url])
                <div class="relative bg-surface p-5 transition-colors @if ($url) hover:bg-sunken @endif">
                    <dt class="text-sm text-ink-3">@if ($url)<a href="{{ $url }}" class="after:absolute after:inset-0">{{ $label }}</a>@else{{ $label }}@endif</dt>
                    <dd class="mt-1 text-2xl font-semibold tracking-tight">{{ $value }} <span class="block text-sm font-normal tracking-normal text-ink-3 sm:inline">{{ $hint }}</span></dd>
                </div>
            @endforeach
        </dl>

        <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
            <div class="space-y-6">
                <section class="card" aria-labelledby="attention">
                    <h2 id="attention" class="section-title px-5 pt-4 pb-2">Needs attention</h2>
                    @if ($attention === 0)
                        <p class="flex items-center gap-2 px-5 pb-5 text-ink-2"><x-icon name="up" class="text-good" />Nothing is down, broken or about to expire.</p>
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($down as $project)
                                <li><a href="{{ route('projects.show', $project) }}" class="flex min-h-12 items-center gap-3 px-5 py-2.5 hover:bg-sunken"><x-uptime-badge :up="false" /><span class="min-w-0 flex-1 truncate">{{ $project->name }}</span></a></li>
                            @endforeach
                            @foreach ($expiring as $project)
                                <li><a href="{{ route('projects.show', $project) }}" class="flex min-h-12 items-center gap-3 px-5 py-2.5 hover:bg-sunken"><span class="badge bg-warn-soft text-warn"><x-icon name="lock" size="12" />Certificate</span><span class="min-w-0 flex-1 truncate">{{ $project->name }}</span><span class="text-sm text-ink-3">{{ $project->sslDaysLeft() < 0 ? 'expired' : $project->sslDaysLeft().' days left' }}</span></a></li>
                            @endforeach
                            @foreach ($broken as $project)
                                <li><a href="{{ route('projects.show', $project) }}" class="flex min-h-12 items-center gap-3 px-5 py-2.5 hover:bg-sunken"><x-status-badge status="broken" /><span class="min-w-0 flex-1 truncate">{{ $project->name }}</span></a></li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <section class="card" aria-labelledby="recent">
                    <h2 id="recent" class="section-title px-5 pt-4 pb-2">Recently updated</h2>
                    <ul class="divide-y divide-line">
                        @foreach ($recent_projects as $project)
                            <li><a href="{{ route('projects.show', $project) }}" class="flex min-h-14 items-center gap-3 px-5 py-2.5 hover:bg-sunken">
                                <span class="min-w-0 flex-1"><span class="block truncate font-medium">{{ $project->name }}</span><span class="block truncate text-sm text-ink-3">{{ collect([$project->stack, ucfirst($project->environment)])->filter()->implode(', ') }}</span></span>
                                <x-status-badge :status="$project->status" />
                            </a></li>
                        @endforeach
                    </ul>
                </section>

                <section class="card" aria-labelledby="latest">
                    <div class="flex items-center justify-between px-5 pt-4 pb-2"><h2 id="latest" class="section-title">Latest activity</h2><a href="{{ route('activity') }}" class="text-sm text-accent hover:underline">View all</a></div>
                    @if ($activities->isEmpty())<p class="px-5 pb-5 text-ink-3">Changes to projects show up here.</p>@else<x-activity-list :activities="$activities" show-project />@endif
                </section>
            </div>

            <div class="space-y-6">
                @if ($favorites->isNotEmpty())
                    <section class="card" aria-labelledby="favorites">
                        <h2 id="favorites" class="section-title px-5 pt-4 pb-2">Favorites</h2>
                        <ul class="px-2 pb-2">
                            @foreach ($favorites as $project)
                                <li class="flex items-center rounded-lg hover:bg-sunken">
                                    <a href="{{ route('projects.show', $project) }}" class="flex min-h-11 min-w-0 flex-1 items-center gap-2.5 px-3"><x-icon name="star" size="15" class="fill-warn-fill text-warn-fill" /><span class="truncate">{{ $project->name }}</span></a>
                                    @if ($project->public_url)<a href="{{ $project->public_url }}" target="_blank" rel="noopener noreferrer" class="btn-icon" aria-label="Open {{ $project->name }}"><x-icon name="external" size="16" /></a>@endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section class="card" aria-labelledby="todo">
                    <div class="flex items-center justify-between px-5 pt-4 pb-2"><h2 id="todo" class="section-title">To do</h2><a href="{{ route('notes.index') }}" class="text-sm text-accent hover:underline">All notes</a></div>
                    @forelse ($todos as $note)
                        <div class="flex items-start gap-1 border-t border-line py-1.5 pr-5 pl-3">
                            <form method="POST" action="{{ route('notes.toggle', $note) }}">@csrf<button class="btn-icon" aria-label="Mark “{{ $note->title }}” as done"><span class="size-4.5 rounded-full border-2 border-line-strong"></span></button></form>
                            <a href="{{ route('projects.show', $note->project) }}#notes" class="min-w-0 py-1.5"><span class="block [overflow-wrap:anywhere] hover:text-accent">{{ $note->title }}</span><span class="block text-sm text-ink-3">{{ $note->project->name }}, {{ $note->type }}</span></a>
                        </div>
                    @empty
                        <p class="px-5 pb-5 text-ink-3">No open to-dos, bugs or security notes.</p>
                    @endforelse
                </section>

                <section class="card p-5" aria-labelledby="by-status">
                    <h2 id="by-status" class="section-title mb-3">Projects by status</h2>
                    <ul class="space-y-1">
                        @foreach ($by_status as $status => $total)
                            <li><a href="{{ route('projects.index', ['status' => $status]) }}" class="flex min-h-9 items-center justify-between rounded-lg hover:bg-sunken"><x-status-badge :status="$status" /><span class="pr-2 tabular-nums">{{ $total }}</span></a></li>
                        @endforeach
                    </ul>
                </section>
            </div>
        </div>
    @endif
</x-app-layout>
