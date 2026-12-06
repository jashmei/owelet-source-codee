<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * A Claude API account (key + token quota) the owner has registered.
 *
 * used_tokens only counts tokens the Claude API itself reported for requests made through this app. It is NOT
 * the claude.ai subscription or chat quota, which the app cannot see.
 * The API key is encrypted at rest and is never included in arrays / JSON.
 */
class ClaudeAccount extends Model
{
    public const STATUS_ACTIVE     = 'ACTIVE';
    public const STATUS_NEAR_LIMIT = 'NEAR_LIMIT';
    public const STATUS_EXHAUSTED  = 'EXHAUSTED';

    public const STATUSES = [self::STATUS_ACTIVE, self::STATUS_NEAR_LIMIT, self::STATUS_EXHAUSTED];

    protected $fillable = ['account_name', 'api_key', 'quota_limit', 'used_tokens', 'status'];

    protected $hidden = ['api_key'];

    protected $attributes = ['quota_limit' => 0, 'used_tokens' => 0, 'status' => self::STATUS_ACTIVE];

    protected function casts(): array
    {
        return [
            'api_key'     => 'encrypted',
            'quota_limit' => 'integer',
            'used_tokens' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Last line of defence: a bad status can never be written, whatever code path saves the model.
        static::saving(function (self $account) {
            if (!in_array($account->status, self::STATUSES, true)) {
                throw new InvalidArgumentException('Invalid Claude account status.');
            }
        });
    }

    /** Validation rules for creating / updating an account (used by the Phase 5 form requests). */
    public static function rules(?int $ignoreId = null): array
    {
        return [
            'account_name' => ['required', 'string', 'max:100', Rule::unique('claude_accounts', 'account_name')->ignore($ignoreId)],
            'api_key'      => ['required', 'string', 'max:500'],
            'quota_limit'  => ['required', 'integer', 'min:0'],
            'used_tokens'  => ['sometimes', 'integer', 'min:0'],
            'status'       => ['sometimes', Rule::in(self::STATUSES)],
        ];
    }

    /** The account to show and export for: the newest one that still has quota, else the newest one. */
    public static function current(): ?self
    {
        return static::query()->where('status', '!=', self::STATUS_EXHAUSTED)->orderByDesc('id')->first()
            ?? static::query()->orderByDesc('id')->first();
    }

    public function handoffs(): HasMany
    {
        return $this->hasMany(SessionHandoff::class);
    }

    /** Percent of the quota used (0 when no quota is set). Not capped, so 105 means over quota. */
    public function usagePercent(): float
    {
        return $this->quota_limit > 0 ? round($this->used_tokens / $this->quota_limit * 100, 1) : 0.0;
    }
}
