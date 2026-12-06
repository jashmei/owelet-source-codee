<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class SaleItem extends Model
{
    use BelongsToUser;

    public $timestamps = false;

    protected $fillable = ['sale_id', 'item_id', 'item_name', 'unit', 'unit_price', 'quantity', 'line_total'];
}
