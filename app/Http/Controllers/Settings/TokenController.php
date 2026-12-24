<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TokenController extends Controller
{
    public const LIFETIMES = [7, 30, 90, 365];

    public function index(Request $request): View
    {
        return view('settings.tokens', [
            'tokens' => $request->user()->tokens()->latest()->get(),
            'lifetimes' => self::LIFETIMES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'access' => ['required', Rule::in(['read', 'write'])],
            'days' => ['required', 'integer', Rule::in(self::LIFETIMES)],
        ]);

        $token = $request->user()->createToken(
            $data['name'],
            $data['access'] === 'write' ? ['read', 'write'] : ['read'],
            now()->addDays((int) $data['days']),
        );

        Activity::record('auth.token', "Created API token “{$data['name']}”");

        return redirect()->route('settings.tokens')->with('plain_token', $token->plainTextToken);
    }

    public function destroy(Request $request, int $token): RedirectResponse
    {
        $model = $request->user()->tokens()->findOrFail($token);
        $model->delete();

        Activity::record('auth.token', "Revoked API token “{$model->name}”");

        return redirect()->route('settings.tokens')->with('toast', 'Token revoked.');
    }
}
