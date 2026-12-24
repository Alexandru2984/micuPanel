<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProxyTrustTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Nginx rewrites REMOTE_ADDR to the real visitor, so a client-supplied
     * X-Forwarded-For must never pick the rate-limit bucket.
     */
    public function test_login_throttle_cannot_be_bypassed_with_a_spoofed_forwarded_for_header(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 6; $i++) {
            $response = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
                ->withHeaders(['X-Forwarded-For' => "198.51.100.{$i}, 203.0.113.9"])
                ->from('/login')
                ->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
        }

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many', session('errors')->first('email'));
    }

    public function test_password_reset_link_cannot_be_poisoned_with_a_forwarded_host(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
            ->withHeaders(['X-Forwarded-Host' => 'evil.example'])
            ->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $n) use ($user) {
            $this->assertStringNotContainsString('evil.example', $n->toMail($user)->actionUrl);

            return true;
        });
    }
}
