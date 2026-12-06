<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use App\Services\InterestCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One time a customer borrowed on credit. */
class UtangRecord extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'customer_id', 'amount', 'date_borrowed', 'due_date', 'notes',
        'interest_mode', 'interest_rate', 'interest_period_days',
        'interest_frozen', 'interest_settled_on',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'utang_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(UtangItem::class, 'utang_id')->orderBy('id');
    }

    public function smsLogs(): HasMany
    {
        return $this->hasMany(SmsLog::class, 'utang_id');
    }

    public function scopeWithPaid(Builder $query): Builder
    {
        return $query->withSum('payments as paid_sum', 'amount_paid');
    }

    /** Total of all payments made on this utang. */
    public function getPaidAttribute(): float
    {
        if (array_key_exists('paid_sum', $this->attributes)) {
            return round((float) $this->attributes['paid_sum'], 2);
        }
        return round((float) $this->payments()->sum('amount_paid'), 2);
    }

    /** Late interest as of today (or frozen once the utang was fully paid). */
    public function interestAsOf(?string $asOf = null): float
    {
        return app(InterestCalculator::class)->forRecord($this, $asOf);
    }

    public function getInterestAttribute(): float
    {
        return $this->interestAsOf();
    }

    /** Original amount + interest. */
    public function getTotalDueAttribute(): float
    {
        return round((float) $this->amount + $this->interest, 2);
    }

    /** What is still unpaid (never below zero). */
    public function getBalanceAttribute(): float
    {
        return max(0.0, round($this->total_due - $this->paid, 2));
    }

    public function getStatusAttribute(): string
    {
        return self::statusFor($this->total_due, $this->paid, (string) $this->due_date, today_string());
    }

    public static function statusFor(float $amount, float $paid, string $dueDate, string $today): string
    {
        $balance = round($amount - $paid, 2);

        if ($balance <= 0) {
            return 'paid';
        }
        if ($dueDate < $today) {
            return 'overdue';
        }
        if ($dueDate === $today) {
            return 'due_today';
        }
        if ($paid > 0) {
            return 'partial';
        }
        return 'upcoming';
    }

    public function isOpen(): bool
    {
        return $this->balance > 0;
    }
}
