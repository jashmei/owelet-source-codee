<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use App\Support\Tenant;

/** Builds the text of a payment reminder. */
class ReminderService
{
    public function message(string $fullName, float $balance, string $dueDate, string $today, ?float $interest = null): string
    {
        $dueDate = substr($dueDate, 0, 10);
        $today   = substr($today, 0, 10);

        $parts  = preg_split('/\s+/', trim($fullName));
        $first  = ($parts[0] ?? '') !== '' ? $parts[0] : 'Customer';
        $amount = 'PHP ' . number_format($balance, 2);
        $due    = date('F j, Y', strtotime($dueDate));
        $from   = $this->sender();

        if ($dueDate < $today) {
            $days = days_between($dueDate, $today);
            $late = $days === 1 ? '1 day overdue' : "$days days overdue";

            // Interest only exists once a utang is overdue; it is already inside the balance, so show it as a breakdown.
            $withInterest = ($interest !== null && $interest > 0)
                ? ', including PHP ' . number_format($interest, 2) . ' interest,'
                : '';

            return "Owelet\nHi $first, this is $from. Your utang balance of $amount$withInterest was due on $due ($late). "
                . 'Please settle soon. Thank you.';
        }

        if ($dueDate === $today) {
            return "Owelet\nHi $first, this is $from. Your utang balance of $amount is due today, $due. Thank you.";
        }

        $left = days_between($today, $dueDate);
        $when = $left === 1 ? 'tomorrow' : "in $left days";

        return "Owelet\nHi $first, this is $from. Friendly reminder: your utang balance of $amount is due $when, on $due. Thank you.";
    }

    /** "Juan Dela Cruz of Owelet" (or just "Owelet" when no owner name is saved). */
    public function sender(): string
    {
        $brand = trim((string) config('app.name')) ?: 'Owelet';
        $owner = trim(Setting::value('store_owner'));

        if ($owner === '') {
            // The account this text is being sent for (signed-in user, or the user the reminder job runs as),
            // never "the first user in the database".
            $tenantId = Tenant::id();
            $owner    = $tenantId !== null ? trim((string) User::query()->whereKey($tenantId)->value('name')) : '';
        }

        // Plain letters only, so the text keeps the cheaper SMS length.
        $owner = trim(preg_replace('/[^\x20-\x7E]/', '', (string) iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $owner)));

        return $owner !== '' ? "$owner of $brand" : $brand;
    }
}
