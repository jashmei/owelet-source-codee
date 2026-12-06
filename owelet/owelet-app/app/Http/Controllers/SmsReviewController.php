<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\SmsLog;
use App\Models\SmsProfile;
use App\Models\UtangRecord;
use App\Services\NeedsTextService;
use App\Services\Sms\PhoneNumber;
use App\Services\Sms\SmsComposer;
use App\Services\Sms\SmsLength;
use App\Services\Sms\SmsLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** SMS Phase 4 - "Review and Send" from the owner's own phone. */
class SmsReviewController extends Controller
{
    /** Start from a utang record or from a customer (all their overdue balance together). */
    public function compose(Request $request, SmsComposer $composer): RedirectResponse
    {
        $queue = $request->boolean('queue');
        $again = $request->boolean('again');

        if ($request->filled('utang_id')) {
            $utang = UtangRecord::query()->withPaid()->with('customer')->find((int) $request->input('utang_id'));
            if (!$utang) {
                return back()->with('error', 'Utang record not found.');
            }
            if ($utang->balance <= 0) {
                return back()->with('error', 'This utang is already fully paid. No reminder is needed.');
            }
            $made = $composer->forUtang($utang, SmsLog::METHOD_MANUAL, $again);
        } else {
            $customer = Customer::find((int) $request->input('customer_id'));
            if (!$customer) {
                return back()->with('error', 'Customer not found.');
            }
            if (!$customer->isActive()) {
                return back()->with('error', $customer->full_name . ' is inactive, so no reminder is made. Set them to Active first.');
            }
            $made = $composer->forCustomer($customer, SmsLog::METHOD_MANUAL, $again);
            if ($made === null) {
                return back()->with('error', $customer->full_name . ' has nothing overdue or due today any more.');
            }
        }

        return redirect()->route('sms.review', $this->withQueue(['log' => $made['log']], $queue));
    }

    public function review(Request $request, SmsLog $log): View|RedirectResponse
    {
        if ($stop = $this->stopIfFinished($request, $log)) {
            return $stop;
        }

        $log->load('customer');
        $normalized = PhoneNumber::normalize($log->phone);
        $profile    = SmsProfile::current();

        $alreadyToday = SmsLog::query()->where('customer_id', $log->customer_id)->where('id', '!=', $log->id)
            ->whereIn('status', [SmsLog::OPENED, SmsLog::SENT])
            ->where('created_at', '>=', today_string() . ' 00:00:00')->latest('id')->first();

        return view('sms.review', [
            'log'          => $log,
            'phoneOk'      => $normalized !== null,
            'phoneShown'   => $normalized ? SmsProfile::formatPhone($normalized) : $log->phone,
            'profile'      => $profile,
            'measure'      => SmsLength::measure($log->message),
            'alreadyToday' => $alreadyToday,
            'queue'        => $request->boolean('queue'),
        ]);
    }

    /** Save the (possibly edited) text and move to the "open Messages" step. */
    public function open(Request $request, SmsLog $log, SmsComposer $composer): RedirectResponse
    {
        if ($stop = $this->stopIfFinished($request, $log)) {
            return $stop;
        }

        $data = $request->validate(['message' => ['required', 'string', 'max:640']], [
            'message.required' => 'The message cannot be empty.',
            'message.max'      => 'The message is too long. Keep it under 640 characters.',
        ]);

        if (PhoneNumber::normalize($log->phone) === null) {
            return back()->withInput()->with('error', 'This customer has no valid mobile number, so Messages cannot be opened. Fix the number first.');
        }

        $message = trim(str_replace(["\r\n", "\r"], "\n", $data['message']));

        $log->fill([
            'message'        => $message,
            'segments'       => SmsLength::segments($message),
            'status'         => SmsLog::OPENED,
            'method'         => SmsLog::METHOD_MANUAL,
            'opened_at'      => now(),
            'attempts'       => $log->attempts + 1,
            'failure_reason' => null,
        ]);
        $composer->snapshotSender($log);   // the number in use RIGHT NOW is the one written on this message
        $log->save();

        return redirect()->route('sms.confirm', $this->withQueue(['log' => $log], $request->boolean('queue')));
    }

    /** "Messages should have opened. Did you send it?" */
    public function confirm(Request $request, SmsLog $log): View|RedirectResponse
    {
        if ($stop = $this->stopIfFinished($request, $log)) {
            return $stop;
        }
        if ($log->status !== SmsLog::OPENED) {
            return redirect()->route('sms.review', $this->withQueue(['log' => $log], $request->boolean('queue')));
        }

        $normalized = PhoneNumber::normalize($log->phone);
        if ($normalized === null) {
            return redirect()->route('sms.review', $this->withQueue(['log' => $log], $request->boolean('queue')));
        }

        $log->load('customer');
        $profile = $log->profile ?? SmsProfile::current();
        $device  = SmsLink::device($request->userAgent(), $profile?->device_type);

        return view('sms.confirm', [
            'log'   => $log,
            'link'  => SmsLink::url($normalized, $log->message, $device),
            'queue' => $request->boolean('queue'),
        ]);
    }

