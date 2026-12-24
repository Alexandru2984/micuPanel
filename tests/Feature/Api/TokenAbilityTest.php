<?php

namespace Tests\Feature\Api;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TokenAbilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_read_only_token_cannot_write(): void
    {
        $token = User::factory()->create()->createToken('ro', ['read'])->plainTextToken;
        $project = Project::factory()->create();

        $this->withToken($token)->getJson('/api/projects')->assertOk();
        $this->withToken($token)->postJson('/api/projects', ['name' => 'x', 'slug' => 'x'])->assertForbidden();
        $this->withToken($token)->patchJson("/api/projects/{$project->id}", ['name' => 'x'])->assertForbidden();
        $this->withToken($token)->deleteJson("/api/projects/{$project->id}")->assertForbidden();
        $this->assertModelExists($project);
    }

    public function test_tokens_issued_before_abilities_existed_keep_working(): void
    {
        $token = User::factory()->create()->createToken('legacy')->plainTextToken;

        $this->withToken($token)->getJson('/api/stats')->assertOk();
        $this->withToken($token)->postJson('/api/projects', ['name' => 'x', 'slug' => 'x'])->assertCreated();
    }

    public function test_an_expired_token_is_rejected(): void
    {
        $token = User::factory()->create()->createToken('old', ['read'], now()->subMinute())->plainTextToken;

        $this->withToken($token)->getJson('/api/projects')->assertUnauthorized();
    }

    public function test_api_responses_carry_security_headers(): void
    {
        $this->getJson('/api/projects')->assertUnauthorized()->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
