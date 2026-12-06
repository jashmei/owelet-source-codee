<?php

namespace App\Http\Requests;

use App\Models\Customer;
use App\Models\UtangRecord;
use App\Services\UtangItemService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UtangRequest extends FormRequest
{
    /** Items that passed validation, ready to be saved. */
    public array $lines = [];

    private array $itemErrors = [];

    public function authorize(): bool
    {
        return true;
    }

    /** The utang being edited (null when adding). */
    private function utang(): ?UtangRecord
    {
        $u = $this->route('utang');
        return $u instanceof UtangRecord ? $u : null;
    }

    protected function prepareForValidation(): void
    {
        $items  = app(UtangItemService::class);
        $utang  = $this->utang();
        $locked = $utang ? $items->lockedPrices($utang) : [];
        $lockedUnits = $utang ? $items->lockedUnits($utang) : [];

        [$lines, $total, $errors] = $items->parse($this->all(), $locked, $lockedUnits);
        $this->lines      = $lines;
        $this->itemErrors = $errors;

        $amount = trim(str_replace(',', '', (string) $this->input('amount', '')));
        if (!empty($lines) && empty($errors)) {
            $amount = number_format($total, 2, '.', '');   // with items, the amount is their total
        }

        $this->merge([
            'amount'        => $amount,
            'date_borrowed' => trim((string) $this->input('date_borrowed', '')),
            'due_date'      => trim((string) $this->input('due_date', '')),
            'notes'         => trim((string) $this->input('notes', '')),
            'interest_mode' => $this->input('interest_mode', 'default') ?: 'default',
            'interest_rate' => trim(str_replace(',', '', (string) $this->input('interest_rate', ''))),
            'interest_period_days' => trim((string) $this->input('interest_period_days', '')),
        ]);
    }

    public function rules(): array
    {
        $utang   = $this->utang();
        $minPaid = $utang ? $utang->paid : 0.0;
        $isDate  = fn (string $message) => function ($attr, $value, $fail) use ($message) {
            if (!is_valid_date($value)) {
                $fail($message);
            }
        };

        $rules = [
            'amount' => ['bail', 'required', 'regex:/^\d+(\.\d{1,2})?$/', 'numeric', 'gt:0', 'max:99999999.99',
                function ($attr, $value, $fail) use ($minPaid) {
                    if ($minPaid > 0 && round((float) $value, 2) < round($minPaid, 2)) {
                        $fail('Amount cannot be lower than the ' . peso($minPaid) . ' already paid.');
                    }
                },
            ],
            'date_borrowed' => ['bail', 'required', $isDate('Please enter a valid date borrowed.')],
            'due_date'      => ['bail', 'required', $isDate('Please enter a valid due date.')],
            'notes'         => ['nullable', 'string', 'max:1000'],
            'interest_mode' => ['required', 'in:default,custom,none'],
        ];

        if ($this->input('interest_mode') === 'custom') {
            $rules['interest_rate'] = ['bail', 'required', 'regex:/^\d+(\.\d{1,2})?$/', 'numeric', 'gt:0', 'max:100'];
            $rules['interest_period_days'] = ['bail', 'required', 'regex:/^\d+$/', 'integer', 'min:1', 'max:365'];
        }

        if (!$utang) {
            $rules['customer_id'] = ['required', function ($attr, $value, $fail) {
                if (!Customer::where('id', (int) $value)->where('status', 'active')->exists()) {
                    $fail('Please choose a valid active customer.');
                }
            }];
        }

        return $rules;
    }

    public function messages(): array
    {
        $amount = 'Amount must be a number greater than zero (up to 2 decimal places).';
        $rate   = 'Interest rate must be a number from 0.01 to 100 (percent).';
        $period = 'Interest period must be a whole number of days from 1 to 365.';

        return [
            'amount.required' => 'Amount is required.',
            'amount.regex'    => $amount,
            'amount.numeric'  => $amount,
            'amount.gt'       => $amount,
            'amount.max'      => 'Amount is too large.',
            'date_borrowed.required' => 'Please enter a valid date borrowed.',
            'due_date.required'      => 'Please enter a valid due date.',
            'notes.max'       => 'Notes must be 1000 characters or less.',
            'interest_mode.required' => 'Invalid interest option.',
            'interest_mode.in'       => 'Invalid interest option.',
            'interest_rate.required' => $rate,
            'interest_rate.regex'    => $rate,
            'interest_rate.numeric'  => $rate,
            'interest_rate.gt'       => $rate,
            'interest_rate.max'      => $rate,
            'interest_period_days.required' => $period,
            'interest_period_days.regex'    => $period,
            'interest_period_days.integer'  => $period,
            'interest_period_days.min'      => $period,
            'interest_period_days.max'      => $period,
            'customer_id.required' => 'Please choose a valid active customer.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            foreach ($this->itemErrors as $message) {
                $v->errors()->add('items', $message);
            }

            $errors = $v->errors();
            if (!$errors->has('date_borrowed') && !$errors->has('due_date')
                && $this->input('due_date') < $this->input('date_borrowed')) {
                $errors->add('due_date', 'Due date cannot be earlier than the date borrowed.');
            }
        }];
    }

    /** Columns for utang_records (customer_id is added by the controller when adding). */
    public function utangData(): array
    {
        $v      = $this->validated();
        $custom = ($v['interest_mode'] ?? 'default') === 'custom';

        return [
            'amount'               => number_format((float) $v['amount'], 2, '.', ''),
            'date_borrowed'        => $v['date_borrowed'],
            'due_date'             => $v['due_date'],
            'notes'                => ($v['notes'] ?? '') !== '' ? $v['notes'] : null,
            'interest_mode'        => $v['interest_mode'],
            'interest_rate'        => $custom ? number_format((float) $v['interest_rate'], 2, '.', '') : null,
            'interest_period_days' => $custom ? (int) $v['interest_period_days'] : null,
        ];
    }
}
