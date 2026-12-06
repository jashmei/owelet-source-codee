<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateOwner extends Command
{
    protected $signature = 'utang:create-owner
                            {--name= : Full name}
                            {--username= : Username (letters, numbers, underscore)}
                            {--password= : Password (min. 8 characters)}';

    protected $description = 'Create the owner account used to log in';

    public function handle(): int
    {
        $name     = trim((string) ($this->option('name') ?? $this->ask('Full name')));
        $username = trim((string) ($this->option('username') ?? $this->ask('Username')));
        $password = (string) ($this->option('password') ?? $this->secret('Password (min. 8 characters)'));

        if ($this->option('password') === null) {
            if ($password !== (string) $this->secret('Confirm password')) {
                $this->error('Passwords do not match.');
                return self::FAILURE;
            }
        }

        if ($name === '' || $username === '' || $password === '') {
            $this->error('All fields are required.');
            return self::FAILURE;
        }
        if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) {
            $this->error('Username must be 3-50 characters: letters, numbers, underscore only.');
            return self::FAILURE;
        }
        if (strlen($password) < 8) {
            $this->error('Password must be at least 8 characters.');
            return self::FAILURE;
        }
        if (User::where('username', $username)->exists()) {
            $this->error('That username is already taken.');
            return self::FAILURE;
        }

        User::create([
            'name'     => $name,
            'username' => $username,
            'password' => $password,   // hashed by the model cast
        ]);

        $this->info("Owner account \"$username\" created. You can now log in.");
        return self::SUCCESS;
    }
}
