<?php

namespace Tests\Feature;

use App\Models\Incident;
use App\Models\Project;
use App\Models\UptimeCheck;
use App\Models\UptimeDay;
use App\Models\User;
use App\Services\CertificateInspector;
use App\Support\PublicAddress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MonitoringTest extends TestCase
{
    use RefreshDatabase;

    private function monitored(array $attributes = []): Project
    {
        return Project::factory()->create(['public_url' => 'https://app.example.com', 'status' => 'active', 'monitor_enabled' => true, ...$attributes]);
    }

    private function network(?string $ip = '93.184.215.14'): void
    {
        $this->partialMock(PublicAddress::class, fn (MockInterface $mock) => $mock->shouldReceive('resolve')->andReturn($ip));
        $this->mock(CertificateInspector::class, fn (MockInterface $mock) => $mock->shouldReceive('expiry')->andReturn(now()->addDays(30)));
    }

    public function test_a_healthy_site_is_recorded_as_up(): void
    {
        $this->network();
        Http::fake(['*' => Http::response('', 200)]);
        $project = $this->monitored();
        $updatedAt = $project->updated_at;

        $this->travel(5)->minutes();
        $this->artisan('micupanel:monitor')->assertSuccessful();
        $this->artisan('micupanel:monitor')->assertSuccessful();

        $project->refresh();
        $this->assertTrue($project->is_up);
        $this->assertEquals($updatedAt, $project->updated_at);
        $this->assertSame(30, (int) round(now()->diffInDays($project->ssl_expires_at)));
        $this->assertSame([2, 2], [UptimeDay::sole()->checks, UptimeDay::sole()->up]);
    }

    public function test_an_incident_opens_on_the_second_failure_and_closes_on_recovery(): void
    {
        config(['micupanel.monitor.webhook' => 'https://hooks.example.com/secret']);
        $this->network();
        $status = 200;
        Http::fake([
            'hooks.example.com/*' => Http::response(),
            'app.example.com*' => function () use (&$status) {
                return Http::response('', $status);
            },
        ]);
        $project = $this->monitored();
        $run = fn () => $this->artisan('micupanel:monitor')->assertSuccessful();

        $run();
        $status = 502;
        $run();
        $this->assertTrue($project->refresh()->is_up);
        $this->assertSame(0, Incident::count());

        $run();
        $run();
        $this->assertFalse($project->refresh()->is_up);
        $this->assertSame('HTTP 502', Incident::sole()->cause);

        $status = 200;
        $run();
        $this->assertTrue($project->refresh()->is_up);
        $this->assertNotNull(Incident::sole()->resolved_at);

        $alerts = Http::recorded(fn ($request) => str_contains($request->url(), 'hooks.example.com'));
        $this->assertCount(2, $alerts);
    }

    public function test_connection_errors_do_not_stop_the_other_checks(): void
    {
        $this->network();
        Http::fake([
            'bad.example.com*' => fn () => throw new ConnectionException('cURL error 28: timed out'),
            '*' => Http::response('', 200),
        ]);
        $bad = $this->monitored(['public_url' => 'https://bad.example.com']);
        $good = $this->monitored();

        $this->artisan('micupanel:monitor')->assertSuccessful();

        $this->assertSame('Timed out', UptimeCheck::where('project_id', $bad->id)->sole()->error);
        $this->assertTrue($good->refresh()->is_up);
    }

    public static function privateHosts(): array
    {
        return [['127.0.0.1'], ['10.0.0.5'], ['192.168.1.1'], ['100.64.0.1'], ['169.254.169.254'], ['0.0.0.0'], ['[::1]'], ['[::ffff:127.0.0.1]'], ['[fd00::1]'], ['[64:ff9b::7f00:1]'], ['[2002:7f00:1::]'], ['localhost'], ['2130706433'], ['0x7f.1']];
    }

    #[DataProvider('privateHosts')]
    public function test_internal_addresses_are_never_requested(string $host): void
    {
        Http::fake();
        $this->monitored(['public_url' => "http://{$host}/"]);

        $this->artisan('micupanel:monitor')->assertSuccessful();

        Http::assertNothingSent();
        $this->assertFalse(UptimeCheck::sole()->is_up);
    }

    public function test_changing_the_address_clears_old_results(): void
    {
        $project = $this->monitored();
        $project->forceFill(['is_up' => false, 'failed_checks' => 5])->saveQuietly();
        $project->incidents()->create(['started_at' => now()]);

        $project->update(['public_url' => 'https://new.example.com']);

        $this->assertNull($project->refresh()->is_up);
        $this->assertNotNull(Incident::sole()->resolved_at);
    }

    public function test_the_status_page_only_shows_published_projects_and_no_internals(): void
    {
        $public = $this->monitored(['name' => 'Public One', 'is_public' => true, 'local_path' => '/srv/secret-path', 'notes' => 'private words']);
        $private = $this->monitored(['name' => 'Hidden One']);
        $public->incidents()->create(['cause' => 'cause-detail', 'started_at' => now()->subHour(), 'resolved_at' => now()]);
        $private->incidents()->create(['cause' => 'x', 'started_at' => now()]);

        $this->get('/status')->assertOk()
            ->assertSee('Public One')
            ->assertDontSee('Hidden One')
            ->assertDontSee('secret-path')
            ->assertDontSee('private words')
            ->assertDontSee('cause-detail');
    }

    public function test_pages_render_with_history(): void
    {
        $project = $this->monitored(['is_public' => true]);

        foreach (range(1, 5) as $i) {
            UptimeCheck::create(['project_id' => $project->id, 'is_up' => $i !== 3, 'response_ms' => $i * 40, 'checked_at' => now()->subMinutes($i * 5)]);
        }
        UptimeDay::create(['project_id' => $project->id, 'day' => now()->toDateString(), 'checks' => 5, 'up' => 4]);

        $this->actingAs(User::factory()->create());
        $this->get("/projects/{$project->slug}")->assertOk()->assertSee('80%');
        $this->get('/monitoring')->assertOk()->assertSee('80% up');
    }
}
