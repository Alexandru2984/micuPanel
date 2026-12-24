<?php

namespace App\Models;

use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

class UptimeDay extends Model
{
    use MassPrunable;

    public $timestamps = false;

    protected $fillable = ['project_id', 'day', 'checks', 'up'];

    public function prunable()
    {
        return static::where('day', '<', now()->subDays(400)->toDateString());
    }
}
