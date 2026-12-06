<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use BelongsToUser;

    public const CATEGORIES = ['Stock / Supplies', 'Electricity / Water', 'Rent', 'Transport', 'Salary', 'Food', 'Other'];

    protected $fillable = ['expense_date', 'category', 'description', 'amount'];
}
