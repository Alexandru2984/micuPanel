<?php

namespace App\Models;

use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

class UptimeCheck extends Model
{
    use MassPrunable;

    public $timestamps = false;

    protected $fillable = ['project_id', 'is_up', 'status_code', 'response_ms', 'error', 'checked_at'];

    protected function casts(): array
    {
        return ['is_up' => 'boolean', 'checked_at' => 'datetime'];
    }

    public function prunable()
    {
        return static::where('checked_at', '<', now()->subDays(7));
    }
}
