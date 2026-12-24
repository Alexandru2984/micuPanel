<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ProjectController extends Controller
{
    /**
     * Optional filters: q, status, environment, tag.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Project::class);

        return ProjectResource::collection(
            Project::with('tags')->filter($request->query())->orderBy('name')->paginate(50)->withQueryString()
        );
    }

    public function store(StoreProjectRequest $request): JsonResponse
    {
        $project = Project::create($request->projectData())->refresh();

        if ($request->has('tags')) {
            $project->syncTagNames($request->validated('tags') ?? []);
        }

        return (new ProjectResource($project))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Project $project): ProjectResource
    {
        $this->authorize('view', $project);

        return new ProjectResource($project->load([
            'tags', 'domains', 'repositories', 'services', 'projectNotes', 'quickLinks',
        ]));
    }

    public function update(UpdateProjectRequest $request, Project $project): ProjectResource
    {
        $project->update($request->projectData());

        if ($request->has('tags')) {
            $project->syncTagNames($request->validated('tags') ?? []);
        }

        return new ProjectResource($project->load('tags'));
    }

    /**
     * Meant to be called by a deployment script once it finishes.
     */
    public function deployed(Project $project): ProjectResource
    {
        $this->authorize('update', $project);

        $project->markDeployed();

        return new ProjectResource($project);
    }

    public function destroy(Project $project): Response
    {
        $this->authorize('delete', $project);

        $project->delete();

        return response()->noContent();
    }
}
