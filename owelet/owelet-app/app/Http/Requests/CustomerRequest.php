<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Add / edit a customer. Same rules and wording as the PHP app's validate_customer(). */
class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'full_name' => trim((string) $this->input('full_name', '')),
            'phone'     => trim((string) $this->input('phone', '')),
            'address'   => trim((string) $this->input('address', '')),
            'status'    => $this->input('status', 'active') ?: 'active',
        ]);
    }

    public function rules(): array
    {
        return [
            'full_name' => ['bail', 'required', 'string', 'max:100'],
            'phone'     => ['bail', 'required', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'address'   => ['nullable', 'string', 'max:255'],
            'status'    => ['required', 'in:active,inactive'],
        ];
    }

    public function messages(): array
    {
        return [
            'full_name.required' => 'Full name is required.',
            'full_name.max'      => 'Full name must be 100 characters or less.',
            'phone.required'     => 'Phone number is required.',
            'phone.regex'        => 'Phone number may only contain digits, spaces, +, -, and parentheses (7 to 20 characters).',
            'address.max'        => 'Address must be 255 characters or less.',
            'status.in'          => 'Invalid status.',
        ];
    }

    public function customerData(): array
    {
        $v = $this->validated();

        return [
            'full_name' => $v['full_name'],
            'phone'     => $v['phone'],
            'address'   => ($v['address'] ?? '') !== '' ? $v['address'] : null,
            'status'    => $v['status'],
        ];
    }
}
