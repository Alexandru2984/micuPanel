<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Models\Project;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NoteController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Project::class);

        $type = in_array($request->query('type'), Note::TYPES, true) ? $request->query('type') : null;
        $done = $request->query('show') === 'done';

        return view('notes.index', [
            'notes' => Note::with('project:id,name,slug')
                ->when($type, fn ($query) => $query->where('type', $type))
                ->when($done, fn ($query) => $query->whereNotNull('completed_at'), fn ($query) => $query->whereNull('completed_at'))
                ->orderByDesc('pinned')
                ->latest()
                ->paginate(30)
                ->withQueryString(),
            'type' => $type,
            'done' => $done,
            'counts' => Note::whereNull('completed_at')->groupBy('type')->selectRaw('type, count(*) as total')->pluck('total', 'type'),
        ]);
    }

    public function toggle(Note $note): RedirectResponse
    {
        $this->authorize('update', $note->project);

        $note->update(['completed_at' => $note->completed_at ? null : now()]);

        return back()->with('toast', $note->completed_at ? 'Marked as done.' : 'Reopened.');
    }
}
