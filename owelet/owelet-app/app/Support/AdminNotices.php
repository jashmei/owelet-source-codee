<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class AdminNotices
{
    public const COOKIE = 'owelet_seen_users';

    /** @return array{count:int, items:Collection} */
    public static function for(Request $request): array
    {
        $me = $request->user();
        if (!$me || !$me->isAdmin() || $request->attributes->get('notices_seen')) {
            return ['count' => 0, 'items' => collect()];
        }

        if (User::hasSeenFlag()) {
            $query = User::query()
                ->where('is_seen_by_admin', false)
                ->where('id', '!=', $me->id)
                ->orderByDesc('id');

            return ['count' => (clone $query)->count(), 'items' => $query->limit(8)->get()];
        }

        // Fallback until the database upgrade has been run: remember the last seen id in a cookie.
        $seenId = (int) $request->cookie(self::COOKIE, 0);

        $query = User::query()
            ->where('role', '!=', User::ROLE_ADMIN)
            ->where('id', '!=', $me->id)
            ->where('created_at', '>=', now()->subDays(30))
            ->when($seenId > 0, fn ($q) => $q->where('id', '>', $seenId))
            ->orderByDesc('id');

        $count = (clone $query)->count();

        return ['count' => $count, 'items' => $query->limit(8)->get()];
    }

    /** Mark everyone who exists now as seen (called when the Accounts page is opened). */
    public static function markSeen(Request $request): void
    {
        $request->attributes->set('notices_seen', true);
        \Illuminate\Support\Facades\Cookie::queue(self::COOKIE, (string) (int) User::max('id'), 60 * 24 * 365);
    }
}
