<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/*
 * Phase 4 – quick safety check before going live:   php artisan owelet:security-check
 * Looks only at settings and at whether an owner still has a well-known password.
 * It never prints a password or a key.
 */
class SecurityCheck extends Command
{
    protected $signature = 'owelet:security-check';

    protected $description = 'Check .env and owner passwords for common security problems';

    /** Passwords that earlier versions of this project (or lazy habits) used. */
    private const WEAK = ['12345678', 'password', 'password1', 'admin123', 'qwerty123', '123456789', 'owelet123'];

    public function handle(): int
    {
        $problems = 0;
        $report = function (bool $ok, string $good, string $bad) use (&$problems) {
            if ($ok) {
                $this->info("  OK    {$good}");
            } else {
                $this->warn("  FIX   {$bad}");
                $problems++;
            }
        };

        $this->line('Settings');
        $production = app()->environment('production');
        $report($production, 'APP_ENV is production.', 'Set APP_ENV=production on the live server.');
        $report(!config('app.debug'), 'APP_DEBUG is off.', 'Set APP_DEBUG=false (debug pages show passwords and paths).');
        $report((string) config('app.key') !== '', 'APP_KEY is set.', 'Run: php artisan key:generate');

        $https = str_starts_with((string) config('app.url'), 'https://');
        if ($https) {
            $report((bool) config('session.secure'), 'Session cookie is HTTPS-only.', 'Set SESSION_SECURE_COOKIE=true (your APP_URL is https).');
        } else {
            $this->line('  --    APP_URL is not https; use HTTPS on the live server, then set SESSION_SECURE_COOKIE=true.');
        }
        $report((bool) config('session.encrypt'), 'Session data is encrypted.', 'Set SESSION_ENCRYPT=true.');
        $report((int) config('session.lifetime') <= 60, 'Session lifetime is 60 minutes or less.', 'Set SESSION_LIFETIME=30.');

        if (config('sms.driver') === 'semaphore' && !config('sms.semaphore.key')) {
            $this->warn('  FIX   SMS_DRIVER=semaphore but SEMAPHORE_API_KEY is empty.');
            $problems++;
        }

        $this->newLine();
        $this->line('Owner accounts');

        if (!Schema::hasTable('users') || !Schema::hasColumn('users', 'username')) {
            $this->line('  --    users table not ready yet (run php artisan migrate).');
        } else {
            $users = User::all();
            if ($users->isEmpty()) {
                $this->line('  --    No owner yet. Run: php artisan utang:create-owner');
            }
            foreach ($users as $user) {
                $weak = false;
                $candidates = array_merge(self::WEAK, [strtolower((string) $user->username)]);
                foreach ($candidates as $guess) {
                    if ($guess !== '' && Hash::check($guess, (string) $user->password)) {
                        $weak = true;
                        break;
                    }
                }
                $report(!$weak, "\"{$user->username}\" does not use a well-known password.",
                    "\"{$user->username}\" uses a well-known password. Change it on the Account page.");
            }
        }

        $this->newLine();
        if ($problems === 0) {
            $this->info('All checks passed.');
            return self::SUCCESS;
        }
        $this->warn("{$problems} item(s) to fix.");
        return self::FAILURE;
    }
}
