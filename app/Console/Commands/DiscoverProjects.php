<?php

namespace App\Console\Commands;

use App\Models\Project;
use App\Models\Repository;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class DiscoverProjects extends Command
{
    protected $signature = 'micupanel:discover {--dir= : The base directory to scan (default: MICUPANEL_DISCOVER_DIR)}';

    protected $description = 'Auto-discover projects in a directory and add them to MicuPanel';

    private const IGNORED = ['__pycache__', 'apps', 'assets', 'snap', 'vps', 'vazute', 'node_modules', 'vendor'];

    public function handle(): int
    {
        $baseDir = rtrim((string) ($this->option('dir') ?: config('micupanel.discover_dir')), '/');
        $this->info("Scanning $baseDir for projects...");

        if (! is_dir($baseDir)) {
            $this->error("Directory $baseDir does not exist.");

            return self::FAILURE;
        }

        $dirs = array_filter(glob($baseDir.'/*'), 'is_dir');
        $added = 0;
        $updated = 0;

        foreach ($dirs as $dir) {
            $folderName = basename($dir);

            // Skip shared folders and the panel itself
            if (in_array($folderName, self::IGNORED, true) || realpath($dir) === base_path()) {
                continue;
            }

            $slug = Str::slug($folderName);

            if ($slug === '') {
                continue;
            }

            $name = str_replace(['_', '-'], ' ', $folderName);
            $name = ucwords($name);

            $stack = $this->detectStack($dir);
            $repoUrl = $this->detectGitRepo($dir);

            $project = Project::where('local_path', $dir)->first()
                ?? Project::where('slug', $slug)->first();

            if (! $project) {
                $project = Project::create([
                    'name' => $name,
                    'slug' => $slug,
                    'local_path' => $dir,
                    'stack' => $stack,
                    'status' => 'experimental',
                    'environment' => 'local',
                    'priority' => 'medium',
                ]);
                $added++;
                $this->line("Added: $name ($stack)");
            } else {
                $project->update([
                    'local_path' => $dir,
                    'stack' => $stack ?: $project->stack,
                ]);
                $updated++;
                $this->line("Updated: $name");
            }

            if ($repoUrl) {
                $provider = 'other';
                if (str_contains($repoUrl, 'github.com')) {
                    $provider = 'GitHub';
                } elseif (str_contains($repoUrl, 'gitlab.com')) {
                    $provider = 'GitLab';
                } elseif (str_contains($repoUrl, 'bitbucket.org')) {
                    $provider = 'Bitbucket';
                }

                Repository::firstOrCreate(
                    ['project_id' => $project->id, 'repo_url' => $repoUrl],
                    ['provider' => $provider]
                );
            }
        }

        $this->info("Discovery complete! Added: $added, Updated: $updated.");

        return self::SUCCESS;
    }

    private function detectStack(string $dir): string
    {
        $stacks = [];
        if (file_exists($dir.'/artisan')) {
            $stacks[] = 'Laravel';
        }
        if (file_exists($dir.'/composer.json') && ! in_array('Laravel', $stacks)) {
            $stacks[] = 'PHP';
        }
        if (file_exists($dir.'/package.json')) {
            $stacks[] = 'Node.js/JS';
        }
        if (file_exists($dir.'/Gemfile')) {
            $stacks[] = 'Ruby';
        }
        if (file_exists($dir.'/Cargo.toml')) {
            $stacks[] = 'Rust';
        }
        if (file_exists($dir.'/go.mod')) {
            $stacks[] = 'Go';
        }
        if (file_exists($dir.'/requirements.txt') || file_exists($dir.'/pyproject.toml') || file_exists($dir.'/main.py')) {
            $stacks[] = 'Python';
        }
        if (file_exists($dir.'/mix.exs')) {
            $stacks[] = 'Elixir';
        }
        if (file_exists($dir.'/project.clj') || file_exists($dir.'/deps.edn')) {
            $stacks[] = 'Clojure';
        }
        if (file_exists($dir.'/docker-compose.yml') || file_exists($dir.'/Dockerfile')) {
            $stacks[] = 'Docker';
        }
        if (file_exists($dir.'/Project.toml')) {
            $stacks[] = 'Julia';
        }
        if (file_exists($dir.'/nim.cfg') || count(glob($dir.'/*.nim')) > 0) {
            $stacks[] = 'Nim';
        }
        if (count(glob($dir.'/*.rkt')) > 0) {
            $stacks[] = 'Racket';
        }
        if (file_exists($dir.'/Package.swift')) {
            $stacks[] = 'Swift';
        }

        return implode(' + ', $stacks);
    }

    private function detectGitRepo(string $dir): ?string
    {
        $configPath = $dir.'/.git/config';
        if (file_exists($configPath)) {
            $content = file_get_contents($configPath);
            preg_match('/url\s*=\s*(.+)/', $content, $matches);
            if (! empty($matches[1])) {
                return self::withoutCredentials(trim($matches[1]));
            }
        }

        return null;
    }

    /**
     * Remotes cloned over HTTPS often embed an access token
     * (https://user:token@host/...). Never copy it into the database.
     */
    public static function withoutCredentials(string $url): string
    {
        return preg_replace('#^([a-z][a-z0-9+.-]*://)[^/@]*@#i', '$1', $url);
    }
}
