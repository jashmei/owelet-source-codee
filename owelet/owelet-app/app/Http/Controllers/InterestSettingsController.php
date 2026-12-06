<?php

namespace App\Http\Controllers;

use App\Http\Requests\InterestSettingsRequest;
use App\Models\Setting;
use App\Services\InterestCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Interest Settings: how late interest is worked out, with a live calculation preview. */
class InterestSettingsController extends Controller
{
    public function index(InterestCalculator $calc): View
    {
        $today   = today_string();
        $example = [];

        // "What would a P1,000 utang owe" table, worked out from the SAVED settings.
        foreach ([3, 7, 14, 21, 30, 60] as $late) {
            $interest  = $calc->calc(['amount' => 1000, 'due_date' => date_offset(-$late, $today), 'interest_mode' => 'default'], $today);
            $example[] = [$late, $interest];
        }

        return view('settings.interest', [
            'form'    => Setting::allWithDefaults(),
            'example' => $example,
            'enabled' => $calc->config()['enabled'],
        ]);
    }

    public function update(InterestSettingsRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            foreach ($request->settingValues() as $key => $value) {
                Setting::put($key, $value);
            }
        });

        return redirect()->route('settings.interest')->with('success', 'Interest settings saved.');
    }

    public function reset(): RedirectResponse
    {
        $defaults = Setting::defaults();

        DB::transaction(function () use ($defaults) {
            foreach (Setting::groups()['interest'] as $key) {
                Setting::put($key, $defaults[$key]);
            }
        });

        return redirect()->route('settings.interest')->with('success', 'Interest settings were reset to the defaults.');
    }
}
