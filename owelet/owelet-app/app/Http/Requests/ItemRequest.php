<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Support\Tenant;
use Illuminate\Validation\Rule;

/** Add / edit a store item (name, price and unit of sale). Same rules and wording as the PHP app's validate_item(), plus the unit. */
class ItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $name  = preg_replace('/\s+/u', ' ', (string) $this->input('name', ''));
        $price = $this->input('price');

        // A blank unit keeps the item's current unit (when editing) or becomes the default ("pcs").
        $unit = trim((string) $this->input('unit', ''));
        if ($unit === '') {
            $unit = unit_clean($this->route('item')?->unit);
        }

        $this->merge([
            'name'  => trim((string) $name),                              // "Lucky   Me" -> "Lucky Me"
            'price' => is_string($price) ? str_replace(',', '', $price) : $price,
            'unit'  => $unit,
            'category' => trim(preg_replace('/\s+/u', ' ', (string) $this->input('category', ''))),
        ]);
    }

    public function rules(): array
    {
        $item = $this->route('item');   // null when adding

        return [
            'name'  => ['bail', 'required', 'string', 'max:100', Rule::unique('items', 'name')->where('user_id', Tenant::id())->ignore($item?->id)],
            'price' => ['bail', 'required', 'regex:/^\d+(\.\d{1,2})?$/', 'numeric', 'gt:0', 'max:99999999.99'],
            // Must be one of config/units.php. An item that already has an older, unlisted unit may keep it.
            'unit'  => ['required', 'string', 'max:20', Rule::in(array_unique([...unit_codes(), unit_clean($item?->unit)]))],
            'category' => ['nullable', 'string', 'max:40'],
        ];
    }

    public function messages(): array
    {
        $price = 'Price must be a number greater than zero (up to 2 decimal places).';

        return [
            'name.required'  => 'Item name is required.',
            'name.max'       => 'Item name must be 100 characters or less.',
            'name.unique'    => 'An item with that name already exists.',
            'price.required' => $price,
            'price.regex'    => $price,
            'price.numeric'  => $price,
            'price.gt'       => $price,
            'price.max'      => 'Price is too large.',
            'category.max'   => 'The kind (category) must be 40 characters or less.',
            'unit.required'  => 'Choose the unit this item is sold in (pcs, kg, pack ...).',
            'unit.in'        => 'Choose the unit this item is sold in (pcs, kg, pack ...).',
            'unit.max'       => 'Choose the unit this item is sold in (pcs, kg, pack ...).',
            'unit.string'    => 'Choose the unit this item is sold in (pcs, kg, pack ...).',
        ];
    }

    public function itemData(): array
    {
        $v = $this->validated();

        $data = ['name' => $v['name'], 'price' => number_format((float) $v['price'], 2, '.', ''), 'unit' => $v['unit']];

        if (\App\Models\Item::hasCategory()) {
            $cat = trim((string) ($v['category'] ?? ''));
            $data['category'] = $cat !== '' ? mb_substr($cat, 0, 40) : null;
        }

        return $data;
    }
}
