<x-layouts.app title="Edit Utang" active="utang">

<x-page-header :title="'Edit Utang #' . $utang->id" subtitle="Change the amount, dates or interest of this utang."
               :back="['Utang Details', route('utang.show', $utang)]" />

<div class="card form-card">
    <x-form-errors />

    @if ($utang->paid > 0)
        <div class="alert alert-info">
            This record already has {{ peso($utang->paid) }} in payments, so the amount cannot be lowered below that.
        </div>
    @endif

    <form method="post" action="{{ route('utang.update', $utang) }}">
        @csrf
        @method('PUT')
        @include('utang._form')

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Update Utang</button>
            <a href="{{ route('utang.show', $utang) }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

</x-layouts.app>
