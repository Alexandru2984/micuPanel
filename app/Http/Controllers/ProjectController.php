<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Project;
use App\Models\Tag;
use App\Services\UptimeMonitor;
use App\Support\ProjectRecordType;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    private const SORTS = [
        'name' => ['name', 'asc'],
        'updated' => ['updated_at', 'desc'],
        'deployed' => ['last_deployed_at', 'desc'],
        'created' => ['created_at', 'desc'],
    ];

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Project::class);

        $filters = collect(['q', 'status', 'environment', 'tag', 'sort'])
            ->mapWithKeys(fn (string $key) => [$key => $this->queryText($request, $key)])
            ->all();

        [$column, $direction] = self::SORTS[$filters['sort']] ?? self::SORTS['name'];

        return view('projects.index', [
            'projects' => Project::with('tags')
                ->filter($filters)
                ->orderByDesc('is_favorite')
                ->orderBy($column, $direction)
                ->paginate(24)
                ->appends(array_filter($filters)),
            'tags' => Tag::has('projects')->orderBy('name')->get(),
            'filters' => $filters,
            'isFiltered' => array_filter([...$filters, 'sort' => '']) !== [],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Project::class);

        return view('projects.form', ['project' => new Project(['status' => 'active', 'environment' => 'production', 'priority' => 'medium'])]);
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $project = Project::create($request->projectData());
        $project->syncTagNames($request->validated('tags') ?? []);

        return redirect()->route('projects.show', $project)->with('toast', 'Project created.');
    }

    public function show(Project $project): View
    {
        $this->authorize('view', $project);

        $project->load([
            'tags', 'domains', 'repositories', 'services', 'quickLinks',
            'projectNotes' => fn ($query) => $query->orderByRaw('completed_at is not null')->orderByDesc('pinned')->latest(),
            'uptimeDays' => fn ($query) => $query->where('day', '>=', now()->subDays(89)->toDateString()),
        ]);

        return view('projects.show', [
            'project' => $project,
            'types' => ProjectRecordType::cases(),
            'checks' => $project->uptimeChecks()->where('checked_at', '>=', now()->subDay())->orderBy('checked_at')->get(),
            'incidents' => $project->incidents()->latest('started_at')->limit(5)->get(),
            'activities' => $project->activities()->with('user')->latest('created_at')->latest('id')->limit(10)->get(),
        ]);
    }

    public function edit(Project $project): View
    {
        $this->authorize('update', $project);

        return view('projects.form', ['project' => $project->load('tags')]);
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        $project->update($request->projectData());

        if ($request->has('tags')) {
            $project->syncTagNames($request->validated('tags') ?? []);
        }

        return redirect()->route('projects.show', $project)->with('toast', 'Changes saved.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        $this->authorize('delete', $project);

        $project->delete();
        Tag::doesntHave('projects')->delete();

        return redirect()->route('projects.index')->with('toast', "Deleted {$project->name}.");
    }

    public function favorite(Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        Project::withoutTimestamps(fn () => $project->update(['is_favorite' => ! $project->is_favorite]));

        return back()->with('toast', $project->is_favorite ? 'Added to favorites.' : 'Removed from favorites.');
    }

    public function deployed(Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $project->markDeployed();

        return back()->with('toast', 'Deployment recorded.');
    }

    public function check(Project $project, UptimeMonitor $monitor): RedirectResponse
    {
        $this->authorize('update', $project);
        abort_unless($project->monitor_enabled && $project->public_url, 404);

        $monitor->check(collect([$project]));

        return back()->with('toast', $project->failed_checks === 0 ? 'The site is responding.' : 'The check failed.');
    }
}
