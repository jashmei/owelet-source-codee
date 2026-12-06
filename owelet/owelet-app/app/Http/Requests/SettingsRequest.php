<?php

namespace App\Http\Requests;

use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * One section of the Settings page at a time (store, notifications, security, regional).
 * The hidden "section" field says which one was submitted, so saving one section
 * never touches the settings of another.
 */
class SettingsRequest extends FormRequest
{
    public const SECTIONS = ['store', 'notifications', 'security', 'regional'];

    public function authorize(): bool
    {
        return true;
    }

    public function section(): string
    {
        return (string) $this->input('section');
    }

    /** Longest idle time offered; the session itself cannot outlive its lifetime. */
    public static function idleOptions(): array
    {
        $max = max(5, (int) config('session.lifetime', 30));

        return array_values(array_filter([5, 10, 15, 30, 60, 120], fn ($m) => $m <= $max));
    }

    public function rules(): array
    {
        $rules = ['section' => ['required', Rule::in(self::SECTIONS)]];

        return $rules + match ($this->section()) {
            'store' => [
                'store_name'    => ['nullable', 'string', 'max:60'],
                'store_owner'   => ['nullable', 'string', 'max:60'],
                'store_phone'   => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s.]*$/'],
                'store_address' => ['nullable', 'string', 'max:200'],
            ],
            'security' => [
                'idle_timeout_minutes' => ['required', 'integer', Rule::in(self::idleOptions())],
            ],
            'regional' => [
                'timezone'    => ['required', Rule::in(array_keys(Setting::TIMEZONES))],
                'date_format' => ['required', Rule::in(array_keys(Setting::DATE_FORMATS))],
            ],
            default => [],   // notifications: only on/off switches
        };
    }

    public function messages(): array
    {
        return [
            'section.*'                   => 'Something went wrong with that form. Please try again.',
            'store_name.max'              => 'The shop name must be 60 characters or fewer.',
            'store_owner.max'             => 'The owner name must be 60 characters or fewer.',
            'store_phone.max'             => 'The phone number must be 30 characters or fewer.',
            'store_phone.regex'           => 'The phone number can only have digits, spaces and + - ( ) .',
            'store_address.max'           => 'The address must be 200 characters or fewer.',
            'idle_timeout_minutes.*'      => 'Please choose one of the listed times.',
            'timezone.*'                  => 'Please choose one of the listed time zones.',
            'date_format.*'               => 'Please choose one of the listed date styles.',
        ];
    }

    /** setting_key => value (all strings), ready for Setting::put(). */
    public function settingValues(): array
    {
        $v = $this->validated();

        return match ($this->section()) {
            'store' => [
                'store_name'    => trim((string) ($v['store_name'] ?? '')),
                'store_owner'   => trim((string) ($v['store_owner'] ?? '')),
                'store_phone'   => trim((string) ($v['store_phone'] ?? '')),
                'store_address' => trim((string) ($v['store_address'] ?? '')),
            ],
            'notifications' => [
                'notify_needs_text' => $this->boolean('notify_needs_text') ? '1' : '0',
                'notify_low_load'   => $this->boolean('notify_low_load') ? '1' : '0',
            ],
            'security' => [
                'idle_timeout_minutes' => (string) (int) $v['idle_timeout_minutes'],
                'auto_login'           => $this->boolean('auto_login') ? '1' : '0',
            ],
            'regional' => ['timezone' => $v['timezone'], 'date_format' => $v['date_format']],
            default    => [],
        };
    }
}
