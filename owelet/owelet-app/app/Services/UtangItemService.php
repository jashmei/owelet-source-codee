<?php

namespace App\Services;

use App\Models\Item;
use App\Models\UtangItem;
use App\Models\UtangRecord;

/**
 * The "items taken" part of an utang. Port of parse_item_lines() / save_utang_items() from the PHP app.
 *
 * The item name, price and unit of sale (pcs, kg ...) are COPIED into utang_items, so changing a
 * store price or unit later never changes an old utang.
 */
class UtangItemService
{
    /** The item rows as typed in the form (used to show the form again after an error). */
    public function rows(array $input): array
    {
        $ids  = is_array($input['item_id'] ?? null) ? array_values($input['item_id']) : [];
        $qtys = is_array($input['item_qty'] ?? null) ? array_values($input['item_qty']) : [];
        $rows = [];
        foreach ($ids as $i => $id) {
            if (!is_scalar($id) || (string) $id === '') {
                continue;
            }
            $rows[] = ['item_id' => (int) $id, 'qty' => is_scalar($qtys[$i] ?? null) ? (string) $qtys[$i] : '1'];
        }
        return $rows;
    }

    public function parse(array $input, array $locked = [], array $lockedUnits = []): array
    {
        $lines  = [];
        $errors = [];
        $total  = 0.0;

        foreach ($this->rows($input) as $row) {
            $qty = trim(str_replace(',', '', $row['qty']));
            if (!preg_match('/^\d+(\.\d{1,2})?$/', $qty) || (float) $qty <= 0 || (float) $qty > 99999) {
                $errors[] = 'Each item needs a quantity greater than zero (up to 2 decimals).';
                continue;
            }

            $item = Item::find($row['item_id']);
            if (!$item || (!$item->is_active && !isset($locked[$row['item_id']]))) {
                $errors[] = 'One of the chosen items is no longer in the store list.';
                continue;
            }

            $price = isset($locked[$row['item_id']]) ? (float) $locked[$row['item_id']] : (float) $item->price;
            $unit  = unit_clean($lockedUnits[$row['item_id']] ?? $item->unit);
            $line  = round($price * (float) $qty, 2);
            $total += $line;

            $lines[] = [
                'item_id'    => $item->id,
                'item_name'  => $item->name,
                'unit'       => $unit,
                'unit_price' => number_format($price, 2, '.', ''),
                'quantity'   => number_format((float) $qty, 2, '.', ''),
                'line_total' => number_format($line, 2, '.', ''),
            ];
        }

        return [$lines, round($total, 2), array_values(array_unique($errors))];
    }

    /** Replaces the items saved for one utang. Call inside a transaction. */
    public function save(UtangRecord $utang, array $lines): void
    {
        UtangItem::where('utang_id', $utang->id)->delete();
        foreach ($lines as $l) {
            UtangItem::create(['utang_id' => $utang->id] + $l);
        }
    }

    /** Store items to pick from: the visible ones, plus any hidden ones this utang already uses. */
    public function storeItems(array $alsoIds = [])
    {
        $alsoIds = array_values(array_filter(array_map('intval', $alsoIds)));

        return Item::query()
            ->where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', $alsoIds))
            ->orderBy('name')
            ->get();
    }

    /** [item_id => unit_price] of the items saved on an utang (they keep their old price). */
    public function lockedPrices(UtangRecord $utang): array
    {
        $out = [];
        foreach ($utang->items as $it) {
            if ($it->item_id !== null) {
                $out[(int) $it->item_id] = $it->unit_price;
            }
        }
        return $out;
    }

    /** [item_id => unit] of the items saved on an utang (they keep their old unit, like the price). */
    public function lockedUnits(UtangRecord $utang): array
    {
        $out = [];
        foreach ($utang->items as $it) {
            if ($it->item_id !== null) {
                $out[(int) $it->item_id] = unit_clean($it->unit);
            }
        }
        return $out;
    }
}