    public function markSent(Request $request, SmsLog $log): RedirectResponse
    {
        if ($stop = $this->stopIfFinished($request, $log, silentWhenSent: true)) {
            return $stop;
        }

        $log->forceFill([
            'status'         => SmsLog::SENT,
            'method'         => SmsLog::METHOD_MANUAL,
            'sent_at'        => now(),
            'confirmed_at'   => now(),
            'failure_reason' => null,
        ])->save();

        return $this->next($request)->with('success', 'Marked as sent to ' . $log->customer->full_name . '.');
    }

    /** The owner says the text did not go out. It stays on the list so it can be tried again. */
    public function notSent(Request $request, SmsLog $log): RedirectResponse
    {
        if ($stop = $this->stopIfFinished($request, $log)) {
            return $stop;
        }

        $log->forceFill([
            'status'         => SmsLog::FAILED,
            'failure_reason' => 'You said the text was not sent.',
            'dedupe_key'     => null,
        ])->save();

        if ($request->input('from') === 'reminders') {
            return redirect()->route('reminders.index')
                ->with('error', 'Marked as not sent to ' . $log->customer->full_name . '. You can mark it sent later, or send it again.');
        }

        return redirect()->route('sms.review', $this->withQueue(['log' => $log], $request->boolean('queue')))
            ->with('error', 'Okay, it is marked as not sent. You can open Messages again, or skip this customer.');
    }

    public function skip(Request $request, SmsLog $log): RedirectResponse
    {
        if ($stop = $this->stopIfFinished($request, $log)) {
            return $stop;
        }

        $note = trim((string) $request->input('note', ''));
        $log->forceFill([
            'status'      => SmsLog::SKIPPED,
            'status_note' => $note !== '' ? mb_substr($note, 0, 255) : 'Skipped by you.',
            'dedupe_key'  => null,
        ])->save();

        return $this->next($request)->with('success', 'Skipped. No text was recorded for ' . $log->customer->full_name . '.');
    }

    /** Throw a draft away. */
    public function cancel(Request $request, SmsLog $log): RedirectResponse
    {
        if ($stop = $this->stopIfFinished($request, $log)) {
            return $stop;
        }

        $log->forceFill(['status' => SmsLog::CANCELLED, 'status_note' => 'Draft discarded by you.', 'dedupe_key' => null])->save();

        return $this->next($request)->with('success', 'Draft discarded.');
    }

    /* ---------- Review queue: one customer after another ---------- */

    public function queue(Request $request, NeedsTextService $needs): View
    {
        if ($request->boolean('restart')) {
            $request->session()->forget('sms_queue_skipped');
        }

        $skipped = (array) $request->session()->get('sms_queue_skipped', []);
        $data    = $needs->today();

        $todo = $data['rows']->filter(fn ($r) => !$r['handled_today'] && $r['phone_ok'] && !in_array($r['customer']->id, $skipped, true))->values();

        return view('sms.queue', [
            'next'       => $todo->first(),
            'remaining'  => $todo->count(),
            'total'      => $data['total'],
            'done'       => $data['total'] - $data['pending'],
            'badNumbers' => $data['rows']->filter(fn ($r) => !$r['handled_today'] && !$r['phone_ok'])->count(),
            'skipped'    => count($skipped),
        ]);
    }

    public function queueSkip(Request $request): RedirectResponse
    {
        $skipped   = (array) $request->session()->get('sms_queue_skipped', []);
        $skipped[] = (int) $request->input('customer_id');
        $request->session()->put('sms_queue_skipped', array_values(array_unique($skipped)));

        return redirect()->route('sms.queue');
    }

    /* ---------- helpers ---------- */

    /**
     * Rows that are finished (sent, skipped, cancelled) cannot be edited or sent again, and a utang that was
     * paid in the meantime is skipped automatically. Returns a redirect when the page must not continue.
     */
    private function stopIfFinished(Request $request, SmsLog $log, bool $silentWhenSent = false): ?RedirectResponse
    {
        if ($log->isSent()) {
            return $silentWhenSent
                ? $this->next($request)
                : redirect()->route('sms.history')->with('success', 'That reminder was already sent.');
        }

        if (!$log->canBeSent()) {
            return redirect()->route('sms.history')->with('error', 'That reminder was ' . strtolower($log->status_label) . ' and can no longer be sent.');
        }

        if ($why = $log->settledReason()) {
            $log->forceFill(['status' => SmsLog::SKIPPED, 'status_note' => $why, 'dedupe_key' => null])->save();

            return $this->next($request)->with('error', 'Skipped: ' . $why);
        }

        return null;
    }

    private function next(Request $request): RedirectResponse
    {
        return $request->boolean('queue') ? redirect()->route('sms.queue') : redirect()->route('reminders.index');
    }

    private function withQueue(array $params, bool $queue): array
    {
        return $queue ? $params + ['queue' => 1] : $params;
    }
}
