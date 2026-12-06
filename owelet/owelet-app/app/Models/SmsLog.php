<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use App\Services\Sms\PhoneNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One reminder text: the message, who it was for, which number it was sent from and what happened to it.
 *
 * Statuses
 *   prepared   saved, nothing has happened yet
 *   opened     the owner opened Messages on the phone but has not said whether it was sent
 *   sent       a gateway accepted it, or the owner confirmed "Yes, I sent it"
 *   failed     the gateway refused it, or the owner said it did not go out (can be tried again)
 *   skipped    not needed any more (for example the customer paid in the meantime)
 *   cancelled  a draft the owner threw away
 *
 * The row keeps its OWN copy of the phone, text, sender and cost per text, so changing the SIM or the rate
 * later never rewrites history.
 */
class SmsLog extends Model
{
    use BelongsToUser;

    public const PREPARED  = 'prepared';
    public const OPENED    = 'opened';
    public const SENT      = 'sent';
    public const FAILED    = 'failed';
    public const SKIPPED   = 'skipped';
    public const CANCELLED = 'cancelled';

    public const METHOD_MANUAL  = 'manual';    // opened on the owner's phone, confirmed by the owner
    public const METHOD_GATEWAY = 'gateway';   // sent through an SMS service

    /** code => [label, badge class] */
    public const STATUSES = [
        self::PREPARED  => ['Prepared', 'badge-prepared'],
        self::OPENED    => ['Opened - not confirmed', 'badge-due'],
        self::SENT      => ['Sent', 'badge-paid'],
        self::FAILED    => ['Failed', 'badge-overdue'],
        self::SKIPPED   => ['Skipped', 'badge-inactive'],
        self::CANCELLED => ['Cancelled', 'badge-inactive'],
    ];

    protected $fillable = [
        'customer_id', 'utang_id', 'phone', 'message', 'status', 'provider_response', 'sent_at',
        'sms_profile_id', 'sender_phone', 'sender_label', 'method', 'attempts', 'segments', 'unit_cost',
        'failure_reason', 'status_note', 'opened_at', 'confirmed_at', 'dedupe_key',
    ];

    protected function casts(): array
    {
        return [
            'sent_at'      => 'datetime',
            'opened_at'    => 'datetime',
            'confirmed_at' => 'datetime',
            'unit_cost'    => 'decimal:2',
            'attempts'     => 'integer',
            'segments'     => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function utang(): BelongsTo
    {
        return $this->belongsTo(UtangRecord::class, 'utang_id');
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(SmsProfile::class, 'sms_profile_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status][0] ?? ucfirst((string) $this->status);
    }

    public function getStatusBadgeAttribute(): string
    {
        return self::STATUSES[$this->status][1] ?? 'badge-prepared';
    }

    /** "My Globe SIM (0917 123 4567)", or just what is known. Null when nothing was recorded. */
    public function getSenderDisplayAttribute(): ?string
    {
        $number = $this->sender_phone ? SmsProfile::formatPhone($this->sender_phone) : null;

        if ($this->sender_label && $number) {
            return $this->sender_label . ' (' . $number . ')';
        }

        return $this->sender_label ?: $number;
    }

    public function isSent(): bool
    {
        return $this->status === self::SENT;
    }

    /** Only these can still be sent. Sent, skipped and cancelled rows are finished. */
    public function canBeSent(): bool
    {
        return in_array($this->status, [self::PREPARED, self::OPENED, self::FAILED], true);
    }

    /** What this message cost, from the cost per text saved on it. Null when no rate was saved. */
    public function estimatedCost(): ?float
    {
        return $this->unit_cost === null ? null : round((float) $this->unit_cost * max(1, (int) $this->segments), 2);
    }

    public function settledReason(): ?string
    {
        if (!$this->utang_id) {
            return null;
        }

        $utang = UtangRecord::query()->withPaid()->find($this->utang_id);

        if ($utang && $utang->balance <= 0) {
            return 'Paid in the meantime - no reminder needed.';
        }

        return null;
    }

    /** Is the phone saved on this row a real Philippine mobile number? */
    public function phoneIsValid(): bool
    {
        return PhoneNumber::normalize($this->phone) !== null;
    }
}
