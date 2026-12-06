<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The Interest Settings form (late interest + default due days). Same rules and wording as before. */
class InterestSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Commas typed in the number boxes ("1,000") are ignored. */
    protected function prepareForValidation(): void
    {
        $strip = fn ($v) => is_string($v) ? str_replace(',', '', $v) : $v;

        $this->merge([
            'interest_rate'        => $strip($this->input('interest_rate')),
            'interest_cap_percent' => $strip($this->input('interest_cap_percent')),
        ]);
    }

    public function rules(): array
    {
        $decimal = 'regex:/^\d+(\.\d{1,2})?$/';

        return [
            'interest_rate'        => ['bail', 'required', $decimal, 'numeric', 'max:100'],
            'interest_period_days' => ['bail', 'required', 'integer', 'min:1', 'max:365'],
            'interest_grace_days'  => ['bail', 'required', 'integer', 'min:0', 'max:365'],
            'interest_count_mode'  => ['nullable', Rule::in(['completed', 'started'])],
            'interest_cap_percent' => ['bail', 'nullable', $decimal, 'numeric', 'max:1000'],
            'default_due_days'     => ['bail', 'required', 'integer', 'min:0', 'max:365'],
        ];
    }

    public function messages(): array
    {
        $rate   = 'Interest rate must be a number from 0 to 100 (percent, up to 2 decimals).';
        $period = 'Interest period must be a whole number of days from 1 to 365.';
        $grace  = 'Grace days must be a whole number from 0 to 365.';
        $cap    = 'Maximum interest must be a number from 0 to 1000 (percent of the original amount). Use 0 for no limit.';
        $due    = 'Default days until due must be a whole number from 0 to 365.';

        $messages = ['interest_count_mode.in' => 'Invalid choice for when interest is added.'];
        foreach (['required', 'regex', 'numeric', 'max'] as $rule) {
            $messages["interest_rate.$rule"]        = $rate;
            $messages["interest_cap_percent.$rule"] = $cap;
        }
        foreach (['required', 'integer', 'min', 'max'] as $rule) {
            $messages["interest_period_days.$rule"] = $period;
            $messages["interest_grace_days.$rule"]  = $grace;
            $messages["default_due_days.$rule"]     = $due;
        }

        return $messages;
    }

    /** setting_key => value (all strings), ready for Setting::put(). */
    public function settingValues(): array
    {
        $v = $this->validated();

        return [
            'interest_enabled'     => $this->boolean('interest_enabled') ? '1' : '0',
            'interest_rate'        => (string) $v['interest_rate'],
            'interest_period_days' => (string) (int) $v['interest_period_days'],
            'interest_grace_days'  => (string) (int) $v['interest_grace_days'],
            'interest_count_mode'  => $v['interest_count_mode'] ?? 'completed',
            'interest_cap_percent' => (string) ($v['interest_cap_percent'] ?? '0'),
            'default_due_days'     => (string) (int) $v['default_due_days'],
        ];
    }
}
