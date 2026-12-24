<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Rules\RepositoryUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Project::class) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return self::projectRules();
    }

    /**
     * Columns with a database default reject an explicit null, so they are
     * dropped instead of failing on the NOT NULL constraint.
     */
    protected function prepareForValidation(): void
    {
        foreach (['status', 'environment', 'priority'] as $field) {
            if ($this->has($field) && blank($this->input($field))) {
                $this->offsetUnset($field);
                $this->json()->remove($field);
            }
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function projectRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', 'unique:projects,slug'],
            'description' => ['nullable', 'string', 'max:5000'],
            'public_url' => ['nullable', 'url:http,https', 'max:255'],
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
        ];
    }
}
