<?php

namespace App\Jobs;

use App\Models\ClaudeAccount;
use App\Services\ClaudeContextExporter;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Builds the handoff ZIP for one Claude account (queued by ClaudeTokenMonitor at 90% of quota).
 *
 * ShouldBeUnique: never two waiting jobs for the same account. The exporter itself also reuses an existing
 * READY ZIP that already covers the current usage, so a retry or a second trigger does not create duplicates.
 * Needs a queue worker: php artisan queue:work (QUEUE_CONNECTION=database).
 */
class GenerateHandoffZipJob implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries = 3;

    /** Seconds the "one job per account" lock is kept if the job never finishes. */
    public int $uniqueFor = 3600;

    public function __construct(public int $claudeAccountId, public bool $force = false)
    {
    }

    public function uniqueId(): string
    {
        return (string) $this->claudeAccountId;
    }

    /** @return array<int,int> seconds to wait before each retry */
    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(ClaudeContextExporter $exporter): void
    {
        $account = ClaudeAccount::find($this->claudeAccountId);
        if (!$account) {
            Log::warning('Handoff job skipped: the Claude account no longer exists.', ['claude_account_id' => $this->claudeAccountId]);
            return;
        }

        // Any exception is left to bubble so the queue retries; failed() runs after the last try.
        $exporter->ensureHandoff($account, [], $this->force);
    }

    public function failed(Throwable $e): void
    {
        Log::error('Handoff ZIP job failed.', ['claude_account_id' => $this->claudeAccountId, 'error' => get_class($e), 'message' => $e->getMessage()]);
    }
}
