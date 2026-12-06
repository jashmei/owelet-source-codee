<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use BelongsToUser;

    protected $table = 'app_settings';

    protected $fillable = ['setting_key', 'setting_value'];

    public static function defaults(): array
    {
        return [
            'interest_enabled'     => '0',
            'interest_rate'        => '5',
            'interest_period_days' => '7',
            'interest_grace_days'  => '0',
            'interest_count_mode'  => 'completed',   // completed = charge after a full period, started = charge as soon as a period begins
            'interest_cap_percent' => '0',            // 0 = no limit
            'default_due_days'     => '7',

            // App configuration (Settings page)
            'theme'                => 'system',       // system | light | dark
            'store_name'           => '',
            'store_owner'          => '',
            'store_phone'          => '',
            'store_address'        => '',
            'notify_needs_text'    => '1',            // badge next to "Needs a Text" in the menu
            'notify_low_load'      => '1',            // low / out-of-load warning at the top of every page
            'idle_timeout_minutes' => '30',
            'auto_login'           => '1',            // stay signed in on this device (remember me); 0 = always ask for the password
            'timezone'             => '',             // empty = the server default (APP_TIMEZONE)
            'date_format'          => 'M j, Y',
        ];
    }

    /** The settings that belong to each page/section, so "Reset" only touches its own section. */
    public static function groups(): array
    {
        return [
            'interest'      => ['interest_enabled', 'interest_rate', 'interest_period_days', 'interest_grace_days',
                                'interest_count_mode', 'interest_cap_percent', 'default_due_days'],
            'appearance'    => ['theme'],
            'store'         => ['store_name', 'store_owner', 'store_phone', 'store_address'],
            'notifications' => ['notify_needs_text', 'notify_low_load'],
            'security'      => ['idle_timeout_minutes', 'auto_login'],
            'regional'      => ['timezone', 'date_format'],
        ];
    }

    public const THEMES = ['system' => 'System', 'light' => 'Light', 'dark' => 'Dark'];

    /** Date styles the owner can pick (format => label). The example is worked out from today's date. */
    public const DATE_FORMATS = [
        'M j, Y' => 'Oct 14, 2026',
        'j M Y'  => '14 Oct 2026',
        'F j, Y' => 'October 14, 2026',
        'm/d/Y'  => '10/14/2026',
        'd/m/Y'  => '14/10/2026',
        'Y-m-d'  => '2026-10-14',
    ];

    /** Time zones offered in Regional Preferences (the Philippines first). */
    public const TIMEZONES = [
        'Asia/Manila'         => 'Philippines (Manila)',
        'Asia/Singapore'      => 'Singapore',
        'Asia/Hong_Kong'      => 'Hong Kong',
        'Asia/Tokyo'          => 'Japan (Tokyo)',
        'Asia/Dubai'          => 'United Arab Emirates (Dubai)',
        'Europe/London'       => 'United Kingdom (London)',
        'America/New_York'    => 'US Eastern (New York)',
        'America/Chicago'     => 'US Central (Chicago)',
        'America/Los_Angeles' => 'US Pacific (Los Angeles)',
        'Australia/Sydney'    => 'Australia (Sydney)',
        'UTC'                 => 'UTC',
    ];

    /** Saved value of one setting (the default when it was never saved). */
    public static function value(string $key): string
    {
        return self::allWithDefaults()[$key] ?? (self::defaults()[$key] ?? '');
    }

    private static ?array $cache = null;

    /** All settings (saved values on top of the defaults). Read once per request. */
    public static function allWithDefaults(): array
    {
        if (self::$cache === null) {
            $all = self::defaults();
            try {
                foreach (self::query()->pluck('setting_value', 'setting_key') as $key => $value) {
                    if (array_key_exists($key, $all)) {
                        $all[$key] = (string) $value;
                    }
                }
            } catch (\Throwable) {
                // No settings table yet (fresh install / migrating): the defaults are fine.
            }
            self::$cache = $all;
        }
        return self::$cache;
    }

    public static function put(string $key, string $value): void
    {
        self::query()->updateOrCreate(['setting_key' => $key], ['setting_value' => $value]);
        self::flushCache();
    }

    public static function flushCache(): void
    {
        self::$cache = null;
    }
}
