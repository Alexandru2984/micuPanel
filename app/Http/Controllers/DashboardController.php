<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Domain;
use App\Models\Note;
use App\Models\Project;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $byStatus = Project::query()
            ->groupBy('status')
            ->selectRaw('status, count(*) as total')
            ->pluck('total', 'status');

        $monitored = Project::monitored()->orderBy('name')->get();

        return view('dashboard', [
            'stats' => [
                'projects' => (int) $byStatus->sum(),
                'active' => (int) ($byStatus['active'] ?? 0),
                'up' => $monitored->where('is_up', true)->count(),
                'monitored' => $monitored->count(),
                'domains' => Domain::count(),
                'open_notes' => Note::whereNull('completed_at')->count(),
            ],
            'by_status' => collect(Project::STATUSES)->mapWithKeys(fn (string $s) => [$s => (int) ($byStatus[$s] ?? 0)]),
            'down' => $monitored->where('is_up', false),
            'expiring' => $monitored->filter(fn (Project $p) => $p->ssl_expires_at && $p->sslDaysLeft() < 14),
            'broken' => Project::where('status', 'broken')->orderBy('name')->limit(10)->get(),
            'favorites' => Project::where('is_favorite', true)->orderBy('name')->limit(8)->get(),
            'recent_projects' => Project::latest('updated_at')->limit(6)->get(),
            'todos' => Note::with('project:id,name,slug')->whereNull('completed_at')->whereIn('type', ['todo', 'bug', 'security'])
                ->orderByDesc('pinned')->latest()->limit(6)->get(),
            'activities' => Activity::with(['user:id,name', 'project:id,name,slug'])->where('action', 'not like', 'auth.%')->latest('created_at')->latest('id')->limit(8)->get(),
        ]);
    }
}
