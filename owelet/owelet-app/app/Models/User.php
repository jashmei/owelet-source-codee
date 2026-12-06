<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_USER  = 'user';

    public const STATUS_PENDING   = 'pending';
    public const STATUS_ACTIVE    = 'active';
    public const STATUS_SUSPENDED = 'suspended';

    /** Role, status and google_id are never mass-assigned from a request; the code sets them on purpose. */
    protected $fillable = ['name', 'username', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at'     => 'datetime',
            'previous_login_at' => 'datetime',
            'is_seen_by_admin'  => 'boolean',
            'tutorial_done_at'  => 'datetime',
            'password'          => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function hasPassword(): bool
    {
        return (string) $this->password !== '';
    }

    public function firstName(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name));
        return ($parts[0] ?? '') !== '' ? $parts[0] : 'Owner';
    }

    /** True when users.is_seen_by_admin exists (the database upgrade may not have been run yet). */
    public static function hasSeenFlag(): bool
    {
        static $has = null;
        return $has ??= \Illuminate\Support\Facades\Schema::hasColumn('users', 'is_seen_by_admin');
    }

    private static ?int $unseenCache = null;

    /** How many accounts the admin has not looked at yet (the red badge). 0 until the column exists. */
    public static function unseenByAdminCount(?int $exceptId = null): int
    {
        if (!self::hasSeenFlag()) {
            return 0;
        }

        return self::$unseenCache ??= (int) static::query()
            ->where('is_seen_by_admin', false)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->count();
    }

    public static function forgetUnseenCache(): void
    {
        self::$unseenCache = null;
    }

    /** True when users.tutorial_done_at exists (the database upgrade may not have been run yet). */
    public static function hasTutorialColumn(): bool
    {
        static $has = null;
        return $has ??= \Illuminate\Support\Facades\Schema::hasColumn('users', 'tutorial_done_at');
    }

    public function needsTutorial(): bool
    {
        if (self::hasTutorialColumn()) {
            return $this->tutorial_done_at === null;
        }

        return $this->created_at !== null && $this->created_at->gt(now()->subDays(3));
    }

    public function markTutorialDone(): void
    {
        if (self::hasTutorialColumn() && $this->tutorial_done_at === null) {
            $this->forceFill(['tutorial_done_at' => now()])->saveQuietly();
        }
    }

    /** True when the profile / login-history columns exist (the database upgrade may not have been run yet). */
    public static function hasProfileColumns(): bool
    {
        static $has = null;
        return $has ??= \Illuminate\Support\Facades\Schema::hasColumn('users', 'phone')
            && \Illuminate\Support\Facades\Schema::hasColumn('users', 'last_login_ip');
    }

    /** Call right after a successful sign-in: counts it and remembers the time, address and device. */
    public function recordLogin(\Illuminate\Http\Request $request): void
    {
        $data = ['last_login_at' => now(), 'login_count' => (int) $this->login_count + 1];

        if (self::hasProfileColumns()) {
            $data['previous_login_at'] = $this->last_login_at;     // the sign-in BEFORE this one
            $data['last_login_ip']     = substr((string) $request->ip(), 0, 45);
            $data['last_login_agent']  = substr((string) $request->userAgent(), 0, 255);
        }

        $this->forceFill($data)->save();
    }

    /** "Chrome on Android" style summary of a browser string. */
    public static function deviceLabel(?string $agent): string
    {
        $agent = (string) $agent;
        if ($agent === '') {
            return 'Unknown device';
        }
        $os = match (true) {
            (bool) preg_match('/Android/i', $agent)              => 'Android',
            (bool) preg_match('/iPhone|iPad|iPod/i', $agent)     => 'iPhone / iPad',
            (bool) preg_match('/Windows/i', $agent)              => 'Windows',
            (bool) preg_match('/Mac OS X|Macintosh/i', $agent)   => 'Mac',
            (bool) preg_match('/Linux/i', $agent)                => 'Linux',
            default                                              => 'Unknown system',
        };
        $browser = match (true) {
            (bool) preg_match('/Edg\//', $agent)                 => 'Edge',
            (bool) preg_match('/OPR\/|Opera/', $agent)           => 'Opera',
            (bool) preg_match('/Firefox\//', $agent)             => 'Firefox',
            (bool) preg_match('/Chrome\/|CriOS/', $agent)        => 'Chrome',
            (bool) preg_match('/Safari\//', $agent)              => 'Safari',
            default                                              => 'Browser',
        };
        return "$browser on $os";
    }
}
