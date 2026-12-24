<?php

namespace App\Models\Concerns;

use App\Models\Activity;
use App\Models\Project;
use Illuminate\Support\Str;

/**
 * Writes an audit entry whenever a user-managed model changes.
 */
trait RecordsActivity
{
    abstract public function activityLabel(): string;

    public static function bootRecordsActivity(): void
    {
        static::created(fn (self $model) => $model->recordActivity('created'));
        static::deleted(fn (self $model) => $model->recordActivity('deleted'));

        static::updated(function (self $model) {
            $changes = $model->activityChanges();

            if ($changes !== []) {
                $model->recordActivity('updated', $changes);
            }
        });
    }

    /**
     * @return array<string, array{0: mixed, 1: mixed}>
     */
    private function activityChanges(): array
    {
        $ignored = [
            'updated_at', 'last_checked_at', 'is_favorite', 'is_up', 'response_ms',
            'failed_checks', 'ssl_expires_at', 'ssl_checked_at',
        ];
        $short = fn (mixed $value) => is_string($value) ? Str::limit($value, 120) : $value;

        return collect($this->getChanges())
            ->except($ignored)
            ->map(fn ($new, $key) => [$short($this->getRawOriginal($key)), $short($new)])
            ->all();
    }

    private function recordActivity(string $verb, ?array $changes = null): void
    {
        $type = Str::snake(class_basename($this));
        $project = $this instanceof Project ? $this : $this->project;
        $where = $this instanceof Project || ! $project ? '' : " in {$project->name}";

        Activity::record(
            "{$type}.{$verb}",
            ucfirst($verb).' '.str_replace('_', ' ', $type)." “{$this->activityLabel()}”{$where}",
            $verb === 'deleted' && $this instanceof Project ? null : $project,
            $changes,
        );
    }
}
