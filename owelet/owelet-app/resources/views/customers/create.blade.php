<x-layouts.app title="Add Customer" active="customers">

<x-page-header title="Add Customer" subtitle="Save the details of a new customer. You can add their utang right after."
               :back="['Customers', route('customers.index')]" />

<div class="card form-card">
    <x-form-errors />

    <form method="post" action="{{ route('customers.store') }}">
        @csrf
        @include('customers._form', ['customer' => null])

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Customer</button>
            <a href="{{ route('customers.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

</x-layouts.app>
