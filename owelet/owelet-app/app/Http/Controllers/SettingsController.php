<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnforceIdleTimeout;
use App\Http\Requests\SettingsRequest;
use App\Models\Setting;
use App\Support\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * App configuration: Appearance, Store Profile, Notifications, Security, Regional Preferences,
 * Data Management and About. (Late interest has its own page: InterestSettingsController.)
 */
class SettingsController extends Controller
{
    /** Tables the owner can download as CSV (file name => [table, label, what is in it]). */
    private const EXPORTS = [
        'customers' => ['customers',     'Customers',      'Names, phone numbers, addresses and status'],
        'utang'     => ['utang_records', 'Utang records',  'Every utang with its amount, dates and interest rule'],
        'payments'  => ['payments',      'Payments',       'Every payment received'],
        'sales'     => ['sales',         'Store sales',    'Point of Sale sales (one row per sale)'],
        'expenses'  => ['expenses',      'Expenses',       'Store expenses'],
        'items'     => ['items',         'Store items',    'Your item list with prices and units'],
    ];

    public function index(): View
    {
        $form = Setting::allWithDefaults();

        $counts = [];
        foreach (self::EXPORTS as $key => [$table, $label]) {
            try {
                $counts[$key] = Schema::hasTable($table) ? DB::table($table)->where('user_id', Tenant::id())->count() : 0;
            } catch (\Throwable) {
                $counts[$key] = 0;
            }
        }

        return view('settings.index', [
            'form'        => $form,
            'exports'     => self::EXPORTS,
            'counts'      => $counts,
            'idleOptions' => SettingsRequest::idleOptions(),
            'effectiveTz' => $form['timezone'] !== '' ? $form['timezone'] : (string) config('app.timezone'),
            'about'       => $this->about(),
        ]);
    }

    /** Save ONE section (the form says which in its hidden "section" field). */
    public function update(SettingsRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            foreach ($request->settingValues() as $key => $value) {
                Setting::put($key, $value);
            }
        });

        // Turning "Stay signed in" off also cancels the saved login on every device (a new secret replaces the old one).
        if ($request->section() === 'security' && Setting::value('auto_login') !== '1' && $request->user()) {
            $request->user()->forceFill(['remember_token' => Str::random(60)])->save();
        }

        $names = ['store' => 'Store profile', 'notifications' => 'Notification', 'security' => 'Security', 'regional' => 'Regional'];

        return redirect()->to(route('settings.index') . '#' . $request->section())
            ->with('success', ($names[$request->section()] ?? 'Your') . ' settings saved.');
    }

    /** Put one section (or, without "section", all of them) back to the defaults. Interest has its own reset. */
    public function reset(Request $request): RedirectResponse
    {
        $section  = (string) $request->input('section', '');
        $groups   = Setting::groups();
        unset($groups['interest']);   // late interest is reset on its own page

        $keys = $section === '' ? array_merge(...array_values($groups)) : ($groups[$section] ?? null);
        if ($keys === null) {
            return redirect()->route('settings.index')->with('error', 'That section could not be found.');
        }

        $defaults = Setting::defaults();
        DB::transaction(function () use ($keys, $defaults) {
            foreach ($keys as $key) {
                Setting::put($key, $defaults[$key]);
            }
        });

        return redirect()->to(route('settings.index') . ($section !== '' ? '#' . $section : ''))
            ->with('success', $section === '' ? 'App settings were reset to the defaults.' : 'That section was reset to the defaults.');
    }

    /** Saves the colour theme (Dark / Light / System). Called by the theme buttons; also works as a plain form post. */
    public function theme(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['theme' => ['required', Rule::in(array_keys(Setting::THEMES))]]);

        Setting::put('theme', $data['theme']);

        if ($request->expectsJson()) {
            return response()->json(['theme' => $data['theme']]);
        }

        return redirect()->to(route('settings.index') . '#appearance')->with('success', 'Theme saved.');
    }

    /** Download one table as a CSV file (opens in Excel / Google Sheets). Nothing is changed or deleted. */
    public function export(string $what): StreamedResponse
    {
        abort_unless(isset(self::EXPORTS[$what]), 404);
        [$table] = self::EXPORTS[$what];
        abort_unless(Schema::hasTable($table), 404);

        $file = sprintf('owelet-%s-%s.csv', $what, now()->format('Y-m-d'));

        return response()->streamDownload(function () use ($table) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // lets Excel read ₱ and accents correctly

            $columns = Schema::getColumnListing($table);
            fputcsv($out, $columns);

            $ownerId = Tenant::id();   // only this account's rows, never another business's

            DB::table($table)->where('user_id', $ownerId)->orderBy('id')->chunkById(500, function ($rows) use ($out, $columns) {
                foreach ($rows as $row) {
                    $line = [];
                    foreach ($columns as $col) {
                        $line[] = $this->csvSafe($row->{$col} ?? '');
                    }
                    fputcsv($out, $line);
                }
            });
            fclose($out);
        }, $file, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** A cell that starts with = + - @ could run as a formula in Excel, so it gets a leading apostrophe. */
    private function csvSafe(mixed $value): string
    {
        $value = (string) $value;

        return $value !== '' && strpbrk($value[0], "=+-@\t\r") !== false && !is_numeric($value) ? "'" . $value : $value;
    }

    /** Read-only facts for the About card. */
    private function about(): array
    {
        $db = 'Not connected';
        try {
            DB::connection()->getPdo();
            $db = 'Connected (' . DB::getDriverName() . ')';
        } catch (\Throwable) {
        }

        return [
            'name'        => (string) config('app.name', 'Owelet'),
            'laravel'     => app()->version(),
            'php'         => PHP_VERSION,
            'environment' => (string) config('app.env'),
            'database'    => $db,
            'sms_driver'  => (string) config('sms.driver', 'log'),
            'lifetime'    => (int) config('session.lifetime', 30),
        ];
    }
}
