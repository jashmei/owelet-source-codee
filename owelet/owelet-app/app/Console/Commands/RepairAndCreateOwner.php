<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\SchemaRepair;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class RepairAndCreateOwner extends Command
{
    protected $signature = 'utang:repair
                            {--username= : Owner username (asked if left out)}
                            {--password= : Owner password, min. 8 characters (asked if left out)}
                            {--name= : Owner full name (asked for a new account)}
                            {--reset-password : Change the password of an existing username}';

    protected $description = 'Repair the database columns and create the owner login';

    public function handle(): int
    {
        if (!Schema::hasTable('users')) {
            $this->error('There is no "users" table yet. Run: php artisan migrate');
            return self::FAILURE;
        }

        $changes = SchemaRepair::run();
        foreach ($changes as $line) {
            $this->info($line);
        }
        if (!$changes) {
            $this->line('Database columns were already fine.');
        }

        $username = trim((string) ($this->option('username') ?? $this->ask('Owner username')));
        if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) {
            $this->error('Username must be 3-50 characters: letters, numbers, underscore only.');
            return self::FAILURE;
        }

        $user = User::where('username', $username)->first();

        if ($user && !$this->option('reset-password')) {
            $this->info("Account \"{$username}\" already exists; its password was not changed.");
            return self::SUCCESS;
        }

        $password = $this->option('password');
        if ($password === null) {
            $password = (string) $this->secret('Password (min. 8 characters)');
            if ($password !== (string) $this->secret('Confirm password')) {
                $this->error('Passwords do not match.');
                return self::FAILURE;
            }
        }
        if (strlen((string) $password) < 8) {
            $this->error('Password must be at least 8 characters.');
            return self::FAILURE;
        }

        if (!$user) {
            $name = trim((string) ($this->option('name') ?? $this->ask('Full name')), " \t\n\r\"'");
            if ($name === '') {
                $this->error('Full name is required for a new account.');
                return self::FAILURE;
            }
            $user = new User();
            $user->name     = $name;
            $user->username = $username;
        }

        $user->password = (string) $password;   // hashed by the model cast
        $user->save();

        $this->info("Owner ready. Log in with username \"{$username}\" and the password you set.");

        return self::SUCCESS;
    }
}
