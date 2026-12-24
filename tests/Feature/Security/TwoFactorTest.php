<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Services\TwoFactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private function code(User $user): string
    {
        return app(Google2FA::class)->getCurrentOtp($user->refresh()->two_factor_secret);
    }

    private function enabledUser(): array
    {
        $user = User::factory()->create();
        $service = app(TwoFactor::class);
        $service->begin($user);
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        return [$user, $service->regenerateRecoveryCodes($user)];
    }

    public function test_setup_requires_a_recent_password_and_a_valid_code(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/settings/security/two-factor')->assertRedirect('/confirm-password');

        $this->withSession(['auth.password_confirmed_at' => time()]);
        $this->post('/settings/security/two-factor')->assertRedirect('/settings/security');
        $this->get('/settings/security')->assertOk()->assertSee('data:image/svg+xml', false);

        $this->post('/settings/security/two-factor/confirm', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertFalse($user->refresh()->hasTwoFactorEnabled());

        $this->post('/settings/security/two-factor/confirm', ['code' => $this->code($user)])->assertSessionHas('recovery_codes');
        $this->assertTrue($user->refresh()->hasTwoFactorEnabled());
    }

    public function test_the_password_alone_does_not_sign_in(): void
    {
        [$user] = $this->enabledUser();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect('/login');

        $this->post('/two-factor-challenge', ['code' => $this->code($user)])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_code_works_only_once(): void
    {
        [$user] = $this->enabledUser();
        $code = $this->code($user);

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post('/two-factor-challenge', ['code' => $code]);
        $this->post('/logout');

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post('/two-factor-challenge', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_a_recovery_code_works_only_once_and_is_stored_hashed(): void
    {
        [$user, $codes] = $this->enabledUser();
        $this->assertNotContains($codes[0], $user->refresh()->two_factor_recovery_codes);

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post('/two-factor-challenge', ['recovery_code' => strtoupper($codes[0])]);
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post('/two-factor-challenge', ['recovery_code' => $codes[0]])->assertSessionHasErrors('recovery_code');
        $this->assertGuest();
        $this->assertCount(7, $user->refresh()->two_factor_recovery_codes);
    }

    public function test_guessing_is_limited_per_account_and_the_challenge_expires(): void
    {
        [$user] = $this->enabledUser();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/two-factor-challenge', ['code' => '000000']);
        }
        $this->post('/two-factor-challenge', ['code' => $this->code($user)])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->travel(6)->minutes();
        $this->post('/two-factor-challenge', ['code' => $this->code($user)])->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_secrets_are_encrypted_and_never_serialized(): void
    {
        [$user] = $this->enabledUser();
        $raw = DB::table('users')->where('id', $user->id)->first();

        $this->assertStringNotContainsString($user->two_factor_secret, $raw->two_factor_secret);
        $this->assertArrayNotHasKey('two_factor_secret', $user->toArray());
        $this->assertArrayNotHasKey('two_factor_recovery_codes', $user->toArray());
    }

    public function test_the_command_line_can_turn_it_off(): void
    {
        [$user] = $this->enabledUser();

        $this->artisan('micupanel:user', ['email' => $user->email, '--reset-2fa' => true])->assertSuccessful();
        $this->assertFalse($user->refresh()->hasTwoFactorEnabled());
    }
}
