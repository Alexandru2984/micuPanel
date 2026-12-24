<x-app-layout title="Projects">
    <x-page-header title="Projects" :subtitle="$projects->total().' '.Str::plural('project', $projects->total()).($isFiltered ? ' matching the filters' : '')">
        <a href="{{ route('projects.create') }}" class="btn btn-primary"><x-icon name="plus" size="16" />New project</a>
    </x-page-header>

    <form method="GET" action="{{ route('projects.index') }}" role="search" class="mb-5 grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
        <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Name, domain, port, path" aria-label="Filter projects" class="input col-span-2 sm:w-64 sm:flex-1">
        <select name="status" aria-label="Status" class="input sm:w-auto" data-autosubmit>
            <option value="">Status</option>
            @foreach (App\Models\Project::STATUSES as $option)<option value="{{ $option }}" @selected($filters['status'] === $option)>{{ ucfirst($option) }}</option>@endforeach
        </select>
        <select name="environment" aria-label="Environment" class="input sm:w-auto" data-autosubmit>
            <option value="">Environment</option>
            @foreach (App\Models\Project::ENVIRONMENTS as $option)<option value="{{ $option }}" @selected($filters['environment'] === $option)>{{ ucfirst($option) }}</option>@endforeach
        </select>
        @if ($tags->isNotEmpty())
            <select name="tag" aria-label="Tag" class="input sm:w-auto" data-autosubmit>
                <option value="">Tag</option>
                @foreach ($tags as $tag)<option value="{{ $tag->slug }}" @selected($filters['tag'] === $tag->slug)>{{ $tag->name }}</option>@endforeach
            </select>
        @endif
        <select name="sort" aria-label="Sort by" class="input sm:w-auto" data-autosubmit>
            @foreach (['' => 'Sort by name', 'updated' => 'Last updated', 'deployed' => 'Last deployed', 'created' => 'Newest'] as $key => $label)<option value="{{ $key }}" @selected($filters['sort'] === $key)>{{ $label }}</option>@endforeach
        </select>
        <button class="btn max-sm:col-span-2">Apply</button>
        @if ($isFiltered)<a href="{{ route('projects.index') }}" class="btn btn-quiet">Clear</a>@endif
    </form>

    @if ($projects->isEmpty())
        <div class="card">
            @if ($isFiltered)
                <x-empty icon="search" title="No project matches these filters"><a href="{{ route('projects.index') }}" class="text-accent hover:underline">Clear the filters</a></x-empty>
            @else
                <x-empty icon="projects" title="No projects yet"><p>Each project keeps its domains, services, repositories and notes together.</p><p class="mt-4"><a href="{{ route('projects.create') }}" class="btn btn-primary">New project</a></p></x-empty>
            @endif
        </div>
    @else
        <ul class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($projects as $project)
                <li class="card relative flex flex-col p-5 transition-colors hover:border-line-strong">
                    <div class="flex items-start gap-2">
                        <h2 class="min-w-0 flex-1 truncate text-base"><a href="{{ route('projects.show', $project) }}" class="after:absolute after:inset-0 after:rounded-xl">{{ $project->name }}</a></h2>
                        @if ($project->public_url)<a href="{{ $project->public_url }}" target="_blank" rel="noopener noreferrer" class="btn-icon relative -mt-2 -mr-3" aria-label="Open {{ $project->name }}"><x-icon name="external" size="16" /></a>@endif
                        <form method="POST" action="{{ route('projects.favorite', $project) }}" class="relative -mt-2 -mr-2">@csrf
                            <button class="btn-icon" aria-pressed="{{ $project->is_favorite ? 'true' : 'false' }}" aria-label="Favorite {{ $project->name }}"><x-icon name="star" size="16" class="{{ $project->is_favorite ? 'fill-warn-fill text-warn-fill' : '' }}" /></button>
                        </form>
                    </div>
                    <p class="line-clamp-2 text-sm text-ink-3">{{ $project->description ?: ($project->stack ?: 'No description') }}</p>
                    <div class="mt-auto flex flex-wrap items-center gap-1.5 pt-4">
                        <x-status-badge :status="$project->status" />
                        @if ($project->monitor_enabled)<x-uptime-badge :up="$project->is_up" />@endif
                        <span class="badge bg-sunken text-ink-2">{{ ucfirst($project->environment) }}</span>
                        @foreach ($project->tags->take(3) as $tag)<span class="badge border border-line text-ink-3">{{ $tag->name }}</span>@endforeach
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $projects->links('components.pagination') }}</div>
    @endif
</x-app-layout>
