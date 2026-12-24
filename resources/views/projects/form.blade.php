@php $isNew = ! $project->exists; @endphp
<x-app-layout :title="$isNew ? 'New project' : 'Edit '.$project->name">
    <x-page-header :title="$isNew ? 'New project' : 'Edit '.$project->name" />

    @if ($errors->any())
        <p role="alert" class="mb-5 flex items-center gap-2 rounded-lg bg-bad-soft px-4 py-3 text-sm text-bad"><x-icon name="alert" size="16" />Some fields need another look. Nothing was saved yet.</p>
    @endif

    <form method="POST" action="{{ $isNew ? route('projects.store') : route('projects.update', $project) }}" x-data="slugSync" class="max-w-3xl space-y-6">
        @csrf
        @unless ($isNew) @method('PUT') @endunless

        <section class="card space-y-5 p-5 sm:p-6">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field name="name" label="Name" :value="$project->name" required maxlength="255" x-ref="name" :autofocus="$isNew" />
                @if ($isNew)
                    <x-field name="slug" label="Slug" :value="$project->slug" hint="Used in the address. Left empty, it follows the name." maxlength="255" x-ref="slug" class="font-mono" />
                @else
                    <x-field name="slug" label="Slug" :value="$project->slug" hint="Changing it changes the address of this page." maxlength="255" x-ref="slug" class="font-mono" data-locked />
                @endif
            </div>
            <x-field name="description" label="Description" type="textarea" :value="$project->description" />
            <div class="grid gap-5 sm:grid-cols-3">
                <x-field name="status" label="Status" type="select" :options="App\Models\Project::STATUSES" :value="$project->status" />
                <x-field name="environment" label="Environment" type="select" :options="App\Models\Project::ENVIRONMENTS" :value="$project->environment" />
                <x-field name="priority" label="Priority" type="select" :options="App\Models\Project::PRIORITIES" :value="$project->priority" />
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field name="stack" label="Stack" :value="$project->stack" placeholder="Laravel, Go, Docker" />
                <x-field name="tags" label="Tags" :value="$project->exists ? $project->tags->pluck('name')->implode(', ') : ''" hint="Separated by commas." />
            </div>
        </section>

        <section class="card space-y-5 p-5 sm:p-6">
            <h2 class="section-title">Address and monitoring</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field name="public_url" label="Public URL" type="url" :value="$project->public_url" placeholder="https://example.com" />
                <x-field name="primary_domain" label="Primary domain" :value="$project->primary_domain" placeholder="example.com" />
            </div>
            <div class="space-y-1">
                <x-field name="monitor_enabled" label="Monitor the public URL" type="checkbox" :value="$project->monitor_enabled" hint="Checked every five minutes, including the certificate." />
                <x-field name="is_public" label="Show on the public status page" type="checkbox" :value="$project->is_public" hint="Anyone can see the name, the link and the uptime. Everything else stays private." />
            </div>
        </section>

        <section class="card space-y-5 p-5 sm:p-6">
            <h2 class="section-title">On the server</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field name="local_path" label="Path" :value="$project->local_path" class="font-mono" placeholder="/srv/app" />
                <x-field name="local_port" label="Port" type="number" :value="$project->local_port" min="1" max="65535" inputmode="numeric" />
                <x-field name="systemd_service_name" label="systemd service" :value="$project->systemd_service_name" class="font-mono" placeholder="app.service" />
                <x-field name="nginx_config_path" label="Nginx config" :value="$project->nginx_config_path" class="font-mono" />
                <x-field name="database_type" label="Database" :value="$project->database_type" placeholder="PostgreSQL" />
                <x-field name="provider" label="Hosting provider" :value="$project->provider" />
            </div>
            <x-field name="repository_url" label="Repository" :value="$project->repository_url" class="font-mono" placeholder="git@github.com:you/app.git" />
            <x-field name="notes" label="Notes" type="textarea" rows="5" :value="$project->notes" hint="Do not keep passwords or keys here. Notes are part of every export." />
        </section>

        <div class="flex gap-2">
            <button class="btn btn-primary">{{ $isNew ? 'Create project' : 'Save changes' }}</button>
            <a href="{{ $isNew ? route('projects.index') : route('projects.show', $project) }}" class="btn btn-quiet">Cancel</a>
        </div>
    </form>

    @unless ($isNew)
        <section class="mt-10 max-w-3xl border-t border-line pt-6">
            <h2 class="section-title">Delete this project</h2>
            <p class="mt-1 mb-4 text-sm text-ink-3">Its domains, services, repositories, notes, links and uptime history go with it. This cannot be undone.</p>
            <form method="POST" action="{{ route('projects.destroy', $project) }}" data-confirm="Delete {{ $project->name }} and everything attached to it?">@csrf @method('DELETE')<button class="btn btn-danger">Delete project</button></form>
        </section>
    @endunless
</x-app-layout>
