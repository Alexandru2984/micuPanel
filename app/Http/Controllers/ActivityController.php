<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Project;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Project::class);

        $group = $request->query('group') === 'auth' ? 'auth' : ($request->query('group') === 'changes' ? 'changes' : null);

        return view('activity.index', [
            'activities' => Activity::with(['user:id,name', 'project:id,name,slug'])
                ->when($group === 'auth', fn ($query) => $query->where('action', 'like', 'auth.%'))
                ->when($group === 'changes', fn ($query) => $query->where('action', 'not like', 'auth.%'))
                ->latest('created_at')
                ->latest('id')
                ->paginate(50)
                ->withQueryString(),
            'group' => $group,
        ]);
    }
}
