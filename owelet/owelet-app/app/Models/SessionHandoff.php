<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/** One exported handoff ZIP (file name only; the file lives in storage/app/handoffs). */
class SessionHandoff extends Model
{
    public const STATUS_READY    = 'READY';
    public const STATUS_IMPORTED = 'IMPORTED';

    public const STATUSES = [self::STATUS_READY, self::STATUS_IMPORTED];

    protected $fillable = ['claude_account_id', 'zip_filename', 'token_count_at_export', 'status'];

    protected $attributes = ['token_count_at_export' => 0, 'status' => self::STATUS_READY];

    protected function casts(): array
    {
        return ['token_count_at_export' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $handoff) {
            if (!in_array($handoff->status, self::STATUSES, true)) {
                throw new InvalidArgumentException('Invalid handoff status.');
            }
            // A stored name is only ever a plain file name - never a path.
            if (basename((string) $handoff->zip_filename) !== (string) $handoff->zip_filename || $handoff->zip_filename === '') {
                throw new InvalidArgumentException('Invalid handoff file name.');
            }
        });
    }

    public static function rules(): array
    {
        return [
            'claude_account_id'     => ['required', 'integer', 'exists:claude_accounts,id'],
            'zip_filename'          => ['required', 'string', 'max:191', 'regex:/^[A-Za-z0-9._-]+\.zip$/'],
            'token_count_at_export' => ['required', 'integer', 'min:0'],
            'status'                => ['sometimes', Rule::in(self::STATUSES)],
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(ClaudeAccount::class, 'claude_account_id');
    }
}
