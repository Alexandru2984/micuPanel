<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Activity extends Model
{
    use Prunable;

    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'project_id', 'action', 'description', 'changes', 'ip_address'];

    protected function casts(): array
    {
        return ['changes' => 'array'];
    }

    /**
     * @param  array<string, array{0: mixed, 1: mixed}>|null  $changes
     */
    public static function record(string $action, string $description, ?Project $project = null, ?array $changes = null, ?int $userId = null): self
    {
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

        return self::create([
            'user_id' => $userId ?? auth()->id(),
            'project_id' => $project?->exists ? $project->getKey() : null,
            'action' => $action,
            'description' => Str::limit($description, 250),
            'changes' => $changes ?: null,
            'ip_address' => $request?->ip(),
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function prunable()
    {
        return static::where('created_at', '<', now()->subDays(180));
    }
}
