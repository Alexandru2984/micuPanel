<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory, RecordsActivity;

    public const STATUSES = ['active', 'paused', 'broken', 'archived', 'experimental'];

    public const ENVIRONMENTS = ['production', 'staging', 'demo', 'local'];

    public const PRIORITIES = ['low', 'medium', 'high'];

    /**
     * Mass-assignable attributes. Explicitly listed (never `$guarded = []`)
     * so untrusted request payloads cannot set unexpected columns.
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'public_url',
        'primary_domain',
        'repository_url',
        'local_path',
        'stack',
        'status',
        'environment',
        'provider',
        'local_port',
        'systemd_service_name',
        'nginx_config_path',
        'database_type',
        'notes',
        'priority',
        'last_deployed_at',
        'last_checked_at',
        'is_favorite',
        'is_public',
        'monitor_enabled',
    ];

    protected function casts(): array
    {
        return [
            'local_port' => 'integer',
            'last_deployed_at' => 'datetime',
            'last_checked_at' => 'datetime',
            'ssl_expires_at' => 'datetime',
            'ssl_checked_at' => 'datetime',
            'is_favorite' => 'boolean',
            'is_public' => 'boolean',
            'monitor_enabled' => 'boolean',
            'is_up' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Old results say nothing about a new address.
        static::updating(function (self $project) {
            if ($project->isDirty(['public_url', 'monitor_enabled'])) {
                $project->forceFill([
                    'is_up' => null,
                    'response_ms' => null,
                    'failed_checks' => 0,
                    'ssl_expires_at' => null,
                    'ssl_checked_at' => null,
                ]);
                $project->incidents()->whereNull('resolved_at')->update(['resolved_at' => now()]);
            }
        });
    }

    public function activityLabel(): string
    {
        return $this->name;
    }

    public function scopeMonitored(Builder $query): void
    {
        $query->where('monitor_enabled', true)->whereNotNull('public_url')->where('status', '!=', 'archived');
    }

    /**
     * Free-text match over the fields people actually look projects up by.
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        $query->where(function (Builder $query) use ($term) {
            foreach (['name', 'slug', 'description', 'stack', 'primary_domain', 'public_url', 'local_path', 'systemd_service_name'] as $column) {
                $query->orWhereLike($column, self::likePattern($term));
            }

            $query->orWhereHas('tags', fn (Builder $tags) => $tags->whereLike('name', self::likePattern($term)));

            if (ctype_digit($term)) {
                $query->orWhere('local_port', (int) $term);
            }
        });
    }

    /**
     * SQLite has no default LIKE escape character, so a typed "%" is dropped
     * instead of matching everything.
     */
    public static function likePattern(string $term): string
    {
        return '%'.str_replace('%', '', $term).'%';
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $value = fn (string $key) => is_string($filters[$key] ?? null) ? trim($filters[$key]) : '';

        $query
            ->when($value('q') !== '', fn (Builder $q) => $q->search(Str::limit($value('q'), 100, '')))
            ->when(in_array($value('status'), self::STATUSES, true), fn (Builder $q) => $q->where('status', $value('status')))
            ->when(in_array($value('environment'), self::ENVIRONMENTS, true), fn (Builder $q) => $q->where('environment', $value('environment')))
            ->when($value('tag') !== '', fn (Builder $q) => $q->whereHas('tags', fn (Builder $t) => $t->where('slug', $value('tag'))));
    }

    /**
     * @param  array<int, string>  $names
     */
    public function syncTagNames(array $names): void
    {
        $ids = collect($names)
            ->map(fn (string $name) => trim($name))
            ->filter(fn (string $name) => Str::slug($name) !== '')
            ->unique(fn (string $name) => Str::slug($name))
            ->map(fn (string $name) => Tag::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id);

        $this->tags()->sync($ids);

        Tag::doesntHave('projects')->delete();
    }

    public function markDeployed(): void
    {
        $this->forceFill(['last_deployed_at' => now()])->saveQuietly();

        Activity::record('project.deployed', "Deployed “{$this->name}”", $this);
    }

    /**
     * Uptime over the last $days as a percentage, or null without data.
     */
    public function uptime(int $days = 90): ?float
    {
        $rows = $this->uptimeDays->where('day', '>=', now()->subDays($days - 1)->toDateString());
        $checks = $rows->sum('checks');

        return $checks > 0 ? round($rows->sum('up') / $checks * 100, 2) : null;
    }

    public function sslDaysLeft(): ?int
    {
        return $this->ssl_expires_at ? (int) now()->diffInDays($this->ssl_expires_at) : null;
    }

    public function uptimeChecks(): HasMany
    {
        return $this->hasMany(UptimeCheck::class);
    }

    public function uptimeDays(): HasMany
    {
        return $this->hasMany(UptimeDay::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function domains(): HasMany
    {
        return $this->hasMany(Domain::class);
    }

    public function repositories(): HasMany
    {
        return $this->hasMany(Repository::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    /**
     * Project notes (Note records). Named projectNotes() to avoid shadowing
     * the free-text `notes` column, which otherwise always wins on $project->notes.
     */
    public function projectNotes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    public function quickLinks(): HasMany
    {
        return $this->hasMany(QuickLink::class);
    }
}
