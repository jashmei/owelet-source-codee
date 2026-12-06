<?php

namespace App\Http\Requests;

use App\Models\SmsProfile;
use App\Services\Sms\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use App\Support\Tenant;
use Illuminate\Validation\Rule;

/** Add / edit a sending number (SIM). */
class SmsProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $raw  = (string) $this->input('phone_number', '');
        $rate = $this->input('sms_rate');
        $slot = $this->input('sim_slot');

        $this->merge([
            'label'        => ($l = trim((string) preg_replace('/\s+/u', ' ', (string) $this->input('label', '')))) === '' ? 'My SIM' : $l,
            'device_type'  => $this->input('device_type') ?: 'android',
            // "0917 123 4567" / "+63 917 ..." -> 639171234567. Anything else stays as typed so validation can refuse it.
            'phone_number' => PhoneNumber::normalize($raw) ?? trim($raw),
            'carrier'      => ($c = trim((string) $this->input('carrier', ''))) === '' ? null : $c,
            'sim_slot'     => ($slot === null || $slot === '') ? null : $slot,
            'sms_rate'     => ($rate === null || trim((string) $rate) === '') ? null : str_replace(',', '', trim((string) $rate)),
            'notes'        => ($n = trim((string) $this->input('notes', ''))) === '' ? null : $n,
        ]);
    }

    public function rules(): array
    {
        // The Load page edits the one saved SIM, so ignore it in the unique check.
        $profile = $this->route('profile') ?? SmsProfile::current();

        return [
            'label'        => ['required', 'string', 'max:60'],
            'phone_number' => [
                'bail', 'required', 'regex:/^639\d{9}$/',
                Rule::unique('sms_profiles', 'phone_number')->where('user_id', Tenant::id())->whereNull('archived_at')->ignore($profile?->id),
            ],
            'carrier'      => ['nullable', 'string', Rule::in(SmsProfile::CARRIERS)],
            'device_type'  => ['required', Rule::in(array_keys(SmsProfile::DEVICES))],
            'sim_slot'     => ['nullable', 'integer', Rule::in([1, 2])],
            'plan_type'    => ['required', Rule::in(array_keys(SmsProfile::PLANS))],
            'sms_rate'     => ['nullable', 'regex:/^\d{1,6}(\.\d{1,2})?$/'],
            'notes'        => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'label.required'        => 'Give this number a name, for example "My Globe SIM".',
            'label.max'             => 'The name must be 60 characters or less.',
            'phone_number.required' => 'Enter the mobile number you send texts from.',
            'phone_number.regex'    => 'Enter a Philippine mobile number, like 0917 123 4567.',
            'phone_number.unique'   => 'That number is already in your list.',
            'carrier.in'            => 'Choose a network from the list.',
            'device_type.required'  => 'Choose Android or iPhone.',
            'device_type.in'        => 'Choose Android or iPhone.',
            'sim_slot.in'           => 'SIM slot must be 1 or 2.',
            'sim_slot.integer'      => 'SIM slot must be 1 or 2.',
            'plan_type.required'    => 'Choose prepaid or postpaid.',
            'plan_type.in'          => 'Choose prepaid or postpaid.',
            'sms_rate.regex'        => 'Cost per text must be a number like 1 or 0.50.',
            'notes.max'             => 'Notes must be 255 characters or less.',
        ];
    }

    public function profileData(): array
    {
        $v = $this->validated();

        return [
            'label'        => $v['label'],
            'phone_number' => $v['phone_number'],
            'carrier'      => $v['carrier'] ?? null,
            'device_type'  => $v['device_type'],
            'sim_slot'     => isset($v['sim_slot']) ? (int) $v['sim_slot'] : null,
            'plan_type'    => $v['plan_type'],
            'sms_rate'     => isset($v['sms_rate']) ? number_format((float) $v['sms_rate'], 2, '.', '') : null,
            'notes'        => $v['notes'] ?? null,
        ];
    }
}
