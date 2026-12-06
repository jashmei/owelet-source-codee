<?php
 
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\ProfileController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DailySummaryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InterestSettingsController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\PushController;
use App\Http\Controllers\ReminderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SmsHistoryController;
use App\Http\Controllers\SmsReviewController;
use App\Http\Controllers\TutorialController;
use App\Http\Controllers\UtangController;
use Illuminate\Support\Facades\Route;
 
/* ---------- Login ---------- */
 
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/auth/google', [GoogleController::class, 'redirect'])->middleware('throttle:20,1')->name('auth.google');
});

/* Google sends people back here (signing in, or connecting Google to the account that is logged in). */
Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->middleware('throttle:20,1')->name('auth.google.callback');
 
/* An outside timer opens this link to trigger the overdue phone alerts (the free host has no cron). The secret is in the link. */
Route::get('/push/cron/{token}', [PushController::class, 'cron'])->middleware('throttle:30,1')->name('push.cron');

/* ---------- Everything below needs a logged-in owner ---------- */
 
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
 
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    /* Connect a Google account to the account that is logged in (for the original username + password owner). */
    Route::get('/auth/google/connect', [GoogleController::class, 'connect'])->middleware('throttle:20,1')->name('auth.google.connect');
    Route::post('/auth/google/unlink', [GoogleController::class, 'unlink'])->middleware('throttle:10,1')->name('auth.google.unlink');

    /* Admin - monitor and manage every account. Admins only (anyone else gets a 404). */
    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/users', [AdminController::class, 'index'])->name('admin.users');
        Route::post('/users/seen', [AdminController::class, 'markAllSeen'])->name('admin.users.seen');
        Route::post('/users/{user}', [AdminController::class, 'update'])->whereNumber('user')->name('admin.users.update');
        Route::delete('/users/{user}', [AdminController::class, 'destroy'])->whereNumber('user')->name('admin.users.destroy');
    });
 
    /* Phone alerts (web push) */
    Route::get('/account/notifications', [PushController::class, 'page'])->name('account.notifications');
    Route::get('/push/key', [PushController::class, 'key'])->name('push.key');
    Route::post('/push/subscribe', [PushController::class, 'subscribe'])->middleware('throttle:30,1')->name('push.subscribe');
    Route::post('/push/unsubscribe', [PushController::class, 'unsubscribe'])->middleware('throttle:30,1')->name('push.unsubscribe');
    Route::post('/push/test', [PushController::class, 'test'])->middleware('throttle:10,1')->name('push.test');

    /* First-time app guide: remember that it was finished or skipped (replay it with ?guide=1 on the home page) */
    Route::post('/tutorial/complete', [TutorialController::class, 'complete'])->middleware('throttle:30,1')->name('tutorial.complete');

    /* My profile (name, email, phone, last sign-in) */
    Route::get('/account/profile', [ProfileController::class, 'edit'])->name('account.profile');
    Route::put('/account/profile', [ProfileController::class, 'update'])->name('account.profile.update');

    /* Phase 4 – Account (change password) */
    Route::get('/account/password', [PasswordController::class, 'edit'])->name('account.password');
    Route::put('/account/password', [PasswordController::class, 'update'])->name('account.password.update');
 
    /* Phase 3 – Customers */
    Route::resource('customers', CustomerController::class);
 
    /* Phase 5 – Utang records and payments */
    Route::resource('utang', UtangController::class)->parameters(['utang' => 'utang']);
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/create', [PaymentController::class, 'create'])->name('payments.create');
    Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
    Route::delete('/payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');
 
    /* Phase 6 – Reminders (SMS log) and Reports */
    Route::get('/reminders', [ReminderController::class, 'index'])->name('reminders.index');
    Route::post('/reminders', [ReminderController::class, 'store'])->name('reminders.store');
    Route::post('/reminders/status', [ReminderController::class, 'setStatus'])->name('reminders.status');
    Route::post('/reminders/{log}/send', [ReminderController::class, 'resend'])->name('reminders.resend');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
 
    /* Phase 7 – Point of Sale: sell, expenses, daily summary */
    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::post('/pos', [PosController::class, 'store'])->name('pos.sell');
    Route::get('/pos/expenses', [ExpenseController::class, 'index'])->name('pos.expenses');
    Route::post('/pos/expenses', [ExpenseController::class, 'store'])->name('pos.expenses.store');
    Route::delete('/pos/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('pos.expenses.destroy');
    Route::get('/pos/daily', [DailySummaryController::class, 'index'])->name('pos.daily');
    Route::delete('/pos/sales/{sale}', [DailySummaryController::class, 'destroy'])->name('pos.sales.destroy');
 
    /* Phase 4 – Settings and store items (items live under Point of Sale) */
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/reset', [SettingsController::class, 'reset'])->name('settings.reset');
    Route::post('/settings/theme', [SettingsController::class, 'theme'])->name('settings.theme');
    Route::get('/settings/export/{what}', [SettingsController::class, 'export'])->where('what', '[a-z]+')->name('settings.export');

    /* Interest Settings (its own page) */
    Route::get('/settings/interest', [InterestSettingsController::class, 'index'])->name('settings.interest');
    Route::put('/settings/interest', [InterestSettingsController::class, 'update'])->name('settings.interest.update');
    Route::post('/settings/interest/reset', [InterestSettingsController::class, 'reset'])->name('settings.interest.reset');
 
    /* SMS Phase 2 - who needs a text today (read-only list) */
    // "Needs a Text" is gone (its info lives in the top-bar bell). Old links and bookmarks go to Reminders.
    Route::redirect('/needs-text', '/reminders')->name('needs-text.index');
 
    /* SMS Phase 4 / 7 - Review and Send from the owner's own phone, and the review-next queue */
    Route::post('/sms/compose', [SmsReviewController::class, 'compose'])->name('sms.compose');
    Route::get('/sms/queue', [SmsReviewController::class, 'queue'])->name('sms.queue');
    Route::post('/sms/queue/skip', [SmsReviewController::class, 'queueSkip'])->name('sms.queue.skip');
    Route::get('/sms/{log}/review', [SmsReviewController::class, 'review'])->whereNumber('log')->name('sms.review');
    Route::post('/sms/{log}/open', [SmsReviewController::class, 'open'])->whereNumber('log')->name('sms.open');
    Route::get('/sms/{log}/confirm', [SmsReviewController::class, 'confirm'])->whereNumber('log')->name('sms.confirm');
    Route::post('/sms/{log}/sent', [SmsReviewController::class, 'markSent'])->whereNumber('log')->name('sms.sent');
    Route::post('/sms/{log}/not-sent', [SmsReviewController::class, 'notSent'])->whereNumber('log')->name('sms.not-sent');
    Route::post('/sms/{log}/skip', [SmsReviewController::class, 'skip'])->whereNumber('log')->name('sms.skip');
    Route::post('/sms/{log}/cancel', [SmsReviewController::class, 'cancel'])->whereNumber('log')->name('sms.cancel');
 
    /* SMS Phase 3 / 7 - message history, usage and CSV download */
    Route::get('/sms/history', [SmsHistoryController::class, 'index'])->name('sms.history');
 
    Route::get('/pos/items', [ItemController::class, 'index'])->name('pos.items');
    Route::post('/pos/items', [ItemController::class, 'store'])->name('pos.items.store');
    Route::post('/pos/items/defaults', [ItemController::class, 'addStarter'])->middleware('throttle:10,1')->name('pos.items.defaults');
    Route::put('/pos/items/{item}', [ItemController::class, 'update'])->name('pos.items.update');
    Route::patch('/pos/items/{item}/toggle', [ItemController::class, 'toggle'])->name('pos.items.toggle');
    Route::delete('/pos/items/{item}', [ItemController::class, 'destroy'])->name('pos.items.destroy');
});