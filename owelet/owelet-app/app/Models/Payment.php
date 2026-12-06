<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use BelongsToUser;

    public const METHODS = ['Cash', 'GCash', 'Other'];

    protected $fillable = ['utang_id', 'amount_paid', 'payment_date', 'payment_method', 'notes'];

    public function utang(): BelongsTo
    {
        return $this->belongsTo(UtangRecord::class, 'utang_id');
    }
}
