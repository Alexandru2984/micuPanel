<?php

use App\Models\Activity;
use App\Models\UptimeCheck;
use App\Models\UptimeDay;
use Illuminate\Support\Facades\Schedule;

Schedule::command('micupanel:monitor')->everyFiveMinutes()->withoutOverlapping(10);
Schedule::command('model:prune', ['--model' => [Activity::class, UptimeCheck::class, UptimeDay::class]])->dailyAt('03:10');
Schedule::command('sanctum:prune-expired --hours=24')->dailyAt('03:20');
Schedule::command('auth:clear-resets')->dailyAt('03:30');
