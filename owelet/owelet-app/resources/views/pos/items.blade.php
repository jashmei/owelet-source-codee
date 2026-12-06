<x-layouts.app title="Manage Items" active="pos">

<x-page-header title="Point of Sale">
    @if ($starterCount > 0)
        <form method="post" action="{{ route('pos.items.defaults') }}" class="inline-form">
            @csrf
            <button type="submit" class="btn btn-primary">Add sari-sari items</button>
        </form>
    @endif
</x-page-header>

<x-pos-tabs current="items" :date="$today" />

<div class="stats-grid pos-stats">
    <x-stat-card label="Today's Sales" :value="peso($totals['sales_total'])" :note="$totals['sales_count'] . ' sale(s) rung up'" tone="success" icon="trend" />
    <x-stat-card label="Items Sold Today" :value="qty($soldToday)" :note="$storeCount . ' item(s) in the store'" icon="pos" />
    <x-stat-card label="Top Seller Today" :value="$top ? $top->name : 'None yet'"
                 :note="$top ? qty($topRow->qty_today) . ' sold, ' . peso($topRow->rev_today) : 'No sales yet today'" icon="utang" />
</div>

<div class="settings-grid">
    <form method="post" action="{{ $editing ? route('pos.items.update', $editing) : route('pos.items.store') }}" class="card settings-form">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <x-card-head :title="$editing ? 'Edit item' : 'Add item'"
                     :subtitle="$editing ? 'Change the name, price or unit. Old utang records and sales keep what they had.' : 'Give the item a name, a selling price and the unit it is sold in.'" />

        <x-form-errors />

        <div class="form-group">
            <label for="name">Item name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $editing->name ?? '') }}" maxlength="100" required placeholder="e.g. Lucky Me Pancit Canton">
        </div>
        <div class="form-grid">
            <div class="form-group">
                <label for="price">Price (₱) <span class="text-muted">per unit</span></label>
                <input type="number" id="price" name="price" value="{{ old('price', $editing->price ?? '') }}" step="0.01" min="0.01" inputmode="decimal" required placeholder="0.00">
            </div>
            @php $unitNow = old('unit', $editing->unit ?? unit_default()); @endphp
            <div class="form-group">
                <label for="unit">Unit of sale</label>
                <select id="unit" name="unit" required>
                    @if (!in_array($unitNow, unit_codes(), true))
                        <option value="{{ $unitNow }}" selected>{{ $unitNow }}</option>
                    @endif
                    @foreach (unit_list() as $code => $u)
                        <option value="{{ $code }}" @selected($unitNow === $code)>{{ $code }} &ndash; {{ $u['name'] }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        @if (\App\Models\Item::hasCategory())
            <div class="form-group">
                <label for="category">Kind of item <span class="text-muted">(optional)</span></label>
                <input type="text" id="category" name="category" list="categoryList" value="{{ old('category', $editing->category ?? '') }}" maxlength="40" placeholder="e.g. Drinks, Snacks, Canned goods" autocomplete="off">
                <datalist id="categoryList">
                    @foreach ($categories as $c)<option value="{{ $c }}">@endforeach
                </datalist>
                <small class="text-muted">Leave blank and Owelet works it out from the item name. Fill it in only to override.</small>
            </div>
        @endif
        <p class="field-hint">The price is for <strong>one</strong> of the unit: e.g. &#8369;120.00 per kg, &#8369;15.00 per pcs.</p>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">{{ $editing ? 'Save Item' : 'Add Item' }}</button>
            @if ($editing)
                <a href="{{ route('pos.items') }}" class="btn btn-secondary">Cancel</a>
            @endif
        </div>
    </form>

    <div class="card">
        <x-card-head title="Items and sales" :subtitle="$items->count() . ' item(s). Hidden items cannot be sold or picked on new utang.'" />

        <div class="toolbar">
            <form method="get" action="{{ route('pos.items') }}" class="search-form">
                <input type="search" name="q" value="{{ $search }}" placeholder="Search items" aria-label="Search items">
                <button type="submit" class="btn btn-secondary">Search</button>
                @if ($search !== '')
                    <a href="{{ route('pos.items') }}" class="btn btn-secondary">Clear</a>
                @endif
            </form>
        </div>

        @if ($items->isEmpty())
            <p class="empty-state">{{ $search !== '' ? 'No items match your search.' : 'No items yet. Add the first one using the form' . ($starterCount > 0 ? ', or tap Add sari-sari items above.' : '.') }}</p>
        @else
            <div class="table-wrap">
                <table class="table table-cards">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Kind</th>
                            <th class="amount">Price</th>
                            <th class="amount">Sold today</th>
                            <th class="amount">Sold overall</th>
                            <th>Status</th>
                            <th class="col-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody data-carousel="cards">
                        @foreach ($items as $it)
                            <tr>
                                <td data-label="Item">{{ $it->name }}</td>
                                <td data-label="Kind"><span class="badge badge-inactive">{{ $it->kind() }}</span>@if ($it->kindIsAuto()) <small class="text-muted">auto</small>@endif</td>
                                <td class="amount" data-label="Price">{{ peso($it->price) }} <small class="text-muted">/ {{ $it->unit }}</small></td>
                                <td class="amount" data-label="Sold today">{{ qty($it->qty_today) }} {{ $it->unit }} <small class="text-muted">({{ peso($it->rev_today) }})</small></td>
                                <td class="amount" data-label="Sold overall">{{ qty($it->qty_all) }} {{ $it->unit }} <small class="text-muted">({{ peso($it->rev_all) }})</small></td>
                                <td><span class="badge {{ $it->is_active ? 'badge-active' : 'badge-inactive' }}">{{ $it->is_active ? 'Available' : 'Hidden' }}</span></td>
                                <td class="col-actions">
                                    <div class="button-row">
                                        <a href="{{ route('pos.items', ['edit' => $it->id]) }}" class="btn btn-secondary btn-sm">Edit</a>
                                        <form method="post" action="{{ route('pos.items.toggle', $it) }}" class="inline-form">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-secondary btn-sm">{{ $it->is_active ? 'Hide' : 'Show' }}</button>
                                        </form>
                                        <form method="post" action="{{ route('pos.items.destroy', $it) }}" class="inline-form"
                                              data-confirm="Delete {{ $it->name }}? Old utang records will still show it.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="text-muted table-note">Changing a price never changes old sales or utang records. Sales counts come from the Point of Sale.</p>
        @endif
    </div>
</div>

</x-layouts.app>
