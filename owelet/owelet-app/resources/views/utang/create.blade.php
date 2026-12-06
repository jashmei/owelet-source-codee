<x-layouts.app title="Add Utang" active="utang">

<x-page-header title="Add Utang" subtitle="Record what a customer is borrowing and when it should be paid back."
               :back="['Utang Records', route('utang.index')]" />

<div class="card form-card">
    @if ($customers->isEmpty())
        <div class="alert alert-info">
            There are no active customers yet.
            <a href="{{ route('customers.create') }}">Add a customer</a> first.
        </div>
    @else
        <x-form-errors />

        <form method="post" action="{{ route('utang.store') }}">
            @csrf
            @include('utang._form')

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save Utang</button>
                <a href="{{ route('utang.index') }}" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    @endif
</div>

</x-layouts.app>
