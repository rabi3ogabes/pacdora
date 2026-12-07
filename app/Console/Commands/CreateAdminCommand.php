<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdminCommand extends Command
{
    protected $signature = 'admin:create {email} {--name=Administrator}';

    protected $description = 'Create (or promote) an administrator account';

    public function handle(): int
    {
        $password = $this->secret('Password (min 10 characters)');
        $validator = Validator::make(
            ['email' => $this->argument('email'), 'password' => $password],
            ['email' => ['required', 'email'], 'password' => ['required', Password::min(10)]],
        );
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $user = User::firstOrNew(['email' => $this->argument('email')]);
        $user->fill(['name' => $user->name ?: $this->option('name'), 'password' => $password]);
        $user->role = 'admin';
        $user->is_active = true;
        $user->save();
        $this->info("Administrator {$user->email} is ready.");

        return self::SUCCESS;
    }
}
