<?php

namespace App\Http\Controllers;

use App\Http\Requests\ItemRequest;
use App\Models\Item;
use App\Services\PosService;
use App\Services\StarterItems;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Store items (Point of Sale > Items): what the shop sells, and how each item is selling. */
class ItemController extends Controller
{
    public function index(Request $request, PosService $pos, StarterItems $starter): View
    {
        $today  = today_string();
        $search = trim((string) $request->query('q', ''));

        // Add form, or the edit form when ?edit=ID points at a real item.
        $editing = (int) $request->query('edit', 0) > 0 ? Item::find((int) $request->query('edit')) : null;

        // Sales per item (today and overall), one query for all items.
        $sold = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.user_id', Tenant::id())   // raw query: scope it to this account by hand
            ->whereNotNull('sale_items.item_id')
            ->selectRaw(
                'sale_items.item_id as item_id,
                 SUM(sale_items.quantity) as qty_all,
                 SUM(sale_items.line_total) as rev_all,
                 SUM(CASE WHEN sales.sale_date = ? THEN sale_items.quantity ELSE 0 END) as qty_today,
                 SUM(CASE WHEN sales.sale_date = ? THEN sale_items.line_total ELSE 0 END) as rev_today',
                [$today, $today]
            )
            ->groupBy('sale_items.item_id')
            ->get()
            ->keyBy('item_id');

        $query = Item::query()->orderByDesc('is_active')->orderBy('name');
        if ($search !== '') {
            $query->whereRaw("name LIKE ? ESCAPE '!'", ['%' . like_escape($search) . '%']);
        }

        $items = $query->get()->map(function (Item $item) use ($sold) {
            $s = $sold->get($item->id);
            $item->qty_today = (float) ($s->qty_today ?? 0);
            $item->rev_today = (float) ($s->rev_today ?? 0);
            $item->qty_all   = (float) ($s->qty_all ?? 0);
            $item->rev_all   = (float) ($s->rev_all ?? 0);
            return $item;
        });

        // Top-card numbers cover the whole store, not only the searched items.
        $everyItem = Item::query()->get(['id', 'name']);
        $soldToday = (float) $sold->sum('qty_today');
        $topId     = $sold->filter(fn ($s) => (float) $s->qty_today > 0)->sortByDesc(fn ($s) => (float) $s->rev_today)->keys()->first();
        $top       = $topId ? $everyItem->firstWhere('id', $topId) : null;
        $topRow    = $top ? $sold->get($topId) : null;

        $categories = Item::hasCategory()
            ? collect(Item::SUGGESTED_CATEGORIES)->merge(Item::query()->whereNotNull('category')->distinct()->pluck('category'))->unique()->values()
            : collect();

        $starterCount = count($starter->missing());

        return view('pos.items', [
            'starterCount' => $starterCount,
            'starterInfo'  => auth()->user()?->isAdmin() ? $starter->describe() : null,
            'categories' => $categories,
            'today'      => $today,
            'search'     => $search,
            'editing'    => $editing,
            'items'      => $items,
            'totals'     => $pos->dayTotals($today),
            'soldToday'  => $soldToday,
            'storeCount' => $everyItem->count(),
            'top'        => $top,
            'topRow'     => $topRow,
        ]);
    }

    public function store(ItemRequest $request): RedirectResponse
    {
        Item::create($request->itemData());

        return redirect()->route('pos.items')->with('success', 'Item added.');
    }

    /** "Add sari-sari store items": copy the ready-made list into this owner's store. */
    public function addStarter(StarterItems $starter): RedirectResponse
    {
        try {
            $added = $starter->import();
        } catch (\Throwable $e) {
            report($e);   // the real reason goes to storage/logs/laravel.log

            return redirect()->route('pos.items')->with('error', 'The ready-made items could not be added. Please try again; if it keeps happening, the error is saved in the log.');
        }

        return redirect()->route('pos.items')->with(
            $added > 0 ? 'success' : 'error',
            $added > 0
                ? $added . ' sari-sari item(s) added. Tap Edit on any item to change its price to match your store.'
                : 'You already have all the ready-made sari-sari items.'
        );
    }

    public function update(ItemRequest $request, Item $item): RedirectResponse
    {
        $item->update($request->itemData());

        return redirect()->route('pos.items')->with('success', 'Item updated. Old utang records keep the price they had.');
    }

    /** Hide / show an item (hidden items cannot be sold or picked on new utang). */
    public function toggle(Item $item): RedirectResponse
    {
        $item->update(['is_active' => ! $item->is_active]);

        return redirect()->route('pos.items')->with('success', 'Item updated.');
    }

    public function destroy(Item $item): RedirectResponse
    {
        // The name and price are already copied into old utang records and sales, so deleting is safe.
        $item->delete();

        return redirect()->route('pos.items')->with('success', 'Item deleted. Old utang records still show it.');
    }
}
