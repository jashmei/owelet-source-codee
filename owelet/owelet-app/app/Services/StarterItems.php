<?php

namespace App\Services;

use App\Models\Item;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The "Add sari-sari store items" button: copies a ready-made list of items into the logged-in owner's store.
 * The list is the items of the template account (config/sari_sari.php) when it exists, else the built-in starter list.
 * Items the owner already has (same name) are skipped, so pressing the button twice never makes duplicates.
 */
class StarterItems
{
    /** @return array<int, array{name:string, price:float, unit:string, category:?string}> */
    public function source(): array
    {
        return $this->fromTemplateAccount() ?: $this->fromStarterList();
    }

    /** What would be added right now (items the owner does not already have). */
    public function missing(): array
    {
        $have = Item::query()->pluck('name')->map(fn ($n) => mb_strtolower(trim((string) $n)))->all();
        $have = array_flip($have);

        $seen = [];
        $out = [];
        foreach ($this->source() as $r) {
            $key = mb_strtolower($r['name']);
            if (isset($have[$key]) || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = $r;
        }

        return $out;
    }

    /** Adds the missing items (all in one go). Returns how many were really added. */
    public function import(): int
    {
        $rows = $this->missing();
        if (! $rows) {
            return 0;
        }

        $this->allowSameNameForDifferentOwners();

        $withCategory = Item::hasCategory();
        $now = now();
        $uid = Tenant::id();
        $added = 0;

        foreach (array_chunk($rows, 100) as $chunk) {
            // insertOrIgnore: a name the database already treats as a duplicate is skipped instead of crashing the page.
            $added += DB::table('items')->insertOrIgnore(array_map(function ($r) use ($withCategory, $now, $uid) {
                $row = ['user_id' => $uid, 'name' => $r['name'], 'price' => $r['price'], 'unit' => $r['unit'],
                        'is_active' => 1, 'created_at' => $now, 'updated_at' => $now];
                if ($withCategory) {
                    $row['category'] = $r['category'];
                }
                return $row;
            }, $chunk));
        }

        return $added;
    }

    private function allowSameNameForDifferentOwners(): void
    {
        try {
            $indexes = collect(DB::select('SHOW INDEX FROM `items`'));
            if ($indexes->contains(fn ($i) => $i->Key_name === 'items_name_unique')) {
                Schema::table('items', fn ($t) => $t->dropUnique('items_name_unique'));
            }
            if (! $indexes->contains(fn ($i) => $i->Key_name === 'items_user_name_unique') && Schema::hasColumn('items', 'user_id')) {
                Schema::table('items', fn ($t) => $t->unique(['user_id', 'name'], 'items_user_name_unique'));
            }
        } catch (\Throwable $e) {
            report($e);   // not fatal: insertOrIgnore still protects the import
        }
    }

    /** True when the copy comes from the template account (not the built-in list). */
    public function usesTemplateAccount(): bool
    {
        return $this->fromTemplateAccount() !== [];
    }

    /** Which list is used and how many items it has: for the note admins see on the Items page. */
    public function describe(): array
    {
        $this->fromTemplateAccount();
        return ['from' => $this->templateName ? 'template' : 'starter', 'account' => $this->templateName, 'total' => count($this->source())];
    }

    private ?string $templateName = null;

    private function fromTemplateAccount(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $want = trim(preg_replace('/\s+/u', ' ', (string) config('sari_sari.template_name')));
        if ($want === '') {
            return $cache = [];
        }

        // Find the template account: exact name first (extra spaces and capital letters do not matter),
        // then any account whose name contains every word ("Lourdes" and "Pineda"). An email in the config wins.
        $q = User::query();
        if ($email = config('sari_sari.template_email')) {
            $q->where('email', $email);
        } else {
            $words = array_filter(explode(' ', mb_strtolower($want)));
            $q->where(function ($w) use ($words, $want) {
                $w->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($want)]);
                $w->orWhere(function ($x) use ($words) {
                    foreach ($words as $word) {
                        $x->whereRaw('LOWER(name) LIKE ? ESCAPE \'!\'', ['%' . like_escape($word) . '%']);
                    }
                });
            });
        }
        $candidates = $q->get(['id', 'name']);
        if ($candidates->isEmpty()) {
            return $cache = [];
        }

        // If several accounts match, use the one with the most items (the real, filled-in store).
        $counts = DB::table('items')->whereIn('user_id', $candidates->pluck('id'))
            ->selectRaw('user_id, COUNT(*) as n')->groupBy('user_id')->pluck('n', 'user_id');
        $user = $candidates->sortByDesc(fn ($u) => (int) ($counts[$u->id] ?? 0))->first();

        // Nothing to copy for the template account itself, or when it has no items.
        if ((int) $user->id === (int) Tenant::id() || (int) ($counts[$user->id] ?? 0) === 0) {
            return $cache = [];
        }

        $cols = ['name', 'price', 'unit'] + (Item::hasCategory() ? [3 => 'category'] : []);
        $rows = DB::table('items')              // raw query: read the template account's items only
            ->where('user_id', $user->id)       // every item, hidden ones too, so new owners get the full list
            ->orderBy('name')
            ->get($cols);

        $out = [];
        foreach ($rows as $r) {
            $row = $this->clean($r->name, $r->price, $r->unit, $r->category ?? null);
            if ($row) {
                $out[] = $row;
            }
        }
        $this->templateName = $user->name;

        return $cache = $out;
    }

    private function fromStarterList(): array
    {
        $out = [];
        foreach ((array) config('sari_sari.starter', []) as $r) {
            $row = $this->clean($r[0] ?? '', $r[1] ?? 0, $r[2] ?? '', $r[3] ?? null);
            if ($row) {
                $out[] = $row;
            }
        }

        return $out;
    }

    private function clean($name, $price, $unit, $category): ?array
    {
        $name  = trim(preg_replace('/\s+/u', ' ', (string) $name));
        $price = round((float) $price, 2);
        if ($name === '' || mb_strlen($name) > 100 || $price <= 0) {
            return null;
        }

        $unit = trim((string) $unit);
        $unit = in_array($unit, unit_codes(), true) ? $unit : unit_default();
        $category = trim((string) $category);

        return ['name' => $name, 'price' => $price, 'unit' => $unit, 'category' => $category !== '' ? mb_substr($category, 0, 40) : null];
    }
}
