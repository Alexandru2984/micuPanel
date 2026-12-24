<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Sample data for local development and screenshots. Safe to run repeatedly.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('The demo seeder creates a publicly known login and cannot run in production.');
        }

        User::firstOrCreate(
            ['email' => 'admin@micupanel.test'],
            [
                'name' => 'Demo Admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        // name, description, stack, status, environment, port, tags, monitored, public, favorite, typical ms, bad days ago
        $samples = [
            ['Orchard Shop', 'Online store with checkout, stock and invoices.', 'Laravel, PostgreSQL', 'active', 'production', 8010, ['client', 'php'], true, true, true, 180, [41]],
            ['Field Notes', 'Personal blog, rebuilt on every push.', 'Astro', 'active', 'production', 8021, ['static'], true, true, true, 60, []],
            ['Ledger API', 'Accounting service used by the shop.', 'Go, PostgreSQL', 'active', 'production', 9000, ['client', 'api'], true, true, false, 35, [12, 13]],
            ['Photo Vault', 'Family photo archive with face search.', 'Rust, SQLite', 'active', 'production', 8450, ['home'], true, false, true, 240, [3, 30, 66]],
            ['Weather Station', 'Collects readings from the balcony sensors.', 'Python, FastAPI', 'experimental', 'demo', 8700, ['home', 'python'], false, false, false, 0, []],
            ['Queue Dashboard', 'Shows workers and failed jobs.', 'Elixir, Phoenix', 'paused', 'staging', 4000, ['api'], false, false, false, 0, []],
            ['Old Portfolio', 'Kept for the links that still point to it.', 'PHP', 'archived', 'production', 8003, ['php', 'static'], false, false, false, 0, []],
            ['Mail Relay', 'Transactional email for the other projects.', 'Docker', 'broken', 'production', 2525, ['infrastructure'], false, false, false, 0, []],
        ];

        foreach ($samples as [$name, $description, $stack, $status, $environment, $port, $tags, $monitored, $public, $favorite, $ms, $badDays]) {
            $slug = str($name)->slug()->toString();

            if (Project::where('slug', $slug)->exists()) {
                continue;
            }

            $project = Project::create([
                'name' => $name,
                'slug' => $slug,
                'description' => $description,
                'stack' => $stack,
                'status' => $status,
                'environment' => $environment,
                'priority' => $favorite ? 'high' : 'medium',
                'public_url' => "https://{$slug}.example.com",
                'primary_domain' => "{$slug}.example.com",
                'local_path' => "/srv/{$slug}",
                'local_port' => $port,
                'systemd_service_name' => "{$slug}.service",
                'nginx_config_path' => "/etc/nginx/sites-available/{$slug}",
                'repository_url' => "git@github.com:example/{$slug}.git",
                'is_favorite' => $favorite,
                'is_public' => $public,
                'monitor_enabled' => $monitored,
                'last_deployed_at' => now()->subHours($port % 200),
            ]);

            $project->syncTagNames($tags);
            $project->domains()->create(['domain' => "{$slug}.example.com", 'type' => 'primary', 'ssl_enabled' => true, 'cloudflare_enabled' => $public]);
            $project->repositories()->create(['repo_url' => "git@github.com:example/{$slug}.git", 'provider' => 'GitHub', 'default_branch' => 'main']);
            $project->services()->create(['service_name' => "{$slug}.service", 'service_type' => 'systemd', 'local_port' => $port, 'log_hint' => "journalctl -u {$slug}"]);

            if ($monitored) {
                $this->history($project, $ms, $badDays);
            }
        }

        $this->notes();
    }

    /**
     * Invented uptime history: 90 daily rows, one day of checks, one incident per bad day.
     *
     * @param  array<int, int>  $badDays
     */
    private function history(Project $project, int $ms, array $badDays): void
    {
        $days = $checks = [];

        for ($ago = 89; $ago >= 0; $ago--) {
            $days[] = ['project_id' => $project->id, 'day' => now()->subDays($ago)->toDateString(), 'checks' => 288, 'up' => in_array($ago, $badDays, true) ? 262 + $ago % 20 : 288];
        }

        for ($step = 287; $step >= 0; $step--) {
            $wave = 1 + 0.25 * sin($step / 23) + 0.12 * sin($step * 1.7) + ($step % 71 === 0 ? 0.9 : 0);
            $checks[] = ['project_id' => $project->id, 'is_up' => true, 'status_code' => 200, 'response_ms' => (int) ($ms * $wave), 'checked_at' => now()->subMinutes($step * 5)];
        }

        DB::table('uptime_days')->insert($days);
        DB::table('uptime_checks')->insert($checks);

        foreach ($badDays as $ago) {
            $start = now()->subDays($ago)->setTime(4, 20);
            $project->incidents()->create(['cause' => 'HTTP 502', 'started_at' => $start, 'resolved_at' => $start->copy()->addMinutes(25 + $ago)]);
        }

        Project::withoutTimestamps(fn () => $project->forceFill([
            'is_up' => true,
            'response_ms' => $ms,
            'last_checked_at' => now()->subMinutes(2),
            'ssl_expires_at' => now()->addDays($project->slug === 'photo-vault' ? 9 : 64),
            'ssl_checked_at' => now(),
        ])->saveQuietly());
    }

    private function notes(): void
    {
        $notes = [
            ['orchard-shop', 'todo', 'Move invoices to the new template', "The accountant needs the VAT number on every page.\nAsk for a sample first.", true],
            ['ledger-api', 'bug', 'Rounding differs on refunds', 'Off by one cent when a refund covers part of a line.', false],
            ['photo-vault', 'security', 'Rotate the backup key', 'Due before the end of the month.', true],
            ['mail-relay', 'bug', 'Queue stops after a restart', 'The worker starts before the network is up.', false],
            ['field-notes', 'idea', 'Add an RSS feed per tag', 'Two readers asked for it.', false],
        ];

        foreach ($notes as [$slug, $type, $title, $body, $pinned]) {
            Project::where('slug', $slug)->first()?->projectNotes()->firstOrCreate(['title' => $title], compact('type', 'body', 'pinned'));
        }
    }
}
