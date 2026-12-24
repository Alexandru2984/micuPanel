<?php

namespace App\Http\Controllers;

use App\Models\Domain;
use App\Models\Note;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Feeds the command palette.
 */
class SearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Project::class);

        $term = Str::limit($this->queryText($request, 'q'), 100, '');

        if (mb_strlen($term) < 2) {
            return response()->json(['results' => []]);
        }

        $like = Project::likePattern($term);
        $item = fn (string $type, string $label, ?string $hint, Project $project, string $hash = '') => [
            'type' => $type,
            'label' => $label,
            'hint' => $hint,
            'url' => route('projects.show', $project, false).$hash,
        ];

        $results = Project::search($term)->orderByDesc('is_favorite')->orderBy('name')->limit(8)->get()
            ->map(fn (Project $p) => $item('Project', $p->name, $p->stack, $p))
            ->concat(Domain::with('project')->whereLike('domain', $like)->limit(5)->get()
                ->map(fn (Domain $d) => $item('Domain', $d->domain, $d->project->name, $d->project, '#domains')))
            ->concat(Service::with('project')->whereLike('service_name', $like)->limit(5)->get()
                ->map(fn (Service $s) => $item('Service', $s->service_name, $s->project->name, $s->project, '#services')))
            ->concat(Note::with('project')->whereLike('title', $like)->limit(5)->get()
                ->map(fn (Note $n) => $item('Note', $n->title, $n->project->name, $n->project, '#notes')));

        return response()->json(['results' => $results->values()]);
    }
}
