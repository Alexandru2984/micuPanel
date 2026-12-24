<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Support\ProjectRecordType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Domains, repositories, services, notes and links of a project.
 */
class ProjectRecordController extends Controller
{
    public function store(Request $request, Project $project, ProjectRecordType $type): RedirectResponse
    {
        $this->authorize('update', $project);

        $project->{$type->relation()}()->create($this->validated($request, $type, "{$type->value}-new"));

        return $this->backTo($project, $type)->with('toast', ucfirst($type->singular()).' added.');
    }

    public function update(Request $request, Project $project, ProjectRecordType $type, int $record): RedirectResponse
    {
        $this->authorize('update', $project);

        $this->find($project, $type, $record)->update($this->validated($request, $type, "{$type->value}-{$record}"));

        return $this->backTo($project, $type)->with('toast', ucfirst($type->singular()).' saved.');
    }

    public function destroy(Project $project, ProjectRecordType $type, int $record): RedirectResponse
    {
        $this->authorize('update', $project);

        $this->find($project, $type, $record)->delete();

        return $this->backTo($project, $type)->with('toast', ucfirst($type->singular()).' deleted.');
    }

    /**
     * Looked up through the project, so an id from another one is a 404.
     */
    private function find(Project $project, ProjectRecordType $type, int $record): Model
    {
        return $project->{$type->relation()}()->findOrFail($record);
    }

    private function validated(Request $request, ProjectRecordType $type, string $bag): array
    {
        return $request->validateWithBag($bag, $type->rules());
    }

    private function backTo(Project $project, ProjectRecordType $type): RedirectResponse
    {
        return redirect()->to(route('projects.show', $project).'#'.$type->value);
    }
}
