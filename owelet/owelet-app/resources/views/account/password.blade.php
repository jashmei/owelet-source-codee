<x-layouts.app title="Account" active="account">

<x-page-header title="Account" subtitle="Change the password you use to log in." />

<div class="card form-card form-narrow">
    <x-form-errors />

    <form method="post" action="{{ route('account.password.update') }}" autocomplete="off">
        @csrf
        @method('PUT')

        <div class="form-section">Change password</div>

        <div class="form-group">
            <label for="current_password">Current password</label>
            <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
        </div>

        <div class="form-group">
            <label for="password">New password</label>
            <input type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
            <small class="text-muted">At least 8 characters.</small>
        </div>

        <div class="form-group">
            <label for="password_confirmation">Confirm new password</label>
            <input type="password" id="password_confirmation" name="password_confirmation" minlength="8" maxlength="72" autocomplete="new-password" required>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Change Password</button>
            <a href="{{ route('dashboard') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

</x-layouts.app>
