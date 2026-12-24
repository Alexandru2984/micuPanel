<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Services\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TwoFactorController extends Controller
{
    public function __construct(private TwoFactor $twoFactor) {}

    public function store(Request $request): RedirectResponse
    {
        abort_if($request->user()->hasTwoFactorEnabled(), 409);

        $this->twoFactor->begin($request->user());

        return $this->back();
    }

    public function confirm(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:20']]);
        $user = $request->user();

        abort_if($user->hasTwoFactorEnabled(), 409);

        if (! $this->twoFactor->verify($user, $request->input('code'))) {
            throw ValidationException::withMessages(['code' => __('That code is not valid.')]);
        }

        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        Activity::record('auth.two_factor', 'Turned on two-factor authentication');

        return $this->back()
            ->with('recovery_codes', $this->twoFactor->regenerateRecoveryCodes($user))
            ->with('toast', 'Two-factor authentication is on.');
    }

    public function recoveryCodes(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasTwoFactorEnabled(), 409);
        Activity::record('auth.two_factor', 'Generated new recovery codes');

        return $this->back()->with('recovery_codes', $this->twoFactor->regenerateRecoveryCodes($request->user()));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $wasEnabled = $request->user()->hasTwoFactorEnabled();
        $this->twoFactor->disable($request->user());

        if ($wasEnabled) {
            Activity::record('auth.two_factor', 'Turned off two-factor authentication');
        }

        return $this->back()->with('toast', $wasEnabled ? 'Two-factor authentication is off.' : 'Setup cancelled.');
    }

    private function back(): RedirectResponse
    {
        return redirect()->route('settings.security');
    }
}
