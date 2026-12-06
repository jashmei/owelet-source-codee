<?php

use Illuminate\Support\Facades\Route;

if (!function_exists('peso')) {
    function peso($amount): string
    {
        return '₱' . number_format((float) $amount, 2);
    }
}

if (!function_exists('format_date')) {
    /** "Oct 14, 2026" */
    function format_date($date): string
    {
        if (empty($date)) {
            return '';
        }
        $format = \App\Models\Setting::value('date_format');
        if (!array_key_exists($format, \App\Models\Setting::DATE_FORMATS)) {
            $format = 'M j, Y';
        }
        return date($format, strtotime((string) $date));
    }
}

if (!function_exists('store_name')) {
    /** The shop name from Settings > Store Profile, or "Owelet" when none was entered. */
    function store_name(): string
    {
        $name = trim(\App\Models\Setting::value('store_name'));
        return $name !== '' ? $name : 'Owelet';
    }
}

if (!function_exists('theme_preference')) {
    /** The saved colour theme: system, light or dark. */
    function theme_preference(): string
    {
        $theme = \App\Models\Setting::value('theme');
        return array_key_exists($theme, \App\Models\Setting::THEMES) ? $theme : 'system';
    }
}

if (!function_exists('today_string')) {
    /** Today as Y-m-d in the app timezone (Asia/Manila by default). */
    function today_string(): string
    {
        return now()->toDateString();
    }
}

if (!function_exists('date_offset')) {
    /** Today plus/minus N days as Y-m-d. */
    function date_offset(int $days, ?string $from = null): string
    {
        return \Illuminate\Support\Carbon::parse($from ?? today_string())->addDays($days)->toDateString();
    }
}

if (!function_exists('is_valid_date')) {
    function is_valid_date($value): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', (string) $value);
        return $d !== false && $d->format('Y-m-d') === $value;
    }
}

if (!function_exists('days_between')) {
    /** Whole days between two dates (Y-m-d). Always zero or more. */
    function days_between(string $from, string $to): int
    {
        return (int) (new DateTime($from))->diff(new DateTime($to))->days;
    }
}

if (!function_exists('like_escape')) {
    function like_escape(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }
}

if (!function_exists('qty')) {
    /** 2.50 -> "2.5", 3.00 -> "3" */
    function qty($n): string
    {
        return rtrim(rtrim(number_format((float) $n, 2, '.', ','), '0'), '.');
    }
}

if (!function_exists('asset_v')) {
    /** Asset URL with a version number so browsers never keep an old stylesheet or script. */
    function asset_v(string $path): string
    {
        $file = public_path($path);
        return asset($path) . '?v=' . (is_file($file) ? filemtime($file) : time());
    }
}

if (!function_exists('safe_route')) {
    /** route() that returns "#" when the page does not exist (yet). */
    function safe_route(string $name, mixed $parameters = [], string $fallback = '#'): string
    {
        return Route::has($name) ? route($name, $parameters) : $fallback;
    }
}

/* ---------- Units of sale (kg, pcs, pack ...) – the list lives in config/units.php ---------- */

if (!function_exists('unit_list')) {
    /** @return array<string, array{name:string, measured:bool}> */
    function unit_list(): array
    {
        return (array) config('units.list', []);
    }
}

if (!function_exists('unit_default')) {
    function unit_default(): string
    {
        return (string) config('units.default', 'pcs');
    }
}

if (!function_exists('unit_codes')) {
    /** @return string[] */
    function unit_codes(): array
    {
        return array_keys(unit_list());
    }
}

if (!function_exists('unit_clean')) {
    /** A saved/typed unit, or the default when it is blank. Unknown old values are kept as they are. */
    function unit_clean($unit): string
    {
        $unit = trim((string) $unit);
        return $unit === '' ? unit_default() : $unit;
    }
}

if (!function_exists('unit_name')) {
    /** "kg" -> "Kilogram" (unknown units are shown as saved). */
    function unit_name($unit): string
    {
        $unit = unit_clean($unit);
        return unit_list()[$unit]['name'] ?? $unit;
    }
}

if (!function_exists('unit_measured')) {
    /** True for units that are weighed or poured (decimal quantities are normal). */
    function unit_measured($unit): bool
    {
        return (bool) (unit_list()[unit_clean($unit)]['measured'] ?? false);
    }
}

if (!function_exists('price_per')) {
    /** "₱120.00 / kg" */
    function price_per($price, $unit): string
    {
        return peso($price) . ' / ' . unit_clean($unit);
    }
}

if (!function_exists('qty_unit')) {
    /** "2.5 kg", "3 pcs" */
    function qty_unit($qty, $unit): string
    {
        return qty($qty) . ' ' . unit_clean($unit);
    }
}
