<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One SIM / phone number the owner sends reminders from.
 * Only one profile is "active" at a time. Profiles are archived, never deleted,
 * so message history can keep pointing at an old number.
 */
class SmsProfile extends Model
{
    use BelongsToUser;

    public const CARRIERS = ['Globe', 'Smart', 'TNT', 'TM', 'Sun', 'DITO', 'GOMO', 'Other'];

    public const DEVICES = ['android' => 'Android phone', 'iphone' => 'iPhone'];

    public const PLANS = ['prepaid' => 'Prepaid (load)', 'postpaid' => 'Postpaid'];

    protected $fillable = [
        'label', 'phone_number', 'carrier', 'device_type', 'sim_slot',
        'plan_type', 'sms_rate', 'low_load_alert', 'notes', 'is_active', 'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active'   => 'boolean',
            'archived_at' => 'datetime',
            'sim_slot'    => 'integer',
            'sms_rate'    => 'decimal:2',
            'low_load_alert' => 'decimal:2',
        ];
    }

    public function scopeNotArchived(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    /** The number being used right now, or null if none is set up yet. */
    public static function current(): ?self
    {
        return self::query()->whereNull('archived_at')->where('is_active', true)->first();
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /** 639171234567 -> "0917 123 4567" (for the screen only; the database keeps 639...). */
    public function getPhoneDisplayAttribute(): string
    {
        return self::formatPhone((string) $this->phone_number);
    }

    public static function formatPhone(string $stored): string
    {
        if (preg_match('/^63(9\d{2})(\d{3})(\d{4})$/', $stored, $m)) {
            return '0' . $m[1] . ' ' . $m[2] . ' ' . $m[3];
        }
        return $stored;
    }
}
