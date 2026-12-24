<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateProjectRequest extends ProjectRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('project')) ?? false;
    }

    /**
     * Partial updates are allowed: each field is validated only when present.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = self::baseRules() + self::tagRules();
        $rules['slug'][] = Rule::unique('projects', 'slug')->ignore($this->route('project'));

        return array_map(fn (array $rule) => ['sometimes', ...$rule], $rules);
    }
}
