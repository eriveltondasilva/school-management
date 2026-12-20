<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

final class MakeSuperAdmin extends Command
{
    protected $signature = 'app:make-super-admin
    {email : E-mail of the user}
    {--name= : Name of the new user (skips the prompt)}
    {--password= : Password of the new user (skips the prompt, development only)}';

    protected $description = 'Create a super admin, or promote an existing user to super admin';

    public function handle(): int
    {
        $email = Str::lower(mb_trim($this->argument('email')));

        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if ($user !== null) {
            return $this->promote($user);
        }

        return $this->createUser($email);
    }

    private function promote(User $user): int
    {
        // A super admin lives outside any school, so a school member cannot be promoted.
        if ($user->teams()->exists()) {
            $this->components->error('This user belongs to a school. Remove the membership first.');

            return self::FAILURE;
        }

        $user->forceFill(['is_super_admin' => true])->save();

        $this->components->info("{$user->email} is now a super admin.");

        return self::SUCCESS;
    }

    private function createUser(string $email): int
    {
        if ($this->option('password') !== null && app()->isProduction()) {
            $this->components->error('The --password option is not allowed in production.');

            return self::FAILURE;
        }

        $name = (string) ($this->option('name') ?? $this->ask('Name'));
        $password = (string) ($this->option('password') ?? $this->secret('Password'));

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'password' => ['required', Password::default()],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        $user = User::create(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->forceFill(['email_verified_at' => now(), 'is_super_admin' => true])->save();

        $this->components->info("Super admin {$email} created.");

        return self::SUCCESS;
    }
}
