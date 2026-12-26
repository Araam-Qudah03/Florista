<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Creates the admin (owner) or resets their password. Baianati runs it in a terminal and types the password at a
 * hidden prompt: it is never an argument, never printed and never logged, and only its hash is stored.
 */
#[Signature('shop:admin {email? : The admin\'s email}')]
#[Description('Create the admin account, or reset its password (asked at a hidden prompt)')]
class MakeAdmin extends Command
{
    public const MIN_PASSWORD = 12;

    public function handle(): int
    {
        $email = mb_strtolower(trim((string) ($this->argument('email') ?: $this->ask('Admin email'))));
        $existing = User::where('email', $email)->first();
        $name = $existing?->name ?? trim((string) $this->ask('Name', 'Admin'));

        if ($existing && ! $this->confirm($existing->isOwner()
            ? "{$email} is already an admin. Set a new password and sign it out everywhere?"
            : "{$email} already exists. Make it an active admin with a new password?", true)) {
            return self::FAILURE;
        }

        $validator = Validator::make(['email' => $email, 'name' => $name], [
            'email' => ['required', 'email', 'max:255'],
            'name' => ['required', 'string', 'max:80'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $password = $this->askPassword();

        if ($password === null) {
            $this->error('No account was created or changed.');

            return self::FAILURE;
        }

        $admin = $existing ?? new User(['email' => $email, 'name' => $name]);
        $admin->forceFill(['password' => $password, 'role' => UserRole::Owner, 'disabled_at' => null])->save();
        $this->info("Admin ready: {$admin->email}");

        return self::SUCCESS;
    }

    /**
     * Asks until the password is long enough and typed the same twice, up to five times. Says only how many
     * characters arrived, because nothing shows while typing.
     */
    private function askPassword(): ?string
    {
        for ($try = 1; $try <= 5; $try++) {
            $password = (string) $this->secret('Password (hidden, at least '.self::MIN_PASSWORD.' characters)');
            $length = mb_strlen($password);

            if ($length < self::MIN_PASSWORD || $length > 255) {
                $this->error("Got {$length} characters; ".self::MIN_PASSWORD.' or more are needed. Try again.');

                continue;
            }

            if (hash_equals($password, (string) $this->secret('The same password again'))) {
                return $password;
            }

            $this->error('The two passwords are not the same. Try again.');
        }

        return null;
    }
}
