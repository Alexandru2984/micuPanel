<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\Project;
use App\Models\UptimeCheck;
use App\Support\PublicAddress;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class UptimeMonitor
{
    /** Failures in a row before a project counts as down. */
    public const FAILURES_BEFORE_DOWN = 2;

    private const CONCURRENCY = 10;

    public function __construct(
        private PublicAddress $addresses,
        private CertificateInspector $certificates,
    ) {}

    /**
     * @param  Collection<int, Project>  $projects
     */
    public function check(Collection $projects): void
    {
        foreach ($projects->chunk(self::CONCURRENCY) as $chunk) {
            $this->checkChunk($chunk->keyBy('id'));
        }
    }

    /**
     * @param  Collection<int, Project>  $projects
     */
    private function checkChunk(Collection $projects): void
    {
        $targets = $projects->map(fn (Project $project) => $this->target($project->public_url));

        foreach ($targets->filter(fn (array $target) => $target['ip'] === null) as $id => $target) {
            $this->store($projects[$id], false, error: 'The host does not resolve to a public address');
        }

        $reachable = $targets->filter(fn (array $target) => $target['ip'] !== null);
        $results = $this->send($reachable, 'HEAD');

        // Not every application answers HEAD, and a retry also filters blips.
        $retry = $reachable->filter(fn (array $target, int $id) => ! $this->isHealthy($results[$id] ?? null));
        $results = array_replace($results, $this->send($retry, 'GET'));

        foreach ($reachable as $id => $target) {
            $result = $results[$id] ?? null;
            $response = $result instanceof Response ? $result : null;

            $this->store(
                $projects[$id],
                $this->isHealthy($result),
                $response?->status(),
                $response ? (int) round(($response->transferStats?->getTransferTime() ?? 0) * 1000) : null,
                match (true) {
                    $this->isHealthy($result) => null,
                    $response !== null => 'HTTP '.$response->status(),
                    default => $this->describe($result),
                },
            );

            $this->refreshCertificate($projects[$id], $target);
        }
    }

    /**
     * @param  Collection<int, array{url: string, host: string, port: int, ip: ?string, https: bool}>  $targets
     * @return array<int, Response|Throwable>
     */
    private function send(Collection $targets, string $method): array
    {
        if ($targets->isEmpty()) {
            return [];
        }

        $responses = Http::pool(fn (Pool $pool) => $targets->map(
            fn (array $target, int $id) => $pool->as((string) $id)
                ->withUserAgent('MicuPanel-Monitor/1.0')
                ->connectTimeout(5)
                ->timeout(10)
                ->withoutRedirecting()
                ->withOptions(['curl' => [CURLOPT_RESOLVE => [
                    "{$target['host']}:{$target['port']}:".(str_contains($target['ip'], ':') ? "[{$target['ip']}]" : $target['ip']),
                ]]])
                ->send($method, $target['url'])
        )->all());

        return collect($responses)->mapWithKeys(fn ($response, $id) => [(int) $id => $response])->all();
    }

    /**
     * A protected or rate-limited service is still a running one.
     */
    private function isHealthy(mixed $result): bool
    {
        return $result instanceof Response
            && ($result->status() < 400 || in_array($result->status(), [401, 403, 405, 429], true));
    }

    /**
     * @return array{url: string, host: string, port: int, ip: ?string, https: bool}
     */
    private function target(string $url): array
    {
        $parts = parse_url($url) ?: [];
        $https = strtolower($parts['scheme'] ?? '') === 'https';
        $host = $parts['host'] ?? '';

        return [
            'url' => $url,
            'host' => $host,
            'port' => $parts['port'] ?? ($https ? 443 : 80),
            'ip' => $host === '' ? null : $this->addresses->resolve($host),
            'https' => $https,
        ];
    }

    private function store(Project $project, bool $isUp, ?int $status = null, ?int $ms = null, ?string $error = null): void
    {
        $now = now();
        $failures = $isUp ? 0 : min($project->failed_checks + 1, 255);
        $wentDown = $project->is_up !== false && $failures >= self::FAILURES_BEFORE_DOWN;
        $recovered = $isUp && $project->is_up === false;

        DB::transaction(function () use ($project, $isUp, $status, $ms, $error, $now, $failures, $wentDown, $recovered) {
            UptimeCheck::create([
                'project_id' => $project->id,
                'is_up' => $isUp,
                'status_code' => $status,
                'response_ms' => $ms,
                'error' => $error ? Str::limit($error, 250) : null,
                'checked_at' => $now,
            ]);

            DB::table('uptime_days')->upsert(
                ['project_id' => $project->id, 'day' => $now->toDateString(), 'checks' => 1, 'up' => (int) $isUp],
                ['project_id', 'day'],
                ['checks' => DB::raw('uptime_days.checks + 1'), 'up' => DB::raw('uptime_days.up + '.(int) $isUp)],
            );

            Project::withoutTimestamps(fn () => $project->forceFill([
                'last_checked_at' => $now,
                'response_ms' => $isUp ? $ms : $project->response_ms,
                'failed_checks' => $failures,
                'is_up' => match (true) {
                    $isUp => true,
                    $wentDown => false,
                    default => $project->is_up,
                },
            ])->saveQuietly());

            if ($wentDown) {
                Incident::create(['project_id' => $project->id, 'cause' => $error, 'started_at' => $now]);
            }

            if ($recovered) {
                $project->incidents()->whereNull('resolved_at')->update(['resolved_at' => $now]);
            }
        });

        if ($wentDown) {
            $this->alert("🔴 {$project->name} is down: {$error}");
        } elseif ($recovered) {
            $this->alert("🟢 {$project->name} is back up");
        }
    }

    /**
     * @param  array{host: string, port: int, ip: ?string, https: bool}  $target
     */
    private function refreshCertificate(Project $project, array $target): void
    {
        if (! $target['https'] || $project->ssl_checked_at?->isAfter(now()->subHours(12))) {
            return;
        }

        $expiry = $this->certificates->expiry($target['host'], $target['ip'], $target['port']);

        Project::withoutTimestamps(fn () => $project->forceFill([
            'ssl_expires_at' => $expiry ?? $project->ssl_expires_at,
            'ssl_checked_at' => now(),
        ])->saveQuietly());
    }

    private function describe(mixed $error): string
    {
        $message = $error instanceof Throwable ? $error->getMessage() : '';

        return match (true) {
            str_contains($message, 'cURL error 28') => 'Timed out',
            str_contains($message, 'cURL error 7') => 'Connection refused',
            str_contains($message, 'cURL error 60'), str_contains($message, 'cURL error 35') => 'TLS error',
            default => 'Connection failed',
        };
    }

    /**
     * "content" is what Discord reads, "text" is what Slack and most generic
     * webhook receivers read.
     */
    private function alert(string $message): void
    {
        if (! $url = config('micupanel.monitor.webhook')) {
            return;
        }

        try {
            Http::timeout(5)->withoutRedirecting()->post($url, ['content' => $message, 'text' => $message])->throw();
        } catch (Throwable $e) {
            // The URL is a secret, so only the exception type is logged.
            logger()->warning('Monitoring webhook failed: '.$e::class);
        }
    }
}
