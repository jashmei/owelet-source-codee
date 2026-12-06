<?php

namespace App\Models\Concerns;

use App\Models\User;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Makes a model private to one user. */
trait BelongsToUser
{
    public static function bootBelongsToUser(): void
    {
        static::addGlobalScope('owner', function (Builder $query) {
            $id = Tenant::id();

            if ($id !== null) {
                $query->where($query->getModel()->getTable() . '.user_id', $id);
            } elseif (!app()->runningInConsole()) {
                $query->whereRaw('1 = 0');
            }
        });

        static::creating(function ($model) {
            if ($model->user_id === null) {
                $model->user_id = Tenant::id();
            }
        });
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
