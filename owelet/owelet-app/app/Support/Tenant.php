<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;

class Tenant
{
    private static ?int $actingAs = null;

    public static function id(): ?int
    {
        if (self::$actingAs !== null) {
            return self::$actingAs;
        }

        $id = Auth::id();

        return $id !== null ? (int) $id : null;
    }

    public static function run(int $userId, callable $callback): mixed
    {
        $previous = self::$actingAs;
        self::$actingAs = $userId;

        try {
            return $callback();
        } finally {
            self::$actingAs = $previous;
        }
    }
}
