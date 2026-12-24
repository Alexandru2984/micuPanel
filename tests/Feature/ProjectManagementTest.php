<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use App\Support\ProjectRecordType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_a_project_is_created_with_a_generated_slug_and_tags(): void
    {
        $this->post('/projects', ['name' => 'My Café App', 'status' => 'active', 'tags' => 'PHP, client , php'])
            ->assertRedirect('/projects/my-cafe-app');

        $project = Project::where('slug', 'my-cafe-app')->sole();
        $this->assertSame(['PHP', 'client'], $project->tags->pluck('name')->all());
    }

    public function test_the_create_page_address_cannot_be_taken_by_a_project(): void
    {
        $this->post('/projects', ['name' => 'Create'])->assertSessionHasErrors('slug');
    }

    public function test_monitoring_needs_a_public_url(): void
    {
        $this->post('/projects', ['name' => 'A', 'monitor_enabled' => '1'])->assertSessionHasErrors('public_url');
    }

    public function test_updating_keeps_the_slug_unique_and_drops_unused_tags(): void
    {
        Project::factory()->create(['slug' => 'taken']);
        $project = Project::factory()->create(['slug' => 'mine']);
        $project->syncTagNames(['old']);

        $this->put('/projects/mine', ['name' => 'Mine', 'slug' => 'taken'])->assertSessionHasErrors('slug');
        $this->put('/projects/mine', ['name' => 'Mine', 'slug' => 'mine', 'tags' => 'new'])->assertRedirect('/projects/mine');

        $this->assertSame(['new'], Tag::pluck('name')->all());
    }

    public static function records(): array
    {
        return [
            ['domains', ['domain' => 'example.com', 'type' => 'primary'], ['domain' => 'not a domain']],
            ['repositories', ['repo_url' => 'git@github.com:a/b.git', 'provider' => 'GitHub', 'default_branch' => 'main'], ['repo_url' => 'https://u:p@github.com/a/b']],
            ['services', ['service_name' => 'app.service', 'service_type' => 'systemd', 'local_port' => 80], ['local_port' => 70000]],
            ['notes', ['title' => 'T', 'body' => 'B', 'type' => 'todo'], ['type' => 'nope']],
            ['links', ['label' => 'L', 'url' => 'https://example.com', 'type' => 'docs'], ['url' => 'javascript:alert(1)']],
        ];
    }

    #[DataProvider('records')]
    public function test_records_can_be_added_changed_and_removed(string $type, array $valid, array $invalid): void
    {
        $project = Project::factory()->create();
        $relation = ProjectRecordType::from($type)->relation();

        $this->post("/projects/{$project->slug}/{$type}", [...$valid, ...$invalid])
            ->assertSessionHasErrorsIn("{$type}-new", array_keys($invalid));
        $this->assertSame(0, $project->{$relation}()->count());

        $this->post("/projects/{$project->slug}/{$type}", $valid)->assertSessionHasNoErrors();
        $record = $project->{$relation}()->sole();

        $this->put("/projects/{$project->slug}/{$type}/{$record->id}", $valid)->assertSessionHasNoErrors();
        $this->get("/projects/{$project->slug}")->assertOk()->assertSee($record->activityLabel());
        $this->delete("/projects/{$project->slug}/{$type}/{$record->id}")->assertRedirect();
        $this->assertModelMissing($record);
    }

    public function test_a_record_cannot_be_reached_through_another_project(): void
    {
        [$mine, $other] = Project::factory()->count(2)->create();
        $note = $other->projectNotes()->create(['title' => 'T', 'body' => 'B', 'type' => 'todo']);

        $this->delete("/projects/{$mine->slug}/notes/{$note->id}")->assertNotFound();
        $this->post("/projects/{$mine->slug}/users", [])->assertNotFound();
        $this->assertModelExists($note);
    }

    public function test_filters_and_search_find_the_right_projects(): void
    {
        Project::factory()->create(['name' => 'Alpha', 'status' => 'active', 'local_port' => 8123]);
        Project::factory()->create(['name' => 'Beta', 'status' => 'broken', 'local_port' => 9000]);

        $this->get('/projects?status=broken')->assertSee('Beta')->assertDontSee('Alpha');
        $this->get('/projects?q=8123')->assertSee('Alpha')->assertDontSee('Beta');
        $this->get('/projects?q[]=x&status[]=y&sort[]=z&page[]=2')->assertOk();
        $this->get('/notes?type[]=x&show[]=y')->assertOk();
        $this->get('/activity?group[]=x')->assertOk();
        $this->getJson('/search?q[]=x')->assertOk();
        $this->getJson('/search?q=alp')->assertJsonPath('results.0.label', 'Alpha')->assertJsonCount(1, 'results');
        $this->getJson('/search?q=%25%25')->assertOk();
    }

    public function test_notes_can_be_completed_and_reopened(): void
    {
        $note = Project::factory()->create()->projectNotes()->create(['title' => 'Fix it', 'body' => 'B', 'type' => 'bug']);

        $this->post("/notes/{$note->id}/toggle");
        $this->assertNotNull($note->refresh()->completed_at);
        $this->get('/notes')->assertDontSee('Fix it');
        $this->get('/notes?show=done')->assertSee('Fix it');

        $this->post("/notes/{$note->id}/toggle");
        $this->assertNull($note->refresh()->completed_at);
    }

    public function test_changes_are_logged_with_old_and_new_values(): void
    {
        $project = Project::factory()->create(['name' => 'Before', 'status' => 'active']);
        $this->put("/projects/{$project->slug}", ['name' => 'After', 'slug' => $project->slug]);

        $entry = Activity::where('action', 'project.updated')->sole();
        $this->assertSame(['name' => ['Before', 'After']], $entry->changes);
        $this->assertSame(auth()->id(), $entry->user_id);

        $this->delete("/projects/{$project->slug}");
        $this->assertSame(1, Activity::where('action', 'project.deleted')->count());
        $this->get('/activity')->assertOk()->assertSee('Deleted project');
    }

    public function test_stored_markup_is_escaped_everywhere(): void
    {
        $evil = '<script>alert(1)</script>';
        $project = Project::factory()->create(['name' => $evil, 'description' => $evil, 'notes' => $evil, 'is_favorite' => true]);
        $project->projectNotes()->create(['title' => $evil, 'body' => $evil, 'type' => 'todo']);
        $project->syncTagNames(["{$evil} x"]);

        foreach (['/dashboard', '/projects', "/projects/{$project->slug}", "/projects/{$project->slug}/edit", '/notes', '/activity'] as $url) {
            $this->get($url)->assertOk()->assertDontSee($evil, false);
        }
    }

    public function test_guests_cannot_reach_any_private_route(): void
    {
        $project = Project::factory()->create();
        auth()->logout();

        foreach (['/projects/create', "/projects/{$project->slug}", '/monitoring', '/notes', '/activity', '/search?q=ab', '/settings/security', '/settings/tokens', '/settings/data', '/settings/data/projects.json', '/settings/data/projects.csv'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }

        $this->delete("/projects/{$project->slug}")->assertRedirect('/login');
        $this->post("/projects/{$project->slug}/notes", [])->assertRedirect('/login');
        $this->assertModelExists($project);
    }
}
