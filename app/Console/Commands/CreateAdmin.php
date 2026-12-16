<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create
        {--name= : Administrator name}
        {--email= : Administrator email}
        {--password= : Administrator password (minimum 6 characters)}';

    protected $description = 'Create or update an administrator account for the Kings Enterprises dashboard';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Administrator name', 'Kings Enterprises Admin');
        $email = $this->option('email') ?: $this->ask('Administrator email');
        $password = $this->option('password') ?: $this->secret('Administrator password (minimum 6 characters)');

        $validator = Validator::make(
            compact('name', 'email', 'password'),
            [
                'name' => ['required', 'string', 'max:100'],
                'email' => ['required', 'email', 'max:190'],
                'password' => ['required', 'string', 'min:6'],
            ]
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
                'name' => $name,
                'password' => Hash::make($password),
                'is_admin' => true,
                'role' => User::ROLE_ADMIN,
            ]
        );

        $this->info("Administrator ready: {$user->email}");

        return self::SUCCESS;
    }
}
