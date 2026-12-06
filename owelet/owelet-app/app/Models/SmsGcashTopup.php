<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A GCash payment the owner made to buy load. Typed in by the owner; never verified with GCash. */
class SmsGcashTopup extends Model
{
    use BelongsToUser;

    protected $fillable = ['reference_no', 'amount', 'fee', 'topped_up_on', 'sms_profile_id', 'load_entry_id', 'notes'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'fee' => 'decimal:2', 'topped_up_on' => 'date'];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(SmsProfile::class, 'sms_profile_id');
    }

    public function loadEntry(): BelongsTo
    {
        return $this->belongsTo(SmsLoadEntry::class, 'load_entry_id');
    }

    /** True once it is linked to the load that was added to the SIM. */
    public function isMatched(): bool
    {
        return $this->load_entry_id !== null;
    }

    /** "1234 5678 9012" style grouping for the screen. */
    public function getReferenceDisplayAttribute(): string
    {
        return trim(chunk_split($this->reference_no, 4, ' '));
    }

    /** What the owner typed -> what is stored: letters and digits only, upper case. Null if it cannot be a reference number. */
    public static function normalizeReference(?string $raw): ?string
    {
        $ref = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', (string) $raw));

        return preg_match('/^[A-Z0-9]{8,20}$/', $ref) ? $ref : null;
    }
}
