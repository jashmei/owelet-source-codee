<?php

namespace App\Console\Commands;

use App\Models\SmsLog;
use App\Models\User;
use App\Support\Tenant;
use App\Services\LedgerService;
use App\Services\Sms\SmsComposer;
use App\Services\Sms\SmsGateway;
use Illuminate\Console\Command;

class SendReminders extends Command
{
    protected $signature = 'reminders:send {--dry-run : only list who would get a text}';
    protected $description = 'Text customers whose utang is overdue or due today (once per utang per day).';

    public function handle(LedgerService $ledger, SmsComposer $composer, SmsGateway $sms): int
    {
        $dry = (bool) $this->option('dry-run');

        if (!$dry && !$sms->enabled()) {
            $this->warn('No SMS provider is configured (SMS_DRIVER / API key). Nothing was sent.');
            return self::SUCCESS;
        }

        $sent = $failed = $skipped = 0;

        // Each business is handled on its own: its own customers, its own SMS profile, its own safety limit.
        foreach (User::where('status', User::STATUS_ACTIVE)->orderBy('id')->get() as $user) {
            Tenant::run($user->id, function () use ($ledger, $composer, $sms, $dry, &$sent, &$failed, &$skipped) {
                $today = today_string();
                $limit = (int) config('sms.auto.limit', 100);
                $before = $sent + $failed;   // the safety limit counts per business, not across all of them

                foreach ($ledger->open()->filter(fn ($r) => substr((string) $r->due_date, 0, 10) <= $today) as $r) {
                    if ($r->balance <= 0 || !$r->customer->isActive()) {
                        $skipped++;
                        continue;
                    }
                    if (($sent + $failed) - $before >= $limit) {
                        $this->warn("Stopped at the safety limit of $limit texts.");
                        break;
                    }

                    if ($dry) {
                        $already = SmsLog::query()->where('dedupe_key', 'u' . $r->id . ':' . $today)->exists();
                        if ($already) {
                            $skipped++;
                            continue;
                        }
                        $this->line("Would text {$r->customer->full_name} ({$r->customer->phone}) - utang #{$r->id}");
                        $sent++;
                        continue;
                    }

                    $made = $composer->forUtang($r, SmsLog::METHOD_GATEWAY);
                    if (!$made['created']) {
                        $skipped++;   // already has a reminder today
                        continue;
                    }

                    $sms->send($made['log']) ? $sent++ : $failed++;
                }
            });
        }

        $this->info(($dry ? 'Would send' : 'Sent') . ": $sent, failed: $failed, skipped: $skipped.");
        return self::SUCCESS;
    }
}
