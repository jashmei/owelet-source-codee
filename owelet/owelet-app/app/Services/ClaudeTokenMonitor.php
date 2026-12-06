<?php

namespace App\Services;

use App\Jobs\GenerateHandoffZipJob;
use App\Models\ClaudeAccount;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Adds the token usage that the Claude API reported for a request to the right account.
 *
 * - It only ever uses the "usage" block of a real API response. Missing or malformed usage is ignored (and logged),
 *   never guessed.
 * - It covers API usage through this app only. It cannot see claude.ai subscription or chat limits.
 * - Counts input_tokens + output_tokens (cache-read/creation tokens are not added).
 * - One writer per account at a time (cache lock + row lock), so concurrent requests cannot lose or double count.
 * - At the near-limit percent (default 90) the status becomes NEAR_LIMIT and ONE GenerateHandoffZipJob is queued,
 *   at the moment usage crosses the line. At the quota the status becomes EXHAUSTED.
 */
class ClaudeTokenMonitor
{
    public function record(ClaudeAccount|int $account, ?array $usage): ?ClaudeAccount
    {
        $id = $account instanceof ClaudeAccount ? (int) $account->getKey() : $account;

        $tokens = self::tokensFrom($usage);
        if ($tokens === null) {
            Log::warning('Claude usage not recorded: the response had no valid usage data.', ['claude_account_id' => $id]);
            return null;
        }

        $crossed = false;

        $fresh = Cache::lock('claude-usage:' . $id, 10)->block(5, function () use ($id, $tokens, &$crossed) {
            return DB::transaction(function () use ($id, $tokens, &$crossed) {
                $row = ClaudeAccount::query()->lockForUpdate()->findOrFail($id);

                $before = (int) $row->used_tokens;
                $row->used_tokens = $before + $tokens;
                $row->status = self::statusFor($row->used_tokens, (int) $row->quota_limit);
                $row->save();

                $crossed = $tokens > 0
                    && !self::reachedThreshold($before, (int) $row->quota_limit)
                    && self::reachedThreshold((int) $row->used_tokens, (int) $row->quota_limit);

                return $row;
            });
        });

        if ($crossed) {
            $this->queueHandoff($id);
        }

        return $fresh;
    }

    /** Status for a usage total. A quota of 0 means "no quota set", so the account stays ACTIVE. */
    public static function statusFor(int $used, int $quota): string
    {
        if ($quota <= 0) {
            return ClaudeAccount::STATUS_ACTIVE;
        }
        if ($used >= $quota) {
            return ClaudeAccount::STATUS_EXHAUSTED;
        }

        return self::reachedThreshold($used, $quota) ? ClaudeAccount::STATUS_NEAR_LIMIT : ClaudeAccount::STATUS_ACTIVE;
    }

    /** True when used is at or above the near-limit percent of the quota (whole-number maths, no rounding drift). */
    public static function reachedThreshold(int $used, int $quota): bool
    {
        return $quota > 0 && $used * 100 >= $quota * self::thresholdPercent();
    }

    public static function thresholdPercent(): int
    {
        $p = (int) config('claude.near_limit_percent', 90);

        return ($p >= 1 && $p <= 100) ? $p : 90;
    }

    /** input + output tokens, or null unless BOTH are present as non-negative whole numbers. */
    public static function tokensFrom(?array $usage): ?int
    {
        if ($usage === null) {
            return null;
        }
        $in  = $usage['input_tokens'] ?? null;
        $out = $usage['output_tokens'] ?? null;
        if (!is_int($in) || !is_int($out) || $in < 0 || $out < 0) {
            return null;
        }

        return $in + $out;
    }

    /** A queue problem must never undo or hide the usage that was already saved. */
    private function queueHandoff(int $accountId): void
    {
        try {
            GenerateHandoffZipJob::dispatch($accountId);
        } catch (Throwable $e) {
            Log::error('Could not queue the handoff ZIP job.', ['claude_account_id' => $accountId, 'error' => $e->getMessage()]);
        }
    }
}
