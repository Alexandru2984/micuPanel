<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Note extends Model
{
    use RecordsActivity;

    public const TYPES = ['todo', 'bug', 'idea', 'deploy', 'security', 'maintenance', 'general'];

    protected $fillable = [
        'project_id',
        'title',
        'body',
        'type',
        'pinned',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'pinned' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function activityLabel(): string
    {
        return $this->title;
    }
}
