<?php

namespace App\Http\Requests;

use App\Models\Expense;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Add an expense. Same rules and wording as the PHP app's expenses page. */
class ExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'expense_date' => trim((string) $this->input('expense_date', '')),
            'description'  => trim((string) $this->input('description', '')),
            'amount'       => trim(str_replace(',', '', (string) $this->input('amount', ''))),
        ]);
    }

    public function rules(): array
    {
        $today = today_string();

        return [
            'expense_date' => ['bail', 'required', function ($attr, $value, $fail) use ($today) {
                if (!is_valid_date($value)) {
                    $fail('Please enter a valid date.');
                } elseif ($value > $today) {
                    $fail('Expense date cannot be in the future.');
                }
            }],
            'category'    => ['required', Rule::in(Expense::CATEGORIES)],
            'description' => ['required', 'string', 'max:150'],
            'amount'      => ['bail', 'required', 'regex:/^\d+(\.\d{1,2})?$/', 'numeric', 'gt:0', 'max:99999999.99'],
        ];
    }

    public function messages(): array
    {
        $amount = 'Amount must be a number greater than zero (up to 2 decimal places).';

        return [
            'expense_date.required' => 'Please enter a valid date.',
            'category.required'     => 'Please choose a category.',
            'category.in'           => 'Please choose a category.',
            'description.required'  => 'Please describe the expense.',
            'description.max'       => 'Description must be 150 characters or less.',
            'amount.required'       => $amount,
            'amount.regex'          => $amount,
            'amount.numeric'        => $amount,
            'amount.gt'             => $amount,
            'amount.max'            => 'Amount is too large.',
        ];
    }

    public function expenseData(): array
    {
        $v = $this->validated();

        return [
            'expense_date' => $v['expense_date'],
            'category'     => $v['category'],
            'description'  => $v['description'],
            'amount'       => number_format((float) $v['amount'], 2, '.', ''),
        ];
    }
}
