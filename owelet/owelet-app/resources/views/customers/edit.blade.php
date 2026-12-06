<x-layouts.app title="Edit Customer" active="customers">

<x-page-header title="Edit Customer" subtitle="Update this customer's contact details or status."
               :back="['Customer Profile', route('customers.show', $customer)]" />

<div class="card form-card">
    <x-form-errors />

    <form method="post" action="{{ route('customers.update', $customer) }}">
        @csrf
        @method('PUT')
        @include('customers._form', ['customer' => $customer])

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Update Customer</button>
            <a href="{{ route('customers.show', $customer) }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

</x-layouts.app>
