<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Repairs the "Unknown column 'username' in 'where clause'" login error.
 *
 *   php artisan utang:fix-users
 *
 * It works straight on the database, so it does not matter what the "migrations" table
 * says. It never deletes anything: it only adds what is missing and fills in empty usernames.
 */
class FixUsersTable extends Command
{
    protected $signature = 'utang:fix-users';

    protected $description = 'Add the missing "username" column to the users table (safe to run more than once)';

    public function handle(): int
    {
        if (!Schema::hasTable('users')) {
            $this->error('There is no "users" table. Run: php artisan migrate');
            return self::FAILURE;
        }

        // 1. username column
        if (Schema::hasColumn('users', 'username')) {
            $this->info('users.username already exists.');
        } else {
            DB::statement('ALTER TABLE `users` ADD COLUMN `username` VARCHAR(50) NULL AFTER `name`');
            $this->info('Added users.username.');
        }

        // 2. unique index on username (ignore if it is already there)
        try {
            DB::statement('ALTER TABLE `users` ADD UNIQUE `users_username_unique` (`username`)');
            $this->info('Added unique index on username.');
        } catch (\Throwable $e) {
            $this->line('Unique index on username already exists (or could not be added) - skipped.');
        }

        // 3. email is optional now (owners log in with a username)
        try {
            DB::statement('ALTER TABLE `users` MODIFY `email` VARCHAR(255) NULL');
        } catch (\Throwable $e) {
            $this->line('Could not make email optional - skipped.');
        }

        // 4. give any existing account without a username one, so it can still log in
        $rows = DB::table('users')->where(function ($q) {
            $q->whereNull('username')->orWhere('username', '');
        })->get();

        foreach ($rows as $row) {
            $base = preg_replace('/[^A-Za-z0-9_]/', '', explode('@', (string) ($row->email ?? ''))[0]);
            if ($base === '' || strlen($base) < 3) {
                $base = 'owner' . $row->id;
            }
            $base = substr($base, 0, 45);

            $candidate = $base;
            $n = 1;
            while (DB::table('users')->where('username', $candidate)->exists()) {
                $candidate = $base . (++$n);
            }

            DB::table('users')->where('id', $row->id)->update(['username' => $candidate]);
            $this->info("Existing account \"{$row->name}\" can now log in with username: {$candidate}");
        }

        $this->newLine();
        $this->info('Done. If you have no account yet, run: php artisan utang:create-owner');

        return self::SUCCESS;
    }
}
