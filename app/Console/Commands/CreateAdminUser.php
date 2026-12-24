<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\TwoFactor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdminUser extends Command
{
    protected $signature = 'micupanel:user {email} {--name=Admin} {--password= : Visible in the shell history and process list; prefer the prompt} {--reset-2fa : Turn two-factor authentication off for this account}';

    protected $description = 'Create or update the MicuPanel login user (registration is disabled)';

    public function handle(TwoFactor $twoFactor): int
    {
        $email = $this->argument('email');

        if ($this->option('reset-2fa')) {
            $user = User::where('email', $email)->first();

            if (! $user) {
                $this->error("No user found with email {$email}.");

                return self::FAILURE;
            }

            $twoFactor->disable($user);
            $this->info("Two-factor authentication is off for {$email}.");

            return self::SUCCESS;
        }

        $password = $this->option('password') ?: $this->secret('Password (min 12 characters)');

        $validator = Validator::make(
            ['email' => $email, 'password' => $password],
            ['email' => ['required', 'email'], 'password' => ['required', Password::defaults()]],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $this->option('name'),
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ],
        );

        $this->info(($user->wasRecentlyCreated ? 'Created' : 'Updated')." login user {$email}.");

        return self::SUCCESS;
    }
}
