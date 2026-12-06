{{-- Shared by Add and Edit. $customer is null when adding. --}}
@php $c = $customer ?? null; @endphp
<div class="form-section">Customer details</div>
<div class="form-grid">
    <div class="form-group">
        <label for="full_name">Full Name</label>
        <input type="text" id="full_name" name="full_name" value="{{ old('full_name', $c->full_name ?? '') }}" maxlength="100" required autofocus>
    </div>

    <div class="form-group">
        <label for="phone">Phone Number</label>
        <input type="tel" id="phone" name="phone" inputmode="tel" autocomplete="tel" value="{{ old('phone', $c->phone ?? '') }}" maxlength="20" placeholder="09XXXXXXXXX" required>
    </div>

    <div class="form-group span-2">
        <label for="address">Address (optional)</label>
        <input type="text" id="address" name="address" value="{{ old('address', $c->address ?? '') }}" maxlength="255">
    </div>

    <div class="form-group span-2">
        <label for="status">Status</label>
        @php $status = old('status', $c->status ?? 'active'); @endphp
        <select id="status" name="status">
            <option value="active" @selected($status === 'active')>Active</option>
            <option value="inactive" @selected($status === 'inactive')>Inactive</option>
        </select>
        <p class="field-hint">Inactive customers are kept in your records but cannot be given new utang.</p>
    </div>
</div>
