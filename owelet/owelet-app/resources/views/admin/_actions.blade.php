{{-- Approve / suspend / admin buttons for one account. Used by the desktop table and the mobile cards. --}}
@php($label = $u->email ?: $u->name)
<div class="button-row">
    @if ($u->status === 'pending')
        <form method="post" action="{{ route('admin.users.update', $u) }}" class="inline-form">@csrf<input type="hidden" name="action" value="approve"><button class="btn btn-primary btn-sm">Approve</button></form>
    @endif
    @if ($u->status === 'suspended')
        <form method="post" action="{{ route('admin.users.update', $u) }}" class="inline-form">@csrf<input type="hidden" name="action" value="activate"><button class="btn btn-secondary btn-sm">Reactivate</button></form>
    @else
        <form method="post" action="{{ route('admin.users.update', $u) }}" class="inline-form"
              data-confirm="{{ $u->status === 'pending' ? 'Decline' : 'Suspend' }} {{ $label }}? They will be signed out and cannot log in. Their data is kept.">
            @csrf<input type="hidden" name="action" value="suspend"><button class="btn btn-danger btn-sm">{{ $u->status === 'pending' ? 'Decline' : 'Suspend' }}</button></form>
    @endif
    @if ($u->isAdmin())
        <form method="post" action="{{ route('admin.users.update', $u) }}" class="inline-form"
              data-confirm="Remove admin rights from {{ $label }}?">
            @csrf<input type="hidden" name="action" value="remove_admin"><button class="btn btn-secondary btn-sm">Remove admin</button></form>
    @elseif ($u->status === 'active')
        <form method="post" action="{{ route('admin.users.update', $u) }}" class="inline-form"
              data-confirm="Make {{ $label }} an admin? They will be able to approve and suspend accounts.">
            @csrf<input type="hidden" name="action" value="make_admin"><button class="btn btn-secondary btn-sm">Make admin</button></form>
    @endif
    @if (!$u->isAdmin() && $u->id !== auth()->id())
        <form method="post" action="{{ route('admin.users.destroy', $u) }}" class="inline-form"
              data-confirm="PERMANENTLY DELETE {{ $label }}? Their account and ALL their customers, utang, payments, sales and settings will be erased. This cannot be undone.">
            @csrf @method('DELETE')<button class="btn btn-danger btn-sm">Delete permanently</button></form>
    @endif
</div>
