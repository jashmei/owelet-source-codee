<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Something the store sells. Hidden (inactive) items cannot be sold or picked on a new utang. */
class Item extends Model
{
    use BelongsToUser;

    protected $fillable = ['name', 'price', 'unit', 'category', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** What kind of item this is: the kind saved on it, otherwise worked out automatically from its name. */
    public function kind(): string
    {
        $saved = trim((string) ($this->attributes['category'] ?? ''));

        return $saved !== '' ? $saved : \App\Support\ItemCategorizer::guess($this->name);
    }

    /** True when the kind was worked out from the name (nobody saved one). */
    public function kindIsAuto(): bool
    {
        return trim((string) ($this->attributes['category'] ?? '')) === '';
    }

    /** True once the database has the category column (the upgrade may not have been run yet). */
    public static function hasCategory(): bool
    {
        static $has = null;
        return $has ??= \Illuminate\Support\Facades\Schema::hasColumn('items', 'category');
    }

    /** Ready-made kinds to pick from; people can also type their own. */
    public const SUGGESTED_CATEGORIES = [
        'Food', 'Drinks', 'Snacks', 'Noodles', 'Canned goods', 'Rice & grains', 'Bread & bakery',
        'Condiments & spices', 'Frozen', 'Dairy & eggs', 'Fruits & vegetables', 'Meat & fish',
        'Candy & sweets', 'Coffee & milk', 'Cigarettes', 'Load & services', 'Household', 'Personal care', 'Other',
    ];
}
