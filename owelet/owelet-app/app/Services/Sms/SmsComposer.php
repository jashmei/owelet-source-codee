<?php

namespace App\Services\Sms;

use App\Models\Customer;
use App\Models\SmsLog;
use App\Models\SmsProfile;
use App\Models\UtangRecord;
use App\Services\ReminderService;
use Illuminate\Database\UniqueConstraintViolationException;

class SmsComposer
{
    public function __construct(private ReminderService $reminders, private SmsGateway $gateway) {}

    /** Reminder about ONE utang record. */
    public function forUtang(UtangRecord $utang, ?string $method = null, bool $again = false): array
    {
        $utang->loadMissing('customer');
        $due = substr((string) $utang->due_date, 0, 10);

        return $this->make(
            $utang->customer, $utang->id,
            $this->reminders->message($utang->customer->full_name, $utang->balance, $due, today_string(), $utang->interest),
            $method, 'u' . $utang->id, $again,
        );
    }

    public function forCustomer(Customer $customer, ?string $method = null, bool $again = false): ?array
    {
        $today   = today_string();
        $records = $customer->utangRecords()->withPaid()->get()
            ->filter(fn (UtangRecord $r) => $r->balance > 0 && substr((string) $r->due_date, 0, 10) <= $today)
            ->sortBy(fn (UtangRecord $r) => substr((string) $r->due_date, 0, 10) . sprintf('%010d', $r->id))
            ->values();

        if ($records->isEmpty()) {
            return null;
        }

        $oldest  = $records->first();
        $balance = round($records->sum(fn (UtangRecord $r) => $r->balance), 2);

        return $this->make(
            $customer, $oldest->id,
            $this->reminders->message($customer->full_name, $balance, substr((string) $oldest->due_date, 0, 10), $today,
                round($records->sum(fn (UtangRecord $r) => $r->interest), 2)),
            $method, 'c' . $customer->id, $again,
        );
    }

    /** Copies the owner's CURRENT sending number onto a row (so changing SIM later never rewrites history). */
    public function snapshotSender(SmsLog $log): void
    {
        $profile = SmsProfile::current();

        $log->sms_profile_id = $profile?->id;
        $log->sender_phone   = $profile?->phone_number;
        $log->sender_label   = $profile?->label;
        $log->unit_cost      = $profile?->sms_rate;   // cost per text, copied now
    }

    /** @return array{log: SmsLog, created: bool} */
    private function make(Customer $customer, ?int $utangId, string $message, ?string $method, string $keyBase, bool $again): array
    {
        $key = $keyBase . ':' . today_string();

        if (!$again && ($existing = SmsLog::query()->where('dedupe_key', $key)->first())) {
            return ['log' => $existing, 'created' => false];
        }

        $log = new SmsLog([
            'customer_id' => $customer->id,
            'utang_id'    => $utangId,
            'phone'       => $customer->phone,
            'message'     => $message,
            'status'      => SmsLog::PREPARED,
            'method'      => $method,
            'segments'    => SmsLength::segments($message),
            'dedupe_key'  => $again ? null : $key,
        ]);

        if ($method === SmsLog::METHOD_MANUAL) {
            $this->snapshotSender($log);
        } elseif ($method === SmsLog::METHOD_GATEWAY) {
            $log->sender_label = $this->gateway->providerName();
            $log->unit_cost    = $this->gateway->costPerText();
        }

        try {
            $log->save();
        } catch (UniqueConstraintViolationException $e) {
            // Someone else made it a split second ago: use theirs.
            $existing = SmsLog::query()->where('dedupe_key', $key)->first();
            if ($existing) {
                return ['log' => $existing, 'created' => false];
            }
            throw $e;
        }

        return ['log' => $log, 'created' => true];
    }
}
