<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Incident extends Model
{
    public $timestamps = false;

    protected $fillable = ['project_id', 'cause', 'started_at', 'resolved_at'];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'resolved_at' => 'datetime'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function duration(): string
    {
        return $this->started_at->diffForHumans($this->resolved_at ?? now(), ['syntax' => true, 'parts' => 2, 'short' => true]);
    }
}
