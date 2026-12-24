<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class TwoFactor
{
    public function __construct(private Google2FA $engine) {}

    public function begin(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => $this->engine->generateSecretKey(32),
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ])->save();
    }

    public function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ])->save();
    }

    /**
     * Accepts each time step once, so an observed code cannot be replayed.
     */
    public function verify(User $user, string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code);

        if ($user->two_factor_secret === null || ! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        return DB::transaction(function () use ($user, $code) {
            $lastStep = User::whereKey($user->getKey())->lockForUpdate()->value('two_factor_last_step');
            $step = $this->engine->verifyKeyNewer($user->two_factor_secret, $code, (int) $lastStep, 1);

            if ($step === false) {
                return false;
            }

            $user->forceFill(['two_factor_last_step' => $step])->save();

            return true;
        });
    }

    /**
     * Only hashes are stored; the plain codes are returned once.
     *
     * @return array<int, string>
     */
    public function regenerateRecoveryCodes(User $user): array
    {
        $codes = array_map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)), range(1, 8));

        $user->forceFill([
            'two_factor_recovery_codes' => array_map($this->hash(...), $codes),
        ])->save();

        return $codes;
    }

    public function useRecoveryCode(User $user, string $code): bool
    {
        return DB::transaction(function () use ($user, $code) {
            $user = User::whereKey($user->getKey())->lockForUpdate()->first();
            $stored = $user?->two_factor_recovery_codes ?? [];
            $hash = $this->hash(Str::lower(trim($code)));
            $remaining = array_values(array_filter($stored, fn (string $candidate) => ! hash_equals($candidate, $hash)));

            if (count($remaining) === count($stored)) {
                return false;
            }

            $user->forceFill(['two_factor_recovery_codes' => $remaining])->save();

            return true;
        });
    }

    public function qrCode(User $user): string
    {
        $uri = $this->engine->getQRCodeUrl(config('app.name'), $user->email, $user->two_factor_secret);
        $svg = (new Writer(new ImageRenderer(new RendererStyle(200, 2), new SvgImageBackEnd)))->writeString($uri);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, config('app.key'));
    }
}
