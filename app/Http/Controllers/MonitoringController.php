<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\Project;
use Illuminate\Contracts\View\View;

class MonitoringController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Project::class);

        $projects = Project::monitored()
            ->with(['uptimeDays' => fn ($query) => $query->where('day', '>=', now()->subDays(89)->toDateString())])
            // Down first, then never checked, then healthy.
            ->orderByRaw('case when is_up = false then 0 when is_up is null then 1 else 2 end')
            ->orderBy('name')
            ->get();

        return view('monitoring.index', [
            'projects' => $projects,
            'incidents' => Incident::with('project:id,name,slug')->latest('started_at')->limit(15)->get(),
            'lastCheck' => $projects->max('last_checked_at'),
        ]);
    }
}
