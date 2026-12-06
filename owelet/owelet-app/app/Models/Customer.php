<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use BelongsToUser;

    protected $fillable = ['full_name', 'phone', 'address', 'status'];

    public function utangRecords(): HasMany
    {
        return $this->hasMany(UtangRecord::class);
    }

    public function smsLogs(): HasMany
    {
        return $this->hasMany(SmsLog::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
