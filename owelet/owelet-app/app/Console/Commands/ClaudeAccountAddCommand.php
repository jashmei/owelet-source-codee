<?php

namespace App\Console\Commands;

use App\Models\ClaudeAccount;
use App\Services\ClaudeApiClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Registers the FIRST Claude API account (later ones normally arrive through the dashboard import).
 * The key is typed at a hidden prompt (so it is not in shell history), checked with the Claude API, stored
 * encrypted, and never printed or logged.
 *
 *   php artisan claude:account:add "Main account" --quota=1000000
 */
class ClaudeAccountAddCommand extends Command
{
    protected $signature = 'claude:account:add {name : A name for this Claude account} {--quota=0 : Token quota (0 = no quota)}';

    protected $description = 'Register a Claude API account (key is checked with the Claude API and stored encrypted)';

    public function handle(ClaudeApiClient $client): int
    {
        $key = trim((string) $this->secret('Claude API key'));

        $validator = Validator::make(
            ['account_name' => trim((string) $this->argument('name')), 'quota_limit' => $this->option('quota'), 'api_key' => $key],
            [
                'account_name' => ClaudeAccount::rules()['account_name'],
                'quota_limit'  => ['required', 'integer', 'min:0'],
                'api_key'      => ['required', 'string', 'min:8', 'max:500', 'regex:/^\S+$/'],
            ]
        );
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $check = $client->validateKey($key);
        if ($check['valid'] !== true) {
            $this->error($check['valid'] === false ? 'The Claude API rejected that key. Nothing was saved.' : $check['reason'] . ' Nothing was saved.');

            return self::FAILURE;
        }

        ClaudeAccount::create([
            'account_name' => trim((string) $this->argument('name')),
            'api_key'      => $key,
            'quota_limit'  => (int) $this->option('quota'),
            'used_tokens'  => 0,
            'status'       => ClaudeAccount::STATUS_ACTIVE,
        ]);

        $this->info('Claude account saved. The key is stored encrypted.');

        return self::SUCCESS;
    }
}
