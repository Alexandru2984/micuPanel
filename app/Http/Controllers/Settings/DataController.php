<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Project;
use App\Services\ProjectImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DataController extends Controller
{
    public function show(): View
    {
        return view('settings.data', ['projects' => Project::count()]);
    }

    public function import(Request $request, ProjectImporter $importer): RedirectResponse
    {
        $this->authorize('create', Project::class);

        $request->validate(['file' => ['required', 'file', 'max:2048', 'extensions:json']]);

        // One summary entry instead of one per imported row.
        $totals = Project::withoutEvents(fn () => $importer->import($request->file('file')->get()));

        $summary = "{$totals['created']} created, {$totals['updated']} updated, {$totals['records']} records";
        Activity::record('data.import', "Imported projects: {$summary}");

        return redirect()->route('projects.index')->with('toast', "Import finished: {$summary}.");
    }
}
