<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user)->withSession(['auth.password_confirmed_at' => time()]);
    }

    public function test_tokens_are_shown_once_and_can_be_revoked(): void
    {
        $this->post('/settings/tokens', ['name' => 'CI', 'access' => 'read', 'days' => 30])->assertSessionHas('plain_token');

        $token = PersonalAccessToken::sole();
        $this->assertSame(['read'], $token->abilities);
        $this->assertTrue($token->expires_at->isFuture());

        $plain = session('plain_token');
        $this->get('/settings/tokens')->assertSee($plain);
        $this->get('/settings/tokens')->assertDontSee($plain);

        $this->delete("/settings/tokens/{$token->id}")->assertRedirect();
        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_tokens_of_another_account_are_out_of_reach(): void
    {
        $token = User::factory()->create()->createToken('theirs')->accessToken;

        $this->delete("/settings/tokens/{$token->id}")->assertNotFound();
        $this->get('/settings/tokens')->assertDontSee('theirs');
        $this->assertModelExists($token);
    }

    public function test_devices_can_be_signed_out_without_exposing_session_ids(): void
    {
        config(['session.driver' => 'database']);
        $this->withSession(['auth.password_confirmed_at' => time()]);
        $other = User::factory()->create();
        $row = fn (string $id, int $user) => ['id' => $id, 'user_id' => $user, 'ip_address' => '198.51.100.7', 'user_agent' => 'Firefox/130 Linux', 'payload' => '', 'last_activity' => time()];
        DB::table('sessions')->insert([$row('session-mine', $this->user->id), $row('session-theirs', $other->id)]);

        $this->get('/settings/security')->assertOk()->assertSee('Firefox on Linux')->assertDontSee('session-mine')->assertDontSee('session-theirs');

        $rememberToken = $this->user->remember_token;
        $key = fn (string $id) => hash_hmac('sha256', $id, config('app.key'));
        $this->delete('/settings/security/sessions/'.$key('session-theirs'))->assertNotFound();
        $this->delete('/settings/security/sessions/'.$key('session-mine'))->assertRedirect();

        $this->assertSame(['session-theirs'], DB::table('sessions')->whereIn('id', ['session-mine', 'session-theirs'])->pluck('id')->all());
        $this->assertNotSame($rememberToken, $this->user->fresh()->remember_token);
    }

    public function test_an_export_can_be_imported_again(): void
    {
        $project = Project::factory()->create(['slug' => 'one', 'name' => 'One']);
        $project->syncTagNames(['php']);
        $project->domains()->create(['domain' => 'one.example.com', 'type' => 'primary']);
        $project->projectNotes()->create(['title' => 'T', 'body' => 'B', 'type' => 'todo']);
        $json = $this->get('/settings/data/projects.json')->assertOk()->getContent();
        $import = fn () => $this->post('/settings/data/import', ['file' => UploadedFile::fake()->createWithContent('b.json', $json)]);

        $project->delete();
        $import()->assertSessionHasNoErrors();
        $import()->assertSessionHasNoErrors();

        $restored = Project::with(['tags', 'domains', 'projectNotes'])->sole();
        $this->assertSame(['One', 'php', 'one.example.com', 'T'], [$restored->name, $restored->tags->sole()->name, $restored->domains->sole()->domain, $restored->projectNotes->sole()->title]);
    }

    public function test_an_invalid_import_changes_nothing(): void
    {
        $send = fn (string $body) => $this->post('/settings/data/import', ['file' => UploadedFile::fake()->createWithContent('b.json', $body)]);

        $send('nope')->assertSessionHasErrors('file');
        $send('{"a":1}')->assertSessionHasErrors('file');
        $send('[1]')->assertSessionHasErrors('file');
        $send(json_encode([['name' => 'Good', 'slug' => 'good'], ['name' => 'Bad', 'slug' => 'bad', 'public_url' => 'javascript:alert(1)']]))->assertSessionHasErrors('file');
        $send(json_encode([['name' => 'X', 'slug' => 'x', 'domains' => [['domain' => '<b>', 'type' => 'primary']]]]))->assertSessionHasErrors('file');

        $this->assertSame(0, Project::count());
    }
}
