<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    use BelongsToUser;

    protected $fillable = ['sale_date', 'total', 'amount_received', 'payment_method'];

    public function lines(): HasMany
    {
        return $this->hasMany(SaleItem::class)->orderBy('id');
    }
}
