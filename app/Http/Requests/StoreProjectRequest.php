<?php

namespace App\Http\Requests;

use App\Models\Project;

class StoreProjectRequest extends ProjectRequest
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
        $rules = self::baseRules() + self::tagRules();
        $rules['slug'][] = 'unique:projects,slug';

        return $rules;
    }
}
