<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateSuperAdmin extends Command
{
    protected $signature = 'yatra:create-admin {--name=} {--email=} {--password=}';

    protected $description = 'Create (or reset the password of) the Super Admin. Public admin registration does not exist.';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Name', 'Super Admin');
        $email = $this->option('email') ?: $this->ask('Email');
        $password = $this->option('password') ?: $this->secret('Password (min 6 chars)');

        $v = Validator::make(compact('name', 'email', 'password'), [
            'name' => 'required|string|max:100', 'email' => 'required|email',
            'password' => ['required', Password::min(6)],
        ]);
        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->error($e);
            }

            return self::FAILURE;
        }

        $user = User::makeSuperAdmin($name, $email, $password);
        $this->info("Super Admin ready: {$user->email}");

        return self::SUCCESS;
    }
}
