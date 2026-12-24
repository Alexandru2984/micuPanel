<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Tests\TestCase;

class AccountSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_only_account_cannot_be_deleted(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->delete('/profile', ['password' => 'password'])
            ->assertSessionHasErrorsIn('userDeletion', 'password');

        $this->assertModelExists($user);
        $this->assertAuthenticatedAs($user);
    }

    public function test_changing_the_email_requires_the_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/profile', ['name' => 'X', 'email' => 'attacker@example.com'])
            ->assertSessionHasErrors('current_password');

        $this->assertNotSame('attacker@example.com', $user->refresh()->email);
    }

    public function test_the_reset_form_does_not_reveal_which_accounts_exist(): void
    {
        $user = User::factory()->create();

        $known = $this->post('/forgot-password', ['email' => $user->email]);
        $unknown = $this->post('/forgot-password', ['email' => 'nobody@example.com']);

        $known->assertSessionHasNoErrors();
        $unknown->assertSessionHasNoErrors();
        $this->assertSame($known->getSession()->get('status'), $unknown->getSession()->get('status'));
    }

    public function test_password_spraying_across_accounts_is_capped_per_address(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->post('/login', ['email' => "user{$i}@example.com", 'password' => 'nope']);
        }

        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertGuest();
        $this->assertTrue(RateLimiter::tooManyAttempts('login-ip|127.0.0.1', 20));
    }

    public function test_changing_the_password_signs_out_other_sessions(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/dashboard')->assertOk();

        // Same session, but the stored hash no longer matches the account.
        $user->forceFill(['password' => 'changed-on-another-device'])->save();

        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_the_demo_seeder_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);

        try {
            $this->app->make(DatabaseSeeder::class)->run();
        } finally {
            $this->assertSame(0, User::count());
        }
    }
}
