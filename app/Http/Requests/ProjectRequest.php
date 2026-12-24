<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Rules\RepositoryUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

abstract class ProjectRequest extends FormRequest
{
    /**
     * Rules shared by the forms, the API and the JSON import. Uniqueness of the
     * slug is added by the concrete requests.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function baseRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            // "create" is taken by the /projects/create page.
            'slug' => ['required', 'string', 'max:255', 'alpha_dash:ascii', Rule::notIn(['create'])],
            'description' => ['nullable', 'string', 'max:5000'],
            'public_url' => ['nullable', 'required_if_accepted:monitor_enabled', 'url:http,https', 'max:255'],
            'primary_domain' => ['nullable', 'string', 'max:255'],
            'repository_url' => ['nullable', 'string', 'max:255', new RepositoryUrl],
            'local_path' => ['nullable', 'string', 'max:255'],
            'stack' => ['nullable', 'string', 'max:255'],
            'status' => ['sometimes', Rule::in(Project::STATUSES)],
            'environment' => ['sometimes', Rule::in(Project::ENVIRONMENTS)],
            'provider' => ['nullable', 'string', 'max:255'],
            'local_port' => ['nullable', 'integer', 'between:1,65535'],
            'systemd_service_name' => ['nullable', 'string', 'max:255'],
            'nginx_config_path' => ['nullable', 'string', 'max:255'],
            'database_type' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:20000'],
            'priority' => ['sometimes', Rule::in(Project::PRIORITIES)],
            'last_deployed_at' => ['nullable', 'date'],
            'last_checked_at' => ['nullable', 'date'],
            'is_favorite' => ['sometimes', 'boolean'],
            'is_public' => ['sometimes', 'boolean'],
            'monitor_enabled' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * The form sends tags as "a, b"; the API may send a list.
     */
    protected static function tagRules(): array
    {
        return [
            'tags' => ['sometimes', 'nullable', 'array', 'max:20'],
            'tags.*' => ['string', 'max:50'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // Columns with a database default reject an explicit null.
        $defaults = array_filter(
            ['status', 'environment', 'priority'],
            fn (string $field) => $this->exists($field) && blank($this->input($field)),
        );

        $input = collect($this->input())->except($defaults);

        if (is_string($input->get('tags'))) {
            $input['tags'] = array_values(array_filter(array_map(trim(...), explode(',', $input['tags']))));
        }

        if ($this->isMethod('POST') && blank($input->get('slug')) && is_string($input->get('name'))) {
            $input['slug'] = Str::slug($input['name']);
        }

        $this->getInputSource()->replace($input->all());
    }

    /**
     * @return array<string, mixed>
     */
    public function projectData(): array
    {
        return $this->safe()->except('tags');
    }
}
