<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Item;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\SmsGcashTopup;
use App\Models\SmsLoadEntry;
use App\Models\SmsLog;
use App\Models\SmsProfile;
use App\Models\UtangItem;
use App\Models\UtangRecord;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin: see every account, permanently delete one, approve new sign-ups, suspend or reactivate, and promote or demote admins.
 * Admins see account details and simple usage COUNTS only, never another business's customers or money.
 */
class AdminController extends Controller
{
    private const FILTERS = ['all', 'pending', 'active', 'suspended', 'admin'];

    public function index(Request $request): View
    {
        \App\Support\AdminNotices::markSeen($request);   // opening Accounts clears the bell

        $filter = in_array($request->query('status'), self::FILTERS, true) ? $request->query('status') : 'all';
        $search = trim((string) $request->query('q', ''));

        $query = User::query()->orderByRaw("CASE status WHEN 'pending' THEN 0 ELSE 1 END")->orderByDesc('last_login_at')->orderBy('name');

        if ($filter === 'admin') {
            $query->where('role', User::ROLE_ADMIN);
        } elseif ($filter !== 'all') {
            $query->where('status', $filter);
        }
        if ($search !== '') {
            $like = '%' . like_escape($search) . '%';
            $query->where(fn ($q) => $q
                ->whereRaw("name LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("email LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("username LIKE ? ESCAPE '!'", [$like]));
        }

        $users = $query->get();

        $newIds = [];
        if (User::hasSeenFlag()) {
            $newIds = $users->filter(fn ($u) => !$u->is_seen_by_admin && $u->id !== $request->user()->id)->pluck('id')->all();
            if ($newIds) {
                User::whereIn('id', $newIds)->toBase()->update(['is_seen_by_admin' => true]);
                User::forgetUnseenCache();
            }
        }
        $unseenLeft = User::unseenByAdminCount($request->user()->id);   // new people hidden by the filter or search

        // Simple usage counts per account (counts only, across all users, on purpose).
        $customers = Customer::withoutGlobalScopes()->selectRaw('user_id, COUNT(*) as n')->groupBy('user_id')->pluck('n', 'user_id');
        $records   = UtangRecord::withoutGlobalScopes()->selectRaw('user_id, COUNT(*) as n')->groupBy('user_id')->pluck('n', 'user_id');

        $all = User::query()->get(['id', 'role', 'status', 'last_login_at']);
        $stats = [
            'total'     => $all->count(),
            'pending'   => $all->where('status', User::STATUS_PENDING)->count(),
            'active'    => $all->where('status', User::STATUS_ACTIVE)->count(),
            'suspended' => $all->where('status', User::STATUS_SUSPENDED)->count(),
            'admins'    => $all->where('role', User::ROLE_ADMIN)->count(),
            'recent'    => $all->filter(fn ($u) => $u->last_login_at && $u->last_login_at->gt(now()->subDays(7)))->count(),
        ];

        return view('admin.users', compact('users', 'filter', 'search', 'customers', 'records', 'stats', 'newIds', 'unseenLeft'));
    }

    /** The "Mark all as seen" button: clears the red badge without opening every account. */
    public function markAllSeen(Request $request): RedirectResponse
    {
        if (User::hasSeenFlag()) {
            User::where('is_seen_by_admin', false)->toBase()->update(['is_seen_by_admin' => true]);
            User::forgetUnseenCache();
        }

        return back()->with('success', 'All new accounts are marked as seen.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['approve', 'suspend', 'activate', 'make_admin', 'remove_admin'])],
        ]);

        // Nobody can lock themselves out or remove their own admin rights.
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot change your own account here. Ask another admin.');
        }

        $label = $user->email ?: $user->username ?: $user->name;

        switch ($data['action']) {
            case 'approve':
            case 'activate':
                $user->forceFill(['status' => User::STATUS_ACTIVE])->save();
                $message = "$label is active and can sign in.";
                break;

            case 'suspend':
                // Also cancel any "stay signed in" cookie they already have.
                $user->forceFill(['status' => User::STATUS_SUSPENDED, 'remember_token' => Str::random(60)])->save();
                $message = "$label is suspended and was signed out. Their data is kept.";
                break;

            case 'make_admin':
                if (!$user->isActive()) {
                    return back()->with('error', 'Approve this account before making it an admin.');
                }
                $user->forceFill(['role' => User::ROLE_ADMIN])->save();
                $message = "$label is now an admin.";
                break;

            default: // remove_admin
                $user->forceFill(['role' => User::ROLE_USER])->save();
                $message = "$label is no longer an admin.";
        }

        return back()->with('success', $message);
    }

    /** Permanently delete an account and every row of data it owns. Cannot be undone. */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }
        if ($user->isAdmin()) {
            return back()->with('error', 'Remove admin rights from this account first, then delete it.');
        }

        $label = $user->email ?: $user->username ?: $user->name;

        DB::transaction(function () use ($user) {
            $models = [
                SaleItem::class, Sale::class, Payment::class, UtangItem::class, UtangRecord::class,
                Customer::class, Item::class, Expense::class, SmsLog::class, SmsProfile::class,
                SmsLoadEntry::class, SmsGcashTopup::class, Setting::class,
            ];
            foreach ($models as $class) {
                $table = (new $class)->getTable();
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'user_id')) {
                    DB::table($table)->where('user_id', $user->id)->delete();
                }
            }
            $user->delete();
        });

        return back()->with('success', "$label and all of their data were permanently deleted.");
    }
}
