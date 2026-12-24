<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Repository extends Model
{
    use RecordsActivity;

    public const PROVIDERS = ['GitHub', 'GitLab', 'Bitbucket', 'local', 'other'];

    protected $fillable = [
        'project_id',
        'repo_url',
        'provider',
        'default_branch',
        'notes',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function activityLabel(): string
    {
        return $this->repo_url;
    }
}
