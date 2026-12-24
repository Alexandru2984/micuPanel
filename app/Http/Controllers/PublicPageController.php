<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\Project;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

/**
 * Pages anyone can open. They are stateless, and the status page only ever
 * exposes projects that were explicitly published.
 */
class PublicPageController extends Controller
{
    public function home(): View
    {
        return view('public.home');
    }

    public function status(): View
    {
        $projects = Project::monitored()
            ->where('is_public', true)
            ->with(['uptimeDays' => fn ($query) => $query->where('day', '>=', now()->subDays(89)->toDateString())])
            ->orderBy('name')
            ->get(['id', 'name', 'public_url', 'is_up', 'last_checked_at']);

        return view('public.status', [
            'projects' => $projects,
            'incidents' => Incident::with('project:id,name')
                ->whereIn('project_id', $projects->modelKeys())
                ->where('started_at', '>=', now()->subDays(30))
                ->latest('started_at')
                ->limit(20)
                ->get(['id', 'project_id', 'started_at', 'resolved_at']),
        ]);
    }

    public function sitemap(): Response
    {
        return response()
            ->view('public.sitemap', ['urls' => [route('home'), route('status')]])
            ->header('Content-Type', 'application/xml');
    }
}
