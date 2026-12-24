<?php

namespace App\Console\Commands;

use App\Models\Project;
use App\Services\UptimeMonitor;
use Illuminate\Console\Command;

class MonitorProjects extends Command
{
    protected $signature = 'micupanel:monitor';

    protected $description = 'Check every monitored project and record its uptime';

    public function handle(UptimeMonitor $monitor): int
    {
        $projects = Project::monitored()->get();
        $monitor->check($projects);

        $this->info("Checked {$projects->count()} projects, {$projects->where('failed_checks', '>', 0)->count()} failing.");

        return self::SUCCESS;
    }
}
