<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuickLink extends Model
{
    use RecordsActivity;

    public const TYPES = ['public', 'repo', 'docs', 'grafana', 'sentry', 'uptime', 'admin', 'other'];

    protected $fillable = [
        'project_id',
        'label',
        'url',
        'type',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function activityLabel(): string
    {
        return $this->label;
    }
}
