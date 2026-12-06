<?php

namespace App\Services\Push;

use App\Models\Setting;
use App\Models\User;
use App\Services\LedgerService;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Decides who gets which phone alert, and sends it. Never throws: a failed alert must not break the page. */
class PushNotifier
{
    public function __construct(private readonly WebPush $push)
    {
    }

    public function ready(): bool
    {
        try {
            return $this->push->supported()
                && Schema::hasTable('push_subscriptions')
                && Schema::hasTable('push_config')
                && Schema::hasTable('push_notices');
        } catch (\Throwable) {
            return false;
        }
    }

    /** @return int how many phones accepted the alert */
    public function toUser(int $userId, array $payload): int
    {
        if (!$this->ready()) {
            return 0;
        }

        $delivered = 0;
        $rows = DB::table('push_subscriptions')->where('user_id', $userId)->get();

        foreach ($rows as $row) {
            $result = $this->push->send(['endpoint' => $row->endpoint, 'p256dh' => $row->p256dh, 'auth' => $row->auth], $payload);
            if ($result['ok']) {
                $delivered++;
            } elseif ($result['gone']) {
                DB::table('push_subscriptions')->where('id', $row->id)->delete();   // the phone removed it
            }
        }

        return $delivered;
    }

    public function toAdmins(array $payload, ?int $exceptUserId = null): int
    {
        $sent = 0;
        $admins = User::where('role', User::ROLE_ADMIN)->where('status', User::STATUS_ACTIVE)
            ->when($exceptUserId, fn ($q) => $q->where('id', '!=', $exceptUserId))->pluck('id');

        foreach ($admins as $id) {
            $sent += $this->toUser((int) $id, $payload);
        }

        return $sent;
    }

    /** Alerts every admin about a new sign-up, after the page has been sent so sign-up never waits for it. */
    public function queueNewAccount(User $new, bool $pending, string $via): void
    {
        app()->terminating(function () use ($new, $pending, $via) {
            try {
                $who = trim((string) $new->name) !== '' ? $new->name : ($new->email ?: 'Someone');
                $this->toAdmins([
                    'title' => $pending ? 'New account request' : 'New account joined',
                    'body'  => $pending ? "$who is waiting for your approval." : "$who just signed up ($via).",
                    'url'   => route('admin.users', [], false),
                    'tag'   => 'new-account-' . $new->id,
                ], $new->id);
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }

    /** One user's overdue alert. Once per day unless $force. */
    public function overdueForUser(User $user, bool $force = false): string
    {
        if (!$this->ready()) {
            return 'off';
        }
        if (!$user->isActive()) {
            return 'inactive';
        }
        if (!DB::table('push_subscriptions')->where('user_id', $user->id)->exists()) {
            return 'no-device';
        }
        if (!$force && (int) now()->format('G') < (int) config('push.overdue_hour', 8)) {
            return 'early';
        }

        $today = today_string();

        Setting::flushCache();
        [$count, $total] = Tenant::run($user->id, function () use ($today) {
            $n = 0;
            $sum = 0.0;
            foreach (app(LedgerService::class)->open() as $r) {
                if (substr((string) $r->due_date, 0, 10) < $today && $r->customer && $r->customer->isActive()) {
                    $n++;
                    $sum += (float) $r->balance;
                }
            }

            return [$n, $sum];
        });
        Setting::flushCache();

        if ($count === 0) {
            return 'none';
        }

        if (!$force) {
            $first = DB::table('push_notices')->insertOrIgnore([
                'user_id' => $user->id, 'kind' => 'overdue', 'day' => $today, 'created_at' => now(),
            ]);
            if (!$first) {
                return 'already';
            }
        }

        $this->toUser($user->id, [
            'title' => 'Overdue utang',
            'body'  => $count . ' overdue ' . ($count === 1 ? 'utang' : 'utang records') . ' - ' . peso($total) . ' still unpaid. Tap to see who to remind.',
            'url'   => route('reminders.index', [], false),
            'tag'   => 'overdue-' . $today,
        ]);

        return 'sent';
    }

    /** @return array<string,int> how many users ended in each state */
    public function overdueForAll(): array
    {
        $tally = [];
        foreach (User::where('status', User::STATUS_ACTIVE)->orderBy('id')->get() as $user) {
            try {
                $state = $this->overdueForUser($user);
            } catch (\Throwable $e) {
                report($e);
                $state = 'error';
            }
            $tally[$state] = ($tally[$state] ?? 0) + 1;
        }

        return $tally;
    }
}
