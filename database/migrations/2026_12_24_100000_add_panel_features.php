<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->boolean('is_favorite')->default(false);
            $table->boolean('is_public')->default(false);
            $table->boolean('monitor_enabled')->default(false);
            $table->boolean('is_up')->nullable();
            $table->unsignedInteger('response_ms')->nullable();
            $table->unsignedTinyInteger('failed_checks')->default(0);
            $table->timestamp('ssl_expires_at')->nullable();
            $table->timestamp('ssl_checked_at')->nullable();

            $table->index('status');
            $table->index('monitor_enabled');
        });

        Schema::table('notes', function (Blueprint $table) {
            $table->timestamp('completed_at')->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->unsignedBigInteger('two_factor_last_step')->nullable();
        });

        // The pivot had no uniqueness guarantee; keep the oldest of any duplicates.
        DB::table('project_tag')
            ->whereNotIn('id', DB::table('project_tag')->selectRaw('min(id)')->groupBy('project_id', 'tag_id'))
            ->delete();

        Schema::table('project_tag', function (Blueprint $table) {
            $table->unique(['project_id', 'tag_id']);
        });

        // Raw probes, kept for a few days.
        Schema::create('uptime_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_up');
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->unsignedInteger('response_ms')->nullable();
            $table->string('error')->nullable();
            $table->timestamp('checked_at')->index();

            $table->index(['project_id', 'checked_at']);
        });

        // One row per project and day, so long ranges stay cheap to read.
        Schema::create('uptime_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->unsignedInteger('checks')->default(0);
            $table->unsignedInteger('up')->default(0);

            $table->unique(['project_id', 'day']);
        });

        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('cause')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('resolved_at')->nullable();

            $table->index(['project_id', 'resolved_at']);
        });

        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 60);
            $table->string('description');
            $table->json('changes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
        Schema::dropIfExists('incidents');
        Schema::dropIfExists('uptime_days');
        Schema::dropIfExists('uptime_checks');

        Schema::table('project_tag', fn (Blueprint $table) => $table->dropUnique(['project_id', 'tag_id']));

        Schema::table('users', fn (Blueprint $table) => $table->dropColumn([
            'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'two_factor_last_step',
        ]));

        Schema::table('notes', fn (Blueprint $table) => $table->dropColumn('completed_at'));

        Schema::table('projects', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['monitor_enabled']);
            $table->dropColumn([
                'is_favorite', 'is_public', 'monitor_enabled', 'is_up', 'response_ms',
                'failed_checks', 'ssl_expires_at', 'ssl_checked_at',
            ]);
        });
    }
};
