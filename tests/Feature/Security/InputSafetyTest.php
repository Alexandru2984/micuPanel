<?php

namespace Tests\Feature\Security;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InputSafetyTest extends TestCase
{
    use RefreshDatabase;

    public static function unsafeUrls(): array
    {
        return [['javascript://x.com/%0aalert(1)'], ['data://x.com/a'], ['file://x.com/etc/passwd'], ['ftp://x.com']];
    }

    #[DataProvider('unsafeUrls')]
    public function test_public_url_only_accepts_http_and_https(string $url): void
    {
        Sanctum::actingAs(User::factory()->create(), ['read', 'write']);

        $this->postJson('/api/projects', ['name' => 'a', 'slug' => 'a', 'public_url' => $url])
            ->assertJsonValidationErrors('public_url');
    }

    public function test_null_enum_fields_fall_back_to_their_defaults(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['read', 'write']);

        $this->postJson('/api/projects', ['name' => 'a', 'slug' => 'a', 'status' => null])->assertCreated();
        $this->assertDatabaseHas('projects', ['slug' => 'a', 'status' => 'active']);
    }

    public function test_repository_urls_with_embedded_tokens_are_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['read', 'write']);
        $send = fn (string $slug, string $url) => $this->postJson('/api/projects', ['name' => 'a', 'slug' => $slug, 'repository_url' => $url]);

        $send('a', 'https://user:t0ken@github.com/a/b.git')->assertJsonValidationErrors('repository_url');
        $send('b', 'https://t0ken@github.com/a/b.git')->assertJsonValidationErrors('repository_url');
        $send('c', 'https://github.com/a/b.git')->assertCreated();
        $send('d', 'git@github.com:a/b.git')->assertCreated();
        $send('e', 'ssh://git@github.com/a/b.git')->assertCreated();
    }

    public function test_discovery_never_stores_credentials_from_git_remotes(): void
    {
        $dir = sys_get_temp_dir().'/micupanel-test-'.uniqid();
        File::makeDirectory("$dir/app/.git", recursive: true);
        File::put("$dir/app/.git/config", "[remote \"origin\"]\n\turl = https://user:s3cr3t@github.com/a/b.git\n");

        $this->artisan('micupanel:discover', ['--dir' => $dir])->assertSuccessful();
        File::deleteDirectory($dir);

        $this->assertSame('https://github.com/a/b.git', Project::sole()->repositories()->sole()->repo_url);
    }

    public function test_health_probes_do_not_open_sessions(): void
    {
        $this->assertEmpty($this->get('/health')->assertOk()->headers->getCookies());
    }
}
