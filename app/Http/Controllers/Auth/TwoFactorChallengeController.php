<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\User;
use App\Services\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        return $this->pendingUser($request)
            ? view('auth.two-factor-challenge')
            : redirect()->route('login');
    }

    public function store(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        $request->validate([
            'code' => ['nullable', 'string', 'max:20'],
            'recovery_code' => ['nullable', 'string', 'max:40'],
        ]);

        if (! $user = $this->pendingUser($request)) {
            return redirect()->route('login')->withErrors(['email' => __('The sign-in expired. Please try again.')]);
        }

        // Keyed by account, so new sessions or addresses do not reset it.
        $key = "two-factor|{$user->id}";

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'code' => trans('auth.throttle', ['seconds' => RateLimiter::availableIn($key), 'minutes' => 5]),
            ]);
        }

        $recovery = $request->filled('recovery_code');
        $passed = $recovery
            ? $twoFactor->useRecoveryCode($user, $request->input('recovery_code'))
            : $twoFactor->verify($user, (string) $request->input('code'));

        if (! $passed) {
            RateLimiter::hit($key, 300);
            Activity::record('auth.failed', 'Failed two-factor check', userId: $user->id);

            throw ValidationException::withMessages([
                $recovery ? 'recovery_code' : 'code' => __('That code is not valid.'),
            ]);
        }

        RateLimiter::clear($key);

        $remember = (bool) $request->session()->pull('two_factor')['remember'];
        Auth::login($user, $remember);
        $request->session()->regenerate();
        Activity::record('auth.login', $recovery ? 'Signed in with a recovery code' : 'Signed in with two-factor');

        return redirect()->intended(route('dashboard', absolute: false));
    }

    private function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get('two_factor');

        if (! is_array($pending) || $pending['expires'] < now()->getTimestamp()) {
            $request->session()->forget('two_factor');

            return null;
        }

        return User::find($pending['id']);
    }
}
