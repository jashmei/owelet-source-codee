<x-layouts.app title="Interest Settings" active="interest">

<x-page-header title="Interest Settings" subtitle="Decide how late interest is charged, and try it out before you save.">
    <a href="{{ route('settings.index') }}" class="btn btn-secondary">All Settings</a>
</x-page-header>

@php
    // A checkbox sends nothing when it is unticked, so after a failed save use what was submitted.
    $isOn   = session()->hasOldInput() ? (bool) old('interest_enabled') : ($form['interest_enabled'] === '1');
    $mode   = old('interest_count_mode', $form['interest_count_mode']);
    $period = (int) old('interest_period_days', $form['interest_period_days']);
    $presets = [1 => 'Daily', 7 => 'Weekly', 14 => 'Every 2 weeks', 30 => 'Monthly'];
@endphp

<div class="interest-layout" data-interest-settings>

    {{-- ================= The rules ================= --}}
    <form method="post" action="{{ route('settings.interest.update') }}" class="card" id="interest-form">
        @csrf
        @method('PUT')

        <x-card-head title="Late interest rules" subtitle="When an utang passes its due date, interest is added automatically. You can still give a single utang its own rate, or no interest, when adding or editing it." />

        <x-form-errors />

        <label class="switch-row">
            <span class="switch-text">
                <strong>Charge interest on late utang</strong>
                <small>Turn this off to stop adding new interest everywhere. Interest already collected on paid utang is kept.</small>
            </span>
            <input type="checkbox" name="interest_enabled" value="1" data-i="enabled" @checked($isOn)>
            <span class="switch" aria-hidden="true"></span>
        </label>

        <div class="form-section">Rate and frequency</div>
        <div class="field-grid">
            <div class="form-group">
                <label for="interest_rate">Interest rate (%)</label>
                <input type="number" id="interest_rate" name="interest_rate" data-i="rate" value="{{ old('interest_rate', $form['interest_rate']) }}" step="0.01" min="0" max="100" inputmode="decimal" required>
                <p class="field-hint">Added each time, as a percent of the original amount.</p>
            </div>

            <div class="form-group">
                <label for="frequency_preset">How often</label>
                <select id="frequency_preset" data-frequency-preset>
                    @foreach ($presets as $days => $label)
                        <option value="{{ $days }}" @selected($period === $days)>{{ $label }}</option>
                    @endforeach
                    <option value="custom" @selected(!isset($presets[$period]))>Custom number of days</option>
                </select>
            </div>

            <div class="form-group span-2">
                <label for="interest_period_days">Added every (days)</label>
                <input type="number" id="interest_period_days" name="interest_period_days" data-i="period" value="{{ $period }}" step="1" min="1" max="365" inputmode="numeric" required>
                <p class="field-hint">Example: 7 adds the interest once for every week that an utang is late.</p>
            </div>

            <div class="form-group span-2">
                <label for="interest_count_mode">When is interest added?</label>
                <select id="interest_count_mode" name="interest_count_mode" data-i="mode">
                    <option value="completed" @selected($mode === 'completed')>After each full period is late (e.g. 1 week late &rarr; first interest)</option>
                    <option value="started" @selected($mode === 'started')>As soon as a new period starts (e.g. 1 day late &rarr; first interest)</option>
                </select>
            </div>
        </div>

        <div class="form-section">Grace period and limit</div>
        <div class="field-grid">
            <div class="form-group">
                <label for="interest_grace_days">Grace days after the due date</label>
                <input type="number" id="interest_grace_days" name="interest_grace_days" data-i="grace" value="{{ old('interest_grace_days', $form['interest_grace_days']) }}" step="1" min="0" max="365" inputmode="numeric" required>
                <p class="field-hint">No interest is counted during these days. Use 0 to start right after the due date.</p>
            </div>
            <div class="form-group">
                <label for="interest_cap_percent">Maximum interest (% of original amount)</label>
                <input type="number" id="interest_cap_percent" name="interest_cap_percent" data-i="cap" value="{{ old('interest_cap_percent', $form['interest_cap_percent']) }}" step="0.01" min="0" max="1000" inputmode="decimal">
                <p class="field-hint">Interest stops growing at this limit. Use 0 for no limit.</p>
            </div>
        </div>

        <div class="form-section">New utang</div>
        <div class="form-group">
            <label for="default_due_days">Default days until due</label>
            <input type="number" id="default_due_days" name="default_due_days" value="{{ old('default_due_days', $form['default_due_days']) }}" step="1" min="0" max="365" inputmode="numeric" required>
            <div class="chip-row" role="group" aria-label="Quick choices">
                <button type="button" class="chip" data-fill="default_due_days" data-value="7">1 week</button>
                <button type="button" class="chip" data-fill="default_due_days" data-value="14">2 weeks</button>
                <button type="button" class="chip" data-fill="default_due_days" data-value="30">1 month</button>
            </div>
            <p class="field-hint">The due date is filled in this many days ahead when you add a new utang (you can still change it).</p>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Interest Settings</button>
            <button type="submit" form="interest-reset-form" class="btn btn-secondary" formnovalidate>Reset to defaults</button>
        </div>
        <p class="text-muted table-note">Changes apply to every unpaid utang that is already late, not only new ones. Fully paid utang is never changed.</p>
    </form>

    <form id="interest-reset-form" method="post" action="{{ route('settings.interest.reset') }}" data-confirm="Reset the interest settings to the defaults?" hidden>
        @csrf
    </form>

    {{-- ================= Calculation preview ================= --}}
    <div class="col-preview">
        <div class="card" aria-live="polite">
            <x-card-head title="Calculation preview" subtitle="Uses the numbers in the form, even before you save." />

            @unless ($enabled)
                <div class="alert alert-info preview-off" data-preview-off>Interest is currently <strong>off</strong>. The preview shows what would be charged if you turn it on and save.</div>
            @endunless

            <div class="preview-fields">
                <div class="form-group">
                    <label for="preview_amount">Utang amount (₱)</label>
                    <input type="number" id="preview_amount" value="1000" min="0" step="0.01" inputmode="decimal" data-p="amount">
                </div>
                <div class="form-group">
                    <label for="preview_late">Days past the due date</label>
                    <input type="number" id="preview_late" value="21" min="0" max="3650" step="1" inputmode="numeric" data-p="late">
                </div>
            </div>

            <div class="preview-result" data-preview-result hidden>
                <div class="pr-row"><span>Counted late days</span><span data-r="counted">–</span></div>
                <div class="pr-row"><span>Times interest is added</span><span data-r="times">–</span></div>
                <div class="pr-row"><span>Interest</span><span data-r="interest">–</span></div>
                <div class="pr-row pr-total"><span>Total owed</span><span data-r="total">–</span></div>
            </div>
            <p class="preview-explain" data-r="explain" hidden></p>
        </div>

        <div class="card">
            <x-card-head title="Interest over time" subtitle="For the amount above, as the days go by." />
            <div class="table-wrap">
                <table class="table" data-preview-table>
                    <thead><tr><th>Days late</th><th class="amount">Interest</th><th class="amount">Total owed</th></tr></thead>
                    <tbody>
                        @foreach ($example as [$late, $interest])
                            <tr>
                                <td>{{ $late }}</td>
                                <td class="amount">{{ peso($interest) }}</td>
                                <td class="amount">{{ peso(1000 + $interest) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="{{ asset_v('js/interest-settings.js') }}"></script>
@endpush

</x-layouts.app>
