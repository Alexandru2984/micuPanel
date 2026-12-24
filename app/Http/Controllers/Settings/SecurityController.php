<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SecurityController extends Controller
{
    public function show(Request $request): View
    {
        return view('settings.security', [
            'user' => $request->user(),
            'sessions' => $this->sessions($request),
        ]);
    }

    public function destroySession(Request $request, string $key): RedirectResponse
    {
        $session = $this->sessions($request)->firstWhere('key', $key);

        abort_if($session === null || $session['current'], 404);

        DB::table('sessions')->where('id', $session['id'])->delete();
        $this->forgetRememberedDevices($request);
        Activity::record('auth.session', 'Signed out a device');

        return back()->with('toast', 'Device signed out.');
    }

    public function destroyOtherSessions(Request $request): RedirectResponse
    {
        DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();
        $this->forgetRememberedDevices($request);
        Activity::record('auth.session', 'Signed out all other devices');

        return back()->with('toast', 'All other devices were signed out.');
    }

    /**
     * Without this a "remember me" cookie would sign the device back in.
     */
    private function forgetRememberedDevices(Request $request): void
    {
        $request->user()->forceFill(['remember_token' => Str::random(60)])->save();
    }

    /**
     * Pages only receive a keyed hash, never a session id.
     */
    private function sessions(Request $request): Collection
    {
        if (config('session.driver') !== 'database') {
            return collect();
        }

        return DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('last_activity')
            ->limit(50)
            ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(fn (object $row) => [
                'id' => $row->id,
                'key' => hash_hmac('sha256', $row->id, config('app.key')),
                'ip' => $row->ip_address,
                'device' => self::describe((string) $row->user_agent),
                'last_active' => now()->setTimestamp($row->last_activity),
                'current' => $row->id === $request->session()->getId(),
            ]);
    }

    private static function describe(string $agent): string
    {
        $find = fn (array $names) => collect($names)->first(fn (string $label, string $needle) => str_contains($agent, $needle));

        $browser = $find(['Edg/' => 'Edge', 'OPR/' => 'Opera', 'Firefox/' => 'Firefox', 'Chrome/' => 'Chrome', 'Safari/' => 'Safari', 'curl/' => 'curl']);
        $system = $find(['iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android', 'Windows' => 'Windows', 'Mac OS X' => 'macOS', 'Linux' => 'Linux']);

        return trim(($browser ?? 'Unknown browser').($system ? " on {$system}" : ''));
    }
}
