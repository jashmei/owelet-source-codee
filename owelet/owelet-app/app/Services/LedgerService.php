<?php

namespace App\Services;

use App\Models\UtangRecord;
use Illuminate\Support\Collection;

class LedgerService
{
    /** @return Collection<int, UtangRecord> */
    public function records(): Collection
    {
        return UtangRecord::query()->with('customer')->withPaid()->get();
    }

    /** Records that still have a balance. */
    public function open(): Collection
    {
        return $this->records()->filter(fn (UtangRecord $r) => $r->balance > 0)->values();
    }

    public function balancesByCustomer(): array
    {
        $out = [];
        foreach ($this->open() as $r) {
            $out[$r->customer_id] = round(($out[$r->customer_id] ?? 0) + $r->balance, 2);
        }
        return $out;
    }
}
