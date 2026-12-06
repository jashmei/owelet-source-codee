<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One thing the owner typed in about a SIM's load: a top-up, or a balance check read off the phone. */
class SmsLoadEntry extends Model
{
    use BelongsToUser;

    public const TOPUP         = 'topup';
    public const BALANCE_CHECK = 'balance_check';

    public const METHODS = ['gcash' => 'GCash', 'cash' => 'Cash / load station', 'store' => 'Load retailer app', 'promo' => 'Promo / free load', 'other' => 'Other'];

    protected $fillable = ['sms_profile_id', 'kind', 'amount', 'entry_date', 'method', 'reference', 'notes'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'entry_date' => 'date'];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(SmsProfile::class, 'sms_profile_id');
    }

    public function isBalanceCheck(): bool
    {
        return $this->kind === self::BALANCE_CHECK;
    }

    /** The moment a balance check applies from: now if typed today, otherwise the end of the day it is dated. */
    public function appliesFrom(): \Illuminate\Support\Carbon
    {
        return $this->entry_date->isSameDay($this->created_at) ? $this->created_at : $this->entry_date->copy()->endOfDay();
    }
}
